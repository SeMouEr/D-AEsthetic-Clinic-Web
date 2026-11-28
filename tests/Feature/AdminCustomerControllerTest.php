<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCustomerControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_deactivate_member_without_removing_loyalty_data(): void
    {
        $owner = User::create([
            'name' => 'Clinic Owner',
            'email' => 'owner-members@example.com',
            'role' => 'owner',
            'status' => 'active',
            'password' => 'password',
        ]);
        $member = User::create([
            'name' => 'Member To Deactivate',
            'email' => 'member-to-deactivate@example.com',
            'role' => 'customer',
            'status' => 'active',
            'available_points' => 450,
            'lifetime_points' => 900,
            'password' => 'password',
        ]);

        $response = $this->from(route('admin.customers'))
            ->actingAs($owner)
            ->patch(route('admin.customers.toggle-status', $member));

        $response->assertRedirect(route('admin.customers'));
        $response->assertSessionHas('success', 'Akun member dinonaktifkan. Riwayat treatment dan poin tetap tersimpan.');
        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'role' => 'customer',
            'status' => 'inactive',
            'available_points' => 450,
            'lifetime_points' => 900,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $owner->id,
            'action' => 'DEACTIVATE_CUSTOMER',
            'module' => 'Customers',
            'record_id' => (string) $member->id,
        ]);
    }

    public function test_admin_cannot_change_member_status(): void
    {
        $admin = User::create([
            'name' => 'Clinic Admin',
            'email' => 'admin-members@example.com',
            'role' => 'admin',
            'status' => 'active',
            'password' => 'password',
        ]);
        $member = User::create([
            'name' => 'Protected Member',
            'email' => 'protected-member@example.com',
            'role' => 'customer',
            'status' => 'active',
            'password' => 'password',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.customers.toggle-status', $member))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'DEACTIVATE_CUSTOMER',
            'record_id' => (string) $member->id,
        ]);
    }

    public function test_owner_can_reactivate_a_deactivated_member(): void
    {
        $owner = User::create([
            'name' => 'Clinic Owner',
            'email' => 'owner-reactivate@example.com',
            'role' => 'owner',
            'status' => 'active',
            'password' => 'password',
        ]);
        $member = User::create([
            'name' => 'Inactive Member',
            'email' => 'inactive-member@example.com',
            'role' => 'customer',
            'status' => 'inactive',
            'password' => 'password',
        ]);

        $this->actingAs($owner)
            ->patch(route('admin.customers.toggle-status', $member))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $owner->id,
            'action' => 'REACTIVATE_CUSTOMER',
            'record_id' => (string) $member->id,
        ]);
    }

    public function test_owner_only_status_action_is_hidden_from_admin_customer_pages(): void
    {
        $owner = User::create([
            'name' => 'Clinic Owner',
            'email' => 'owner-ui@example.com',
            'role' => 'owner',
            'status' => 'active',
            'password' => 'password',
        ]);
        $admin = User::create([
            'name' => 'Clinic Admin',
            'email' => 'admin-ui@example.com',
            'role' => 'admin',
            'status' => 'active',
            'password' => 'password',
        ]);
        $member = User::create([
            'name' => 'Visible Member',
            'email' => 'visible-member@example.com',
            'role' => 'customer',
            'status' => 'active',
            'password' => 'password',
        ]);

        $this->actingAs($owner)
            ->get(route('admin.customers'))
            ->assertSee('Nonaktifkan');

        $this->actingAs($owner)
            ->get(route('admin.memberships'))
            ->assertSee('Nonaktifkan');

        $this->actingAs($owner)
            ->get(route('admin.customers.show', $member->id))
            ->assertSee('Nonaktifkan Member');

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $member->id))
            ->assertDontSee('Nonaktifkan Member');

        $this->actingAs($admin)
            ->get(route('admin.memberships'))
            ->assertDontSee('Nonaktifkan');
    }

    public function test_customer_and_membership_detail_routes_render_the_same_combined_profile(): void
    {
        $admin = User::create([
            'name' => 'Clinic Admin',
            'email' => 'admin-combined-profile@example.com',
            'role' => 'admin',
            'status' => 'active',
            'password' => 'password',
        ]);
        $member = User::create([
            'name' => 'Customer With Membership',
            'email' => 'combined-profile@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'status' => 'active',
            'available_points' => 310,
            'lifetime_points' => 500,
            'skin_type' => 'Kombinasi',
            'internal_notes' => 'Preferensi jadwal sore',
            'password' => 'password',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $member->id))
            ->assertDontSee('Customers')
            ->assertSee('Members')
            ->assertSee('data-sidebar-active=true', false)
            ->assertSee('Kembali ke Data Customer')
            ->assertSee('Kontak Pasien')
            ->assertSee('Rincian Akun & Saldo Loyalty', false)
            ->assertSee('Preferensi jadwal sore')
            ->assertSee('Treatment History');

        $this->get(route('admin.memberships.show', $member->id))
            ->assertSee('Kembali ke Daftar Membership')
            ->assertSee('Kontak Pasien')
            ->assertSee('Rincian Akun & Saldo Loyalty', false)
            ->assertSee('Preferensi jadwal sore')
            ->assertSee('Treatment History');
    }

    public function test_owner_cannot_change_status_of_a_non_customer_account(): void
    {
        $owner = User::create([
            'name' => 'Clinic Owner',
            'email' => 'owner-protect@example.com',
            'role' => 'owner',
            'status' => 'active',
            'password' => 'password',
        ]);
        $admin = User::create([
            'name' => 'Another Admin',
            'email' => 'target-admin@example.com',
            'role' => 'admin',
            'status' => 'active',
            'password' => 'password',
        ]);

        $this->actingAs($owner)
            ->patch(route('admin.customers.toggle-status', $admin))
            ->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    public function test_deactivated_member_is_logged_out_of_customer_routes(): void
    {
        $member = User::create([
            'name' => 'Recently Deactivated Member',
            'email' => 'recently-deactivated@example.com',
            'role' => 'customer',
            'status' => 'inactive',
            'password' => 'password',
        ]);

        $this->actingAs($member)
            ->get(route('customer.home'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_customer_pages_remove_dead_actions_and_render_dynamic_referral_and_lifetime_point_option(): void
    {
        $owner = User::create([
            'name' => 'Clinic Owner',
            'email' => 'owner-dynamic-ref@example.com',
            'role' => 'owner',
            'status' => 'active',
            'password' => 'password',
        ]);

        Setting::set('referral_enabled', '1', 'loyalty');
        Setting::set('referral_reward_method', 'fixed', 'loyalty');
        Setting::set('referral_fixed_points', '350', 'loyalty');
        Setting::set('referral_min_spend', '150000', 'loyalty');

        $member = User::create([
            'name' => 'Member Referral Dinamis',
            'email' => 'member-dynamic-ref@example.com',
            'role' => 'customer',
            'status' => 'active',
            'available_points' => 400,
            'lifetime_points' => 400,
            'referral_code' => 'DAE-DYN-01',
            'password' => 'password',
        ]);

        User::create([
            'name' => 'Teman Belum Treatment',
            'email' => 'referee-pending@example.com',
            'phone' => '081234500099',
            'role' => 'customer',
            'status' => 'active',
            'referred_by_id' => $member->id,
            'password' => 'password',
        ]);

        $this->actingAs($owner)->get(route('admin.customers'))
            ->assertOk()
            ->assertDontSee('Tambah Customer Baru');

        $this->actingAs($owner)->get(route('admin.customers.show', $member->id))
            ->assertOk()
            ->assertSee('name="affect_lifetime"', false)
            ->assertDontSee('showTierModal')
            ->assertSee('350 poin loyalitas')
            ->assertDontSee('bonus 200 poin loyalty')
            ->assertSee('Belum cair');
    }
}
