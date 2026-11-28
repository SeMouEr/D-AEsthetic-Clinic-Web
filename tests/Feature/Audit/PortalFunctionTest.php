<?php

namespace Tests\Feature\Audit;

use App\Models\Booking;
use App\Models\Category;
use App\Models\MembershipTier;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalFunctionTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $otherCustomer;

    private Treatment $treatment;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        MembershipTier::create([
            'name' => 'Bronze',
            'min_lifetime_points' => 0,
            'badge_color' => 'amber',
            'discount_percentage' => 0.0,
        ]);

        Setting::set('clinic_name', "D'Aesthetic Clinic");
        Setting::set('point_exchange_rate', 1000);
        Setting::set('point_redemption_enabled', true);

        $this->customer = User::create([
            'name' => 'Ratna Sari',
            'email' => 'ratna@example.com',
            'phone' => '081234567800',
            'role' => 'customer',
            'status' => 'active',
            'available_points' => 200,
            'lifetime_points' => 200,
            'must_change_password' => false,
            'password' => Hash::make('password123'),
        ]);

        $this->otherCustomer = User::create([
            'name' => 'Dewi Lestari',
            'email' => 'dewi@example.com',
            'phone' => '081234567801',
            'role' => 'customer',
            'status' => 'active',
            'available_points' => 50,
            'lifetime_points' => 50,
            'must_change_password' => false,
            'password' => Hash::make('password123'),
        ]);

        $category = Category::create([
            'name' => 'Facial Care',
            'slug' => 'facial-care',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $this->treatment = Treatment::create([
            'name' => 'Acne Deep Cleansing',
            'slug' => 'acne-deep-cleansing',
            'category_id' => $category->id,
            'normal_price' => 250000,
            'duration_minutes' => 60,
            'points' => 25,
            'is_active' => true,
        ]);

        $this->booking = Booking::create([
            'booking_code' => 'BOOK-TEST-001',
            'user_id' => $this->customer->id,
            'guest_name' => $this->customer->name,
            'guest_phone' => $this->customer->phone,
            'guest_email' => $this->customer->email,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::now()->addDays(3)->format('Y-m-d'),
            'booking_time' => '11:00',
            'duration_minutes' => 60,
            'status' => 'confirmed',
            'gross_price' => 250000,
            'price' => 250000,
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_guest_is_redirected_to_login_when_accessing_portal(): void
    {
        $response = $this->get(route('customer.home'));
        $response->assertRedirect(route('login'));
    }

    public function test_customer_can_access_dashboard_and_membership(): void
    {
        $this->actingAs($this->customer);

        $homeResponse = $this->get(route('customer.home'));
        $homeResponse->assertStatus(200);

        $membershipResponse = $this->get(route('customer.membership'));
        $membershipResponse->assertStatus(200);

        $pointsResponse = $this->get(route('customer.points'));
        $pointsResponse->assertStatus(200);
    }

    public function test_customer_can_view_bookings_history_and_detail(): void
    {
        $this->actingAs($this->customer);

        $indexResponse = $this->get(route('customer.bookings'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('BOOK-TEST-001');

        $detailResponse = $this->get(route('customer.booking.show', $this->booking->id));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Acne Deep Cleansing');
    }

    public function test_customer_cannot_view_other_customers_booking(): void
    {
        // Login sebagai Dewi Lestari, mencoba mengakses janji temu Ratna Sari
        $this->actingAs($this->otherCustomer);

        $response = $this->get(route('customer.booking.show', $this->booking->id));
        $response->assertStatus(404);
    }

    public function test_customer_can_request_cancellation_of_booking(): void
    {
        $this->actingAs($this->customer);

        $cancelResponse = $this->post(route('customer.booking.cancel', $this->booking->id), [
            'reason' => 'Ada keperluan mendadak',
            'note' => 'Ada jadwal mendadak di luar kota.',
        ]);

        $cancelResponse->assertSessionHas('success');

        $this->booking->refresh();
        $this->assertTrue(
            $this->booking->status === 'cancelled' ||
            $this->booking->cancellation_status === 'pending'
        );
    }

    public function test_customer_can_update_profile_and_validation_works(): void
    {
        $this->actingAs($this->customer);

        $profilePage = $this->get(route('customer.profile'));
        $profilePage->assertStatus(200);
        $profilePage->assertSee('Ratna Sari');

        // Update valid
        $updateResponse = $this->put(route('customer.profile.update'), [
            'name' => 'Ratna Sari Dewi',
            'email' => $this->customer->email,
            'phone' => '081234567999',
            'birthdate' => '1995-05-12',
            'gender' => 'female',
        ]);

        $updateResponse->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'id' => $this->customer->id,
            'name' => 'Ratna Sari Dewi',
            'phone' => '081234567999',
        ]);

        // Update invalid (nama kosong)
        $invalidResponse = $this->put(route('customer.profile.update'), [
            'name' => '',
            'email' => $this->customer->email,
            'phone' => '081234567999',
        ]);
        $invalidResponse->assertSessionHasErrors(['name']);
    }

    public function test_customer_can_change_password_with_correct_old_password(): void
    {
        $this->actingAs($this->customer);

        // Gagal ganti password jika password lama salah
        $failedResponse = $this->put(route('customer.profile.password'), [
            'current_password' => 'password-yang-salah',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);
        $failedResponse->assertSessionHasErrors(['current_password']);

        // Berhasil jika password lama benar
        $successResponse = $this->put(route('customer.profile.password'), [
            'current_password' => 'password123',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);
        $successResponse->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertTrue(Hash::check('NewPassword123!', $this->customer->password));
    }

    public function test_customer_can_access_notifications_and_catalog(): void
    {
        $this->actingAs($this->customer);

        $notifResponse = $this->get(route('customer.notifications'));
        $notifResponse->assertStatus(200);

        $catalogResponse = $this->get(route('customer.catalog'));
        $catalogResponse->assertStatus(200);

        $eventsResponse = $this->get(route('customer.events'));
        $eventsResponse->assertStatus(200);
    }
}
