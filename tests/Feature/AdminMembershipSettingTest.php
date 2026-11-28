<?php

namespace Tests\Feature;

use App\Models\MembershipTier;
use App\Models\PointTransaction;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminMembershipSettingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $this->owner = User::create([
            'name' => 'Owner Test',
            'email' => 'owner@example.com',
            'phone' => '081234567891',
            'role' => 'owner',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Customer Test',
            'email' => 'customer@example.com',
            'phone' => '081234567899',
            'role' => 'customer',
            'status' => 'active',
            'available_points' => 100,
            'password' => Hash::make('password'),
        ]);
    }

    public function test_legacy_json_membership_setting_route_is_retired(): void
    {
        $this->assertFalse(Route::has('admin.memberships.settings'));
    }

    public function test_non_owner_cannot_update_unified_loyalty_settings(): void
    {
        $payload = [
            'welcome_bonus_points' => 25,
            'min_silver_points' => 1500,
            'min_gold_points' => 4000,
            'points_expiry_months' => 9,
        ];

        $this->postJson(route('admin.settings.loyalty.update'), $payload)->assertStatus(401);
        $this->actingAs($this->customer)->postJson(route('admin.settings.loyalty.update'), $payload)->assertStatus(403);
        $this->actingAs($this->admin)->postJson(route('admin.settings.loyalty.update'), $payload)->assertStatus(403);
    }

    public function test_owner_can_update_unified_loyalty_policy_and_sync_db_expiry_months(): void
    {
        MembershipTier::create([
            'name' => 'Bronze',
            'min_lifetime_points' => 0,
            'discount_percentage' => 0,
        ]);
        MembershipTier::create([
            'name' => 'Silver',
            'min_lifetime_points' => 1000,
            'discount_percentage' => 0,
        ]);
        MembershipTier::create([
            'name' => 'Gold',
            'min_lifetime_points' => 3000,
            'discount_percentage' => 0,
        ]);

        // Seed stale duplicate alias key to confirm update cleans up alias duplication
        Setting::set('referral_reward_points', 123, 'loyalty');

        $response = $this->actingAs($this->owner)->postJson(route('admin.settings.loyalty.update'), [
            'welcome_bonus_enabled' => true,
            'welcome_bonus_points' => 25,
            'treatment_points_enabled' => true,
            'treatment_point_method' => 'net_spend',
            'treatment_spend_threshold' => 10000,
            'treatment_points_per_threshold' => 1,
            'referral_enabled' => true,
            'referral_reward_method' => 'fixed',
            'referral_fixed_points' => 250,
            'referral_min_spend' => 100000,
            'birthday_reward_enabled' => true,
            'birthday_reward_points' => 100,
            'birthday_requires_paid_treatment' => true,
            'min_silver_points' => 2000,
            'min_gold_points' => 5000,
            'points_expiry_months' => 9,
        ]);

        $response->assertOk()->assertJson(['success' => true]);
        $this->assertEquals(9, Setting::getPointsExpiryMonths());
        $this->assertEquals(250, Setting::getReferralRewardPoints());
        $this->assertDatabaseMissing('settings', ['key' => 'referral_reward_points']);

        // NotifyExpiringPoints now obeys unified DB setting (9 months instead of legacy 12 months JSON)
        $this->customer->update(['points_expire_at' => null]);
        $tx = PointTransaction::create([
            'user_id' => $this->customer->id,
            'amount' => 100,
            'direction' => 'credit',
            'type' => 'treatment',
        ]);
        $tx->created_at = Carbon::now()->subMonthsNoOverflow(8)->subDays(15);
        $tx->save();

        Artisan::call('clinic:notify-expiring-points', ['--days' => 30]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'point_expiry_reminder',
        ]);
    }

    public function test_homepage_and_membership_page_use_live_point_tiers_and_db_expiry(): void
    {
        MembershipTier::create([
            'name' => 'Bronze',
            'min_lifetime_points' => 0,
            'discount_percentage' => 0,
            'perks' => ['Akses katalog reward'],
        ]);
        MembershipTier::create([
            'name' => 'Silver',
            'min_lifetime_points' => 2000,
            'discount_percentage' => 5,
            'perks' => ['Diskon produk skincare'],
        ]);
        MembershipTier::create([
            'name' => 'Gold',
            'min_lifetime_points' => 5000,
            'discount_percentage' => 10,
            'perks' => ['Akses ruang VIP'],
        ]);

        Setting::set('points_expiry_months', '8', 'loyalty');

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('Mulai 2.000 Poin');
        $homeResponse->assertSee('Mulai 5.000 Poin');

        // Cek Halaman Publik Membership memakai ambang Lifetime Points dan masa berlaku DB yang sama dengan admin.
        $membershipResponse = $this->get(route('membership.index'));
        $membershipResponse->assertOk();
        $membershipResponse->assertSee('Naik otomatis di 2.000 poin');
        $membershipResponse->assertSee('Naik otomatis di 5.000 poin');
        $membershipResponse->assertSee('8 bulan');
    }
}
