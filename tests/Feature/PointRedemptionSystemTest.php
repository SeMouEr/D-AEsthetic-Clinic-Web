<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\MembershipTier;
use App\Models\PointTransaction;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PointRedemptionSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Treatment $treatment;

    protected function setUp(): void
    {
        parent::setUp();

        MembershipTier::create(['name' => 'Bronze', 'min_points' => 0, 'discount_percentage' => 0]);
        $silver = MembershipTier::create(['name' => 'Silver', 'min_points' => 1000, 'discount_percentage' => 5]);
        MembershipTier::create(['name' => 'Gold', 'min_points' => 3000, 'discount_percentage' => 10]);

        $this->admin = User::factory()->create([
            'role' => 'owner',
            'name' => 'Owner Klinik',
            'email' => 'owner@daesthetic.com',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Siti Member',
            'email' => 'siti@example.com',
            'phone' => '081234567890',
            'available_points' => 200,
            'lifetime_points' => 1200,
            'membership_tier_id' => $silver->id,
        ]);

        $this->treatment = Treatment::create([
            'name' => 'Laser Brightening Pro',
            'slug' => 'laser-brightening-pro',
            'description' => 'Perawatan mencerahkan kulit dengan teknologi laser.',
            'normal_price' => 500000,
            'duration_minutes' => 60,
            'points_earned' => 50,
            'status' => 'active',
        ]);

        Setting::set('point_redemption_enabled', '1');
        Setting::set('point_exchange_rate', '1000');
        Setting::set('point_min_redeem', '10');
        Setting::set('point_max_discount_percent', '50');
    }

    public function test_admin_can_update_point_exchange_settings(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.settings.loyalty.update'), [
            'welcome_bonus_enabled' => '1',
            'welcome_bonus_points' => 10,
            'treatment_points_enabled' => '1',
            'treatment_point_method' => 'treatment_fixed',
            'referral_enabled' => '1',
            'referral_reward_method' => 'fixed',
            'referral_fixed_points' => 200,
            'referral_min_spend' => 100000,
            'referral_referee_enabled' => '1',
            'referral_referee_points' => 50,
            'referral_referee_timing' => 'registration',
            'referral_reward_frequency' => 'once',
            'birthday_reward_enabled' => '1',
            'birthday_reward_points' => 100,
            'birthday_requires_paid_treatment' => '1',
            'min_silver_points' => 1000,
            'min_gold_points' => 3000,
            'points_expiry_months' => 6,
            'point_redemption_enabled' => '1',
            'point_exchange_rate' => 1500,
            'point_min_redeem' => 20,
            'point_max_discount_percent' => 70,
        ]);

        $response->assertRedirect();
        $this->assertTrue(Setting::isPointRedemptionEnabled());
        $this->assertEquals(1500, Setting::getPointExchangeRate());
        $this->assertEquals(20, Setting::getPointMinRedeem());
        $this->assertEquals(70, Setting::getPointMaxDiscountPercent());
    }

    public function test_point_discount_calculation_obeys_rules(): void
    {
        // 50 points * 1000 = Rp 50.000 discount on Rp 500.000 (10%, within 50% max)
        $calc = Setting::calculatePointDiscount(50, 500000, $this->customer->available_points);

        $this->assertEquals(50, $calc['points_used']);
        $this->assertEquals(50000, $calc['discount_amount']);
        $this->assertEquals(450000, $calc['net_price']);
        $this->assertEquals(1000, $calc['rate']);

        // Requesting more than customer has (customer has 200, requested 300)
        $calcCapped = Setting::calculatePointDiscount(300, 500000, $this->customer->available_points);
        $this->assertEquals(200, $calcCapped['points_used']);
        $this->assertEquals(200000, $calcCapped['discount_amount']);
        $this->assertEquals(300000, $calcCapped['net_price']);
    }

    public function test_customer_can_submit_booking_with_points_discount(): void
    {
        $this->actingAs($this->customer);

        $response = $this->post('/booking', [
            'treatment_slug' => $this->treatment->slug,
            'date' => now()->addDays(2)->toDateString(),
            'time' => '14:00',
            'name' => 'Siti Member',
            'whatsapp' => '081234567890',
            'email' => 'siti@example.com',
            'notes' => 'Tolong dokter yang teliti ya.',
            'points_used' => 50,
        ], ['Accept' => 'application/json']);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $booking = Booking::where('user_id', $this->customer->id)->latest('id')->first();
        $this->assertNotNull($booking);
        $this->assertEquals(500000, $booking->gross_price);
        $this->assertEquals(50, $booking->points_used);
        $this->assertEquals(50000, $booking->point_discount_amount);
        $this->assertEquals(450000, $booking->price);
        $this->assertEquals('pending', $booking->status);

        // Crucial: Points must NOT be deducted yet on pending booking creation!
        $this->assertEquals(200, $this->customer->fresh()->available_points);
    }

    public function test_cashier_order_completion_atomically_deducts_points_and_creates_ledger(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-TEST-DEDUCT-01',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '11:00',
            'gross_price' => 500000,
            'points_used' => 80,
            'point_discount_amount' => 80000,
            'point_rate_snapshot' => 1000,
            'price' => 420000,
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'points_earned' => 50,
        ]);

        $this->actingAs($this->admin);

        $response = $this->post(route('admin.bookings.complete', $booking->id), [
            'payment_method' => 'qris',
        ]);

        $response->assertRedirect();

        // 1. Available points must be deducted by points_used (200 - 80 = 120, plus awarded points from completed treatment with Silver multiplier: 50 * 1.5 = 75)
        $freshCustomer = $this->customer->fresh();
        $expectedAwarded = (int) round(50 * Setting::getTierMultiplier('Silver'));
        $this->assertEquals(200 - 80 + $expectedAwarded, $freshCustomer->available_points);

        // 2. Lifetime points must NEVER be deducted for discounts (1200 + 75 = 1275)
        $this->assertEquals(1200 + $expectedAwarded, $freshCustomer->lifetime_points);

        // 3. Point ledger debit entry exists
        $debitLedger = PointTransaction::where('user_id', $this->customer->id)
            ->where('reference_id', $booking->booking_code)
            ->where('direction', 'debit')
            ->where('type', 'checkout_redemption')
            ->first();

        $this->assertNotNull($debitLedger);
        $this->assertEquals(-80, $debitLedger->amount);

        // 4. Booking status updated
        $freshApt = $booking->fresh();
        $this->assertEquals('completed', strtolower($freshApt->status));
        $this->assertEquals('paid', strtolower($freshApt->payment_status));
        $this->assertEquals('qris', $freshApt->payment_method);
    }

    public function test_cancelled_booking_refunds_redeemed_points_to_member(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-TEST-REFUND-01',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '15:00',
            'gross_price' => 500000,
            'points_used' => 60,
            'point_discount_amount' => 60000,
            'point_rate_snapshot' => 1000,
            'price' => 440000,
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ]);

        // Deduct points first
        app(LoyaltyPointService::class)->redeemPointsForBooking($booking, 60, $this->admin);
        $this->assertEquals(140, $this->customer->fresh()->available_points);

        // Now cancel booking
        $this->actingAs($this->admin);
        $response = $this->post(route('admin.bookings.cancel', $booking->id), [
            'cancellation_reason' => 'Pasien berhalangan hadir mendadak',
        ]);

        $response->assertRedirect();

        // Points must be refunded back to member: 140 + 60 = 200
        $this->assertEquals(200, $this->customer->fresh()->available_points);

        // Refund ledger entry exists
        $refundLedger = PointTransaction::where('user_id', $this->customer->id)
            ->where('reference_id', $booking->booking_code)
            ->where('direction', 'credit')
            ->where('type', 'checkout_refund')
            ->first();

        $this->assertNotNull($refundLedger);
        $this->assertEquals(60, $refundLedger->amount);
    }
}
