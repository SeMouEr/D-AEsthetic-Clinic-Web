<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Create and finalize a POS Cashier Order (multi-item, walk-in or booking).
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ValidationException
     */
    public function createOrder(array $payload, User $cashier): Order
    {
        return DB::transaction(function () use ($payload, $cashier): Order {
            $isMember = ($payload['customer_type'] ?? 'guest') === 'member' && ! empty($payload['user_id']);
            /** @var User|null $customer */
            $customer = null;

            if ($isMember) {
                $customer = User::whereKey($payload['user_id'])->lockForUpdate()->firstOrFail();
            }

            /** @var Booking|null $linkedBooking */
            $linkedBooking = null;
            if (! empty($payload['booking_id'])) {
                $linkedBooking = Booking::whereKey($payload['booking_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (in_array(strtolower((string) $linkedBooking->status), ['cancelled', 'rejected'], true)) {
                    throw ValidationException::withMessages([
                        'booking_id' => 'Booking ini sudah dibatalkan atau ditolak dan tidak dapat diproses di kasir.',
                    ]);
                }

                if ($linkedBooking->isPaid() || $linkedBooking->hasActiveOrder()) {
                    throw ValidationException::withMessages([
                        'booking_id' => 'Booking ini sudah lunas atau sudah memiliki transaksi kasir aktif.',
                    ]);
                }
            }

            $orderCode = Order::generateOrderCode($linkedBooking);
            $itemsData = $payload['items'] ?? [];

            if (empty($itemsData)) {
                throw ValidationException::withMessages([
                    'items' => 'Keranjang transaksi tidak boleh kosong. Tambahkan minimal 1 treatment atau produk.',
                ]);
            }

            // 1. Pre-calculate line items & validate inventory
            $processedItems = [];
            $bookingItemsSync = [];
            $subtotal = 0.0;
            $totalManualDiscount = 0.0;
            $fixedRewardPoints = 0;

            foreach ($itemsData as $idx => $line) {
                $itemId = $line['item_id'] ?? null;
                $qty = max(1, (int) ($line['quantity'] ?? 1));
                $lineDiscount = max(0.0, (float) ($line['discount_amount'] ?? 0.0));

                /** @var Item $item */
                $item = Item::whereKey($itemId)->lockForUpdate()->firstOrFail();

                // If Product: check and decrement inventory using FEFO
                if ($item->isProduct()) {
                    if ($item->stock < $qty) {
                        throw ValidationException::withMessages([
                            "items.{$idx}.quantity" => "Stok produk '{$item->name}' tidak mencukupi (Tersisa: {$item->stock} pcs, diminta: {$qty} pcs).",
                        ]);
                    }
                    app(InventoryService::class)->deductStockFefo(
                        $item,
                        $qty,
                        "Penjualan Kasir POS ({$orderCode})",
                        'Order',
                        $orderCode,
                        $cashier
                    );
                }

                $unitPrice = (float) $item->effective_price;
                $lineGross = $unitPrice * $qty;
                $lineSubtotal = max(0.0, $lineGross - $lineDiscount);

                $subtotal += $lineGross;
                $totalManualDiscount += $lineDiscount;
                $fixedRewardPoints += max(0, (int) $item->points_earned) * $qty;

                $processedItems[] = [
                    'item_id' => $item->id,
                    'item_type' => $item->type, // 'treatment' or 'product'
                    'item_name_snapshot' => $item->name,
                    'item_sku_snapshot' => null,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $lineDiscount,
                    'subtotal' => $lineSubtotal,
                    'points_earned' => 0, // Will be set after points calculation
                ];

                $bookingItemsSync[] = [
                    'item_id' => $item->id,
                    'item_type' => $item->type,
                    'item_name_snapshot' => $item->name,
                    'quantity' => $qty,
                    'price' => $unitPrice,
                    'duration_minutes' => (int) ($item->duration_minutes ?? 0),
                    'points_earned' => max(0, (int) ($item->points_earned ?? 0)),
                ];
            }

            $grossPayable = max(0.0, $subtotal - $totalManualDiscount);

            // 2. Point Redemption Handling (Member Only)
            $loyaltyService = app(LoyaltyPointService::class);
            $netAlreadyRedeemed = ($linkedBooking && $isMember && $customer)
                ? $loyaltyService->getNetActiveRedeemedPointsForBooking($linkedBooking, $customer->id)
                : 0;

            $requestedPoints = max(0, (int) ($payload['points_used'] ?? 0));
            $pointsUsed = 0;
            $pointDiscountAmount = 0.0;
            $netPayable = $grossPayable;

            if ($isMember && $customer && $netAlreadyRedeemed > 0) {
                if ($requestedPoints === $netAlreadyRedeemed && Setting::isPointRedemptionEnabled()) {
                    $rate = (int) ($linkedBooking->point_rate_snapshot ?: Setting::getPointExchangeRate());
                    $rawDiscount = (float) ($linkedBooking->point_discount_amount ?: ($netAlreadyRedeemed * $rate));
                    $pointsUsed = $netAlreadyRedeemed;
                    $pointDiscountAmount = min($grossPayable, $rawDiscount);
                    $netPayable = max(0.0, $grossPayable - $pointDiscountAmount);
                } else {
                    $loyaltyService->refundBookingPoints($linkedBooking, 'Penyesuaian kasir POS', $cashier);
                    $customer->refresh();
                    $netAlreadyRedeemed = 0;
                }
            }

            if ($isMember && $customer && $netAlreadyRedeemed === 0 && $requestedPoints > 0 && Setting::isPointRedemptionEnabled()) {
                if ($customer->available_points < $requestedPoints) {
                    throw ValidationException::withMessages([
                        'points_used' => "Saldo poin member ({$customer->available_points} Poin) tidak mencukupi untuk penukaran {$requestedPoints} poin.",
                    ]);
                }

                $calc = Setting::calculatePointDiscount($requestedPoints, $grossPayable, (int) $customer->available_points);
                $pointsUsed = $calc['points_used'];
                $pointDiscountAmount = $calc['discount_amount'];
                $netPayable = $calc['net_amount'];

                if ($pointsUsed > 0) {
                    // Deduct available points
                    $customer->decrement('available_points', $pointsUsed);

                    PointTransaction::create([
                        'user_id' => $customer->id,
                        'amount' => -$pointsUsed,
                        'direction' => 'debit',
                        'affects_tier' => false,
                        'tier_points_amount' => 0,
                        'type' => 'checkout_redemption',
                        'source' => 'Order',
                        'description' => "Penukaran {$pointsUsed} poin diskon tagihan kasir ({$orderCode})",
                        'created_by' => $cashier->name ?? 'Admin Kasir',
                        'idempotency_key' => "order_redeem_{$orderCode}",
                        'policy_snapshot' => [
                            'exchange_rate' => Setting::getPointExchangeRate(),
                            'discount_amount' => $pointDiscountAmount,
                            'order_code' => $orderCode,
                        ],
                        'reference_id' => $orderCode,
                    ]);
                }
            }

            // 3. Earning Points Calculation (Based on Net Cash Spend if Member)
            $pointsEarned = 0;
            $alreadyAwarded = ($linkedBooking && $isMember && $customer)
                ? $loyaltyService->getNetActiveAwardedPointsForBooking($linkedBooking, $customer->id)
                : 0;

            if ($alreadyAwarded > 0) {
                $pointsEarned = $alreadyAwarded;
            } elseif ($isMember && $customer && Setting::isTreatmentPointsEnabled()) {
                $tierName = $customer->membershipTier?->name ?? $customer->tier_name ?? 'Bronze';
                $pointsEarned = Setting::calculateRewardPoints($netPayable, $fixedRewardPoints, $tierName);

                if ($pointsEarned > 0) {
                    $customer->increment('available_points', $pointsEarned);
                    $customer->increment('lifetime_points', $pointsEarned);

                    $expiryMonths = Setting::getPointsExpiryMonths();
                    $customer->last_qualifying_activity_at = Carbon::now();
                    $customer->points_expire_at = Carbon::now()->addMonthsNoOverflow($expiryMonths);
                    $customer->save();

                    PointTransaction::create([
                        'user_id' => $customer->id,
                        'amount' => $pointsEarned,
                        'direction' => 'credit',
                        'affects_tier' => true,
                        'tier_points_amount' => $pointsEarned,
                        'type' => 'treatment',
                        'source' => 'Order',
                        'description' => "Poin reward transaksi kasir ({$orderCode})",
                        'created_by' => $cashier->name ?? 'Admin Kasir',
                        'idempotency_key' => "order_award_{$orderCode}",
                        'policy_snapshot' => [
                            'method' => Setting::getTreatmentPointMethod(),
                            'net_spend' => $netPayable,
                            'tier_name' => $tierName,
                            'tier_multiplier' => Setting::getTierMultiplier($tierName),
                            'points_earned' => $pointsEarned,
                            'order_code' => $orderCode,
                        ],
                        'reference_id' => $orderCode,
                    ]);

                    // Check and upgrade tier if eligible
                    $customer->checkAndUpgradeTier();
                }
            }

            // 4. Create the Order header record
            $order = Order::create([
                'order_code' => $orderCode,
                'booking_id' => $payload['booking_id'] ?? null,
                'user_id' => $isMember && $customer ? $customer->id : null,
                'customer_type' => $isMember ? 'member' : 'guest',
                'customer_name' => $isMember && $customer ? $customer->name : trim((string) ($payload['customer_name'] ?? 'Tamu Walk-in')),
                'customer_phone' => $isMember && $customer ? $customer->phone : ($payload['customer_phone'] ?? null),
                'customer_email' => $isMember && $customer ? $customer->email : ($payload['customer_email'] ?? null),
                'source' => $payload['source'] ?? (! empty($payload['booking_id']) ? 'booking' : 'walk_in'),
                'subtotal' => $subtotal,
                'discount_amount' => $totalManualDiscount,
                'points_used' => $pointsUsed,
                'point_discount_amount' => $pointDiscountAmount,
                'total_amount' => $netPayable,
                'points_earned' => $pointsEarned,
                'points_awarded_at' => $pointsEarned > 0 ? Carbon::now() : null,
                'payment_status' => 'paid',
                'payment_method' => $payload['payment_method'] ?? 'Cash',
                'transaction_reference' => $payload['transaction_reference'] ?? null,
                'paid_at' => Carbon::now(),
                'cashier_id' => $cashier->id,
                'notes' => $payload['notes'] ?? null,
            ]);

            // 5. Create Order Items
            foreach ($processedItems as $item) {
                // Distribute points earned proportionally or assign to treatments
                $order->items()->create($item);
            }

            // 6. Synchronize Booking if this order originated from booking
            if ($linkedBooking) {
                if ($bookingItemsSync !== []) {
                    $linkedBooking->items()->delete();
                    foreach ($bookingItemsSync as $syncItem) {
                        $linkedBooking->items()->create($syncItem);
                    }
                }

                $primarySync = collect($bookingItemsSync)->firstWhere('item_type', 'treatment')
                    ?? ($bookingItemsSync[0] ?? null);

                $totalTreatmentDuration = (int) collect($bookingItemsSync)
                    ->where('item_type', 'treatment')
                    ->sum(fn (array $row): int => max(0, (int) $row['duration_minutes']) * max(1, (int) $row['quantity']));

                $linkedBooking->update([
                    'item_id' => $primarySync ? $primarySync['item_id'] : $linkedBooking->item_id,
                    'duration_minutes' => $totalTreatmentDuration > 0 ? $totalTreatmentDuration : ($linkedBooking->duration_minutes ?? 60),
                    'status' => 'completed',
                    'payment_status' => 'paid',
                    'payment_method' => $order->payment_method,
                    'price' => $order->total_amount,
                    'gross_price' => $order->subtotal,
                    'points_used' => $order->points_used,
                    'point_discount_amount' => $order->point_discount_amount,
                    'points_earned' => $order->points_earned,
                    'paid_at' => Carbon::now(),
                    'transaction_code' => ($order->transaction_reference && ! Booking::where('transaction_code', $order->transaction_reference)->where('id', '!=', $linkedBooking->id)->exists())
                        ? $order->transaction_reference
                        : $linkedBooking->transaction_code,
                    'payment_notes' => $order->notes ?: $linkedBooking->payment_notes,
                ]);

                if ($isMember && $customer) {
                    $loyaltyService->processReferralReward($customer, $linkedBooking->fresh());
                }
            }

            // 7. Audit Log
            AuditLog::record(
                $cashier,
                'order.created',
                "Memproses transaksi kasir {$order->order_code} senilai Rp ".number_format($order->total_amount, 0, ',', '.')." ({$order->customer_name})",
                ['order_id' => $order->id, 'order_code' => $order->order_code, 'customer_type' => $order->customer_type]
            );

            return $order->load(['items.item', 'items.assignedStaff', 'user', 'cashier', 'booking']);
        });
    }

    /**
     * Refund and cancel an existing paid order.
     */
    public function refundOrder(Order $order, string $reason, User $actor): Order
    {
        return DB::transaction(function () use ($order, $reason, $actor): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->isRefunded()) {
                return $lockedOrder;
            }

            // 1. Revert Product Inventory into batches and movements
            foreach ($lockedOrder->items as $orderItem) {
                if ($orderItem->isProduct() && $orderItem->item_id) {
                    $product = Item::whereKey($orderItem->item_id)->first();
                    if ($product) {
                        app(InventoryService::class)->restoreStockRefund(
                            $product,
                            (int) $orderItem->quantity,
                            $lockedOrder->order_code,
                            $actor
                        );
                    }
                }
            }

            // 2. Revert Points (if registered member)
            if ($lockedOrder->user_id) {
                /** @var User $customer */
                $customer = User::whereKey($lockedOrder->user_id)->lockForUpdate()->first();

                if ($customer) {
                    // Refund points that were redeemed by customer
                    if ($lockedOrder->points_used > 0) {
                        $alreadyRefundedUsed = PointTransaction::where('user_id', $customer->id)
                            ->whereIn('type', ['order_refund', 'checkout_refund'])
                            ->where(function ($query) use ($lockedOrder): void {
                                $query->where('reference_id', "REFUND-{$lockedOrder->order_code}")
                                    ->orWhere('idempotency_key', "order_refund_used_{$lockedOrder->order_code}");
                            })
                            ->exists();

                        if (! $alreadyRefundedUsed) {
                            $pointsToReturn = (int) $lockedOrder->points_used;
                            if ($lockedOrder->booking_id && $lockedOrder->booking) {
                                $netRedeemed = app(LoyaltyPointService::class)
                                    ->getNetActiveRedeemedPointsForBooking($lockedOrder->booking, $customer->id);
                                $pointsToReturn = min($pointsToReturn, $netRedeemed);
                            }

                            if ($pointsToReturn > 0) {
                                $customer->increment('available_points', $pointsToReturn);

                                PointTransaction::create([
                                    'user_id' => $customer->id,
                                    'amount' => $pointsToReturn,
                                    'direction' => 'credit',
                                    'affects_tier' => false,
                                    'tier_points_amount' => 0,
                                    'type' => 'order_refund',
                                    'source' => 'Order',
                                    'description' => "Pengembalian {$pointsToReturn} poin karena refund transaksi {$lockedOrder->order_code}",
                                    'created_by' => $actor->name ?? 'Admin Kasir',
                                    'idempotency_key' => "order_refund_used_{$lockedOrder->order_code}",
                                    'reference_id' => "REFUND-{$lockedOrder->order_code}",
                                ]);
                            }
                        }
                    }

                    // Reverse points that were earned by customer from this order
                    if ($lockedOrder->points_earned > 0) {
                        $alreadyReversed = PointTransaction::where('user_id', $customer->id)
                            ->where('type', 'points_reversal')
                            ->where(function ($query) use ($lockedOrder): void {
                                $query->where('reference_id', "REVERSAL-{$lockedOrder->order_code}")
                                    ->orWhere('idempotency_key', "order_reversal_{$lockedOrder->order_code}");
                            })
                            ->exists();

                        $earnedToClawback = $alreadyReversed ? 0 : (int) $lockedOrder->points_earned;

                        if (! $alreadyReversed && $lockedOrder->booking_id && $lockedOrder->booking) {
                            $netAwarded = app(LoyaltyPointService::class)
                                ->getNetActiveAwardedPointsForBooking($lockedOrder->booking, $customer->id);

                            $earnedToClawback = min($earnedToClawback, $netAwarded);
                        } elseif (! $alreadyReversed) {
                            $creditTx = PointTransaction::where('user_id', $customer->id)
                                ->where('direction', 'credit')
                                ->where('idempotency_key', "order_award_{$lockedOrder->order_code}")
                                ->first();

                            if ($creditTx) {
                                $earnedToClawback = min($earnedToClawback, (int) $creditTx->amount);
                            }
                        }

                        if ($earnedToClawback > 0) {
                            $customer->decrement('available_points', min($customer->available_points, $earnedToClawback));
                            $customer->decrement('lifetime_points', min($customer->lifetime_points, $earnedToClawback));

                            PointTransaction::create([
                                'user_id' => $customer->id,
                                'amount' => -$earnedToClawback,
                                'direction' => 'debit',
                                'affects_tier' => true,
                                'tier_points_amount' => $earnedToClawback,
                                'type' => 'points_reversal',
                                'source' => 'Order',
                                'description' => "Pembatalan perolehan {$earnedToClawback} poin karena refund transaksi {$lockedOrder->order_code}",
                                'created_by' => $actor->name ?? 'Admin Kasir',
                                'idempotency_key' => "order_reversal_{$lockedOrder->order_code}",
                                'reference_id' => "REVERSAL-{$lockedOrder->order_code}",
                            ]);

                            // Recalculate tier based on updated lifetime points (downgrade if points fell below tier threshold)
                            $customer->recalculateTier();
                        }
                    }
                }
            }

            // 3. Update Order status
            $lockedOrder->update([
                'payment_status' => 'refunded',
                'cancelled_at' => Carbon::now(),
                'cancellation_reason' => $reason,
            ]);

            // 4. Update linked booking if applicable
            if ($lockedOrder->booking_id) {
                Booking::whereKey($lockedOrder->booking_id)->update([
                    'payment_status' => 'refunded',
                ]);
            }

            AuditLog::record(
                $actor,
                'order.refunded',
                "Melakukan refund transaksi kasir {$lockedOrder->order_code}. Alasan: {$reason}",
                ['order_id' => $lockedOrder->id, 'order_code' => $lockedOrder->order_code]
            );

            return $lockedOrder->fresh(['items', 'user']);
        });
    }
}
