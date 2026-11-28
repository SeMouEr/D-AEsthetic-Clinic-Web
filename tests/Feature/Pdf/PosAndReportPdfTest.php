<?php

namespace Tests\Feature\Pdf;

use App\Models\Booking;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductTransaction;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosAndReportPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    private User $customerA;

    private User $customerB;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed basic operational settings
        Setting::set('clinic_name', "D'AEsthetic Clinic by dr. Eny");
        Setting::set('doctor_in_charge', 'dr. Ummi Hani');
        Setting::set('clinic_address', 'Ruko Orchard Park, Blok I-9, Batam Centre');
        Setting::set('clinic_phone', '082322999336');
        Setting::set('clinic_whatsapp', '082322999336');
        Setting::set('clinic_email', 'daestheticclinicbydreny@gmail.com');
        Setting::set('receipt_footer_note', 'Terima kasih atas kunjungan Anda.');

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->owner = User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->customerA = User::factory()->create([
            'role' => 'customer',
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->customerB = User::factory()->create([
            'role' => 'customer',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    /**
     * Helper to create a complete mock order with items.
     */
    private function createSampleOrder(User $customer, string $orderCode = 'ORD-20261018-001'): Order
    {
        $treatmentItem = Item::create([
            'name' => 'Laser Black Doll Express',
            'slug' => 'laser-black-doll-express-'.uniqid(),
            'type' => 'treatment',
            'normal_price' => 250000,
            'status' => 'active',
        ]);

        $productItem = Item::create([
            'name' => 'Acne Daily Serum 20ml',
            'slug' => 'acne-daily-serum-'.uniqid(),
            'type' => 'product',
            'normal_price' => 125000,
            'stock' => 20,
            'status' => 'active',
        ]);

        $order = Order::create([
            'order_code' => $orderCode,
            'user_id' => $customer->id,
            'customer_type' => 'member',
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone ?? '081234567890',
            'customer_email' => $customer->email,
            'source' => 'booking',
            'subtotal' => 375000,
            'discount_amount' => 25000,
            'points_used' => 10,
            'point_discount_amount' => 10000,
            'total_amount' => 340000,
            'points_earned' => 34,
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'paid_at' => Carbon::now(),
            'cashier_id' => $this->admin->id,
            'notes' => 'Catatan tes kasir POS',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'item_id' => $treatmentItem->id,
            'item_type' => 'treatment',
            'item_name_snapshot' => $treatmentItem->name,
            'quantity' => 1,
            'unit_price' => 250000,
            'subtotal' => 250000,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'item_id' => $productItem->id,
            'item_type' => 'product',
            'item_name_snapshot' => $productItem->name,
            'quantity' => 1,
            'unit_price' => 125000,
            'subtotal' => 125000,
        ]);

        return $order;
    }

    /**
     * 1. Admin dan Owner dapat mengunduh nota PDF transaksi POS (A5 Potret).
     */
    public function test_admin_and_owner_can_download_pos_receipt_pdf(): void
    {
        $order = $this->createSampleOrder($this->customerA, 'ORD-ADM-001');

        // Test as Admin
        $responseAdmin = $this->actingAs($this->admin)->get(route('admin.orders.receipt.pdf', $order->id));
        $responseAdmin->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $responseAdmin->headers->get('Content-Type'));
        $this->assertStringContainsString('nota-ord-adm-001.pdf', (string) $responseAdmin->headers->get('Content-Disposition'));

        // Test as Owner
        $responseOwner = $this->actingAs($this->owner)->get(route('admin.orders.receipt.pdf', $order->id));
        $responseOwner->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $responseOwner->headers->get('Content-Type'));
    }

    /**
     * 2. Pasien dapat mengunduh nota transaksi miliknya sendiri via rute customer (Opsi B).
     */
    public function test_customer_can_download_their_own_order_receipt_pdf(): void
    {
        $orderA = $this->createSampleOrder($this->customerA, 'ORD-CUST-A01');

        $response = $this->actingAs($this->customerA)->get(route('customer.orders.receipt.pdf', $orderA->id));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('nota-ord-cust-a01.pdf', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * 3. Pasien DILARANG mengunduh nota pasien lain (Proteksi IDOR 403 Forbidden).
     */
    public function test_customer_cannot_download_other_customer_receipt_pdf_idor_protection(): void
    {
        $orderB = $this->createSampleOrder($this->customerB, 'ORD-CUST-B01');

        // Customer A mencoba download order B
        $response = $this->actingAs($this->customerA)->get(route('customer.orders.receipt.pdf', $orderB->id));
        $response->assertForbidden();
    }

    /**
     * 4. Guest dilarang mengakses rute nota kasir dan laporan penjualan (Redirect ke Login).
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $order = $this->createSampleOrder($this->customerA, 'ORD-GUEST-01');

        $this->get(route('admin.orders.receipt.pdf', $order->id))->assertRedirect(route('login'));
        $this->get(route('admin.reports.sales.pdf'))->assertRedirect(route('login'));
        $this->get(route('customer.orders.receipt.pdf', $order->id))->assertRedirect(route('login'));
    }

    /**
     * 5. Customer dilarang mengakses rute admin nota kasir dan laporan penjualan (403 Forbidden).
     */
    public function test_customer_cannot_access_admin_pdf_routes(): void
    {
        $order = $this->createSampleOrder($this->customerA, 'ORD-AUTH-01');

        $this->actingAs($this->customerA)
            ->get(route('admin.orders.receipt.pdf', $order->id))
            ->assertForbidden();

        $this->actingAs($this->customerA)
            ->get(route('admin.reports.sales.pdf'))
            ->assertForbidden();
    }

    /**
     * 6. Admin dan Owner dapat mengunduh Laporan Penjualan Resmi PDF (A4 Lanskap).
     */
    public function test_admin_and_owner_can_download_sales_report_pdf(): void
    {
        $now = Carbon::now();

        $treatment = Item::create([
            'name' => 'Facial Deep Cleansing',
            'slug' => 'facial-deep-cleansing-'.uniqid(),
            'type' => 'treatment',
            'normal_price' => 150000,
            'status' => 'active',
        ]);

        // Buat data booking lunas
        Booking::create([
            'booking_code' => 'APT-RPT-001',
            'transaction_code' => 'TX-APT-001',
            'user_id' => $this->customerA->id,
            'customer_name' => $this->customerA->name,
            'customer_phone' => '08123456789',
            'item_id' => $treatment->id,
            'booking_date' => $now->toDateString(),
            'booking_time' => '10:00:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'price' => 150000,
            'paid_at' => $now,
        ]);

        $product = Item::create([
            'name' => 'Sunscreen SPF 50',
            'slug' => 'sunscreen-spf-50-'.uniqid(),
            'type' => 'product',
            'normal_price' => 85000,
            'stock' => 10,
            'status' => 'active',
        ]);

        // Buat data produk transaksi lunas
        ProductTransaction::create([
            'transaction_code' => 'TX-PRD-001',
            'user_id' => $this->customerB->id,
            'item_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 85000,
            'total_price' => 170000,
            'payment_status' => 'paid',
            'payment_method' => 'transfer',
            'paid_at' => $now,
            'admin_id' => $this->admin->id,
        ]);

        // Test unduh laporan periode bulan ini
        $responseAdmin = $this->actingAs($this->admin)->get(route('admin.reports.sales.pdf', ['period' => 'month']));
        $responseAdmin->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $responseAdmin->headers->get('Content-Type'));
        $this->assertStringContainsString('laporan-penjualan-', (string) $responseAdmin->headers->get('Content-Disposition'));

        // Test unduh laporan periode hari ini as Owner
        $responseOwner = $this->actingAs($this->owner)->get(route('admin.reports.sales.pdf', ['period' => 'today']));
        $responseOwner->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $responseOwner->headers->get('Content-Type'));
    }
}
