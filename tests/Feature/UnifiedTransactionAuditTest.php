<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\Product;
use App\Models\Treatment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UnifiedTransactionAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Treatment $treatment;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Clinic',
            'email' => 'admin@clinic.test',
            'phone' => '081234567890',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Member Budi',
            'email' => 'budi@clinic.test',
            'phone' => '081298765432',
            'role' => 'customer',
            'status' => 'active',
            'must_change_password' => false,
            'available_points' => 150,
            'lifetime_points' => 150,
            'password' => Hash::make('password'),
        ]);

        $category = Category::create([
            'name' => 'Facial Treatment',
            'slug' => 'facial-treatment',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $this->treatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Glow Hydra Facial',
            'slug' => 'glow-hydra-facial',
            'type' => 'treatment',
            'status' => 'active',
            'normal_price' => 300000,
            'duration_minutes' => 60,
            'points_earned' => 50,
        ]);

        $prodCategory = Category::create([
            'name' => 'Skincare Products',
            'slug' => 'skincare-products',
            'type' => 'product',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'category_id' => $prodCategory->id,
            'name' => 'Hydrating Sunscreen SPF 50',
            'slug' => 'hydrating-sunscreen-spf-50',
            'type' => 'product',
            'status' => 'active',
            'normal_price' => 120000,
            'stock' => 10,
            'points_earned' => 10,
        ]);
    }

    public function test_cancellation_does_not_refund_points_if_never_debited(): void
    {
        // Customer creates booking intending to use 50 points, but booking is unpaid and pending
        $booking = Booking::create([
            'booking_code' => 'APT-'.now()->format('Ym').'-0001',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::tomorrow(),
            'booking_time' => '13:00',
            'status' => 'pending',
            'gross_price' => 300000,
            'price' => 250000,
            'points_used' => 50,
            'point_discount_amount' => 50000,
            'payment_status' => 'unpaid',
        ]);

        $initialPoints = $this->customer->available_points; // 150

        // Admin approves cancellation
        $booking->update(['cancellation_status' => 'pending']);
        $this->actingAs($this->admin)->post(route('admin.bookings.cancellation.approve', $booking->id));

        // Available points should NOT increase because they were never debited
        $this->assertEquals($initialPoints, $this->customer->fresh()->available_points);
        $this->assertEquals(0, PointTransaction::where('reference_id', $booking->booking_code)->where('type', 'checkout_refund')->count());
    }

    public function test_reschedule_rejects_past_time_on_today(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-'.now()->format('Ym').'-0002',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::tomorrow(),
            'booking_time' => '14:00',
            'status' => 'confirmed',
            'price' => 300000,
        ]);

        // Try rescheduling to a time that has already passed today
        $pastTime = '08:00'; // clinic opening is 09:00/10:00 or current time is already later
        $response = $this->actingAs($this->customer)->post(route('customer.booking.reschedule', $booking->id), [
            'new_date' => Carbon::today()->format('Y-m-d'),
            'new_time' => $pastTime,
            'reason' => 'Ingin pagi hari',
        ]);

        // Should return errors
        $response->assertSessionHasErrors();
        $this->assertEquals('none', $booking->fresh()->reschedule_status);
    }

    public function test_cannot_reschedule_completed_booking(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-'.now()->format('Ym').'-0003',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::yesterday(),
            'booking_time' => '14:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'price' => 300000,
        ]);

        $response = $this->actingAs($this->customer)->post(route('customer.booking.reschedule', $booking->id), [
            'new_date' => Carbon::tomorrow()->format('Y-m-d'),
            'new_time' => '14:00',
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals('none', $booking->fresh()->reschedule_status);
    }

    public function test_completing_booking_decrements_product_stock_and_creates_order(): void
    {
        $initialStock = $this->product->stock; // 10

        $booking = Booking::create([
            'booking_code' => 'APT-'.now()->format('Ym').'-0004',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '11:00',
            'status' => 'confirmed',
            'gross_price' => 420000, // 300k treatment + 120k product
            'price' => 420000,
            'payment_status' => 'unpaid',
        ]);

        // Attach treatment and product items
        $booking->items()->create([
            'item_id' => $this->treatment->id,
            'item_type' => 'treatment',
            'item_name_snapshot' => $this->treatment->name,
            'quantity' => 1,
            'price' => 300000,
        ]);

        $booking->items()->create([
            'item_id' => $this->product->id,
            'item_type' => 'product',
            'item_name_snapshot' => $this->product->name,
            'quantity' => 2,
            'price' => 120000,
        ]);

        // Admin completes booking
        $response = $this->actingAs($this->admin)->post(route('admin.bookings.complete', $booking->id));
        $response->assertSessionHasNoErrors();

        // Product stock should decrease by 2
        $this->assertEquals($initialStock - 2, $this->product->fresh()->stock);

        // An Order must be created and linked to this booking
        $order = Order::where('booking_id', $booking->id)->first();
        $this->assertNotNull($order);
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals(2, $order->items()->count());
    }

    public function test_pos_rejects_duplicate_order_for_completed_booking(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-'.now()->format('Ym').'-0005',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '11:00',
            'status' => 'completed',
            'price' => 300000,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.pos.store'), [
            'customer_type' => 'member',
            'user_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'booking_id' => $booking->id,
            'payment_method' => 'Cash',
            'items' => [
                [
                    'item_id' => $this->treatment->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['booking_id']);
    }

    public function test_customer_reward_routes_redirect_to_account_points(): void
    {
        $response = $this->actingAs($this->customer)->get('/account/rewards');
        $response->assertRedirect('/account/points');
    }
}
