<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\MembershipTier;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TierRetentionSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private MembershipTier $bronzeTier;

    private MembershipTier $silverTier;

    private MembershipTier $goldTier;

    private Treatment $treatment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bronzeTier = MembershipTier::create([
            'name' => 'Bronze',
            'badge_color' => 'amber',
            'min_lifetime_points' => 0,
            'discount_percentage' => 0.00,
            'perks' => ['Gratis mendaftar'],
            'description' => 'Tier awal.',
        ]);

        $this->silverTier = MembershipTier::create([
            'name' => 'Silver',
            'badge_color' => 'slate',
            'min_lifetime_points' => 500,
            'discount_percentage' => 0.00,
            'perks' => ['Akses promo member Silver'],
            'description' => 'Tier menengah.',
        ]);

        $this->goldTier = MembershipTier::create([
            'name' => 'Gold',
            'badge_color' => 'yellow',
            'min_lifetime_points' => 1500,
            'discount_percentage' => 0.00,
            'perks' => ['Prioritas reservasi'],
            'description' => 'Tier utama.',
        ]);

        $this->owner = User::create([
            'name' => 'dr. Ummi Hani',
            'email' => 'owner@example.com',
            'phone' => '081200000001',
            'role' => 'owner',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $this->admin = User::create([
            'name' => 'Admin Klinik',
            'email' => 'admin@example.com',
            'phone' => '081200000002',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $category = Category::create([
            'name' => 'Facial Care',
            'type' => 'treatment',
            'slug' => 'facial-care',
            'is_active' => true,
        ]);

        $this->treatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Hydra Glow Facial',
            'slug' => 'hydra-glow-facial',
            'type' => 'treatment',
            'normal_price' => 500000,
            'duration_minutes' => 60,
            'points_earned' => 10,
            'status' => 'active',
        ]);
    }

    public function test_default_disabled_preserves_lifetime_tier_behavior(): void
    {
        $this->assertFalse(Setting::isTierRetentionEnabled());

        $customer = User::create([
            'name' => 'Pasien Lifetime',
            'email' => 'lifetime@example.com',
            'phone' => '081200000010',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->bronzeTier->id,
            'lifetime_points' => 600,
            'available_points' => 100,
            'password' => Hash::make('password'),
        ]);

        $upgraded = $customer->checkAndUpgradeTier();
        $this->assertNotNull($upgraded);
        $this->assertSame('Silver', $upgraded->name);

        $customer->refresh();
        $this->assertNull($customer->tier_period_started_at);
        $this->assertNull($customer->tier_expires_at);

        $result = app(LoyaltyPointService::class)->evaluateTierRetentions();
        $this->assertFalse($result['enabled']);
        $this->assertSame(0, $result['downgraded']);
    }

    public function test_owner_enabling_retention_initializes_grace_period_and_validates_spend_thresholds(): void
    {
        $silverMember = User::create([
            'name' => 'Siti Silver',
            'email' => 'silver@example.com',
            'phone' => '081200000011',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->silverTier->id,
            'lifetime_points' => 600,
            'available_points' => 120,
            'password' => Hash::make('password'),
        ]);

        // Validation rejects gold_min_spend < silver_min_spend
        $badResponse = $this->actingAs($this->owner)->postJson(route('admin.settings.loyalty.update'), [
            'welcome_bonus_enabled' => true,
            'welcome_bonus_points' => 50,
            'treatment_points_enabled' => true,
            'treatment_point_method' => 'net_spend',
            'treatment_spend_threshold' => 50000,
            'treatment_points_per_threshold' => 1,
            'referral_enabled' => true,
            'referral_reward_method' => 'fixed',
            'referral_fixed_points' => 10,
            'referral_min_spend' => 150000,
            'birthday_reward_enabled' => true,
            'birthday_reward_points' => 50,
            'birthday_requires_paid_treatment' => true,
            'min_silver_points' => 500,
            'min_gold_points' => 1500,
            'tier_multiplier_bronze' => 1.0,
            'tier_multiplier_silver' => 2.5,
            'tier_multiplier_gold' => 3.5,
            'tier_retention_enabled' => true,
            'tier_retention_months' => 12,
            'tier_retention_silver_min_spend' => 6000000,
            'tier_retention_gold_min_spend' => 4000000,
            'tier_retention_downgrade_mode' => 'soft',
            'tier_retention_reminder_days' => 30,
            'points_expiry_months' => 6,
            'point_redemption_enabled' => true,
            'point_exchange_rate' => 1000,
            'point_min_redeem' => 1,
            'point_max_discount_percent' => 100,
        ]);
        $badResponse->assertStatus(422)->assertJsonValidationErrors(['tier_retention_gold_min_spend']);

        // Valid save enables retention and initializes full grace period for existing Silver/Gold members
        $okResponse = $this->actingAs($this->owner)->postJson(route('admin.settings.loyalty.update'), [
            'welcome_bonus_enabled' => true,
            'welcome_bonus_points' => 50,
            'treatment_points_enabled' => true,
            'treatment_point_method' => 'net_spend',
            'treatment_spend_threshold' => 50000,
            'treatment_points_per_threshold' => 1,
            'referral_enabled' => true,
            'referral_reward_method' => 'fixed',
            'referral_fixed_points' => 10,
            'referral_min_spend' => 150000,
            'birthday_reward_enabled' => true,
            'birthday_reward_points' => 50,
            'birthday_requires_paid_treatment' => true,
            'min_silver_points' => 500,
            'min_gold_points' => 1500,
            'tier_multiplier_bronze' => 1.0,
            'tier_multiplier_silver' => 2.5,
            'tier_multiplier_gold' => 3.5,
            'tier_retention_enabled' => true,
            'tier_retention_months' => 12,
            'tier_retention_silver_min_spend' => 5000000,
            'tier_retention_gold_min_spend' => 10000000,
            'tier_retention_downgrade_mode' => 'soft',
            'tier_retention_reminder_days' => 30,
            'points_expiry_months' => 6,
            'point_redemption_enabled' => true,
            'point_exchange_rate' => 1000,
            'point_min_redeem' => 1,
            'point_max_discount_percent' => 100,
        ]);
        $okResponse->assertOk()->assertJson(['success' => true]);

        $silverMember->refresh();
        $this->assertTrue(Setting::isTierRetentionEnabled());
        $this->assertNotNull($silverMember->tier_period_started_at);
        $this->assertNotNull($silverMember->tier_expires_at);
        $this->assertSame(12, (int) round($silverMember->tier_period_started_at->diffInMonths($silverMember->tier_expires_at)));
    }

    public function test_upgrade_sets_period_and_calculate_spend_avoids_double_counting(): void
    {
        Setting::set('tier_retention_enabled', '1', 'loyalty');
        Setting::set('tier_retention_months', '12', 'loyalty');

        $customer = User::create([
            'name' => 'Rina Upgrade',
            'email' => 'rina@example.com',
            'phone' => '081200000012',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->bronzeTier->id,
            'lifetime_points' => 550,
            'available_points' => 50,
            'password' => Hash::make('password'),
        ]);

        $customer->checkAndUpgradeTier();
        $customer->refresh();
        $this->assertSame($this->silverTier->id, $customer->membership_tier_id);
        $this->assertNotNull($customer->tier_period_started_at);
        $this->assertNotNull($customer->tier_expires_at);

        $paidBookingWithOrder = Booking::create([
            'booking_code' => 'TRX-20261125-0001',
            'user_id' => $customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'completed',
            'price' => 2000000,
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        // Linked paid POS Order should be counted ONCE via orders (not double-counted with booking)
        Order::create([
            'order_code' => 'ORD-20261125-0001',
            'booking_id' => $paidBookingWithOrder->id,
            'user_id' => $customer->id,
            'customer_type' => 'member',
            'customer_name' => $customer->name,
            'source' => 'booking',
            'subtotal' => 2000000,
            'total_amount' => 2000000,
            'payment_status' => 'paid',
            'payment_method' => 'QRIS',
            'paid_at' => now(),
            'cashier_id' => $this->owner->id,
        ]);

        // Standalone paid booking without paid order IS counted
        Booking::create([
            'booking_code' => 'TRX-20261125-0002',
            'user_id' => $customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '11:00',
            'status' => 'completed',
            'price' => 1500000,
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        // Refunded order must NOT count
        Order::create([
            'order_code' => 'ORD-20261125-0002',
            'user_id' => $customer->id,
            'customer_type' => 'member',
            'customer_name' => $customer->name,
            'source' => 'walk_in',
            'subtotal' => 3000000,
            'total_amount' => 3000000,
            'payment_status' => 'refunded',
            'payment_method' => 'Cash',
            'paid_at' => now(),
            'cashier_id' => $this->owner->id,
        ]);

        $spend = app(LoyaltyPointService::class)->calculateTierPeriodSpend($customer);
        $this->assertEquals(3500000.0, $spend);
    }

    public function test_evaluate_tier_retentions_renews_qualified_and_downgrades_unqualified_preserving_points(): void
    {
        Setting::set('tier_retention_enabled', '1', 'loyalty');
        Setting::set('tier_retention_months', '12', 'loyalty');
        Setting::set('tier_retention_silver_min_spend', '5000000', 'loyalty');
        Setting::set('tier_retention_gold_min_spend', '10000000', 'loyalty');
        Setting::set('tier_retention_downgrade_mode', 'soft', 'loyalty');

        $periodStart = Carbon::now()->subMonths(12)->subDay();
        $expiredAt = Carbon::now()->subHour();

        // 1. Qualified Gold -> should renew for +12 months
        $qualifiedGold = User::create([
            'name' => 'Gita Qualified Gold',
            'email' => 'qgold@example.com',
            'phone' => '081200000020',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->goldTier->id,
            'tier_period_started_at' => $periodStart,
            'tier_expires_at' => $expiredAt,
            'lifetime_points' => 2000,
            'available_points' => 450,
            'password' => Hash::make('password'),
        ]);
        Order::create([
            'order_code' => 'ORD-20261125-1001',
            'user_id' => $qualifiedGold->id,
            'customer_type' => 'member',
            'customer_name' => $qualifiedGold->name,
            'source' => 'walk_in',
            'subtotal' => 11000000,
            'total_amount' => 11000000,
            'payment_status' => 'paid',
            'payment_method' => 'Transfer',
            'paid_at' => $periodStart->copy()->addMonths(3),
            'cashier_id' => $this->owner->id,
        ]);

        // 2. Unqualified Gold (soft mode -> Silver, points preserved!)
        $unqualifiedGold = User::create([
            'name' => 'Dina Unqualified Gold',
            'email' => 'ugold@example.com',
            'phone' => '081200000021',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->goldTier->id,
            'tier_period_started_at' => $periodStart,
            'tier_expires_at' => $expiredAt,
            'lifetime_points' => 1800,
            'available_points' => 300,
            'password' => Hash::make('password'),
        ]);

        // 3. Unqualified Silver -> Bronze, points preserved
        $unqualifiedSilver = User::create([
            'name' => 'Sari Unqualified Silver',
            'email' => 'usilver@example.com',
            'phone' => '081200000022',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->silverTier->id,
            'tier_period_started_at' => $periodStart,
            'tier_expires_at' => $expiredAt,
            'lifetime_points' => 700,
            'available_points' => 150,
            'password' => Hash::make('password'),
        ]);

        $exitCode = Artisan::call('clinic:evaluate-tier-retention');
        $this->assertSame(0, $exitCode);

        $qualifiedGold->refresh();
        $unqualifiedGold->refresh();
        $unqualifiedSilver->refresh();

        $this->assertSame($this->goldTier->id, $qualifiedGold->membership_tier_id);
        $this->assertTrue($qualifiedGold->tier_expires_at->isFuture());
        $this->assertSame(450, $qualifiedGold->available_points);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $qualifiedGold->id,
            'type' => 'tier_retained',
        ]);

        $this->assertSame($this->silverTier->id, $unqualifiedGold->membership_tier_id);
        $this->assertSame(300, $unqualifiedGold->available_points); // Points untouched
        $this->assertTrue($unqualifiedGold->tier_expires_at->isFuture());
        $this->assertDatabaseHas('notifications', [
            'user_id' => $unqualifiedGold->id,
            'type' => 'tier_downgraded',
        ]);

        $this->assertSame($this->bronzeTier->id, $unqualifiedSilver->membership_tier_id);
        $this->assertSame(150, $unqualifiedSilver->available_points);
        $this->assertNull($unqualifiedSilver->tier_expires_at);

        // Now test strict mode: Gold with < Silver threshold drops directly to Bronze
        Setting::set('tier_retention_downgrade_mode', 'strict', 'loyalty');
        $strictGold = User::create([
            'name' => 'Vera Strict Gold',
            'email' => 'strictgold@example.com',
            'phone' => '081200000023',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->goldTier->id,
            'tier_period_started_at' => $periodStart,
            'tier_expires_at' => $expiredAt,
            'lifetime_points' => 2500,
            'available_points' => 200,
            'password' => Hash::make('password'),
        ]);

        Artisan::call('clinic:evaluate-tier-retention');
        $strictGold->refresh();
        $this->assertSame($this->bronzeTier->id, $strictGold->membership_tier_id);
        $this->assertSame(200, $strictGold->available_points);
    }

    public function test_notify_tier_retention_sends_idempotent_reminders_only_to_unqualified_expiring_members(): void
    {
        Setting::set('tier_retention_enabled', '1', 'loyalty');
        Setting::set('tier_retention_months', '12', 'loyalty');
        Setting::set('tier_retention_silver_min_spend', '5000000', 'loyalty');
        Setting::set('tier_retention_reminder_days', '30', 'loyalty');

        $expiringUnqualified = User::create([
            'name' => 'Maya Expiring',
            'email' => 'maya@example.com',
            'phone' => '081200000030',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->silverTier->id,
            'tier_period_started_at' => Carbon::now()->subMonths(11)->subDays(10),
            'tier_expires_at' => Carbon::now()->addDays(20),
            'lifetime_points' => 600,
            'password' => Hash::make('password'),
        ]);

        $expiringQualified = User::create([
            'name' => 'Laras Qualified',
            'email' => 'laras@example.com',
            'phone' => '081200000031',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->silverTier->id,
            'tier_period_started_at' => Carbon::now()->subMonths(11)->subDays(10),
            'tier_expires_at' => Carbon::now()->addDays(20),
            'lifetime_points' => 600,
            'password' => Hash::make('password'),
        ]);
        Order::create([
            'order_code' => 'ORD-20261125-2001',
            'user_id' => $expiringQualified->id,
            'customer_type' => 'member',
            'customer_name' => $expiringQualified->name,
            'source' => 'walk_in',
            'subtotal' => 5500000,
            'total_amount' => 5500000,
            'payment_status' => 'paid',
            'payment_method' => 'Cash',
            'paid_at' => Carbon::now()->subDays(5),
            'cashier_id' => $this->owner->id,
        ]);

        Artisan::call('clinic:notify-tier-retention');
        Artisan::call('clinic:notify-tier-retention'); // Idempotent second call

        $this->assertSame(1, Notification::where('user_id', $expiringUnqualified->id)->where('type', 'tier_retention_reminder')->count());
        $this->assertSame(0, Notification::where('user_id', $expiringQualified->id)->where('type', 'tier_retention_reminder')->count());
    }

    public function test_owner_can_manually_extend_tier_and_pages_render_progress_bars(): void
    {
        Setting::set('tier_retention_enabled', '1', 'loyalty');
        Setting::set('tier_retention_months', '12', 'loyalty');
        Setting::set('tier_retention_silver_min_spend', '5000000', 'loyalty');
        Setting::set('tier_retention_gold_min_spend', '10000000', 'loyalty');

        $initialExpiry = Carbon::now()->addDays(15)->startOfDay();
        $silverCustomer = User::create([
            'name' => 'Ayu Member',
            'email' => 'ayu@example.com',
            'phone' => '081200000040',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->silverTier->id,
            'tier_period_started_at' => Carbon::now()->subMonths(11),
            'tier_expires_at' => $initialExpiry,
            'lifetime_points' => 700,
            'available_points' => 100,
            'must_change_password' => false,
            'password' => Hash::make('password'),
        ]);

        // Non-owner admin cannot extend tier manually
        $this->actingAs($this->admin)
            ->post(route('admin.customers.extend-tier', $silverCustomer->id), [
                'months' => 6,
                'reason' => 'Test privilege',
            ])
            ->assertForbidden();

        // Owner can extend tier manually
        $this->actingAs($this->owner)
            ->post(route('admin.customers.extend-tier', $silverCustomer->id), [
                'months' => 6,
                'reason' => 'Pasien sedang cuti melahirkan',
            ])
            ->assertRedirect();

        $silverCustomer->refresh();
        $expectedExpiry = $initialExpiry->copy()->addMonthsNoOverflow(6);
        $this->assertTrue($silverCustomer->tier_expires_at->isSameDay($expectedExpiry));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'EXTEND_MEMBER_TIER',
            'record_id' => (string) $silverCustomer->id,
        ]);

        // Verify live views return HTTP 200 with retention progress UI
        $this->actingAs($silverCustomer)->get(route('customer.home'))
            ->assertOk()
            ->assertSee('Progres Tier Silver')
            ->assertSee('Pertahankan Silver');

        $this->actingAs($silverCustomer)->get(route('customer.membership'))
            ->assertOk()
            ->assertSee('Pertahankan Silver (12 Bulan)');

        $this->get(route('membership.index'))
            ->assertOk()
            ->assertSee('Evaluasi Tier Tiap 12 Bulan');

        $this->actingAs($this->owner)->get(route('admin.customers.show', $silverCustomer->id))
            ->assertOk()
            ->assertSee('Retensi & Masa Berlaku Tier Silver')
            ->assertSee('Perpanjang Tier Manual');

        $this->actingAs($this->owner)->get(route('admin.settings.loyalty'))
            ->assertOk()
            ->assertSee('Kebijakan Pertahankan Tier (Evaluasi Tahunan)');
    }
}
