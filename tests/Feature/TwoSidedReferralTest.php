<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\MembershipTier;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TwoSidedReferralTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $referrer;

    private MembershipTier $bronzeTier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bronzeTier = MembershipTier::firstOrCreate(
            ['name' => 'Bronze'],
            [
                'min_lifetime_points' => 0,
                'discount_percentage' => 0.00,
                'perks' => ['Welcome bonus 10 poin'],
                'description' => 'Tier Bronze',
            ]
        );

        $this->owner = User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
        ]);

        $this->referrer = User::create([
            'name' => 'Budi Pengajak',
            'email' => 'budi.referrer@example.com',
            'phone' => '081211112222',
            'role' => 'customer',
            'status' => 'active',
            'referral_code' => 'DAE-BUDI01',
            'membership_tier_id' => $this->bronzeTier->id,
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_owner_can_configure_referee_referral_reward_settings(): void
    {
        $response = $this->actingAs($this->owner)->post(route('admin.settings.loyalty.update'), [
            'welcome_bonus_enabled' => 1,
            'welcome_bonus_points' => 10,
            'treatment_points_enabled' => 1,
            'treatment_point_method' => 'treatment_fixed',
            'referral_enabled' => 1,
            'referral_reward_method' => 'fixed',
            'referral_fixed_points' => 200,
            'referral_min_spend' => 100000,
            'referral_referee_enabled' => 1,
            'referral_referee_points' => 75,
            'referral_referee_timing' => 'registration',
            'birthday_reward_enabled' => 1,
            'birthday_reward_points' => 100,
            'birthday_requires_paid_treatment' => 1,
            'min_silver_points' => 1000,
            'min_gold_points' => 3000,
            'points_expiry_months' => 6,
        ]);

        $response->assertRedirect(route('admin.settings.loyalty'));

        $this->assertDatabaseHas('settings', ['key' => 'referral_referee_enabled', 'value' => '1']);
        $this->assertDatabaseHas('settings', ['key' => 'referral_referee_points', 'value' => '75']);
        $this->assertDatabaseHas('settings', ['key' => 'referral_referee_timing', 'value' => 'registration']);

        $this->assertTrue(Setting::isReferralRefereeEnabled());
        $this->assertEquals(75, Setting::getReferralRefereePoints());
        $this->assertEquals('registration', Setting::getReferralRefereeTiming());
    }

    public function test_referee_receives_bonus_points_upon_registration_when_timing_is_registration(): void
    {
        Setting::updateOrCreate(['key' => 'welcome_bonus_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'welcome_bonus_points'], ['value' => '10', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_referee_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_referee_points'], ['value' => '50', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_referee_timing'], ['value' => 'registration', 'group' => 'loyalty']);

        $response = $this->post('/register', [
            'name' => 'Citra Teman Baru',
            'phone' => '081299990001',
            'email' => 'citra.referee@example.com',
            'birthdate' => '2000-01-01',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'referral_code' => 'DAE-BUDI01',
        ]);

        $response->assertRedirect(route('customer.home', [], false));

        $newCustomer = User::where('email', 'citra.referee@example.com')->firstOrFail();
        $this->assertEquals($this->referrer->id, $newCustomer->referred_by_id);

        // Available points should be 10 (welcome) + 50 (referral bonus) = 60
        $this->assertEquals(60, $newCustomer->available_points);
        // Lifetime tier points must remain 0
        $this->assertEquals(0, $newCustomer->lifetime_points);

        // Verify transaction entry for referee bonus
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $newCustomer->id,
            'amount' => 50,
            'type' => 'referral',
            'idempotency_key' => "referral_referee_bonus_{$newCustomer->id}",
        ]);
    }

    public function test_referee_receives_bonus_points_upon_first_treatment_when_timing_is_first_treatment(): void
    {
        Setting::updateOrCreate(['key' => 'welcome_bonus_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'welcome_bonus_points'], ['value' => '10', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_reward_method'], ['value' => 'fixed', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_fixed_points'], ['value' => '200', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_min_spend'], ['value' => '100000', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_referee_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_referee_points'], ['value' => '60', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_referee_timing'], ['value' => 'first_treatment', 'group' => 'loyalty']);

        // Register referee
        $this->post('/register', [
            'name' => 'Doni Sahabat',
            'phone' => '081299990002',
            'email' => 'doni.referee@example.com',
            'birthdate' => '2000-02-02',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'referral_code' => 'DAE-BUDI01',
        ]);

        $doni = User::where('email', 'doni.referee@example.com')->firstOrFail();
        // Since timing is first_treatment, only welcome bonus (10) is given at registration
        $this->assertEquals(10, $doni->available_points);

        $category = Category::firstOrCreate(
            ['slug' => 'facial-care'],
            ['name' => 'Facial Care', 'type' => 'treatment', 'is_active' => true]
        );

        $treatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Hydra Facial Glow',
            'slug' => 'hydra-facial-glow-ref',
            'type' => 'treatment',
            'status' => 'active',
            'normal_price' => 350000,
            'duration_minutes' => 60,
            'points_earned' => 200,
            'description' => 'Treatment facial glow',
        ]);

        $booking = Booking::create([
            'booking_code' => 'APT-TST-001',
            'user_id' => $doni->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '14:00',
            'price' => 350000,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        app(LoyaltyPointService::class)->processReferralReward($doni, $booking);

        // Check referrer received 200 points
        $this->assertEquals(200, $this->referrer->fresh()->available_points);

        // Check referee received additional 60 points
        $this->assertEquals(10 + 60, $doni->fresh()->available_points);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $doni->id,
            'amount' => 60,
            'type' => 'referral',
            'idempotency_key' => "referral_referee_bonus_{$doni->id}",
        ]);
    }

    public function test_owner_can_configure_recurring_referral_reward_settings(): void
    {
        $response = $this->actingAs($this->owner)->post(route('admin.settings.loyalty.update'), [
            'welcome_bonus_enabled' => 1,
            'welcome_bonus_points' => 10,
            'treatment_points_enabled' => 1,
            'treatment_point_method' => 'treatment_fixed',
            'referral_enabled' => 1,
            'referral_reward_method' => 'fixed',
            'referral_fixed_points' => 150,
            'referral_min_spend' => 100000,
            'referral_reward_frequency' => 'recurring',
            'referral_recurring_reward_method' => 'spend',
            'referral_recurring_spend_threshold' => 50000,
            'referral_recurring_points_per_threshold' => 2,
            'referral_recurring_max_points' => 100,
            'referral_recurring_limit_count' => 5,
            'birthday_reward_enabled' => 1,
            'birthday_reward_points' => 100,
            'birthday_requires_paid_treatment' => 1,
            'min_silver_points' => 1000,
            'min_gold_points' => 3000,
            'points_expiry_months' => 6,
        ]);

        $response->assertRedirect(route('admin.settings.loyalty'));

        $this->assertDatabaseHas('settings', ['key' => 'referral_reward_frequency', 'value' => 'recurring']);
        $this->assertDatabaseHas('settings', ['key' => 'referral_recurring_reward_method', 'value' => 'spend']);
        $this->assertDatabaseHas('settings', ['key' => 'referral_recurring_spend_threshold', 'value' => '50000']);
        $this->assertDatabaseHas('settings', ['key' => 'referral_recurring_points_per_threshold', 'value' => '2']);
        $this->assertDatabaseHas('settings', ['key' => 'referral_recurring_max_points', 'value' => '100']);
        $this->assertDatabaseHas('settings', ['key' => 'referral_recurring_limit_count', 'value' => '5']);

        $this->assertTrue(Setting::isReferralRecurring());
        $this->assertEquals('recurring', Setting::getReferralRewardFrequency());
        $this->assertEquals('spend', Setting::getReferralRecurringRewardMethod());
    }

    public function test_referrer_receives_recurring_points_on_subsequent_bookings(): void
    {
        Setting::updateOrCreate(['key' => 'referral_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_reward_frequency'], ['value' => 'recurring', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_reward_method'], ['value' => 'fixed', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_fixed_points'], ['value' => '100', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_min_spend'], ['value' => '50000', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_recurring_reward_method'], ['value' => 'fixed', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_recurring_fixed_points'], ['value' => '30', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_recurring_limit_count'], ['value' => '0', 'group' => 'loyalty']);

        $referee = User::create([
            'name' => 'Eka Pelanggan Setia',
            'email' => 'eka.referee@example.com',
            'phone' => '081299990003',
            'role' => 'customer',
            'status' => 'active',
            'referred_by_id' => $this->referrer->id,
            'membership_tier_id' => $this->bronzeTier->id,
            'password' => Hash::make('password123'),
        ]);

        $category = Category::firstOrCreate(
            ['slug' => 'facial-care'],
            ['name' => 'Facial Care', 'type' => 'treatment', 'is_active' => true]
        );

        $treatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Acne Care Light',
            'slug' => 'acne-care-light',
            'type' => 'treatment',
            'status' => 'active',
            'normal_price' => 150000,
            'duration_minutes' => 45,
            'points_earned' => 50,
            'description' => 'Acne care light treatment',
        ]);

        // Booking 1: First Visit
        $apt1 = Booking::create([
            'booking_code' => 'APT-REC-001',
            'user_id' => $referee->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'price' => 150000,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        $service = app(LoyaltyPointService::class);
        $service->processReferralReward($referee, $apt1);

        // Referrer should get 100 points for first visit
        $this->assertEquals(100, $this->referrer->fresh()->available_points);
        $this->assertEquals(0, $this->referrer->fresh()->lifetime_points); // Safe tier policy
        $this->assertEquals('completed', $referee->fresh()->referral_status);

        // Booking 2: Subsequent Visit
        $apt2 = Booking::create([
            'booking_code' => 'APT-REC-002',
            'user_id' => $referee->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->addDays(7)->toDateString(),
            'booking_time' => '11:00',
            'price' => 200000,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        $service->processReferralReward($referee, $apt2);

        // Referrer should get additional 30 points (100 + 30 = 130)
        $this->assertEquals(130, $this->referrer->fresh()->available_points);
        $this->assertEquals(0, $this->referrer->fresh()->lifetime_points);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->referrer->id,
            'amount' => 30,
            'type' => 'referral',
            'idempotency_key' => "referral_recurring_{$referee->id}_booking_{$apt2->id}",
        ]);

        // Booking 3: Subsequent Visit
        $apt3 = Booking::create([
            'booking_code' => 'APT-REC-003',
            'user_id' => $referee->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->addDays(14)->toDateString(),
            'booking_time' => '11:00',
            'price' => 150000,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        $service->processReferralReward($referee, $apt3);

        // Referrer should get another 30 points (130 + 30 = 160)
        $this->assertEquals(160, $this->referrer->fresh()->available_points);
    }

    public function test_recurring_referral_respects_limit_count(): void
    {
        Setting::updateOrCreate(['key' => 'referral_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_reward_frequency'], ['value' => 'recurring', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_reward_method'], ['value' => 'fixed', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_fixed_points'], ['value' => '100', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_min_spend'], ['value' => '50000', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_recurring_reward_method'], ['value' => 'fixed', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_recurring_fixed_points'], ['value' => '25', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_recurring_limit_count'], ['value' => '1', 'group' => 'loyalty']); // Limit to 1 recurring award

        $referee = User::create([
            'name' => 'Fani Pelanggan',
            'email' => 'fani.referee@example.com',
            'phone' => '081299990004',
            'role' => 'customer',
            'status' => 'active',
            'referred_by_id' => $this->referrer->id,
            'membership_tier_id' => $this->bronzeTier->id,
            'password' => Hash::make('password123'),
        ]);

        $category = Category::firstOrCreate(
            ['slug' => 'facial-care'],
            ['name' => 'Facial Care', 'type' => 'treatment', 'is_active' => true]
        );

        $treatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Skin Glow Basic',
            'slug' => 'skin-glow-basic',
            'type' => 'treatment',
            'status' => 'active',
            'normal_price' => 100000,
            'duration_minutes' => 30,
            'points_earned' => 20,
            'description' => 'Skin glow basic',
        ]);

        $service = app(LoyaltyPointService::class);

        // Visit 1: First visit reward (100 pts)
        $apt1 = Booking::create([
            'booking_code' => 'APT-LIM-001',
            'user_id' => $referee->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'price' => 100000,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);
        $service->processReferralReward($referee, $apt1);
        $this->assertEquals(100, $this->referrer->fresh()->available_points);

        // Visit 2: Recurring reward #1 (25 pts -> 125 pts)
        $apt2 = Booking::create([
            'booking_code' => 'APT-LIM-002',
            'user_id' => $referee->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->addDays(5)->toDateString(),
            'booking_time' => '10:00',
            'price' => 100000,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);
        $service->processReferralReward($referee, $apt2);
        $this->assertEquals(125, $this->referrer->fresh()->available_points);

        // Visit 3: Recurring reward #2 (should be SKIPPED because limit count is 1)
        $apt3 = Booking::create([
            'booking_code' => 'APT-LIM-003',
            'user_id' => $referee->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->addDays(10)->toDateString(),
            'booking_time' => '10:00',
            'price' => 100000,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);
        $service->processReferralReward($referee, $apt3);
        $this->assertEquals(125, $this->referrer->fresh()->available_points);
    }

    public function test_one_time_mode_does_not_award_points_on_subsequent_bookings(): void
    {
        Setting::updateOrCreate(['key' => 'referral_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_reward_frequency'], ['value' => 'once', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_reward_method'], ['value' => 'fixed', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_fixed_points'], ['value' => '80', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_min_spend'], ['value' => '50000', 'group' => 'loyalty']);

        $referee = User::create([
            'name' => 'Gina Teman Sekali',
            'email' => 'gina.referee@example.com',
            'phone' => '081299990005',
            'role' => 'customer',
            'status' => 'active',
            'referred_by_id' => $this->referrer->id,
            'membership_tier_id' => $this->bronzeTier->id,
            'password' => Hash::make('password123'),
        ]);

        $category = Category::firstOrCreate(
            ['slug' => 'facial-care'],
            ['name' => 'Facial Care', 'type' => 'treatment', 'is_active' => true]
        );

        $treatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Skin Glow Quick',
            'slug' => 'skin-glow-quick',
            'type' => 'treatment',
            'status' => 'active',
            'normal_price' => 100000,
            'duration_minutes' => 30,
            'points_earned' => 20,
            'description' => 'Skin glow quick',
        ]);

        $service = app(LoyaltyPointService::class);

        // Visit 1: First visit (80 pts)
        $apt1 = Booking::create([
            'booking_code' => 'APT-ONC-001',
            'user_id' => $referee->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'price' => 100000,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);
        $service->processReferralReward($referee, $apt1);
        $this->assertEquals(80, $this->referrer->fresh()->available_points);

        // Visit 2: Subsequent visit should NOT award points
        $apt2 = Booking::create([
            'booking_code' => 'APT-ONC-002',
            'user_id' => $referee->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->addDays(7)->toDateString(),
            'booking_time' => '10:00',
            'price' => 100000,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);
        $service->processReferralReward($referee, $apt2);
        $this->assertEquals(80, $this->referrer->fresh()->available_points);
    }
}
