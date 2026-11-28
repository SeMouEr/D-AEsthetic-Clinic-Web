<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\MembershipTier;
use App\Models\PointTransaction;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MembershipPointSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private MembershipTier $bronzeTier;

    private MembershipTier $silverTier;

    private MembershipTier $goldTier;

    private Treatment $treatment;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Tiers
        $this->bronzeTier = MembershipTier::create([
            'name' => 'Bronze',
            'badge_color' => 'amber',
            'min_lifetime_points' => 0,
            'discount_percentage' => 0.00,
            'perks' => ['Welcome bonus 10 poin', 'Tukar poin langsung jadi potongan transaksi kasir'],
            'description' => 'Tier awal anggota baru.',
        ]);

        $this->silverTier = MembershipTier::create([
            'name' => 'Silver',
            'badge_color' => 'slate',
            'min_lifetime_points' => 1000,
            'discount_percentage' => 5.00,
            'perks' => ['Diskon 5% produk skincare', 'Prioritas reservasi akhir pekan'],
            'description' => 'Tier menengah.',
        ]);

        $this->goldTier = MembershipTier::create([
            'name' => 'Gold',
            'badge_color' => 'yellow',
            'min_lifetime_points' => 3000,
            'discount_percentage' => 10.00,
            'perks' => ['Diskon 10% treatment & skincare', 'VIP private room'],
            'description' => 'Tier VIP kehormatan.',
        ]);

        // 2. Admin
        $this->admin = User::create([
            'name' => 'Admin Clinic',
            'email' => 'admin@example.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        // 3. Treatment
        $category = Category::create([
            'name' => 'Facial Care',
            'slug' => 'facial-care',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $this->treatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Hydra Facial Glow',
            'slug' => 'hydra-facial-glow',
            'type' => 'treatment',
            'status' => 'active',
            'normal_price' => 350000,
            'duration_minutes' => 60,
            'points_earned' => 200,
            'description' => 'Pembersihan mendalam dan serum hidrasi.',
        ]);
    }

    public function test_membership_benefit_welcome_bonus_uses_current_setting(): void
    {
        Setting::updateOrCreate(
            ['key' => 'welcome_bonus_points'],
            ['value' => '10', 'group' => 'loyalty']
        );

        $customer = User::create([
            'name' => 'Membership Customer',
            'email' => 'membership-customer@example.com',
            'phone' => '081234567899',
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password'),
            'membership_tier_id' => $this->bronzeTier->id,
        ]);

        $response = $this->actingAs($customer)->get(route('customer.membership'));

        $response->assertOk();
        $response->assertSee('Welcome bonus 10 poin');
        $response->assertDontSee('Welcome bonus 100 poin');
    }

    public function test_membership_hides_welcome_bonus_amount_when_bonus_is_disabled(): void
    {
        Setting::updateOrCreate(
            ['key' => 'welcome_bonus_points'],
            ['value' => '100', 'group' => 'loyalty']
        );
        Setting::updateOrCreate(
            ['key' => 'welcome_bonus_enabled'],
            ['value' => '0', 'group' => 'loyalty']
        );

        $customer = User::create([
            'name' => 'Disabled Bonus Customer',
            'email' => 'disabled-bonus@example.com',
            'phone' => '081234567898',
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password'),
            'membership_tier_id' => $this->bronzeTier->id,
        ]);

        $response = $this->actingAs($customer)->get(route('customer.membership'));

        $response->assertOk();
        $response->assertSee('Tukarkan poin langsung: 1 Poin = Rp 1.000');
        $response->assertDontSee('Bonus welcome sedang tidak tersedia');
        $response->assertDontSee('Welcome bonus 100 poin');
    }

    public function test_registration_automatically_creates_bronze_membership_with_welcome_points_member_id_and_referral_code(): void
    {
        $response = $this->post('/register', [
            'name' => 'Aulia Rahma',
            'phone' => '081299887766',
            'email' => 'aulia@example.com',
            'birthdate' => '1998-05-12',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertRedirect(route('customer.home', [], false));

        $user = User::where('email', 'aulia@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('Aulia Rahma', $user->name);
        $this->assertEquals($this->bronzeTier->id, $user->membership_tier_id);
        $this->assertEquals('Bronze', $user->tier_name);
        $this->assertMatchesRegularExpression('/^DAE-M-\d{6}$/', $user->member_id);
        $this->assertMatchesRegularExpression('/^DAE-[A-Z0-9]{6}$/', $user->referral_code);
        $this->assertEquals(10, $user->available_points);
        $this->assertEquals(0, $user->lifetime_points); // Registration bonus does not add lifetime/tier points
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $user->id,
            'amount' => 10,
            'type' => 'welcome_bonus',
            'source' => 'Registration',
        ]);
    }

    public function test_registration_with_valid_referral_code_links_to_referrer(): void
    {
        $referrer = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081211112222',
            'role' => 'customer',
            'referral_code' => 'DAE-BUDI99',
            'password' => Hash::make('password'),
        ]);

        $response = $this->post('/register', [
            'name' => 'Citra Kirana',
            'phone' => '081299998888',
            'email' => 'citra@example.com',
            'birthdate' => '1999-09-09',
            'referral_code' => 'DAE-BUDI99',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertRedirect(route('customer.home', [], false));

        $newUser = User::where('email', 'citra@example.com')->first();
        $this->assertNotNull($newUser);
        $this->assertEquals($referrer->id, $newUser->referred_by_id);
    }

    public function test_admin_membership_detail_uses_real_referral_and_completed_visit_data(): void
    {
        $customer = User::create([
            'name' => 'Novelia Safitri',
            'email' => 'novelia@example.com',
            'phone' => '081234567891',
            'role' => 'customer',
            'status' => 'active',
            'referral_code' => 'DAE-NOV123',
            'referred_by_id' => null,
            'password' => Hash::make('password'),
        ]);

        Booking::create([
            'booking_code' => 'APT-REAL-0001',
            'user_id' => $customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::parse('2026-09-20'),
            'booking_time' => '14:00',
            'status' => 'completed',
            'price' => 350000,
            'points_earned' => 200,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.memberships.show', $customer->id));

        $response->assertOk();
        $response->assertSee('DAE-NOV123');
        $response->assertSee('Daftar tanpa kode referral');
        $response->assertSee('Hydra Facial Glow');
        $response->assertSee('20 Sep 2026');
        $response->assertDontSee('DAE-VIP');
        $response->assertDontSee('2 teman terdaftar');
    }

    public function test_admin_customer_index_shows_live_last_treatment_or_empty_state(): void
    {
        $customer = User::create([
            'name' => 'Customer Tanpa Kunjungan',
            'email' => 'customer-empty@example.com',
            'phone' => '081234567892',
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.customers'));

        $response->assertOk();
        $response->assertSee($customer->name);
        $response->assertSee('Belum ada kunjungan');
    }

    public function test_booking_completion_awards_points_once_and_creates_point_transaction(): void
    {
        $customer = User::create([
            'name' => 'Dewi Lestari',
            'email' => 'dewi@example.com',
            'phone' => '085711223344',
            'role' => 'customer',
            'status' => 'active',
            'available_points' => 0,
            'lifetime_points' => 0,
            'password' => Hash::make('password'),
        ]);

        $booking = Booking::create([
            'booking_code' => 'APT-202609-0701',
            'user_id' => $customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '13:00',
            'status' => 'confirmed',
            'price' => 350000,
            'points_earned' => 200,
            'payment_status' => 'unpaid',
        ]);

        // Admin completes booking
        $response = $this->actingAs($this->admin)->post(route('admin.bookings.complete', $booking->id));
        $response->assertRedirect();

        $customer->refresh();
        $this->assertEquals(200, $customer->available_points);
        $this->assertEquals(200, $customer->lifetime_points);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $customer->id,
            'amount' => 200,
            'direction' => 'credit',
            'source' => 'Booking',
        ]);

        // Attempting to complete again should not duplicate points
        $secondResult = $booking->awardLoyaltyPoints();
        $this->assertFalse($secondResult['awarded']);

        $customer->refresh();
        $this->assertEquals(200, $customer->available_points);
        $this->assertEquals(1, PointTransaction::where('user_id', $customer->id)->count());
    }

    public function test_booking_completion_automatically_upgrades_tier_when_threshold_is_reached(): void
    {
        // Customer has 900 points (Bronze, threshold for Silver is 1000)
        $customer = User::create([
            'name' => 'Rian Hidayat',
            'email' => 'rian@example.com',
            'phone' => '081344556677',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->bronzeTier->id,
            'available_points' => 900,
            'lifetime_points' => 900,
            'password' => Hash::make('password'),
        ]);

        $this->assertEquals('Bronze', $customer->tier_name);

        // Booking earning 200 points -> new lifetime = 1100 -> qualifies for Silver (>= 1000)
        $booking = Booking::create([
            'booking_code' => 'APT-202609-0702',
            'user_id' => $customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '14:00',
            'status' => 'confirmed',
            'price' => 350000,
            'points_earned' => 200,
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.bookings.complete', $booking->id));
        $response->assertRedirect();
        $response->assertSessionHas('success', fn ($msg) => str_contains($msg, 'Silver'));

        $customer->refresh();
        $this->assertEquals(1100, $customer->lifetime_points);
        $this->assertEquals($this->silverTier->id, $customer->membership_tier_id);
        $this->assertEquals('Silver', $customer->tier_name);

        // Another large booking (2000 points) -> new lifetime = 3100 -> qualifies for Gold (>= 3000)
        $bookingGold = Booking::create([
            'booking_code' => 'APT-202609-0703',
            'user_id' => $customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '15:00',
            'status' => 'confirmed',
            'price' => 3500000,
            'points_earned' => 2000,
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($this->admin)->post(route('admin.bookings.complete', $bookingGold->id));

        $customer->refresh();
        $expectedAwarded = (int) round(2000 * Setting::getTierMultiplier('Silver'));
        $this->assertEquals(1100 + $expectedAwarded, $customer->lifetime_points);
        $this->assertEquals($this->goldTier->id, $customer->membership_tier_id);
        $this->assertEquals('Gold', $customer->tier_name);
    }

    public function test_customer_membership_dashboard_displays_real_customer_tier_points_and_transactions(): void
    {
        $customer = User::create([
            'name' => 'Nadia Salsabila',
            'email' => 'nadia@example.com',
            'phone' => '087799881122',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->silverTier->id,
            'member_id' => 'DAE-M-889900',
            'referral_code' => 'DAE-NAD889',
            'available_points' => 1450,
            'lifetime_points' => 1850,
            'password' => Hash::make('password'),
        ]);

        PointTransaction::create([
            'user_id' => $customer->id,
            'amount' => 200,
            'direction' => 'credit',
            'type' => 'treatment',
            'source' => 'Booking',
            'description' => 'Poin treatment Hydra Facial Glow (APT-202609-0704)',
            'created_by' => 'System',
        ]);

        $response = $this->actingAs($customer)->get(route('customer.membership'));
        $response->assertOk();
        $response->assertSee('DAE-M-889900');
        $response->assertSee('DAE-NAD889');
        $response->assertSee('Silver Member');
        $response->assertSee('1.450');
        $response->assertSee('Poin treatment Hydra Facial Glow');
    }

    public function test_customer_points_history_displays_credit_and_debit_amounts(): void
    {
        $customer = User::create([
            'name' => 'Nadia Salsabila',
            'email' => 'nadia.points@example.com',
            'phone' => '087799881122',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->bronzeTier->id,
            'member_id' => 'DAE-M-889901',
            'available_points' => 175,
            'lifetime_points' => 250,
            'password' => Hash::make('password'),
        ]);

        PointTransaction::create([
            'user_id' => $customer->id,
            'amount' => 250,
            'direction' => 'credit',
            'type' => 'treatment',
            'description' => 'Poin treatment facial',
            'created_by' => 'System',
        ]);

        PointTransaction::create([
            'user_id' => $customer->id,
            'amount' => 75,
            'direction' => 'debit',
            'type' => 'redemption',
            'description' => 'Penukaran reward',
            'created_by' => 'System',
        ]);

        $response = $this->actingAs($customer)->get(route('customer.points'));

        $response->assertSee('+250');
        $response->assertSee('-75');
        $response->assertSee('Poin treatment facial');
        $response->assertSee('Penukaran reward');
    }
}
