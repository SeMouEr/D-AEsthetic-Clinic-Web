<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\MembershipTier;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiTreatmentBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $admin;

    private Treatment $treatmentA;

    private Treatment $treatmentB;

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
        Setting::set('point_exchange_rate', 1000);
        Setting::set('point_redemption_enabled', true);

        $this->admin = User::create([
            'name' => 'Admin Clinic',
            'email' => 'admin@clinic.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Siti Rahma',
            'email' => 'siti@example.com',
            'phone' => '081298765432',
            'role' => 'customer',
            'status' => 'active',
            'available_points' => 150,
            'lifetime_points' => 150,
            'password' => Hash::make('password'),
        ]);

        $category = Category::create([
            'name' => 'Aesthetic Services',
            'slug' => 'aesthetic-services',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $this->treatmentA = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Hydra Facial Glow',
            'slug' => 'hydra-facial-glow',
            'type' => 'treatment',
            'normal_price' => 250000,
            'duration_minutes' => 60,
            'points_earned' => 25,
            'status' => 'active',
        ]);

        $this->treatmentB = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Laser Black Doll Carbon',
            'slug' => 'laser-black-doll',
            'type' => 'treatment',
            'normal_price' => 450000,
            'duration_minutes' => 45,
            'points_earned' => 45,
            'status' => 'active',
        ]);
    }

    public function test_patient_can_book_multiple_treatments_in_single_booking(): void
    {
        $date = now()->addDays(2)->format('Y-m-d');
        $time = '11:00';

        $payload = [
            'treatment_ids' => [$this->treatmentA->id, $this->treatmentB->id],
            'date' => $date,
            'time' => $time,
            'name' => $this->customer->name,
            'whatsapp' => $this->customer->phone,
            'email' => $this->customer->email,
            'notes' => 'Mau facial lalu lanjut laser.',
            'points_used' => 0,
        ];

        $response = $this->actingAs($this->customer)->postJson('/booking', $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $booking = Booking::where('user_id', $this->customer->id)->first();
        $this->assertNotNull($booking);

        // Verify total pricing and duration accumulation
        $this->assertEquals(700000, $booking->gross_price); // 250,000 + 450,000
        $this->assertEquals(700000, $booking->price);
        $this->assertEquals(105, $booking->duration_minutes); // 60 + 45 minutes

        // Verify booking items table
        $this->assertEquals(2, $booking->items()->count());
        $this->assertDatabaseHas('booking_items', [
            'booking_id' => $booking->id,
            'item_id' => $this->treatmentA->id,
            'item_name_snapshot' => 'Hydra Facial Glow',
            'price' => 250000,
            'duration_minutes' => 60,
        ]);
        $this->assertDatabaseHas('booking_items', [
            'booking_id' => $booking->id,
            'item_id' => $this->treatmentB->id,
            'item_name_snapshot' => 'Laser Black Doll Carbon',
            'price' => 450000,
            'duration_minutes' => 45,
        ]);
    }

    public function test_duplicate_treatment_ids_are_deduplicated(): void
    {
        $date = now()->addDays(3)->format('Y-m-d');
        $time = '13:00';

        // Intentionally sending duplicate treatmentA IDs
        $payload = [
            'treatment_ids' => [$this->treatmentA->id, $this->treatmentA->id, $this->treatmentB->id],
            'date' => $date,
            'time' => $time,
            'name' => $this->customer->name,
            'whatsapp' => $this->customer->phone,
            'email' => $this->customer->email,
            'points_used' => 0,
        ];

        $response = $this->actingAs($this->customer)->postJson('/booking', $payload);

        $response->assertStatus(200);

        $booking = Booking::where('user_id', $this->customer->id)->first();
        $this->assertEquals(2, $booking->items()->count()); // Only 2 distinct treatments
        $this->assertEquals(700000, $booking->gross_price);
    }

    public function test_multi_treatment_booking_with_point_redemption(): void
    {
        $date = now()->addDays(2)->format('Y-m-d');
        $time = '14:00';

        // Redeem 50 points = Rp 50.000 discount
        $payload = [
            'treatment_ids' => [$this->treatmentA->id, $this->treatmentB->id],
            'date' => $date,
            'time' => $time,
            'name' => $this->customer->name,
            'whatsapp' => $this->customer->phone,
            'email' => $this->customer->email,
            'points_used' => 50,
        ];

        $response = $this->actingAs($this->customer)->postJson('/booking', $payload);

        $response->assertStatus(200);

        $booking = Booking::where('user_id', $this->customer->id)->first();
        $this->assertEquals(700000, $booking->gross_price);
        $this->assertEquals(50, $booking->points_used);
        $this->assertEquals(50000, $booking->point_discount_amount);
        $this->assertEquals(650000, $booking->price); // 700k - 50k
    }

    public function test_multi_treatment_booking_preselects_all_items_in_pos(): void
    {
        $date = now()->addDays(2)->format('Y-m-d');
        $booking = Booking::create([
            'booking_code' => 'APT-MULTI-TEST',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatmentA->id,
            'booking_date' => $date,
            'booking_time' => '10:00',
            'duration_minutes' => 105,
            'status' => 'confirmed',
            'gross_price' => 700000,
            'price' => 700000,
            'payment_status' => 'unpaid',
        ]);

        $booking->items()->createMany([
            [
                'item_id' => $this->treatmentA->id,
                'item_name_snapshot' => $this->treatmentA->name,
                'price' => 250000,
                'duration_minutes' => 60,
            ],
            [
                'item_id' => $this->treatmentB->id,
                'item_name_snapshot' => $this->treatmentB->name,
                'price' => 450000,
                'duration_minutes' => 45,
            ],
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.pos', ['booking_id' => $booking->id]));

        $response->assertStatus(200);
        $response->assertSee('APT-MULTI-TEST');
        $response->assertSee('Hydra Facial Glow');
        $response->assertSee('Laser Black Doll Carbon');
    }

    public function test_patient_can_book_treatments_with_optional_products(): void
    {
        $prodCategory = Category::create([
            'name' => 'Skincare Homecare',
            'slug' => 'skincare-homecare',
            'type' => 'product',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $prodCategory->id,
            'name' => 'Brightening Sunscreen SPF 50',
            'slug' => 'brightening-sunscreen-spf-50',
            'type' => 'product',
            'normal_price' => 120000,
            'stock' => 15,
            'size' => '30 ml',
            'status' => 'active',
        ]);

        $date = now()->addDays(2)->format('Y-m-d');
        $time = '15:00';

        $payload = [
            'treatment_ids' => [$this->treatmentA->id],
            'products' => [
                ['id' => $product->id, 'quantity' => 2],
            ],
            'date' => $date,
            'time' => $time,
            'name' => $this->customer->name,
            'whatsapp' => $this->customer->phone,
            'email' => $this->customer->email,
            'notes' => 'Mau beli sunscreen juga untuk perawatan rumah.',
            'points_used' => 0,
        ];

        $response = $this->actingAs($this->customer)->postJson('/booking', $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $booking = Booking::where('user_id', $this->customer->id)->latest('id')->first();
        $this->assertNotNull($booking);

        // Price: Treatment Rp 250.000 + 2 * Product Rp 120.000 = Rp 490.000
        $this->assertEquals(490000, $booking->gross_price);
        $this->assertEquals(490000, $booking->price);

        // Duration: Only counts treatment duration (60 minutes), product adds 0 minutes
        $this->assertEquals(60, $booking->duration_minutes);

        // Verify items
        $this->assertEquals(2, $booking->items()->count());
        $this->assertDatabaseHas('booking_items', [
            'booking_id' => $booking->id,
            'item_id' => $this->treatmentA->id,
            'item_type' => 'treatment',
            'item_name_snapshot' => 'Hydra Facial Glow',
            'quantity' => 1,
            'price' => 250000,
            'duration_minutes' => 60,
        ]);
        $this->assertDatabaseHas('booking_items', [
            'booking_id' => $booking->id,
            'item_id' => $product->id,
            'item_type' => 'product',
            'item_name_snapshot' => 'Brightening Sunscreen SPF 50',
            'quantity' => 2,
            'price' => 120000,
            'duration_minutes' => 0,
        ]);
    }

    public function test_booking_is_successful_without_selecting_any_product(): void
    {
        $date = now()->addDays(2)->format('Y-m-d');
        $time = '16:00';

        $payload = [
            'treatment_ids' => [$this->treatmentA->id],
            'products' => [], // Optional, empty
            'date' => $date,
            'time' => $time,
            'name' => $this->customer->name,
            'whatsapp' => $this->customer->phone,
            'email' => $this->customer->email,
            'points_used' => 0,
        ];

        $response = $this->actingAs($this->customer)->postJson('/booking', $payload);

        $response->assertStatus(200);

        $booking = Booking::where('user_id', $this->customer->id)->latest('id')->first();
        $this->assertEquals(250000, $booking->gross_price);
        $this->assertEquals(60, $booking->duration_minutes);
        $this->assertEquals(1, $booking->items()->count());
        $this->assertEquals('treatment', $booking->items()->first()->item_type);
    }
}
