<?php

namespace Tests\Feature;

use App\Models\MembershipTier;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private MembershipTier $bronzeTier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bronzeTier = MembershipTier::create([
            'name' => 'Bronze',
            'badge_color' => 'amber',
            'min_lifetime_points' => 0,
            'discount_percentage' => 0.00,
        ]);
    }

    /**
     * Test 1: Login dengan email yang benar & password benar -> berhasil masuk
     */
    public function test_login_with_valid_email_and_password_succeeds(): void
    {
        $user = User::create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'identifier' => 'customer@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/account');
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Test 2: Login dengan nomor WhatsApp yang benar & password benar -> berhasil masuk
     */
    public function test_login_with_valid_whatsapp_phone_and_password_succeeds(): void
    {
        $user = User::create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        // Test with standard 08 format
        $response = $this->post('/login', [
            'identifier' => '081234567890',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/account');
        $this->assertAuthenticatedAs($user);

        // Logout and test with +62 / 62 format
        $this->post('/logout');

        $response62 = $this->post('/login', [
            'identifier' => '+6281234567890',
            'password' => 'password123',
        ]);

        $response62->assertRedirect('/account');
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Test 3: Login dengan input salah -> gagal dan menampilkan pesan error
     */
    public function test_login_with_invalid_credentials_fails(): void
    {
        User::create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'identifier' => 'customer@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors([
            'password' => 'Password yang Anda masukkan salah.',
        ]);
        $this->assertGuest();
    }

    public function test_login_with_unknown_identifier_suggests_registration(): void
    {
        $response = $this->post('/login', [
            'identifier' => 'missing@example.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors([
            'identifier' => 'Akun dengan email atau nomor WhatsApp tersebut belum terdaftar. Silakan daftar terlebih dahulu.',
        ]);
        $this->assertGuest();
    }

    /**
     * Test 4: Validasi input login (email/WA wajib diisi, password wajib diisi)
     */
    public function test_login_validation_requires_identifier_and_password(): void
    {
        $response = $this->post('/login', [
            'identifier' => '',
            'password' => '',
        ]);

        $response->assertSessionHasErrors(['identifier', 'password']);
        $this->assertGuest();
    }

    /**
     * Test 5: Register customer baru berhasil membuat akun dan membership
     */
    public function test_customer_registration_creates_account_and_membership(): void
    {
        $response = $this->post('/register', [
            'name' => 'Aulia Rahma',
            'phone' => '082211445566',
            'email' => 'aulia.rahma@example.com',
            'birthdate' => '1998-05-20',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/account');

        $user = User::where('email', 'aulia.rahma@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Aulia Rahma', $user->name);
        $this->assertSame('082211445566', $user->phone);
        $this->assertSame('customer', $user->role);
        $this->assertNotNull($user->member_id);
        $this->assertStringStartsWith('DAE-M-', $user->member_id);
        $this->assertNotNull($user->referral_code);
        $this->assertStringStartsWith('DAE-', $user->referral_code);

        $this->assertAuthenticatedAs($user);
    }

    /**
     * Test 6: Customer baru otomatis mendapat tier Bronze dan bonus 10 poin
     */
    public function test_customer_registration_assigns_bronze_tier_and_welcome_points(): void
    {
        $this->post('/register', [
            'name' => 'Budi Santoso',
            'phone' => '087788990011',
            'email' => 'budi.santoso@example.com',
            'birthdate' => '1996-12-10',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::where('email', 'budi.santoso@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals($this->bronzeTier->id, $user->membership_tier_id);
        $this->assertEquals(10, $user->available_points);
        $this->assertEquals(0, $user->lifetime_points); // Registration bonus does not add lifetime/tier points
    }

    /**
     * Test 7: Register dengan email yang sudah terdaftar -> ditolak
     */
    public function test_registration_with_existing_email_is_rejected(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/register', [
            'name' => 'New User Same Email',
            'phone' => '089988776655',
            'email' => 'existing@example.com',
            'birthdate' => '2000-01-01',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
    }

    /**
     * Test 8: Register dengan nomor WhatsApp yang sudah terdaftar -> ditolak
     */
    public function test_registration_with_existing_whatsapp_phone_is_rejected(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/register', [
            'name' => 'New User Same Phone',
            'phone' => '081234567890',
            'email' => 'newuser@example.com',
            'birthdate' => '2000-01-01',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('phone');
    }

    public function test_registration_rejects_existing_phone_in_international_format(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/register', [
            'name' => 'New User Same Phone',
            'phone' => '+6281234567890',
            'email' => 'newuser@example.com',
            'birthdate' => '2000-01-01',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('phone');
    }

    public function test_registration_rejects_underage_birthdate(): void
    {
        $response = $this->post('/register', [
            'name' => 'Underage User',
            'phone' => '089911223344',
            'email' => 'underage@example.com',
            'birthdate' => now()->subYears(17)->toDateString(),
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('birthdate');
    }

    public function test_registration_rejects_name_with_numbers(): void
    {
        $response = $this->post('/register', [
            'name' => 'John Doe 123',
            'phone' => '089911223399',
            'email' => 'johndoe123@example.com',
            'birthdate' => '2000-01-01',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('name');
    }

    /**
     * Test 9: Customer mengakses halaman admin -> ditolak (403 Forbidden)
     */
    public function test_customer_accessing_admin_dashboard_is_forbidden(): void
    {
        $customer = User::create([
            'name' => 'Customer Only',
            'email' => 'cust@example.com',
            'phone' => '081111222333',
            'role' => 'customer',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($customer)->get('/admin');

        $response->assertStatus(403);
    }

    /**
     * Test 10: Guest mengakses halaman customer dashboard -> redirect ke login
     */
    public function test_guest_accessing_customer_dashboard_redirects_to_login(): void
    {
        $response = $this->get('/account');

        $response->assertRedirect('/login');
    }

    /**
     * Test 11: Guest mengakses halaman admin dashboard -> redirect ke login
     */
    public function test_guest_accessing_admin_dashboard_redirects_to_login(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/login');
    }

    public function test_customer_can_request_a_password_reset_link(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Reset Customer',
            'email' => 'reset@example.com',
            'phone' => '081111222333',
            'role' => 'customer',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $response->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_customer_can_reset_password_with_a_valid_token(): void
    {
        $user = User::create([
            'name' => 'Reset Customer',
            'email' => 'reset@example.com',
            'phone' => '081111222333',
            'role' => 'customer',
            'password' => Hash::make('old-password'),
        ]);
        $token = Password::broker()->createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('new-password123', $user->fresh()->password));
    }

    /**
     * Test 12: Admin dan Owner bisa mengakses dashboard admin
     */
    public function test_admin_and_owner_can_access_admin_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'phone' => '082222333444',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);

        $owner = User::create([
            'name' => 'Owner User',
            'email' => 'owner@example.com',
            'phone' => '083333444555',
            'role' => 'owner',
            'password' => Hash::make('password123'),
        ]);

        // Admin can access admin dashboard
        $responseAdmin = $this->actingAs($admin)->get('/admin');
        $responseAdmin->assertStatus(200);

        // Owner can access admin dashboard & owner-only analytics
        $responseOwner = $this->actingAs($owner)->get('/admin');
        $responseOwner->assertStatus(200);

        $responseAnalytics = $this->actingAs($owner)->get('/admin/analytics');
        $responseAnalytics->assertStatus(200);

        // Admin accessing owner-only analytics is 403
        $responseAdminAnalytics = $this->actingAs($admin)->get('/admin/analytics');
        $responseAdminAnalytics->assertStatus(403);
    }

    /**
     * Test 13: Customer dengan status must_change_password dipaksa ganti password
     */
    public function test_customer_with_must_change_password_is_forced_to_change_password(): void
    {
        $customer = User::create([
            'name' => 'Reset Customer',
            'email' => 'reset@example.com',
            'phone' => '084444555666',
            'role' => 'customer',
            'must_change_password' => true,
            'password' => Hash::make('temp12345'),
        ]);

        // Login with temporary password redirects to security page
        $response = $this->post('/login', [
            'identifier' => 'reset@example.com',
            'password' => 'temp12345',
        ]);
        $response->assertRedirect(route('account.security'));

        // Attempting to visit /account while flag is true gets redirected to /account/security
        $responseHome = $this->actingAs($customer)->get('/account');
        $responseHome->assertRedirect(route('account.security'));

        // Can access /account/security
        $responseSec = $this->actingAs($customer)->get('/account/security');
        $responseSec->assertStatus(200);

        // Submit new password
        $responseUpdate = $this->actingAs($customer)->post('/account/security', [
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $responseUpdate->assertRedirect('/account');

        $customer->refresh();
        $this->assertFalse((bool) $customer->must_change_password);
        $this->assertTrue(Hash::check('NewPassword123!', $customer->password));

        // Now can access /account directly
        $responseAllowed = $this->actingAs($customer)->get('/account');
        $responseAllowed->assertStatus(200);
    }

    /**
     * Test 14: Admin dapat mereset password customer
     */
    public function test_admin_can_reset_customer_password(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'phone' => '082222333444',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);

        $customer = User::create([
            'name' => 'Customer To Reset',
            'email' => 'customer_reset@example.com',
            'phone' => '087777888999',
            'role' => 'customer',
            'must_change_password' => false,
            'password' => Hash::make('oldpassword'),
        ]);

        $response = $this->actingAs($admin)->post("/admin/customers/{$customer->id}/reset-password");

        $response->assertSessionHas('temp_password');

        $customer->refresh();
        $this->assertTrue((bool) $customer->must_change_password);
        $this->assertFalse(Hash::check('oldpassword', $customer->password));
    }

    /**
     * Test 15: Admin biasa tidak dapat mengakses halaman khusus Owner (403 Forbidden)
     */
    public function test_admin_cannot_access_owner_only_routes(): void
    {
        $admin = User::create([
            'name' => 'Staf Admin',
            'email' => 'admin_staff@example.com',
            'phone' => '082211445566',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);

        $ownerOnlyRoutes = [
            '/admin/analytics',
            '/admin/audit-logs',
            '/admin/users',
            '/admin/settings',
        ];

        foreach ($ownerOnlyRoutes as $url) {
            $response = $this->actingAs($admin)->get($url);
            $response->assertStatus(403);
        }
    }

    /**
     * Test 16: Owner dapat mengakses dashboard dan halaman khusus Owner (200 OK)
     */
    public function test_owner_can_access_owner_routes(): void
    {
        $owner = User::create([
            'name' => 'dr. Eny Sulistiyowati',
            'email' => 'owner_clinic@example.com',
            'phone' => '082322999336',
            'role' => 'owner',
            'password' => Hash::make('password123'),
        ]);

        $ownerRoutes = [
            '/admin',
            '/admin/analytics',
            '/admin/audit-logs',
            '/admin/users',
            '/admin/settings',
        ];

        foreach ($ownerRoutes as $url) {
            $response = $this->actingAs($owner)->get($url);
            $response->assertStatus(200);
        }
    }

    /**
     * Test 17: User dapat logout dan sesi dibersihkan
     */
    public function test_authenticated_user_can_logout(): void
    {
        $user = User::create([
            'name' => 'Admin To Logout',
            'email' => 'logout_admin@example.com',
            'phone' => '089988776655',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);

        $this->actingAs($user);
        $this->assertAuthenticatedAs($user);

        $response = $this->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }
}
