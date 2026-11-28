<?php

namespace Tests\Feature;

use App\Enums\Kpi\Qualification;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use Database\Seeders\Kpi\KpiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KpiOwnerEmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $admin;

    protected User $karyawan;

    protected User $customer;

    protected KpiUnit $unitBeautician;

    protected KpiUnit $unitFrontOffice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KpiSeeder::class);

        $this->owner = User::factory()->create([
            'role' => 'owner',
            'must_change_password' => false,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'must_change_password' => false,
        ]);

        $this->karyawan = User::factory()->create([
            'role' => 'karyawan',
            'must_change_password' => false,
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'must_change_password' => false,
        ]);

        $this->unitBeautician = KpiUnit::where('code', 'U2')->firstOrFail();
        $this->unitFrontOffice = KpiUnit::where('code', 'U3')->firstOrFail();
    }

    /**
     * Test 1: Otorisasi halaman kelola karyawan
     */
    public function test_only_owner_can_access_kpi_employee_management(): void
    {
        $url = route('kpi.kelola.karyawan');

        // Unauthenticated
        $this->get($url)->assertRedirect(route('login'));

        // Admin -> 403 Forbidden
        $this->actingAs($this->admin)->get($url)->assertForbidden();

        // Customer -> 403 Forbidden
        $this->actingAs($this->customer)->get($url)->assertForbidden();

        // Karyawan -> 403 Forbidden
        $this->actingAs($this->karyawan)->get($url)->assertForbidden();

        // Owner -> 200 OK
        $this->actingAs($this->owner)->get($url)->assertOk();
    }

    /**
     * Test 2: Pembuatan akun karyawan dengan password acak sekali tampil & must_change_password
     */
    public function test_owner_can_create_employee_with_temp_password_and_must_change_password(): void
    {
        $payload = [
            'name' => 'Dewi Lestari',
            'email' => 'dewi@daesthetic.com',
            'phone' => '081234567890',
            'unit_id' => $this->unitFrontOffice->id,
            'position' => 'Staff Front Office',
            'is_unit_head' => false,
        ];

        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.karyawan.store'), $payload);

        $response->assertSessionHas('success');
        $response->assertSessionHas('temp_password');

        $user = User::where('email', 'dewi@daesthetic.com')->firstOrFail();

        $this->assertSame('Dewi Lestari', $user->name);
        $this->assertSame(User::ROLE_KARYAWAN, $user->role);
        $this->assertSame('active', $user->status);
        $this->assertTrue($user->must_change_password);

        $tempPassword = session('temp_password');
        $this->assertTrue(Hash::check($tempPassword, $user->password));

        $this->assertDatabaseHas('kpi_employee_profiles', [
            'user_id' => $user->id,
            'unit_id' => $this->unitFrontOffice->id,
            'position' => 'Staff Front Office',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'create_employee',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);
    }

    /**
     * Test 3: Validasi email unik saat pendaftaran karyawan
     */
    public function test_employee_creation_requires_unique_email(): void
    {
        User::factory()->create(['email' => 'siti@daesthetic.com']);

        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.karyawan.store'), [
                'name' => 'Siti Karyawan Baru',
                'email' => 'siti@daesthetic.com',
                'unit_id' => $this->unitFrontOffice->id,
                'position' => 'Staff Kasir',
            ]);

        $response->assertSessionHasErrors('email');
    }

    /**
     * Test 4: Kualifikasi Beautician wajib diisi untuk U2 dan ditolak untuk unit selain U2
     */
    public function test_qualification_rules_for_beautician_and_non_beautician_units(): void
    {
        // 1. Unit Beautician (U2) tanpa kualifikasi -> Gagal
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.karyawan.store'), [
                'name' => 'Rina Beautician',
                'email' => 'rina@daesthetic.com',
                'unit_id' => $this->unitBeautician->id,
                'position' => 'Beautician Junior',
                'qualification' => '',
            ])
            ->assertSessionHasErrors('qualification');

        // 2. Unit Beautician (U2) dengan kualifikasi valid -> Sukses
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.karyawan.store'), [
                'name' => 'Rina Beautician',
                'email' => 'rina@daesthetic.com',
                'unit_id' => $this->unitBeautician->id,
                'position' => 'Beautician Junior',
                'qualification' => Qualification::PERAWAT_BIDAN->value,
            ])
            ->assertSessionHasNoErrors();

        // 3. Unit Front Office (U3) menyertakan kualifikasi -> Gagal
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.karyawan.store'), [
                'name' => 'Andi FO',
                'email' => 'andi@daesthetic.com',
                'unit_id' => $this->unitFrontOffice->id,
                'position' => 'Resepsionis',
                'qualification' => Qualification::NON_MEDIS->value,
            ])
            ->assertSessionHasErrors('qualification');
    }

    /**
     * Test 5: Validasi hanya boleh maksimal 1 kepala unit aktif per unit
     */
    public function test_only_one_active_unit_head_allowed_per_unit(): void
    {
        // Buat kepala unit pertama
        $user1 = User::factory()->create(['role' => 'karyawan', 'status' => 'active']);
        KpiEmployeeProfile::create([
            'user_id' => $user1->id,
            'unit_id' => $this->unitFrontOffice->id,
            'position' => 'Koordinator FO',
            'is_unit_head' => true,
            'is_active' => true,
        ]);

        // Coba buat kepala unit kedua pada unit yang sama -> Gagal
        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.karyawan.store'), [
                'name' => 'Budi Calon Kepala Baru',
                'email' => 'budi@daesthetic.com',
                'unit_id' => $this->unitFrontOffice->id,
                'position' => 'Supervisor FO',
                'is_unit_head' => true,
            ]);

        $response->assertSessionHasErrors('is_unit_head');
    }

    /**
     * Test 6: Owner dapat memperbarui profil akun karyawan
     */
    public function test_owner_can_update_employee_profile(): void
    {
        $user = User::factory()->create(['role' => 'karyawan', 'status' => 'active', 'name' => 'Nama Lama']);
        KpiEmployeeProfile::create([
            'user_id' => $user->id,
            'unit_id' => $this->unitFrontOffice->id,
            'position' => 'Staf Lama',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->owner)
            ->put(route('kpi.kelola.karyawan.update', $user), [
                'name' => 'Nama Baru Terverifikasi',
                'email' => $user->email,
                'phone' => '0899999999',
                'unit_id' => $this->unitFrontOffice->id,
                'position' => 'Senior Staf FO',
                'is_unit_head' => false,
            ]);

        $response->assertSessionHas('success');
        $user->refresh();

        $this->assertSame('Nama Baru Terverifikasi', $user->name);
        $this->assertSame('0899999999', $user->phone);
        $this->assertSame('Senior Staf FO', $user->kpiProfile->position);

        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'update_employee',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);
    }

    /**
     * Test 7: Pengubahan kualifikasi Beautician wajib konfirmasi
     */
    public function test_changing_beautician_qualification_requires_confirmation(): void
    {
        $user = User::factory()->create(['role' => 'karyawan', 'status' => 'active']);
        KpiEmployeeProfile::create([
            'user_id' => $user->id,
            'unit_id' => $this->unitBeautician->id,
            'position' => 'Beautician',
            'qualification' => Qualification::NON_MEDIS,
            'is_active' => true,
        ]);

        // Coba ganti kualifikasi tanpa konfirmasi -> Gagal
        $this->actingAs($this->owner)
            ->put(route('kpi.kelola.karyawan.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'unit_id' => $this->unitBeautician->id,
                'position' => 'Beautician Senior',
                'qualification' => Qualification::PERAWAT_BIDAN->value,
                'confirm_qualification_change' => false,
            ])
            ->assertSessionHasErrors('confirm_qualification_change');

        // Ganti kualifikasi DENGAN konfirmasi -> Sukses
        $this->actingAs($this->owner)
            ->put(route('kpi.kelola.karyawan.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'unit_id' => $this->unitBeautician->id,
                'position' => 'Beautician Senior',
                'qualification' => Qualification::PERAWAT_BIDAN->value,
                'confirm_qualification_change' => true,
            ])
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame(Qualification::PERAWAT_BIDAN, $user->kpiProfile->qualification);
    }

    /**
     * Test 8: Reset kata sandi karyawan oleh owner
     */
    public function test_owner_can_reset_employee_password(): void
    {
        $user = User::factory()->create([
            'role' => 'karyawan',
            'status' => 'active',
            'password' => Hash::make('password-lama-123'),
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.karyawan.reset-password', $user));

        $response->assertSessionHas('success');
        $response->assertSessionHas('temp_password');

        $user->refresh();
        $this->assertTrue($user->must_change_password);

        $newTempPassword = session('temp_password');
        $this->assertTrue(Hash::check($newTempPassword, $user->password));

        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'reset_employee_password',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);
    }

    /**
     * Test 9: Karyawan dinonaktifkan tidak dapat login / mengakses sistem
     */
    public function test_inactive_employee_cannot_access_system(): void
    {
        $user = User::factory()->create([
            'role' => 'karyawan',
            'status' => 'active',
            'must_change_password' => false,
        ]);
        KpiEmployeeProfile::create([
            'user_id' => $user->id,
            'unit_id' => $this->unitFrontOffice->id,
            'position' => 'Staf FO',
            'is_active' => true,
        ]);

        // Karyawan aktif dapat membuka kpi.dashboard
        $this->actingAs($user)->get(route('kpi.dashboard'))->assertOk();

        // Nonaktifkan karyawan oleh owner
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.karyawan.toggle', $user))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('inactive', $user->status);
        $this->assertFalse($user->kpiProfile->is_active);

        // Karyawan nonaktif mencoba mengakses kpi.dashboard -> ditolak & diredirect ke login oleh RoleMiddleware
        $this->actingAs($user)->get(route('kpi.dashboard'))
            ->assertRedirect(route('login'));

        // Cek log aktivitas penonaktifan
        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'toggle_employee_status',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);
    }
}
