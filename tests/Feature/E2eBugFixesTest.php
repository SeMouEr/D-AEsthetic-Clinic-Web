<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Event;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class E2eBugFixesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private MembershipTier $bronzeTier;

    private MembershipTier $silverTier;

    private Treatment $treatment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bronzeTier = MembershipTier::create([
            'name' => 'Bronze',
            'min_lifetime_points' => 0,
            'badge_color' => 'amber',
            'discount_percentage' => 0.0,
        ]);

        $this->silverTier = MembershipTier::create([
            'name' => 'Silver',
            'min_lifetime_points' => 220,
            'badge_color' => 'slate',
            'discount_percentage' => 5.0,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Klinik',
            'email' => 'admin.bugfix@clinic.test',
            'phone' => '081111111111',
            'role' => 'admin',
            'status' => 'active',
            'must_change_password' => false,
            'password' => Hash::make('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Pasien Uji Bugfix',
            'email' => 'customer.bugfix@clinic.test',
            'phone' => '081222222222',
            'role' => 'customer',
            'status' => 'active',
            'must_change_password' => false,
            'membership_tier_id' => $this->bronzeTier->id,
            'available_points' => 200,
            'lifetime_points' => 200,
            'password' => Hash::make('password'),
        ]);

        $category = Category::create([
            'name' => 'Perawatan Wajah',
            'slug' => 'perawatan-wajah',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $this->treatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Facial Signature',
            'slug' => 'facial-signature',
            'type' => 'treatment',
            'status' => 'active',
            'is_featured' => true,
            'normal_price' => 300000,
            'duration_minutes' => 60,
            'points_earned' => 95,
        ]);
    }

    public function test_booking_complete_and_reopen_keep_exact_points_parity_without_over_clawback(): void
    {
        Setting::set('treatment_points_enabled', '1');
        Setting::set('treatment_point_method', 'net_spend');
        Setting::set('treatment_spend_threshold', '10000');
        Setting::set('treatment_points_per_threshold', '1');

        // Stale points_earned (95) differs from net_spend calculation (300,000 / 10,000 = 30)
        $booking = Booking::create([
            'booking_code' => 'APT-BUGFIX-001',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '13:00',
            'status' => 'confirmed',
            'gross_price' => 300000,
            'price' => 300000,
            'points_earned' => 95,
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.complete', $booking->id))
            ->assertRedirect();

        $order = Order::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(30, (int) $booking->fresh()->points_earned);
        $this->assertSame(30, (int) $order->points_earned);
        $this->assertSame(230, (int) $this->customer->fresh()->available_points);
        $this->assertSame(230, (int) $this->customer->fresh()->lifetime_points);
        $this->assertSame($this->silverTier->id, (int) $this->customer->fresh()->membership_tier_id);

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.reopen', $booking->id), [
                'reopen_reason' => 'Koreksi metode pembayaran pasien',
            ])
            ->assertRedirect();

        $customerAfter = $this->customer->fresh();
        $this->assertSame(200, (int) $customerAfter->available_points);
        $this->assertSame(200, (int) $customerAfter->lifetime_points);
        $this->assertSame($this->bronzeTier->id, (int) $customerAfter->membership_tier_id);
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame('refunded', $order->fresh()->payment_status);
    }

    public function test_refund_order_caps_clawback_when_no_ledger_credit_exists_for_booking(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-NOCREDIT-001',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '14:00',
            'status' => 'completed',
            'price' => 300000,
            'points_earned' => 50,
            'payment_status' => 'paid',
        ]);

        $order = Order::create([
            'order_code' => 'ORD-NOCREDIT-001',
            'booking_id' => $booking->id,
            'user_id' => $this->customer->id,
            'customer_type' => 'member',
            'customer_name' => $this->customer->name,
            'source' => 'booking',
            'subtotal' => 300000,
            'total_amount' => 300000,
            'points_earned' => 50,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
        ]);

        app(OrderService::class)->refundOrder($order, 'Tes pembatalan', $this->admin);

        // No PointTransaction credit existed for this booking, so pre-existing points remain untouched
        $this->assertSame(200, (int) $this->customer->fresh()->available_points);
        $this->assertSame(200, (int) $this->customer->fresh()->lifetime_points);
    }

    public function test_admin_can_create_event_without_nullable_button_text(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.events.store'), [
            'title' => 'Promo Tanpa Button Text',
            'description' => 'Deskripsi singkat promo.',
            'event_start' => Carbon::today()->toDateString(),
            'event_end' => Carbon::today()->addDays(7)->toDateString(),
        ]);

        $response->assertRedirect();
        $event = Event::where('title', 'Promo Tanpa Button Text')->first();
        $this->assertNotNull($event);
        $this->assertSame('Lihat Promo', $event->button_text);
    }

    public function test_archiving_treatment_resets_is_featured_flag(): void
    {
        $response = $this->actingAs($this->admin)
            ->patch(route('admin.treatments.archive', $this->treatment->id));

        $response->assertRedirect();
        $fresh = $this->treatment->fresh();
        $this->assertSame('archived', $fresh->status);
        $this->assertFalse((bool) $fresh->is_featured);
    }

    public function test_public_route_rate_limiters_are_isolated_from_each_other(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $faqResponse = $this->postJson(route('faq.questions.store'), []);
        }

        // 6th FAQ submission is throttled (429)
        $this->assertSame(429, $faqResponse->getStatusCode());

        // Booking, testimonial, and login endpoints remain unthrottled (not 429)
        $this->assertNotSame(429, $this->postJson(route('testimonials.store'), [])->getStatusCode());
        $this->assertNotSame(429, $this->postJson(route('booking.store'), [])->getStatusCode());
        $this->assertNotSame(429, $this->postJson(route('login'), [])->getStatusCode());
    }

    public function test_deactivated_customer_redirect_preserves_error_flash_to_login_modal(): void
    {
        // Guest GET /login directly without flashed errors still returns 200
        $this->get(route('login'))->assertStatus(200);

        $inactive = User::create([
            'name' => 'Pasien Nonaktif',
            'email' => 'inactive.bugfix@clinic.test',
            'phone' => '081333333333',
            'role' => 'customer',
            'status' => 'inactive',
            'must_change_password' => false,
            'password' => Hash::make('password'),
        ]);

        // Middleware redirects to /login with error
        $accountResponse = $this->actingAs($inactive)->get('/account');
        $accountResponse->assertRedirect(route('login'));

        // Following /login carries flashed errors to /?modal=login
        $loginRedirect = $this->get(route('login'));
        $loginRedirect->assertRedirect(route('home', ['modal' => 'login']));

        $modalResponse = $this->get(route('home', ['modal' => 'login']));
        $modalResponse->assertStatus(200);
        $modalResponse->assertSee('Akun Anda sedang dinonaktifkan');
    }

    public function test_guest_booking_hides_customer_bookings_cta_and_profile_hides_internal_blr_label(): void
    {
        $guestBooking = $this->get(route('booking'));
        $guestBooking->assertStatus(200);
        $guestBooking->assertDontSee('Lihat Riwayat Janji');
        $guestBooking->assertSee('Kembali ke Beranda');

        $customerBooking = $this->actingAs($this->customer)->get(route('booking'));
        $customerBooking->assertStatus(200);
        $customerBooking->assertSee('Lihat Riwayat Janji');

        $profilePage = $this->actingAs($this->customer)->get(route('customer.profile'));
        $profilePage->assertStatus(200);
        $profilePage->assertDontSee('BLR-09');
        $profilePage->assertSee('Hapus Foto');

        // Error views (404) do not share $errors from web session middleware; auth modal must still render cleanly
        $this->get('/halaman-tidak-ditemukan-uji-404')->assertStatus(404);
    }
}
