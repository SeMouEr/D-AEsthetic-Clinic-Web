<?php

namespace Tests\Feature\Audit;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Item;
use App\Models\MembershipTier;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFunctionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    private User $customer;

    private Item $treatmentItem;

    private Item $productItem;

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
        Setting::set('loyalty_points_per_idr', 10000);
        Setting::set('loyalty_points_reward', 1);
        Setting::set('point_exchange_rate', 1000);
        Setting::set('point_redemption_enabled', true);

        $this->admin = User::factory()->create([
            'name' => 'Admin Clinic',
            'email' => 'admin@clinic.com',
            'role' => 'admin',
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->owner = User::factory()->create([
            'name' => 'dr. Eny Owner',
            'email' => 'owner@clinic.com',
            'role' => 'owner',
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Melati Putri',
            'email' => 'melati@example.com',
            'phone' => '081299998888',
            'role' => 'customer',
            'status' => 'active',
            'available_points' => 100,
            'lifetime_points' => 100,
            'must_change_password' => false,
        ]);

        $category = Category::create([
            'name' => 'Facial Care',
            'slug' => 'facial-care',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $this->treatmentItem = Item::create([
            'name' => 'Laser Rejuvenation',
            'slug' => 'laser-rejuvenation',
            'type' => 'treatment',
            'category_id' => $category->id,
            'normal_price' => 500000,
            'duration_minutes' => 45,
            'status' => 'active',
        ]);

        $this->productItem = Item::create([
            'name' => 'Acne Soothing Gel',
            'slug' => 'acne-soothing-gel',
            'type' => 'product',
            'normal_price' => 120000,
            'stock' => 20,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_access_operational_pages(): void
    {
        $this->actingAs($this->admin);

        $routes = [
            'admin.dashboard',
            'admin.bookings',
            'admin.pos',
            'admin.orders',
            'admin.products.index',
            'admin.inventory',
            'admin.events.index',
            'admin.memberships',
            'admin.points',
            'admin.team-members.index',
            'admin.gallery.index',
            'admin.faq.index',
            'admin.testimonials.index',
            'admin.reports',
            'admin.customers',
        ];

        foreach ($routes as $route) {
            $response = $this->get(route($route));
            $response->assertStatus(200, "Failed asserting status 200 on route: {$route}");
        }
    }

    public function test_admin_is_strictly_forbidden_from_owner_only_features(): void
    {
        $this->actingAs($this->admin);

        $ownerOnlyRoutes = [
            'admin.automation.index',
            'admin.analytics',
            'admin.audit.logs',
            'admin.users',
            'admin.settings',
            'admin.settings.whatsapp',
            'admin.settings.loyalty',
        ];

        foreach ($ownerOnlyRoutes as $route) {
            $response = $this->get(route($route));
            $response->assertStatus(403, "Admin should be forbidden (403) from accessing owner route: {$route}");
        }
    }

    public function test_owner_can_access_all_owner_only_features(): void
    {
        $this->actingAs($this->owner);

        $ownerOnlyRoutes = [
            'admin.automation.index',
            'admin.analytics',
            'admin.audit.logs',
            'admin.users',
            'admin.settings',
            'admin.settings.whatsapp',
            'admin.settings.loyalty',
        ];

        foreach ($ownerOnlyRoutes as $route) {
            $response = $this->get(route($route));
            $response->assertStatus(200, "Owner should have full access (200) to route: {$route}");
        }
    }

    public function test_pos_cashier_walkin_guest_order_processing(): void
    {
        $this->actingAs($this->admin);

        $payload = [
            'customer_type' => 'guest',
            'customer_name' => 'Budi Walkin',
            'customer_phone' => '081234567899',
            'payment_method' => 'cash',
            'paid_amount_received' => 500000,
            'points_used' => 0,
            'items' => [
                [
                    'item_id' => $this->treatmentItem->id,
                    'quantity' => 1,
                    'assigned_staff_id' => null,
                ],
            ],
        ];

        $response = $this->post(route('admin.pos.store'), $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'customer_type' => 'guest',
            'customer_name' => 'Budi Walkin',
            'customer_phone' => '081234567899',
            'subtotal' => 500000,
            'total_amount' => 500000,
            'payment_status' => 'paid',
        ]);
    }

    public function test_pos_cashier_validation_rejects_empty_and_zero_quantity(): void
    {
        $this->actingAs($this->admin);

        // Kuantitas nol
        $invalidPayload = [
            'customer_type' => 'guest',
            'customer_name' => 'Budi Walkin',
            'customer_phone' => '081234567899',
            'payment_method' => 'cash',
            'paid_amount_received' => 500000,
            'items' => [
                [
                    'item_id' => $this->treatmentItem->id,
                    'quantity' => 0,
                ],
            ],
        ];

        $response = $this->post(route('admin.pos.store'), $invalidPayload);
        $response->assertSessionHasErrors();
    }

    public function test_booking_status_transitions_and_adding_items(): void
    {
        $this->actingAs($this->admin);

        $booking = Booking::create([
            'booking_code' => 'BOOK-ADMIN-001',
            'user_id' => $this->customer->id,
            'guest_name' => $this->customer->name,
            'guest_phone' => $this->customer->phone,
            'guest_email' => $this->customer->email,
            'item_id' => $this->treatmentItem->id,
            'booking_date' => Carbon::now()->addDays(1)->format('Y-m-d'),
            'booking_time' => '14:00',
            'duration_minutes' => 45,
            'status' => 'pending',
            'gross_price' => 500000,
            'price' => 500000,
            'payment_status' => 'unpaid',
        ]);

        // 1. Konfirmasi booking
        $confirmResponse = $this->post(route('admin.bookings.confirm', $booking->id));
        $confirmResponse->assertSessionHas('success');
        $booking->refresh();
        $this->assertEquals('confirmed', strtolower($booking->status));

        // 2. Tambah item add-on (produk Acne Soothing Gel)
        $addItemResponse = $this->post(route('admin.bookings.items.store', $booking->id), [
            'item_id' => $this->productItem->id,
            'quantity' => 1,
        ]);
        $addItemResponse->assertSessionHas('success');

        // 3. Selesaikan booking
        $completeResponse = $this->post(route('admin.bookings.complete', $booking->id));
        $completeResponse->assertSessionHas('success');
        $booking->refresh();
        $this->assertEquals('completed', strtolower($booking->status));
    }

    public function test_admin_can_adjust_customer_points(): void
    {
        $this->actingAs($this->admin);

        $initialPoints = $this->customer->available_points;

        $response = $this->post(route('admin.points.adjust'), [
            'user_id' => $this->customer->id,
            'amount' => 50,
            'type' => 'add',
            'reason' => 'Bonus promo referral manual oleh admin',
        ]);

        $response->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertEquals($initialPoints + 50, $this->customer->available_points);
    }

    public function test_reports_and_inventory_export_csv(): void
    {
        $this->actingAs($this->admin);

        // Ekspor laporan transaksi penjualan
        $reportExport = $this->get(route('admin.reports.export'));
        $reportExport->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $reportExport->headers->get('Content-Type'));

        // Ekspor stok inventori
        $inventoryExport = $this->get(route('admin.inventory.export'));
        $inventoryExport->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $inventoryExport->headers->get('Content-Type'));
    }

    public function test_owner_can_toggle_customer_suspension_status(): void
    {
        $this->actingAs($this->owner);

        $toggleResponse = $this->patch(route('admin.customers.toggle-status', $this->customer->id));
        $toggleResponse->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertEquals('inactive', $this->customer->status);
    }
}
