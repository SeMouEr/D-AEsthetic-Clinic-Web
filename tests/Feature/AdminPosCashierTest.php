<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Item;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPosCashierTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Item $treatment;

    private Item $product;

    protected function setUp(): void
    {
        parent::setUp();

        MembershipTier::create([
            'name' => 'Bronze',
            'min_lifetime_points' => 0,
            'badge_color' => 'amber',
            'discount_percentage' => 0.0,
        ]);

        Setting::set('loyalty_points_per_idr', 10000);
        Setting::set('loyalty_points_reward', 1);
        Setting::set('loyalty_point_redemption_rate', 100);
        Setting::set('loyalty_expiry_months', 12);

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'available_points' => 200,
            'lifetime_points' => 200,
        ]);

        $this->treatment = Item::create([
            'name' => 'Facial Deep Cleansing',
            'slug' => 'facial-deep-cleansing',
            'type' => 'treatment',
            'normal_price' => 200000,
            'status' => 'active',
        ]);

        $this->product = Item::create([
            'name' => 'Brightening Sunscreen SPF 50',
            'slug' => 'brightening-sunscreen',
            'type' => 'product',
            'normal_price' => 150000,
            'stock' => 10,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_access_pos_screen(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.pos'));

        $response->assertStatus(200);
        $response->assertSee('Kasir POS');
        $response->assertSee('Facial Deep Cleansing');
        $response->assertSee('Brightening Sunscreen');
    }

    public function test_pos_catalog_resolves_uploaded_images_and_uses_existing_placeholders(): void
    {
        $this->treatment->update([
            'image_url' => 'treatments/facial-deep-cleansing.jpg',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.pos'));

        $response->assertViewHas('catalogItems', function ($catalogItems): bool {
            $treatment = $catalogItems->firstWhere('id', $this->treatment->id);
            $product = $catalogItems->firstWhere('id', $this->product->id);

            return $treatment['image'] === asset('storage/treatments/facial-deep-cleansing.jpg')
                && $treatment['placeholder_image'] === asset('images/placeholder/treatment.jpg')
                && $product['image'] === asset('images/placeholder/product.jpg')
                && $product['placeholder_image'] === asset('images/placeholder/product.jpg');
        });
    }

    public function test_member_walkin_order_with_treatment_and_product_and_points_award(): void
    {
        $payload = [
            'customer_type' => 'member',
            'user_id' => $this->customer->id,
            'payment_method' => 'cash',
            'paid_amount_received' => 350000,
            'points_used' => 0,
            'items' => [
                [
                    'item_id' => $this->treatment->id,
                    'quantity' => 1,
                    'assigned_staff_id' => null,
                ],
                [
                    'item_id' => $this->product->id,
                    'quantity' => 1,
                    'assigned_staff_id' => null,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.pos.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'user_id' => $this->customer->id,
            'customer_type' => 'member',
            'subtotal' => 350000,
            'total_amount' => 350000,
            'points_earned' => 35, // 350,000 / 10,000 = 35 points
            'payment_status' => 'paid',
        ]);

        // Check product stock deduction
        $this->assertEquals(9, $this->product->fresh()->stock);

        // Check customer points update: 200 initial + 35 earned = 235
        $this->assertEquals(235, $this->customer->fresh()->available_points);
        $this->assertEquals(235, $this->customer->fresh()->lifetime_points);

        // Check point ledger
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->customer->id,
            'type' => 'treatment',
            'direction' => 'credit',
            'amount' => 35,
        ]);
    }

    public function test_member_walkin_order_with_point_redemption(): void
    {
        // 50 points redeemed = 50 * 1000 IDR = Rp 50.000 discount
        $payload = [
            'customer_type' => 'member',
            'user_id' => $this->customer->id,
            'payment_method' => 'qris',
            'paid_amount_received' => 150000,
            'points_used' => 50,
            'items' => [
                [
                    'item_id' => $this->treatment->id,
                    'quantity' => 1,
                    'assigned_staff_id' => null,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.pos.store'), $payload);

        $response->assertRedirect();

        $order = Order::where('user_id', $this->customer->id)->first();
        $this->assertNotNull($order);
        $this->assertEquals(200000, $order->subtotal);
        $this->assertEquals(50, $order->points_used);
        $this->assertEquals(50000, $order->point_discount_amount);
        $this->assertEquals(150000, $order->total_amount);
        // Points earned from net spend Rp 150,000 = 15 points
        $this->assertEquals(15, $order->points_earned);

        // Net points for customer: 200 - 50 + 15 = 165
        $this->assertEquals(165, $this->customer->fresh()->available_points);

        // Assert debit transaction was logged
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->customer->id,
            'type' => 'checkout_redemption',
            'direction' => 'debit',
            'amount' => -50,
        ]);
    }

    public function test_booking_checkout_with_upselling_completes_booking(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-TEST-001',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => now()->format('Y-m-d'),
            'booking_time' => '10:00',
            'status' => 'confirmed',
            'price' => 200000,
            'payment_status' => 'unpaid',
        ]);

        $payload = [
            'customer_type' => 'member',
            'user_id' => $this->customer->id,
            'booking_id' => $booking->id,
            'payment_method' => 'card',
            'paid_amount_received' => 350000,
            'points_used' => 0,
            'items' => [
                [
                    'item_id' => $this->treatment->id,
                    'quantity' => 1,
                    'assigned_staff_id' => null,
                ],
                [
                    'item_id' => $this->product->id, // Upsold product
                    'quantity' => 1,
                    'assigned_staff_id' => null,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.pos.store'), $payload);

        $response->assertRedirect();

        $booking->refresh();
        $this->assertEquals('completed', $booking->status);
        $this->assertEquals('Paid', $booking->payment_status);
        $this->assertEquals(350000, $booking->price);
        $this->assertNotNull($booking->order);
        $this->assertEquals(2, $booking->order->items()->count());
    }

    public function test_guest_walkin_transacts_without_loyalty_points(): void
    {
        $payload = [
            'customer_type' => 'guest',
            'guest_name' => 'Budi Santoso',
            'guest_phone' => '081234567890',
            'payment_method' => 'cash',
            'paid_amount_received' => 150000,
            'points_used' => 0,
            'items' => [
                [
                    'item_id' => $this->product->id,
                    'quantity' => 1,
                    'assigned_staff_id' => null,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.pos.store'), $payload);

        $response->assertRedirect();

        $order = Order::where('customer_type', 'guest')->first();
        $this->assertNotNull($order);
        $this->assertNull($order->user_id);
        $this->assertEquals('Budi Santoso', $order->customer_name);
        $this->assertEquals('081234567890', $order->customer_phone);
        $this->assertEquals(0, $order->points_earned);
        $this->assertEquals(0, $order->points_used);
        $this->assertEquals(9, $this->product->fresh()->stock);
    }

    public function test_order_refund_restores_stock_and_reverses_points(): void
    {
        $payload = [
            'customer_type' => 'member',
            'user_id' => $this->customer->id,
            'payment_method' => 'cash',
            'paid_amount_received' => 145000,
            'points_used' => 50, // 5,000 discount
            'items' => [
                [
                    'item_id' => $this->product->id,
                    'quantity' => 1,
                    'assigned_staff_id' => null,
                ],
            ],
        ];

        $this->actingAs($this->admin)->post(route('admin.pos.store'), $payload);

        $order = Order::where('user_id', $this->customer->id)->first();
        $this->assertEquals(9, $this->product->fresh()->stock);

        // Refund order
        $refundResponse = $this->actingAs($this->admin)->post(route('admin.orders.refund', $order), [
            'refund_reason' => 'Pasien salah beli shade produk',
        ]);

        $refundResponse->assertRedirect();

        $order->refresh();
        $this->assertEquals('refunded', $order->payment_status);

        // Stock restored
        $this->assertEquals(10, $this->product->fresh()->stock);

        // Points balance should be restored to initial (200)
        $this->assertEquals(200, $this->customer->fresh()->available_points);

        // Verify ledger transactions
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->customer->id,
            'type' => 'order_refund',
            'direction' => 'credit',
            'amount' => 50,
        ]);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->customer->id,
            'type' => 'points_reversal',
            'direction' => 'debit',
            'amount' => -10, // 10 earned points reversed
        ]);
    }
}
