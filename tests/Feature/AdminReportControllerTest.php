<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Item;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PointTransaction;
use App\Models\ProductTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_reports_by_custom_dates_and_export_links_keep_the_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'role' => 'customer',
            'created_at' => '2026-09-15 10:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports', [
            'period' => 'custom',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
        ]));

        $response->assertOk()
            ->assertSee('Periode Kustom')
            ->assertSee('value="2026-09-01"', false)
            ->assertSee('value="2026-09-30"', false)
            ->assertSee('Pendaftaran Member')
            ->assertSee('name="type"', false)
            ->assertSee('name="start_date" value="2026-09-01"', false)
            ->assertSee('name="end_date" value="2026-09-30"', false)
            ->assertSee('value="custom"', false);
    }

    public function test_seven_day_filter_uses_booking_time_while_completed_count_uses_treatment_date(): void
    {
        $this->travelTo('2026-09-20 12:00:00');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $treatment = $this->item('treatment', 'Treatment Filter', 'treatment-filter');

        $insidePeriod = Booking::create([
            'booking_code' => 'APT-202609-1002',
            'user_id' => $customer->id,
            'item_id' => $treatment->id,
            'booking_date' => '2026-09-19',
            'booking_time' => '10:00',
            'status' => 'completed',
            'price' => 100000,
        ]);
        $insidePeriod->forceFill(['created_at' => '2026-09-14 00:00:00'])->save();

        $outsidePeriod = Booking::create([
            'booking_code' => 'APT-202609-1003',
            'user_id' => $customer->id,
            'item_id' => $treatment->id,
            'booking_date' => '2026-09-19',
            'booking_time' => '11:00',
            'status' => 'completed',
            'price' => 100000,
        ]);
        $outsidePeriod->forceFill(['created_at' => '2026-09-13 23:59:59'])->save();

        $response = $this->actingAs($admin)->get(route('admin.reports', ['period' => '7_days']));

        $response->assertViewHas('stats', fn (array $stats): bool => $stats['total_bookings'] === 1
            && $stats['completed_bookings'] === 2);
    }

    public function test_report_filter_rejects_a_custom_range_with_end_before_start(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->from(route('admin.reports'))->get(route('admin.reports', [
            'period' => 'custom',
            'start_date' => '2026-09-30',
            'end_date' => '2026-09-01',
        ]));

        $response->assertRedirect(route('admin.reports'))
            ->assertSessionHasErrors('end_date');
    }

    public function test_payments_csv_includes_treatment_and_product_transactions_within_the_selected_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer', 'name' => '=Formula Patient']);
        $treatment = $this->item('treatment', 'Hydra Facial', 'hydra-facial');
        $product = $this->item('product', 'Vitamin C Serum', 'vitamin-c-serum');

        $booking = Booking::create([
            'booking_code' => 'APT-202609-1001',
            'user_id' => $customer->id,
            'item_id' => $treatment->id,
            'booking_date' => '2026-09-20',
            'booking_time' => '10:00',
            'status' => 'completed',
            'price' => 399000,
            'payment_status' => 'paid',
            'payment_method' => 'QRIS',
            'paid_at' => '2026-09-20 11:00:00',
        ]);
        $booking->forceFill(['created_at' => '2026-08-20 09:00:00'])->save();

        ProductTransaction::create([
            'transaction_code' => 'TRX-PRD-202609-1001',
            'user_id' => $customer->id,
            'item_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 125000,
            'total_price' => 250000,
            'payment_status' => 'paid',
            'payment_method' => 'Cash',
            'paid_at' => '2026-09-25 12:30:00',
        ]);

        ProductTransaction::create([
            'transaction_code' => 'TRX-PRD-202608-1001',
            'item_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 125000,
            'total_price' => 125000,
            'payment_status' => 'paid',
            'payment_method' => 'Cash',
            'paid_at' => '2026-08-25 12:30:00',
        ]);

        $fallbackTransaction = ProductTransaction::create([
            'transaction_code' => 'TRX-PRD-202609-1002',
            'item_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 50000,
            'total_price' => 50000,
            'payment_status' => 'paid',
            'payment_method' => 'Cash',
        ]);
        $fallbackTransaction->forceFill(['created_at' => '2026-09-26 12:30:00'])->save();

        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'type' => 'payments',
            'period' => 'custom',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
        ]));

        $response->assertOk()->assertDownload('laporan_payments_2026-09-01_2026-09-30.csv');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('APT-202609-1001', $csv);
        $this->assertStringContainsString('TRX-PRD-202609-1001', $csv);
        $this->assertStringContainsString('TRX-PRD-202609-1002', $csv);
        $this->assertStringNotContainsString('TRX-PRD-202608-1001', $csv);
        $this->assertStringContainsString("'=Formula Patient", $csv);
        $this->assertStringContainsString('Vitamin C Serum', $csv);
    }

    public function test_each_remaining_report_type_exports_its_matching_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tier = MembershipTier::create([
            'name' => 'Silver',
            'min_lifetime_points' => 100,
            'discount_percentage' => 5,
        ]);
        $customer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Member Export',
            'membership_tier_id' => $tier->id,
            'created_at' => '2026-09-10 10:00:00',
        ]);
        $item = $this->item('product', 'Export Product', 'export-product');
        $treatment = $this->item('treatment', 'Export Treatment', 'export-treatment');

        $booking = Booking::create([
            'booking_code' => 'APT-202609-EXPORT',
            'user_id' => $customer->id,
            'item_id' => $treatment->id,
            'booking_date' => '2026-09-20',
            'booking_time' => '10:00',
            'status' => 'confirmed',
            'price' => 300000,
        ]);
        $booking->forceFill(['created_at' => '2026-09-18 10:00:00'])->save();

        PointTransaction::create([
            'user_id' => $customer->id,
            'amount' => 75,
            'direction' => 'credit',
            'type' => 'treatment',
            'description' => 'Treatment selesai',
            'created_by' => 'Admin',
            'created_at' => '2026-09-12 09:00:00',
        ]);

        PointTransaction::create([
            'user_id' => $customer->id,
            'amount' => 50,
            'direction' => 'debit',
            'type' => 'redemption',
            'reference_type' => 'checkout_redemption',
            'description' => 'Potongan poin checkout',
            'created_by' => 'Admin',
            'created_at' => '2026-09-15 12:00:00',
        ]);

        ProductTransaction::create([
            'transaction_code' => 'TRX-PRD-EXPORT-01',
            'user_id' => $customer->id,
            'item_id' => $item->id,
            'quantity' => 3,
            'unit_price' => 50000,
            'total_price' => 150000,
            'payment_status' => 'paid',
            'paid_at' => '2026-09-18 14:00:00',
        ]);

        $this->actingAs($admin);

        foreach ([
            'bookings' => ['Kode Booking', 'APT-202609-EXPORT'],
            'products' => ['Kode Transaksi', 'Export Product', '150000'],
            'customers' => ['ID Member', 'Member Export', 'Silver'],
            'points' => ['ID Transaksi', 'Treatment selesai', '75'],
            'point_redemptions' => ['Waktu Transaksi', 'Member Export', '50'],
        ] as $type => $expectedCsvValues) {
            $response = $this->get(route('admin.reports.export', [
                'type' => $type,
                'period' => 'custom',
                'start_date' => '2026-09-01',
                'end_date' => '2026-09-30',
            ]));

            $response->assertOk()->assertDownload();
            $csv = $response->streamedContent();

            foreach ($expectedCsvValues as $expectedValue) {
                $this->assertStringContainsString($expectedValue, $csv, "Missing [{$expectedValue}] from {$type} CSV.");
            }
        }
    }

    public function test_export_rejects_unknown_report_type_and_invalid_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->from(route('admin.reports'))
            ->get(route('admin.reports.export', ['type' => 'not-a-report']))
            ->assertRedirect(route('admin.reports'))
            ->assertSessionHasErrors('type');

        $this->from(route('admin.reports'))
            ->get(route('admin.reports.export', ['type' => 'bookings', 'period' => 'unsupported']))
            ->assertRedirect(route('admin.reports'))
            ->assertSessionHasErrors('period');
    }

    public function test_admin_can_export_master_excel_with_all_sheets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $response = $this->get(route('admin.reports.export', [
            'type' => 'all',
            'format' => 'xlsx',
            'period' => 'month',
        ]));

        $response->assertOk();
        $this->assertStringContainsString('laporan_rekap_menyeluruh_klinik_', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $response->headers->get('Content-Type'));
    }

    public function test_admin_can_download_all_types_of_pdf_reports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $types = [
            'comprehensive',
            'bookings',
            'payments',
            'products',
            'customers',
            'points',
            'point_redemptions',
        ];

        foreach ($types as $type) {
            $response = $this->get(route('admin.reports.pdf', [
                'type' => $type,
                'period' => 'month',
            ]));

            $response->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'), "Failed asserting PDF content type for report type: {$type}");
        }
    }

    public function test_pos_orders_and_booking_orders_are_included_without_double_counting(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Pasien POS Report']);
        $treatment = $this->item('treatment', 'Laser Rejuve POS', 'laser-rejuve-pos');
        $product = $this->item('product', 'Serum Vit C POS', 'serum-vit-c-pos');

        // 1. Walk-in POS order (treatment 200k + product 150k = 350k)
        $walkInOrder = Order::create([
            'order_code' => 'ORD-20260915-0001',
            'user_id' => $customer->id,
            'customer_type' => 'member',
            'customer_name' => $customer->name,
            'source' => 'walk_in',
            'subtotal' => 350000,
            'discount_amount' => 0,
            'points_used' => 0,
            'point_discount_amount' => 0,
            'total_amount' => 350000,
            'payment_status' => 'paid',
            'payment_method' => 'QRIS',
            'paid_at' => '2026-09-15 10:00:00',
            'cashier_id' => $admin->id,
        ]);
        OrderItem::create([
            'order_id' => $walkInOrder->id,
            'item_id' => $treatment->id,
            'item_type' => 'treatment',
            'item_name_snapshot' => $treatment->name,
            'quantity' => 1,
            'unit_price' => 200000,
            'subtotal' => 200000,
        ]);
        OrderItem::create([
            'order_id' => $walkInOrder->id,
            'item_id' => $product->id,
            'item_type' => 'product',
            'item_name_snapshot' => $product->name,
            'quantity' => 1,
            'unit_price' => 150000,
            'subtotal' => 150000,
        ]);

        // 2. Booking paid via POS Order (treatment 300k + product 100k = 400k, should NOT double count Booking)
        $aptWithOrder = Booking::create([
            'booking_code' => 'APT-202609-2001',
            'user_id' => $customer->id,
            'item_id' => $treatment->id,
            'booking_date' => '2026-09-16',
            'booking_time' => '11:00',
            'status' => 'completed',
            'price' => 400000,
            'payment_status' => 'paid',
            'payment_method' => 'Cash',
            'paid_at' => '2026-09-16 12:00:00',
        ]);
        $aptOrder = Order::create([
            'order_code' => 'ORD-20260916-0002',
            'booking_id' => $aptWithOrder->id,
            'user_id' => $customer->id,
            'customer_type' => 'member',
            'customer_name' => $customer->name,
            'source' => 'booking',
            'subtotal' => 400000,
            'discount_amount' => 0,
            'points_used' => 0,
            'point_discount_amount' => 0,
            'total_amount' => 400000,
            'payment_status' => 'paid',
            'payment_method' => 'Cash',
            'paid_at' => '2026-09-16 12:00:00',
            'cashier_id' => $admin->id,
        ]);
        OrderItem::create([
            'order_id' => $aptOrder->id,
            'item_id' => $treatment->id,
            'item_type' => 'treatment',
            'item_name_snapshot' => $treatment->name,
            'quantity' => 1,
            'unit_price' => 300000,
            'subtotal' => 300000,
        ]);
        OrderItem::create([
            'order_id' => $aptOrder->id,
            'item_id' => $product->id,
            'item_type' => 'product',
            'item_name_snapshot' => $product->name,
            'quantity' => 1,
            'unit_price' => 100000,
            'subtotal' => 100000,
        ]);

        // 3. Standalone unconverted paid Booking (250k, no Order)
        Booking::create([
            'booking_code' => 'APT-202609-2002',
            'user_id' => $customer->id,
            'item_id' => $treatment->id,
            'booking_date' => '2026-09-17',
            'booking_time' => '13:00',
            'status' => 'completed',
            'price' => 250000,
            'payment_status' => 'paid',
            'payment_method' => 'Transfer',
            'paid_at' => '2026-09-17 14:00:00',
        ]);

        $this->actingAs($admin);

        // Total revenue = 350,000 + 400,000 + 250,000 = 1,000,000
        $indexResponse = $this->get(route('admin.reports', [
            'period' => 'custom',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
        ]));
        $indexResponse->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => (float) $stats['total_revenue'] === 1000000.0);

        $productsCsv = $this->get(route('admin.reports.export', [
            'type' => 'products',
            'period' => 'custom',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
        ]))->assertOk()->streamedContent();
        $this->assertStringContainsString('ORD-20260915-0001', $productsCsv);
        $this->assertStringContainsString('ORD-20260916-0002', $productsCsv);
        $this->assertStringContainsString('Serum Vit C POS', $productsCsv);

        $paymentsCsv = $this->get(route('admin.reports.export', [
            'type' => 'payments',
            'period' => 'custom',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
        ]))->assertOk()->streamedContent();
        $this->assertStringContainsString('ORD-20260915-0001', $paymentsCsv);
        $this->assertStringContainsString('APT-202609-2002', $paymentsCsv);
        $this->assertStringNotContainsString('APT-202609-2001', $paymentsCsv);
    }

    private function item(string $type, string $name, string $slug): Item
    {
        return Item::create([
            'type' => $type,
            'name' => $name,
            'slug' => $slug,
            'normal_price' => 250000,
            'duration_minutes' => 60,
        ]);
    }
}
