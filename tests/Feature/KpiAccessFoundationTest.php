<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KpiAccessFoundationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $customer;

    private User $karyawan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
            'status' => 'active',
        ]);

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => 'active',
        ]);

        $this->customer = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'status' => 'active',
        ]);

        $this->karyawan = User::factory()->create([
            'role' => User::ROLE_KARYAWAN,
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    public function test_guest_is_redirected_to_login_when_accessing_kpi(): void
    {
        $response = $this->get(route('kpi.dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_customer_is_forbidden_from_accessing_kpi(): void
    {
        $response = $this->actingAs($this->customer)->get(route('kpi.dashboard'));
        $response->assertStatus(403);
    }

    public function test_admin_is_forbidden_from_accessing_kpi(): void
    {
        $response = $this->actingAs($this->admin)->get(route('kpi.dashboard'));
        $response->assertStatus(403);
    }

    public function test_karyawan_can_access_kpi_dashboard(): void
    {
        $response = $this->actingAs($this->karyawan)->get(route('kpi.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Beranda Key Performance Indicators');
        $response->assertSee('Karyawan Unit');
    }

    public function test_karyawan_is_forbidden_from_owner_management_area(): void
    {
        $response = $this->actingAs($this->karyawan)->get(route('kpi.kelola.monitoring'));
        $response->assertStatus(403);
    }

    public function test_owner_can_access_kpi_dashboard_and_monitoring(): void
    {
        $response = $this->actingAs($this->owner)->get(route('kpi.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Owner Klinik (dr. Ummi Hani)');

        $responseMonitoring = $this->actingAs($this->owner)->get(route('kpi.kelola.monitoring'));
        $responseMonitoring->assertStatus(200);
        $responseMonitoring->assertSee('Monitoring Capaian KPI Klinik');
    }

    public function test_karyawan_is_forbidden_from_admin_console_and_customer_portal(): void
    {
        $responseAdmin = $this->actingAs($this->karyawan)->get(route('admin.dashboard'));
        $responseAdmin->assertStatus(403);

        $responseCustomer = $this->actingAs($this->karyawan)->get(route('customer.home'));
        $responseCustomer->assertStatus(403);
    }

    public function test_inactive_karyawan_is_logged_out_and_redirected(): void
    {
        $inactiveKaryawan = User::factory()->create([
            'role' => User::ROLE_KARYAWAN,
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($inactiveKaryawan)->get(route('kpi.dashboard'));
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_karyawan_with_must_change_password_is_redirected_to_password_page(): void
    {
        $karyawanMustChange = User::factory()->create([
            'role' => User::ROLE_KARYAWAN,
            'status' => 'active',
            'must_change_password' => true,
        ]);

        $response = $this->actingAs($karyawanMustChange)->get(route('kpi.dashboard'));
        $response->assertRedirect(route('kpi.password'));

        // Can access the password page itself
        $responsePage = $this->actingAs($karyawanMustChange)->get(route('kpi.password'));
        $responsePage->assertStatus(200);
        $responsePage->assertSee('Perbarui Password Akun Anda');
    }

    public function test_karyawan_can_update_password_and_clear_must_change_flag(): void
    {
        $karyawanMustChange = User::factory()->create([
            'role' => User::ROLE_KARYAWAN,
            'status' => 'active',
            'password' => Hash::make('old-temporary-pass'),
            'must_change_password' => true,
        ]);

        $response = $this->actingAs($karyawanMustChange)->post(route('kpi.password.update'), [
            'current_password' => 'old-temporary-pass',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ]);

        $response->assertRedirect(route('kpi.dashboard'));
        $this->assertFalse($karyawanMustChange->fresh()->must_change_password);
        $this->assertTrue(Hash::check('new-secure-password', $karyawanMustChange->fresh()->password));
    }

    public function test_login_redirect_behavior_for_all_roles(): void
    {
        // 1. Karyawan login
        auth()->logout();
        $karyawanPass = 'secret12345';
        $karyawanUser = User::factory()->create([
            'email' => 'karyawan_test@clinic.com',
            'password' => Hash::make($karyawanPass),
            'role' => User::ROLE_KARYAWAN,
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $response = $this->post(route('login'), [
            'identifier' => 'karyawan_test@clinic.com',
            'password' => $karyawanPass,
        ]);
        $response->assertRedirect(route('kpi.dashboard'));

        // 2. Karyawan with must_change_password login
        auth()->logout();
        $karyawanMustChange = User::factory()->create([
            'email' => 'karyawan_temp@clinic.com',
            'password' => Hash::make($karyawanPass),
            'role' => User::ROLE_KARYAWAN,
            'status' => 'active',
            'must_change_password' => true,
        ]);

        $responseTemp = $this->post(route('login'), [
            'identifier' => 'karyawan_temp@clinic.com',
            'password' => $karyawanPass,
        ]);
        $responseTemp->assertRedirect(route('kpi.password'));

        // 3. Owner login regression check
        auth()->logout();
        $ownerPass = 'owner12345';
        $ownerUser = User::factory()->create([
            'email' => 'owner_test@clinic.com',
            'password' => Hash::make($ownerPass),
            'role' => User::ROLE_OWNER,
            'status' => 'active',
        ]);

        $responseOwner = $this->post(route('login'), [
            'identifier' => 'owner_test@clinic.com',
            'password' => $ownerPass,
        ]);
        $responseOwner->assertRedirect(route('admin.dashboard'));

        // 4. Customer login regression check
        auth()->logout();
        $customerPass = 'customer12345';
        $customerUser = User::factory()->create([
            'email' => 'customer_test@clinic.com',
            'password' => Hash::make($customerPass),
            'role' => User::ROLE_CUSTOMER,
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $responseCustomer = $this->post(route('login'), [
            'identifier' => 'customer_test@clinic.com',
            'password' => $customerPass,
        ]);
        $responseCustomer->assertRedirect(route('customer.home'));
    }
}
