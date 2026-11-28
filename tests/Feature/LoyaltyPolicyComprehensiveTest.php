<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Item;
use App\Models\MembershipTier;
use App\Models\PointTransaction;
use App\Models\Reward;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoyaltyPolicyComprehensiveTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $customer;

    private MembershipTier $bronzeTier;

    private MembershipTier $silverTier;

    private MembershipTier $goldTier;

    private Item $treatmentItem;

    protected function setUp(): void
    {
        parent::setUp();

        // Create standard tiers
        $this->bronzeTier = MembershipTier::create([
            'name' => 'Bronze',
            'min_lifetime_points' => 0,
            'badge_color' => 'amber',
            'discount_percentage' => 0.0,
        ]);

        $this->silverTier = MembershipTier::create([
            'name' => 'Silver',
            'min_lifetime_points' => 1000,
            'badge_color' => 'slate',
            'discount_percentage' => 5.0,
        ]);

        $this->goldTier = MembershipTier::create([
            'name' => 'Gold',
            'min_lifetime_points' => 3000,
            'badge_color' => 'amber',
            'discount_percentage' => 10.0,
        ]);

        $this->owner = User::create([
            'name' => 'Owner Test',
            'email' => 'owner@example.com',
            'phone' => '081299990001',
            'role' => 'owner',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'phone' => '081299990002',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Customer Test',
            'email' => 'customer@example.com',
            'phone' => '081299990003',
            'role' => 'customer',
            'status' => 'active',
            'available_points' => 0,
            'lifetime_points' => 0,
            'membership_tier_id' => $this->bronzeTier->id,
            'password' => Hash::make('password'),
        ]);

        $this->treatmentItem = Item::create([
            'name' => 'Facial Glowing Medis',
            'slug' => 'facial-glowing-medis',
            'type' => 'treatment',
            'normal_price' => 300000,
            'points_earned' => 30,
            'duration_minutes' => 60,
            'status' => 'active',
        ]);
    }

    /**
     * 1. Registrasi mendapat bonus sekali.
     * 3. Bonus tidak mengubah poin penentu tier.
     */
    public function test_1_and_3_registration_awards_welcome_bonus_once_and_affects_balance_only(): void
    {
        Setting::updateOrCreate(['key' => 'welcome_bonus_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'welcome_bonus_points'], ['value' => '25', 'group' => 'loyalty']);

        $response = $this->post('/register', [
            'name' => 'Member Baru Satu',
            'email' => 'newmember1@example.com',
            'phone' => '081299991111',
            'birthdate' => '1995-05-15',
            'password' => 'secret12345',
            'password_confirmation' => 'secret12345',
        ]);

        $response->assertRedirect();

        $newUser = User::where('email', 'newmember1@example.com')->firstOrFail();
        $this->assertEquals(25, $newUser->available_points);
        // Requirement 3: Bonus tidak mengubah poin penentu tier (lifetime_points = 0)
        $this->assertEquals(0, $newUser->lifetime_points);
        $this->assertEquals($this->bronzeTier->id, $newUser->membership_tier_id);

        // Verification of ledger
        $tx = PointTransaction::where('user_id', $newUser->id)->where('type', 'welcome_bonus')->first();
        $this->assertNotNull($tx);
        $this->assertEquals(25, $tx->amount);
        $this->assertFalse((bool) $tx->affects_tier);

        // Idempotency: calling awardWelcomeBonus again does not double-award
        $secondAttempt = app(LoyaltyPointService::class)->awardWelcomeBonus($newUser);
        $this->assertNull($secondAttempt);
        $newUser->refresh();
        $this->assertEquals(25, $newUser->available_points);
    }

    /**
     * 2. Toggle nonaktif tidak menerbitkan bonus registrasi.
     */
    public function test_2_disabled_toggle_does_not_award_welcome_bonus(): void
    {
        Setting::updateOrCreate(['key' => 'welcome_bonus_enabled'], ['value' => '0', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'welcome_bonus_points'], ['value' => '50', 'group' => 'loyalty']);

        $response = $this->post('/register', [
            'name' => 'Member Baru Dua',
            'email' => 'newmember2@example.com',
            'phone' => '081299992222',
            'birthdate' => '1996-06-20',
            'password' => 'secret12345',
            'password_confirmation' => 'secret12345',
        ]);

        $response->assertRedirect();
        $newUser = User::where('email', 'newmember2@example.com')->firstOrFail();

        $this->assertEquals(0, $newUser->available_points);
        $this->assertEquals(0, $newUser->lifetime_points);
        $this->assertEquals(0, PointTransaction::where('user_id', $newUser->id)->count());
    }

    /**
     * 4. Poin treatment menunggu COMPLETED dan PAID, dalam kedua urutan.
     * 5. Retry / repeated event tidak menggandakan poin treatment.
     */
    public function test_4_and_5_treatment_points_require_both_completed_and_paid_in_both_orders_and_idempotent(): void
    {
        Setting::updateOrCreate(['key' => 'treatment_point_method'], ['value' => 'treatment_fixed', 'group' => 'loyalty']);

        // Order A: Paid first, then Completed
        $aptA = Booking::create([
            'booking_code' => 'APT-TEST-001',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatmentItem->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'confirmed',
            'price' => 300000,
            'points_earned' => 30,
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        $service = app(LoyaltyPointService::class);

        // Before complete, no points
        $this->customer->refresh();
        $this->assertEquals(0, $this->customer->available_points);

        // Mark completed
        $aptA->update(['status' => 'completed']);
        $resA = $service->awardTreatmentPoints($aptA);
        $this->assertTrue($resA['awarded']);
        $this->assertEquals(30, $resA['points']);

        $this->customer->refresh();
        $this->assertEquals(30, $this->customer->available_points);
        $this->assertEquals(30, $this->customer->lifetime_points);

        // Repeated call (idempotency check)
        $resARepeat = $service->awardTreatmentPoints($aptA);
        $this->assertFalse($resARepeat['awarded']);
        $this->customer->refresh();
        $this->assertEquals(30, $this->customer->available_points);

        // Order B: Completed first, then Paid
        $aptB = Booking::create([
            'booking_code' => 'APT-TEST-002',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatmentItem->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '14:00',
            'status' => 'completed',
            'price' => 300000,
            'points_earned' => 30,
            'payment_status' => 'unpaid',
        ]);

        // While unpaid, no points awarded
        $resBBeforePay = $service->awardTreatmentPoints($aptB);
        $this->assertFalse($resBBeforePay['awarded']);
        $this->assertEquals(30, $this->customer->refresh()->available_points);

        // Now pay
        $aptB->update(['payment_status' => 'paid', 'paid_at' => now()]);
        $resBAfterPay = $service->awardTreatmentPoints($aptB);
        $this->assertTrue($resBAfterPay['awarded']);

        $this->customer->refresh();
        $this->assertEquals(60, $this->customer->available_points);
        $this->assertEquals(60, $this->customer->lifetime_points);
    }

    /**
     * 6. Referral fixed dan berdasarkan nominal (spend), termasuk minimum serta maksimum cap.
     * 7. Referral tidak sah atau diri sendiri ditolak.
     */
    public function test_6_and_7_referral_reward_fixed_and_spend_with_min_and_max_and_self_referral_prevention(): void
    {
        $referrer = User::create([
            'name' => 'Referrer User',
            'email' => 'referrer@example.com',
            'phone' => '081299993333',
            'role' => 'customer',
            'status' => 'active',
            'referral_code' => 'DAE-REF01',
            'available_points' => 0,
            'lifetime_points' => 0,
            'password' => Hash::make('password'),
        ]);

        // Case A: Self-referral prevention
        $selfReferee = User::create([
            'name' => 'Self User',
            'email' => 'self@example.com',
            'phone' => '081299994444',
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
        $selfReferee->update(['referred_by_id' => $selfReferee->id]);

        $aptSelf = Booking::create([
            'booking_code' => 'APT-SELF-001',
            'user_id' => $selfReferee->id,
            'item_id' => $this->treatmentItem->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'price' => 500000,
        ]);

        $service = app(LoyaltyPointService::class);
        $service->awardTreatmentPoints($aptSelf);
        $selfReferee->refresh();
        $this->assertEquals('ineligible', $selfReferee->referral_status);

        // Case B: Referee whose first booking is below minimum spend threshold
        Setting::updateOrCreate(['key' => 'referral_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_min_spend'], ['value' => '200000', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_reward_method'], ['value' => 'fixed', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_fixed_points'], ['value' => '150', 'group' => 'loyalty']);

        $refereeUnderMin = User::create([
            'name' => 'Referee Under Min',
            'email' => 'undermin@example.com',
            'phone' => '081299995555',
            'role' => 'customer',
            'status' => 'active',
            'referred_by_id' => $referrer->id,
            'password' => Hash::make('password'),
        ]);

        $aptUnderMin = Booking::create([
            'booking_code' => 'APT-UNDER-001',
            'user_id' => $refereeUnderMin->id,
            'item_id' => $this->treatmentItem->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '11:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'price' => 150000, // Below 200.000 minimum
        ]);

        $service->awardTreatmentPoints($aptUnderMin);
        $refereeUnderMin->refresh();
        $referrer->refresh();

        $this->assertEquals('ineligible', $refereeUnderMin->referral_status);
        $this->assertEquals(0, $referrer->available_points); // Referrer gets nothing

        // Case C: Spend-based referral with max cap
        Setting::updateOrCreate(['key' => 'referral_reward_method'], ['value' => 'spend', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_spend_threshold'], ['value' => '10000', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_points_per_threshold'], ['value' => '2', 'group' => 'loyalty']); // 2 pts per 10k
        Setting::updateOrCreate(['key' => 'referral_max_points'], ['value' => '50', 'group' => 'loyalty']); // Capped at 50 pts

        $refereeEligible = User::create([
            'name' => 'Referee Eligible',
            'email' => 'eligible@example.com',
            'phone' => '081299996666',
            'role' => 'customer',
            'status' => 'active',
            'referred_by_id' => $referrer->id,
            'password' => Hash::make('password'),
        ]);

        // Net spend: 600.000 -> (600.000/10.000)*2 = 120 points, but capped at 50 points
        $aptEligible = Booking::create([
            'booking_code' => 'APT-ELIGIBLE-001',
            'user_id' => $refereeEligible->id,
            'item_id' => $this->treatmentItem->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '12:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'price' => 600000,
        ]);

        $service->awardTreatmentPoints($aptEligible);
        $refereeEligible->refresh();
        $referrer->refresh();

        $this->assertEquals('completed', $refereeEligible->referral_status);
        $this->assertEquals(50, $referrer->available_points); // Capped at 50
        $this->assertEquals(0, $referrer->lifetime_points); // Bonus referral does NOT affect tier!
    }

    /**
     * 8. Birthday reward tidak terbit dua kali dalam tahun yang sama.
     */
    public function test_8_birthday_reward_awarded_once_per_year_and_not_duplicated(): void
    {
        Setting::updateOrCreate(['key' => 'birthday_reward_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'birthday_reward_points'], ['value' => '100', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'birthday_requires_paid_treatment'], ['value' => '0', 'group' => 'loyalty']);

        $birthdayUser = User::create([
            'name' => 'Ultah User',
            'email' => 'ultah@example.com',
            'phone' => '081299997777',
            'role' => 'customer',
            'status' => 'active',
            'birthdate' => '1990-09-28', // Today
            'available_points' => 0,
            'lifetime_points' => 0,
            'password' => Hash::make('password'),
        ]);

        $service = app(LoyaltyPointService::class);
        $evalDate = Carbon::parse('2026-09-28');

        // First attempt: awarded
        $res1 = $service->awardBirthdayReward($birthdayUser, $evalDate);
        $this->assertTrue($res1['awarded']);
        $birthdayUser->refresh();
        $this->assertEquals(100, $birthdayUser->available_points);
        $this->assertEquals(0, $birthdayUser->lifetime_points); // Only available, not tier!

        // Second attempt on same year: denied
        $res2 = $service->awardBirthdayReward($birthdayUser, $evalDate);
        $this->assertFalse($res2['awarded']);
        $birthdayUser->refresh();
        $this->assertEquals(100, $birthdayUser->available_points);

        // Next year: can be awarded
        $nextYear = Carbon::parse('2027-09-28');
        $res3 = $service->awardBirthdayReward($birthdayUser, $nextYear);
        $this->assertTrue($res3['awarded']);
        $birthdayUser->refresh();
        $this->assertEquals(200, $birthdayUser->available_points);
    }

    /**
     * 9. Threshold tier invalid ditolak.
     * 10. Perubahan threshold tidak menurunkan tier existing otomatis.
     */
    public function test_9_and_10_tier_threshold_validation_and_no_automatic_downgrade(): void
    {
        $this->actingAs($this->owner);

        // Invalid: Gold <= Silver
        $invalidRes = $this->post('/admin/settings/points-membership', [
            'welcome_bonus_enabled' => 1,
            'welcome_bonus_points' => 10,
            'treatment_point_method' => 'treatment_fixed',
            'treatment_spend_threshold' => 10000,
            'treatment_points_per_threshold' => 1,
            'referral_enabled' => 1,
            'referral_reward_method' => 'fixed',
            'referral_fixed_points' => 200,
            'referral_spend_threshold' => 10000,
            'referral_points_per_threshold' => 1,
            'referral_min_spend' => 100000,
            'birthday_reward_enabled' => 1,
            'birthday_reward_points' => 100,
            'birthday_requires_paid_treatment' => 1,
            'min_silver_points' => 2000,
            'min_gold_points' => 1500, // Invalid: Gold < Silver!
            'points_expiry_months' => 6,
        ]);
        $invalidRes->assertSessionHasErrors(['min_gold_points']);

        // Give a customer existing Gold tier standing with 3000 lifetime points
        $goldMember = User::create([
            'name' => 'Existing Gold Member',
            'email' => 'existinggold@example.com',
            'phone' => '081299998888',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->goldTier->id,
            'lifetime_points' => 3000,
            'available_points' => 3000,
            'password' => Hash::make('password'),
        ]);

        // Owner raises Gold threshold to 5000 points
        $validRes = $this->post('/admin/settings/points-membership', [
            'welcome_bonus_enabled' => 1,
            'welcome_bonus_points' => 10,
            'treatment_point_method' => 'treatment_fixed',
            'treatment_spend_threshold' => 10000,
            'treatment_points_per_threshold' => 1,
            'referral_enabled' => 1,
            'referral_reward_method' => 'fixed',
            'referral_fixed_points' => 200,
            'referral_spend_threshold' => 10000,
            'referral_points_per_threshold' => 1,
            'referral_min_spend' => 100000,
            'birthday_reward_enabled' => 1,
            'birthday_reward_points' => 100,
            'birthday_requires_paid_treatment' => 1,
            'min_silver_points' => 1500,
            'min_gold_points' => 5000, // Raised from 3000 to 5000
            'points_expiry_months' => 6,
            'apply_tier_upgrades' => 1,
        ]);
        $validRes->assertRedirect(route('admin.settings.loyalty'));

        // Requirement 10: Existing Gold member must NOT be automatically downgraded!
        $goldMember->refresh();
        $this->assertEquals($this->goldTier->id, $goldMember->membership_tier_id);
    }

    public function test_tier_impact_preview_counts_only_members_who_can_upgrade(): void
    {
        User::create([
            'name' => 'Eligible Bronze Member',
            'email' => 'eligible-bronze@example.com',
            'phone' => '081299991101',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->bronzeTier->id,
            'lifetime_points' => 2500,
            'password' => Hash::make('password'),
        ]);

        User::create([
            'name' => 'Eligible Silver Member',
            'email' => 'eligible-silver@example.com',
            'phone' => '081299991102',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->silverTier->id,
            'lifetime_points' => 4500,
            'password' => Hash::make('password'),
        ]);

        User::create([
            'name' => 'Existing Gold Member',
            'email' => 'existing-gold-preview@example.com',
            'phone' => '081299991103',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->goldTier->id,
            'lifetime_points' => 6000,
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($this->owner)->postJson(route('admin.settings.loyalty.preview-tier-impact'), [
            'silver_points' => 2000,
            'gold_points' => 4000,
        ]);

        $response->assertOk()->assertJsonPath('impact.potential_upgrades', 2);
    }

    public function test_loyalty_settings_save_without_fields_for_inactive_point_methods(): void
    {
        Setting::updateOrCreate(['key' => 'treatment_spend_threshold'], ['value' => '12500', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'treatment_points_per_threshold'], ['value' => '2', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_spend_threshold'], ['value' => '30000', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_points_per_threshold'], ['value' => '3', 'group' => 'loyalty']);

        $response = $this->actingAs($this->owner)->post(route('admin.settings.loyalty.update'), [
            'welcome_bonus_enabled' => 1,
            'welcome_bonus_points' => 10,
            'treatment_point_method' => 'treatment_fixed',
            'referral_enabled' => 1,
            'referral_reward_method' => 'fixed',
            'referral_fixed_points' => 200,
            'referral_min_spend' => 100000,
            'birthday_reward_enabled' => 1,
            'birthday_reward_points' => 100,
            'birthday_requires_paid_treatment' => 1,
            'min_silver_points' => 1000,
            'min_gold_points' => 3000,
            'points_expiry_months' => 6,
        ]);

        $response->assertRedirect(route('admin.settings.loyalty'));
        $this->assertDatabaseHas('settings', ['key' => 'treatment_spend_threshold', 'value' => '12500']);
        $this->assertDatabaseHas('settings', ['key' => 'treatment_points_per_threshold', 'value' => '2']);
        $this->assertDatabaseHas('settings', ['key' => 'referral_spend_threshold', 'value' => '30000']);
        $this->assertDatabaseHas('settings', ['key' => 'referral_points_per_threshold', 'value' => '3']);
    }

    public function test_birthday_reward_default_requires_a_paid_treatment_as_shown_in_policy_settings(): void
    {
        $birthdayMember = User::create([
            'name' => 'Birthday Member',
            'email' => 'birthday-default@example.com',
            'phone' => '081299991104',
            'role' => 'customer',
            'status' => 'active',
            'birthdate' => '1990-09-28',
            'password' => Hash::make('password'),
        ]);

        $result = app(LoyaltyPointService::class)->awardBirthdayReward(
            $birthdayMember,
            Carbon::parse('2026-09-28'),
            true
        );

        $this->assertFalse($result['awarded']);
        $this->assertSame('Member belum pernah menyelesaikan treatment berbayar.', $result['reason']);
    }

    /**
     * 11. Redeem / expiry tidak mengurangi poin penentu tier.
     * Penukaran reward dicek di backend: wajib minimal 1 treatment berbayar.
     */
    public function test_11_redeem_requires_paid_treatment_and_does_not_reduce_lifetime_points(): void
    {
        $this->markTestSkipped('Reward catalog model is replaced by direct point redemption in cashier/booking');

        $reward = Reward::create([
            'title' => 'Hadiah Diskon Treatment Rp 50.000',
            'category' => 'Treatment',
            'points_required' => 50,
            'validity_days' => 30,
            'is_active' => true,
        ]);

        // Customer has 100 available points and 0 lifetime points (e.g., from bonus only, NO completed paid treatment)
        $this->customer->update([
            'available_points' => 100,
            'lifetime_points' => 0,
        ]);

        $this->actingAs($this->customer);

        // Attempt redeem: rejected because no paid completed treatment yet
        $resNoTreatment = $this->post(route('customer.rewards.redeem', $reward->id));
        $resNoTreatment->assertRedirect();
        $resNoTreatment->assertSessionHas('error');
        $this->assertEquals(100, $this->customer->refresh()->available_points);

        // Complete 1 paid treatment
        Booking::create([
            'booking_code' => 'APT-PAID-001',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatmentItem->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'price' => 300000,
        ]);

        // Attempt redeem now: success!
        $resRedeem = $this->post(route('customer.rewards.redeem', $reward->id));
        $resRedeem->assertRedirect();
        $this->customer->refresh();

        // Available points deducted by 50 (100 -> 50)
        $this->assertEquals(50, $this->customer->available_points);
        // Lifetime points preserved (still 0, redeem does not reduce lifetime points!)
        $this->assertEquals(0, $this->customer->lifetime_points);
    }

    /**
     * 12. Treatment dan produk qualifying memperpanjang saldo enam bulan dari aktivitas terakhir.
     * 13. Bonus dan redeem tidak memperpanjang saldo lama.
     * 14. Saldo yang sudah hangus tidak hidup kembali.
     */
    public function test_12_13_14_qualifying_activities_extend_expiry_and_expired_points_do_not_revive(): void
    {
        $service = app(LoyaltyPointService::class);
        $user = User::create([
            'name' => 'Expiry Test User',
            'email' => 'expiry@example.com',
            'phone' => '081299999901',
            'role' => 'customer',
            'status' => 'active',
            'available_points' => 100,
            'lifetime_points' => 100,
            'points_expire_at' => Carbon::now()->addMonths(2),
            'password' => Hash::make('password'),
        ]);

        // Initial expire_at is in 2 months
        $initialExpiry = $user->points_expire_at->copy();

        // Qualifying activity 1: Treatment completed & paid
        $treatmentDate = Carbon::now()->addDays(5);
        $apt = Booking::create([
            'booking_code' => 'APT-EXP-001',
            'user_id' => $user->id,
            'item_id' => $this->treatmentItem->id,
            'booking_date' => $treatmentDate->toDateString(),
            'booking_time' => '10:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'price' => 300000,
            'paid_at' => $treatmentDate,
        ]);
        $service->awardTreatmentPoints($apt);
        $user->refresh();

        // Expiry extended to 6 months from treatment paid date!
        $expectedExtendedExpiry = $treatmentDate->copy()->addMonthsNoOverflow(6);
        $this->assertEquals($expectedExtendedExpiry->toDateString(), $user->points_expire_at->toDateString());

        // Fast-forward past expiry: 7 months later
        $sevenMonthsLater = $treatmentDate->copy()->addMonths(7);

        // Expiry scheduler runs
        $service->expirePointsForUser($user, $sevenMonthsLater);
        $user->refresh();

        // Available points zeroed out, lifetime points untouched
        $this->assertEquals(0, $user->available_points);
        $this->assertGreaterThan(0, $user->lifetime_points);

        // Requirement 14: New qualifying activity does NOT revive expired points
        $newApt = Booking::create([
            'booking_code' => 'APT-EXP-002',
            'user_id' => $user->id,
            'item_id' => $this->treatmentItem->id,
            'booking_date' => $sevenMonthsLater->toDateString(),
            'booking_time' => '11:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'price' => 300000,
            'points_earned' => 30,
            'paid_at' => $sevenMonthsLater,
        ]);
        $service->awardTreatmentPoints($newApt);
        $user->refresh();

        // Only receives new 30 points, old expired 100+ points do NOT revive!
        $this->assertEquals(30, $user->available_points);
    }

    /**
     * 16. User selain Owner tidak bisa mengubah pengaturan poin & membership.
     */
    public function test_16_non_owner_users_forbidden_from_loyalty_settings(): void
    {
        // Guest
        $resGuest = $this->get(route('admin.settings.loyalty'));
        $resGuest->assertRedirect('/login');

        // Customer
        $this->actingAs($this->customer);
        $resCustomer = $this->get(route('admin.settings.loyalty'));
        $resCustomer->assertForbidden();

        // Admin (Frontdesk)
        $this->actingAs($this->admin);
        $resAdmin = $this->get(route('admin.settings.loyalty'));
        $resAdmin->assertForbidden();

        $resAdminPost = $this->post(route('admin.settings.loyalty.update'), [
            'welcome_bonus_enabled' => 1,
            'welcome_bonus_points' => 99,
        ]);
        $resAdminPost->assertForbidden();

        // Owner: Allowed!
        $this->actingAs($this->owner);
        $resOwner = $this->get(route('admin.settings.loyalty'));
        $resOwner->assertOk();
    }

    /**
     * 17. Verifikasi pendaftaran member baru otomatis mendapatkan masa aktif 6 bulan,
     * diperpanjang 6 bulan saat treatment/belanja, serta referral berbasis kelipatan pembayaran.
     */
    public function test_17_user_registration_initializes_six_months_expiry_and_extends_on_treatment_and_spend_referral(): void
    {
        Carbon::setTestNow('2026-04-01 10:00:00');

        $referrer = User::create([
            'name' => 'Referrer 17',
            'email' => 'ref17@example.com',
            'phone' => '081299998888',
            'role' => 'customer',
            'status' => 'active',
            'referral_code' => 'DAE-REF17',
            'available_points' => 0,
            'lifetime_points' => 0,
            'password' => Hash::make('password'),
        ]);

        // 1. Check points_expire_at automatically initialized to 6 months
        $this->assertNotNull($referrer->points_expire_at);
        $this->assertEquals('2026-10-01', $referrer->points_expire_at->toDateString());

        // 2. Configure spend-based referral
        Setting::updateOrCreate(['key' => 'referral_enabled'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_reward_method'], ['value' => 'spend', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_spend_threshold'], ['value' => '10000', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_points_per_threshold'], ['value' => '1', 'group' => 'loyalty']);
        Setting::updateOrCreate(['key' => 'referral_min_spend'], ['value' => '100000', 'group' => 'loyalty']);

        // 3. Register referee via AuthController
        $resReg = $this->post('/register', [
            'name' => 'Referee Tujuhbelas',
            'phone' => '081277778888',
            'email' => 'referee17@example.com',
            'birthdate' => '1998-05-15',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'referral_code' => 'DAE-REF17',
        ]);
        $resReg->assertRedirect();

        $referee = User::where('email', 'referee17@example.com')->firstOrFail();
        $this->assertEquals('2026-10-01', $referee->points_expire_at->toDateString());
        $this->assertEquals($referrer->id, $referee->referred_by_id);

        // 4. Advance time by 2 months (2026-06-01) and referee completes first treatment of Rp 350.000
        Carbon::setTestNow('2026-06-01 14:00:00');

        $apt = Booking::create([
            'booking_code' => 'APT-SPEND-17',
            'user_id' => $referee->id,
            'item_id' => $this->treatmentItem->id,
            'booking_date' => '2026-06-01',
            'booking_time' => '14:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'price' => 350000,
            'paid_at' => now(),
        ]);

        $service = app(LoyaltyPointService::class);
        $service->awardTreatmentPoints($apt);

        // Referee points_expire_at must now be extended by 6 months from treatment date: 2026-12-01!
        $referee->refresh();
        $this->assertEquals('2026-12-01', $referee->points_expire_at->toDateString());

        // Referrer receives 35 points (350.000 / 10.000 * 1 = 35)
        $referrer->refresh();
        $this->assertEquals(35, $referrer->available_points);

        // 5. Test treatment points optional toggle
        Setting::updateOrCreate(['key' => 'treatment_points_enabled'], ['value' => '0', 'group' => 'loyalty']);
        $this->assertFalse(Setting::isTreatmentPointsEnabled());

        $aptNoPoints = Booking::create([
            'booking_code' => 'APT-NO-PTS-17',
            'user_id' => $referee->id,
            'item_id' => $this->treatmentItem->id,
            'booking_date' => '2026-06-01',
            'booking_time' => '16:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'price' => 200000,
            'paid_at' => now(),
        ]);

        $pointsBefore = $referee->available_points;
        $resNoPoints = $service->awardTreatmentPoints($aptNoPoints);
        $this->assertFalse($resNoPoints['awarded']);
        $this->assertEquals(0, $resNoPoints['points']);
        $this->assertEquals($pointsBefore, $referee->refresh()->available_points);
        $this->assertEquals('2026-12-01', $referee->refresh()->points_expire_at->toDateString());

        Carbon::setTestNow();
    }

    /**
     * 18. AJAX saving of loyalty policies returns JSON and persists updated values properly.
     */
    public function test_18_ajax_and_optional_fields_save_successfully(): void
    {
        $this->actingAs($this->owner);

        // Test saving with net_spend treatment method and 5 points per threshold via AJAX
        $response = $this->postJson('/admin/settings/points-membership', [
            'welcome_bonus_enabled' => 1,
            'welcome_bonus_points' => 100,
            'treatment_points_enabled' => 1,
            'treatment_point_method' => 'net_spend',
            'treatment_spend_threshold' => 10000,
            'treatment_points_per_threshold' => 5,
            'referral_enabled' => 1,
            'referral_reward_method' => 'spend',
            'referral_spend_threshold' => 10000,
            'referral_points_per_threshold' => 1,
            'referral_min_spend' => 100000,
            'referral_max_points' => null,
            'birthday_reward_enabled' => 0, // Birthday disabled
            'birthday_reward_points' => null, // null when disabled
            'birthday_requires_paid_treatment' => 1,
            'min_silver_points' => 2000,
            'min_gold_points' => 5000,
            'apply_tier_upgrades' => 1,
            'points_expiry_months' => 6,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertEquals('net_spend', Setting::get('treatment_point_method'));
        $this->assertEquals(5, (int) Setting::get('treatment_points_per_threshold'));
        $this->assertEquals('0', Setting::get('birthday_reward_enabled'));
    }

    public function test_disabled_treatment_points_can_be_saved_without_method_fields(): void
    {
        $response = $this->actingAs($this->owner)->postJson(route('admin.settings.loyalty.update'), [
            'welcome_bonus_enabled' => 1,
            'welcome_bonus_points' => 10,
            'treatment_points_enabled' => 0,
            'referral_enabled' => 0,
            'birthday_reward_enabled' => 0,
            'birthday_requires_paid_treatment' => 1,
            'min_silver_points' => 1000,
            'min_gold_points' => 3000,
            'points_expiry_months' => 6,
        ]);

        $response->assertOk()->assertJson(['success' => true]);
        $this->assertSame('0', Setting::get('treatment_points_enabled'));
        $this->assertSame('0', Setting::get('referral_enabled'));
    }

    public function test_treatment_points_calculation_respects_net_spend_policy(): void
    {
        Setting::set('treatment_points_enabled', '1');
        Setting::set('treatment_point_method', 'net_spend');
        Setting::set('treatment_spend_threshold', '10000');
        Setting::set('treatment_points_per_threshold', '1');

        $treatment = Treatment::create([
            'name' => 'Hydra Facial Deluxe Test',
            'slug' => 'hydra-facial-deluxe-test',
            'normal_price' => 399000,
            'points_earned' => 250,
            'duration_minutes' => 60,
            'status' => 'active',
        ]);

        // Dynamic attribute should calculate floor(399000 / 10000) * 1 = 39 points
        $this->assertSame(39, $treatment->points);
        $this->assertSame(39, Setting::calculateTreatmentPoints(399000, 250));

        // When switching to fixed points
        Setting::set('treatment_point_method', 'treatment_fixed');
        $this->assertSame(250, $treatment->points);

        // When treatment points are disabled entirely
        Setting::set('treatment_points_enabled', '0');
        $this->assertSame(0, $treatment->points);
    }

    public function test_booking_and_cashier_award_use_dynamic_net_spend_points(): void
    {
        Setting::set('treatment_points_enabled', '1');
        Setting::set('treatment_point_method', 'net_spend');
        Setting::set('treatment_spend_threshold', '10000');
        Setting::set('treatment_points_per_threshold', '1');

        $treatment = Treatment::create([
            'name' => 'Laser Glow Test',
            'slug' => 'laser-glow-test',
            'normal_price' => 500000,
            'points_earned' => 100,
            'duration_minutes' => 60,
            'status' => 'active',
        ]);

        $apt = Booking::create([
            'booking_code' => 'APT-NET-SPEND-001',
            'user_id' => $this->customer->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '11:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'gross_price' => 500000,
            'price' => 500000,
            'points_earned' => Setting::calculateTreatmentPoints(500000, $treatment->points_earned),
        ]);

        $this->assertSame(50, (int) $apt->points_earned);

        $initialPoints = (int) $this->customer->refresh()->available_points;
        $service = app(LoyaltyPointService::class);
        $result = $service->awardTreatmentPoints($apt);

        $this->assertTrue($result['awarded']);
        $this->assertSame(50, $result['points']);
        $this->assertSame($initialPoints + 50, (int) $this->customer->refresh()->available_points);
        $this->assertSame(50, (int) $apt->refresh()->points_earned);
    }
}
