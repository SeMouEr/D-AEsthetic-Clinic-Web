<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Item;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\Setting;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\OrderService;
use App\Support\AdminPageData;
use App\Support\TransactionCodeGenerator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UnifiedTransactionSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $referrer;

    private User $customer;

    private Item $treatment;

    private Item $product;

    protected function setUp(): void
    {
        parent::setUp();

        $bronze = MembershipTier::create([
            'name' => 'Bronze',
            'min_lifetime_points' => 0,
            'badge_color' => 'amber',
            'discount_percentage' => 0.0,
        ]);

        MembershipTier::create([
            'name' => 'Silver',
            'min_lifetime_points' => 500,
            'badge_color' => 'slate',
            'discount_percentage' => 5.0,
        ]);

        Setting::set('treatment_points_enabled', '1');
        Setting::set('treatment_point_method', 'net_spend');
        Setting::set('treatment_spend_threshold', '10000');
        Setting::set('treatment_points_per_threshold', '1');
        Setting::set('point_redemption_enabled', '1');
        Setting::set('point_exchange_rate', '1000');
        Setting::set('point_min_redeem', '1');
        Setting::set('point_max_discount_percent', '100');
        Setting::set('referral_enabled', '1');
        Setting::set('referral_reward_method', 'fixed');
        Setting::set('referral_reward_points', '50');
        Setting::set('referral_min_spend', '10000');

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->referrer = User::create([
            'name' => 'Referrer Pasien',
            'email' => 'referrer.sync@clinic.test',
            'phone' => '081200000001',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $bronze->id,
            'available_points' => 0,
            'lifetime_points' => 0,
            'must_change_password' => false,
            'password' => Hash::make('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Pasien Sync Uji',
            'email' => 'customer.sync@clinic.test',
            'phone' => '081200000002',
            'role' => 'customer',
            'status' => 'active',
            'referred_by_id' => $this->referrer->id,
            'referral_status' => 'pending',
            'membership_tier_id' => $bronze->id,
            'available_points' => 200,
            'lifetime_points' => 200,
            'must_change_password' => false,
            'password' => Hash::make('password'),
        ]);

        Category::create([
            'name' => 'Perawatan Umum',
            'slug' => 'perawatan-umum',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $this->treatment = Item::create([
            'name' => 'Hydra Glow Facial',
            'slug' => 'hydra-glow-facial',
            'type' => 'treatment',
            'normal_price' => 300000,
            'duration_minutes' => 60,
            'status' => 'active',
            'points_earned' => 30,
        ]);

        $this->product = Item::create([
            'name' => 'Soothing Gel 50ml',
            'slug' => 'soothing-gel-50ml',
            'type' => 'product',
            'normal_price' => 100000,
            'stock' => 5,
            'status' => 'active',
            'points_earned' => 10,
        ]);
    }

    public function test_unified_trx_code_generator_sequences_globally_across_bookings_and_orders(): void
    {
        $today = Carbon::now()->format('Ymd');

        $code1 = Booking::generateBookingCode();
        $this->assertSame("TRX-{$today}-0001", $code1);

        $apt = Booking::create([
            'booking_code' => $code1,
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '10:00',
            'status' => 'confirmed',
            'price' => 300000,
            'payment_status' => 'unpaid',
        ]);

        // Walk-in Order on same day must get next global sequence (-0002), not collide at -0001
        $walkInCode = Order::generateOrderCode();
        $this->assertSame("TRX-{$today}-0002", $walkInCode);

        // Booking-linked Order must reuse the booking code (-0001) on first invoice
        $linkedFirstCode = Order::generateOrderCode($apt);
        $this->assertSame($code1, $linkedFirstCode);

        $firstOrder = Order::create([
            'order_code' => $linkedFirstCode,
            'booking_id' => $apt->id,
            'user_id' => $this->customer->id,
            'customer_type' => 'member',
            'customer_name' => $this->customer->name,
            'source' => 'booking',
            'subtotal' => 300000,
            'total_amount' => 300000,
            'payment_status' => 'refunded',
            'payment_method' => 'Cash',
        ]);

        $this->assertTrue($firstOrder->isRefunded());
        $this->assertFalse($apt->hasActiveOrder());

        // Re-invoicing after refund must generate -2 suffix cleanly
        $linkedSecondCode = Order::generateOrderCode($apt);
        $this->assertSame("{$code1}-2", $linkedSecondCode);
    }

    public function test_pos_booking_checkout_syncs_referral_preloaded_points_items_and_clean_refund(): void
    {
        $bookingCode = TransactionCodeGenerator::generateNext();
        $booking = Booking::create([
            'booking_code' => $bookingCode,
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '11:00',
            'status' => 'confirmed',
            'gross_price' => 300000,
            'price' => 280000,
            'points_used' => 20,
            'point_discount_amount' => 20000,
            'payment_status' => 'unpaid',
        ]);

        // Preload POS page to verify points_used prefill renders cleanly
        $posPage = $this->actingAs($this->admin)->get(route('admin.pos', ['booking_id' => $booking->id]));
        $posPage->assertStatus(200);

        // Checkout via POS: add product upsell + line discount 10k + preloaded 20 points
        // Gross = 300k + 100k = 400k; lineDiscount = 10k -> 390k; pointDiscount = 20k -> Net = 370k -> +37 pts
        $resp = $this->actingAs($this->admin)->post(route('admin.pos.store'), [
            'customer_type' => 'member',
            'user_id' => $this->customer->id,
            'booking_id' => $booking->id,
            'source' => 'booking',
            'payment_method' => 'qris',
            'points_used' => 20,
            'items' => [
                ['item_id' => $this->treatment->id, 'quantity' => 1, 'discount_amount' => 10000],
                ['item_id' => $this->product->id, 'quantity' => 1, 'discount_amount' => 0],
            ],
        ]);

        $resp->assertRedirect();

        $order = Order::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame($bookingCode, $order->order_code);
        $this->assertSame(37, (int) $order->points_earned);
        $this->assertSame(20, (int) $order->points_used);
        $this->assertSame(4, (int) $this->product->fresh()->stock);

        // Sync check on Booking items & status
        $freshApt = $booking->fresh(['items']);
        $this->assertSame('completed', $freshApt->status);
        $this->assertSame(2, $freshApt->items->count());

        // Negative debit sign verified
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->customer->id,
            'type' => 'checkout_redemption',
            'direction' => 'debit',
            'amount' => -20,
            'reference_id' => $bookingCode,
        ]);

        // Referrer received referral bonus via POS booking completion!
        $this->assertSame(50, (int) $this->referrer->fresh()->available_points);
        $this->assertSame('completed', $this->customer->fresh()->referral_status);

        // Refund order must restore stock, restore 20 redeemed pts, AND reverse 37 earned pts
        app(OrderService::class)->refundOrder($order, 'Tes pembatalan kasir', $this->admin);

        $this->assertSame(5, (int) $this->product->fresh()->stock);
        $this->assertSame(200, (int) $this->customer->fresh()->available_points);
        $this->assertSame(200, (int) $this->customer->fresh()->lifetime_points);
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->customer->id,
            'type' => 'points_reversal',
            'direction' => 'debit',
            'amount' => -37,
        ]);
    }

    public function test_reopen_then_recomplete_works_without_idempotency_collision(): void
    {
        $bookingCode = TransactionCodeGenerator::generateNext();
        $booking = Booking::create([
            'booking_code' => $bookingCode,
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '13:00',
            'status' => 'confirmed',
            'gross_price' => 300000,
            'price' => 280000,
            'points_used' => 20,
            'point_discount_amount' => 20000,
            'point_rate_snapshot' => 1000,
            'payment_status' => 'unpaid',
        ]);

        // Cycle 1 Complete -> 200 - 20 + 28 = 208
        $this->actingAs($this->admin)->post(route('admin.bookings.complete', $booking->id));
        $this->assertSame(208, (int) $this->customer->fresh()->available_points);

        // Reopen -> back to 200, payment reset to unpaid, points_used reset to 0, price restored to gross 300k
        $this->actingAs($this->admin)->post(route('admin.bookings.reopen', $booking->id), [
            'reopen_reason' => 'Salah metode pembayaran pasien',
        ]);
        $freshApt = $booking->fresh();
        $this->assertSame('confirmed', $freshApt->status);
        $this->assertSame('unpaid', strtolower((string) $freshApt->getRawOriginal('payment_status')));
        $this->assertSame(0, (int) $freshApt->points_used);
        $this->assertEquals(300000.0, (float) $freshApt->price);
        $this->assertSame(200, (int) $this->customer->fresh()->available_points);

        // Cycle 2 Re-checkout via POS -> 300k -> +30 pts -> 230, Order gets -2 code
        $this->actingAs($this->admin)->post(route('admin.pos.store'), [
            'customer_type' => 'member',
            'user_id' => $this->customer->id,
            'booking_id' => $booking->id,
            'source' => 'booking',
            'payment_method' => 'cash',
            'points_used' => 0,
            'items' => [
                ['item_id' => $this->treatment->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $latestOrder = $booking->fresh('order')->order;
        $this->assertSame("{$bookingCode}-2", $latestOrder->order_code);
        $this->assertSame(230, (int) $this->customer->fresh()->available_points);
        $this->assertSame(2, Order::where('booking_id', $booking->id)->count());
    }

    public function test_manual_prepaid_booking_deducts_stock_once_and_awards_points_on_complete(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.bookings.store'), [
            'customer' => $this->customer->name,
            'phone' => $this->customer->phone,
            'treatments' => [$this->treatment->id => 1],
            'products' => [$this->product->id => 1],
            'date' => Carbon::today()->toDateString(),
            'time' => '14:00',
            'payment' => 'paid',
        ]);

        $response->assertRedirect(route('admin.bookings'));

        $apt = Booking::where('user_id', $this->customer->id)->latest('id')->firstOrFail();
        $this->assertSame('confirmed', $apt->status);
        $this->assertTrue($apt->isPaid());
        $this->assertTrue($apt->hasActiveOrder());
        $this->assertSame($apt->booking_code, $apt->order->order_code);
        $this->assertSame(4, (int) $this->product->fresh()->stock);
        $this->assertSame(200, (int) $this->customer->fresh()->available_points); // Not awarded before completion

        // Now complete booking -> points awarded once, stock NOT deducted twice!
        $this->actingAs($this->admin)->post(route('admin.bookings.complete', $apt->id));

        $this->assertSame(4, (int) $this->product->fresh()->stock);
        $this->assertSame(1, Order::where('booking_id', $apt->id)->count());
        // 300k + 100k = 400k -> +40 pts
        $this->assertSame(240, (int) $this->customer->fresh()->available_points);
        $this->assertSame(40, (int) $apt->order->fresh()->points_earned);
    }

    public function test_cancel_is_blocked_for_completed_booking_with_active_order(): void
    {
        $apt = Booking::create([
            'booking_code' => TransactionCodeGenerator::generateNext(),
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '15:00',
            'status' => 'confirmed',
            'price' => 300000,
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($this->admin)->post(route('admin.bookings.complete', $apt->id));

        $cancelResp = $this->actingAs($this->admin)->post(route('admin.bookings.cancel', $apt->id), [
            'cancellation_reason' => 'Coba batal paksa',
        ]);

        $cancelResp->assertSessionHas('error');
        $this->assertSame('completed', $apt->fresh()->status);
    }

    public function test_self_healing_receipt_uses_lowercase_paid_and_abs_debit_aggregation(): void
    {
        $apt = Booking::create([
            'booking_code' => TransactionCodeGenerator::generateNext(),
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '16:00',
            'status' => 'completed',
            'gross_price' => 300000,
            'price' => 300000,
            'payment_status' => 'paid',
            'payment_method' => 'Cash',
        ]);

        $pdfResp = $this->actingAs($this->admin)->get(route('admin.bookings.receipt.pdf', $apt->id));
        $pdfResp->assertStatus(200);

        $order = Order::where('booking_id', $apt->id)->firstOrFail();
        $this->assertSame('paid', $order->getRawOriginal('payment_status'));
        $this->assertSame($apt->booking_code, $order->order_code);

        // Insert mixed sign legacy debit (+30) and standard debit (-20)
        PointTransaction::create([
            'user_id' => $this->customer->id,
            'amount' => 30,
            'direction' => 'debit',
            'type' => 'checkout_redemption',
            'source' => 'Order',
            'description' => 'Legacy positive debit',
        ]);
        PointTransaction::create([
            'user_id' => $this->customer->id,
            'amount' => -20,
            'direction' => 'debit',
            'type' => 'checkout_redemption',
            'source' => 'Order',
            'description' => 'Standard negative debit',
        ]);

        $flow = app(AnalyticsService::class)->calculatePointsFlow(Carbon::today()->startOfDay(), Carbon::today()->endOfDay());
        $this->assertSame(50, $flow['redeemed']);

        $pageData = app(AdminPageData::class)->all();
        $this->assertSame(50, (int) $pageData['adminStats']->pointsRedeemedToday);
    }
}
