<?php

namespace App\Models;

use App\Support\TransactionCodeGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_code',
        'booking_id',
        'user_id',
        'customer_type',
        'customer_name',
        'customer_phone',
        'customer_email',
        'source',
        'subtotal',
        'discount_amount',
        'points_used',
        'point_discount_amount',
        'total_amount',
        'points_earned',
        'points_awarded_at',
        'payment_status',
        'payment_method',
        'transaction_reference',
        'paid_at',
        'cancelled_at',
        'cancellation_reason',
        'cashier_id',
        'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'points_used' => 'integer',
        'point_discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'points_earned' => 'integer',
        'points_awarded_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    /**
     * Relationship to Order Items (treatments & products).
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /**
     * Customer user relation (if registered member).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Booking relation (if order originated from booking).
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Cashier staff who finalized transaction.
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /**
     * Check if customer is registered member.
     */
    public function isMember(): bool
    {
        return $this->customer_type === 'member' && ! empty($this->user_id);
    }

    /**
     * Check if order is paid.
     */
    public function isPaid(): bool
    {
        return strtolower((string) $this->payment_status) === 'paid';
    }

    /**
     * Check if order is refunded.
     */
    public function isRefunded(): bool
    {
        return strtolower((string) $this->payment_status) === 'refunded';
    }

    /**
     * Split paid net order total proportionally across treatment and product items.
     *
     * @return array{treatment: float, product: float}
     */
    public function revenueBreakdown(): array
    {
        $totalAmount = (float) $this->total_amount;
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        $productGross = (float) $items->where('item_type', 'product')->sum('subtotal');
        $treatmentGross = (float) $items->where('item_type', 'treatment')->sum('subtotal');
        $itemsGross = $productGross + $treatmentGross;

        if ($itemsGross <= 0 || $productGross <= 0) {
            return [
                'treatment' => $totalAmount,
                'product' => 0.0,
            ];
        }

        if ($treatmentGross <= 0) {
            return [
                'treatment' => 0.0,
                'product' => $totalAmount,
            ];
        }

        $productShare = round($totalAmount * ($productGross / $itemsGross), 2);
        $treatmentShare = round($totalAmount - $productShare, 2);

        return [
            'treatment' => $treatmentShare,
            'product' => $productShare,
        ];
    }

    /**
     * Generate unified sequential transaction code: TRX-YYYYMMDD-XXXX.
     * When a Booking is provided, reuses its booking_code (or appends -2, -3 on re-payment).
     */
    public static function generateOrderCode(?Booking $booking = null): string
    {
        if ($booking !== null) {
            return TransactionCodeGenerator::forBookingOrder($booking);
        }

        return TransactionCodeGenerator::generateNext();
    }

    /**
     * Scope for paid orders.
     */
    public function scopePaid(Builder $query): Builder
    {
        return $query->where('payment_status', 'paid');
    }

    /**
     * Scope for unpaid orders.
     */
    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('payment_status', 'unpaid');
    }

    /**
     * Scope for walk-in orders.
     */
    public function scopeWalkIn(Builder $query): Builder
    {
        return $query->where('source', 'walk_in');
    }

    /**
     * Scope for booking-originated orders.
     */
    public function scopeBooking(Builder $query): Builder
    {
        return $query->where('source', 'booking');
    }
}
