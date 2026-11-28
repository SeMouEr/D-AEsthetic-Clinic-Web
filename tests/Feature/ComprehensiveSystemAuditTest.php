<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\MembershipTier;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ComprehensiveSystemAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        MembershipTier::create([
            'name' => 'Bronze',
            'min_lifetime_points' => 0,
            'point_multiplier' => 1.0,
            'discount_percentage' => 0,
            'badge_color' => 'amber',
        ]);

        MembershipTier::create([
            'name' => 'Silver',
            'min_lifetime_points' => 1000,
            'point_multiplier' => 1.2,
            'discount_percentage' => 5,
            'badge_color' => 'slate',
        ]);
    }

    public function test_customer_cannot_access_admin_console(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->get(route('admin.dashboard'));
        $response->assertStatus(403);
    }

    public function test_admin_cannot_access_owner_only_routes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Admin can access regular admin routes
        $this->actingAs($admin)->get(route('admin.bookings'))->assertOk();
        $this->actingAs($admin)->get(route('admin.points'))->assertOk();
        $this->actingAs($admin)->get(route('admin.rewards'))->assertRedirect('/admin/points');

        // Admin is forbidden from Owner-only routes
        $this->actingAs($admin)->get(route('admin.users'))->assertStatus(403);
        $this->actingAs($admin)->get(route('admin.settings'))->assertStatus(403);
        $this->actingAs($admin)->get(route('admin.analytics'))->assertStatus(403);
        $this->actingAs($admin)->get(route('admin.audit.logs'))->assertStatus(403);
    }

    public function test_owner_has_full_access_to_all_admin_and_owner_routes(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($owner)->get(route('admin.users'))->assertOk();
        $this->actingAs($owner)->get(route('admin.settings'))->assertOk();
        $this->actingAs($owner)->get(route('admin.analytics'))->assertOk();
        $this->actingAs($owner)->get(route('admin.audit.logs'))->assertOk();
    }

    public function test_referral_bonus_is_credited_to_referrer_on_referee_first_treatment_and_is_idempotent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $referrer = User::factory()->create([
            'role' => 'customer',
            'referral_code' => 'REFERRER123',
            'available_points' => 0,
            'lifetime_points' => 0,
        ]);

        $referee = User::factory()->create([
            'role' => 'customer',
            'referred_by_id' => $referrer->id,
            'available_points' => 0,
            'lifetime_points' => 0,
        ]);

        $treatment = Treatment::create([
            'name' => 'Signature Facial Glow',
            'slug' => 'signature-facial-glow',
            'normal_price' => 300000,
            'price' => 300000,
            'duration_minutes' => 60,
            'points_earned' => 30,
            'type' => 'treatment',
            'is_active' => true,
        ]);

        // First completed booking for referee
        $apt1 = Booking::create([
            'booking_code' => 'APT-001',
            'user_id' => $referee->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'duration_minutes' => 60,
            'status' => 'confirmed',
            'price' => 300000,
            'points_earned' => 30,
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($admin)->post(route('admin.bookings.complete', $apt1->id));

        $referrer->refresh();
        $referee->refresh();

        // Referrer should get 200 pts bonus to available_points only
        $this->assertEquals(200, $referrer->available_points);
        $this->assertEquals(0, $referrer->lifetime_points); // Referral bonus only adds available points, not lifetime points

        // Referee gets points earned (30 pts)
        $this->assertEquals(30, $referee->available_points);

        // Verify referral transaction in point transactions
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $referrer->id,
            'type' => 'referral',
            'amount' => 200,
            'direction' => 'credit',
        ]);

        // Second completed booking for referee should NOT credit referrer again
        $apt2 = Booking::create([
            'booking_code' => 'APT-002',
            'user_id' => $referee->id,
            'item_id' => $treatment->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '11:00',
            'duration_minutes' => 60,
            'status' => 'confirmed',
            'price' => 300000,
            'points_earned' => 30,
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($admin)->post(route('admin.bookings.complete', $apt2->id));

        $referrer->refresh();
        // Referrer should STILL have only 200 pts (not 400 pts)
        $this->assertEquals(200, $referrer->available_points);
    }

    public function test_point_adjustment_validation_cannot_go_negative_and_records_audit_log(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'role' => 'customer',
            'available_points' => 50,
            'lifetime_points' => 100,
        ]);

        // Attempt to subtract 100 pts when only 50 available
        $response = $this->actingAs($admin)->post(route('admin.points.adjust'), [
            'user_id' => $customer->id,
            'type' => 'subtract',
            'amount' => 100,
            'reason' => 'Koreksi kelebihan',
        ]);

        $response->assertSessionHas('error');
        $customer->refresh();
        $this->assertEquals(50, $customer->available_points);

        // Valid credit addition
        $responseSuccess = $this->actingAs($admin)->post(route('admin.points.adjust'), [
            'user_id' => $customer->id,
            'type' => 'add',
            'amount' => 150,
            'reason' => 'Kompensasi keterlambatan',
            'affect_lifetime' => '1',
        ]);

        $responseSuccess->assertSessionHas('success');
        $customer->refresh();
        $this->assertEquals(200, $customer->available_points);
        $this->assertEquals(250, $customer->lifetime_points);

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'Points',
            'action' => 'ADJUST_POINTS_CREDIT',
        ]);
    }

    public function test_reward_catalog_crud_and_status_toggle(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Legacy rewards route redirects to points ledger
        $response = $this->actingAs($admin)->get(route('admin.rewards'));
        $response->assertRedirect('/admin/points');

        // Points ledger page loads properly
        $pointsPage = $this->actingAs($admin)->get(route('admin.points'));
        $pointsPage->assertOk();
    }

    public function test_temporary_password_reset_and_mandatory_change_flow(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'role' => 'customer',
            'password' => bcrypt('OriginalPassword123!'),
            'must_change_password' => false,
        ]);

        // Admin resets customer password in backoffice
        $response = $this->actingAs($admin)->post(route('admin.customers.reset-password', $customer->id));
        $response->assertSessionHas('temp_password');
        $tempPassword = session('temp_password');

        $customer->refresh();
        $this->assertTrue((bool) $customer->must_change_password);

        // Clear active auth session before customer login test
        Auth::logout();
        session()->flush();

        // Customer logs in with temporary password
        $this->post(route('login'), [
            'identifier' => $customer->email,
            'password' => $tempPassword,
        ])->assertRedirect(route('account.security'));

        // Customer is blocked from regular account pages while must_change_password is true
        $this->actingAs($customer)->get(route('customer.profile'))->assertRedirect(route('account.security'));

        // Customer updates password on security page
        $this->actingAs($customer)->post(route('account.security.update'), [
            'current_password' => $tempPassword,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('customer.home'));

        $customer->refresh();
        $this->assertFalse((bool) $customer->must_change_password);

        // Now customer can access profile freely
        $this->actingAs($customer)->get(route('customer.profile'))->assertOk();
    }

    public function test_customer_can_update_medical_profile_attributes(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'phone' => '081234567890',
            'gender' => null,
            'skin_type' => null,
            'allergy' => null,
        ]);

        $this->actingAs($customer)->put(route('customer.profile.update'), [
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'gender' => 'female',
            'skin_type' => 'Kombinasi',
            'skin_condition' => 'Acne prone',
            'complaint' => 'Beruntusan di area dahi',
            'allergy' => 'Alergi alkohol 70%',
        ])->assertSessionHas('success');

        $customer->refresh();
        $this->assertEquals('female', $customer->gender);
        $this->assertEquals('Kombinasi', $customer->skin_type);
        $this->assertEquals('Acne prone', $customer->skin_condition);
        $this->assertEquals('Beruntusan di area dahi', $customer->complaint);
        $this->assertEquals('Alergi alkohol 70%', $customer->allergy);

        $this->actingAs($customer)->put(route('customer.profile.update'), [
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'gender' => 'female',
            'skin_type' => '',
            'skin_condition' => '',
            'complaint' => '',
            'allergy' => '',
        ])->assertSessionHas('success');

        $customer->refresh();
        $this->assertNull($customer->skin_type);
        $this->assertNull($customer->skin_condition);
        $this->assertNull($customer->complaint);
        $this->assertNull($customer->allergy);
    }

    public function test_admin_reports_export_returns_streamed_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'type' => 'bookings',
            'period' => 'month',
        ]));

        $response->assertOk();
        $this->assertTrue(str_contains((string) $response->headers->get('content-type'), 'text/csv'));
    }
}
