<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Item;
use App\Models\ItemBatch;
use App\Models\MembershipTier;
use App\Models\PointTransaction;
use App\Models\ProductTransaction;
use App\Models\User;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AdminExcelExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_can_export_inventory_to_native_xlsx(): void
    {
        $item = Item::create([
            'name' => 'Serum Niacinamide Glowing',
            'slug' => 'serum-niacinamide-glowing',
            'type' => 'product',
            'inventory_type' => 'retail',
            'unit' => 'Botol',
            'normal_price' => 180000,
            'stock' => 25,
            'status' => 'active',
        ]);

        ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'SERUM-EXP-2027',
            'stock' => 25,
            'initial_stock' => 25,
            'expired_date' => Carbon::parse('2027-10-01'),
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.inventory.export', ['format' => 'xlsx']));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('Content-Type')
        );
        $this->assertStringContainsString(
            '.xlsx',
            (string) $response->headers->get('Content-Disposition')
        );

        // Verify exported Excel omits deprecated SKU column
        $spreadsheet = app(InventoryService::class)->exportToExcel();
        $sheet = $spreadsheet->getActiveSheet();
        $sheetValues = [];
        foreach ($sheet->toArray() as $row) {
            foreach ($row as $cell) {
                if (is_string($cell)) {
                    $sheetValues[] = $cell;
                }
            }
        }
        $this->assertContains('Nama Barang / Produk', $sheetValues);
        $this->assertNotContains('SKU / Kode', $sheetValues);
    }

    public function test_admin_can_export_all_six_reports_to_native_xlsx(): void
    {
        $tier = MembershipTier::create([
            'name' => 'Gold',
            'min_lifetime_points' => 200,
            'discount_percentage' => 10,
        ]);

        $customer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Patient Excel Test',
            'membership_tier_id' => $tier->id,
            'created_at' => Carbon::now()->subDays(2),
        ]);

        $treatment = Item::create([
            'name' => 'Laser Rejuvenation',
            'slug' => 'laser-rejuvenation',
            'type' => 'treatment',
            'normal_price' => 500000,
            'status' => 'active',
        ]);

        Booking::create([
            'booking_code' => 'APT-EXCEL-001',
            'user_id' => $customer->id,
            'item_id' => $treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '11:00',
            'status' => 'confirmed',
            'price' => 500000,
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'paid_at' => Carbon::now(),
        ]);

        $product = Item::create([
            'name' => 'Sunscreen SPF 50',
            'slug' => 'sunscreen-spf-50',
            'type' => 'product',
            'inventory_type' => 'retail',
            'normal_price' => 120000,
            'stock' => 10,
            'status' => 'active',
        ]);

        ProductTransaction::create([
            'transaction_code' => 'TRX-EXCEL-001',
            'user_id' => $customer->id,
            'item_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 120000,
            'total_price' => 240000,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'paid_at' => Carbon::now(),
        ]);

        PointTransaction::create([
            'user_id' => $customer->id,
            'amount' => 100,
            'direction' => 'credit',
            'type' => 'treatment',
            'description' => 'Bonus Treatment',
            'created_by' => 'Admin',
        ]);

        PointTransaction::create([
            'user_id' => $customer->id,
            'amount' => 20,
            'direction' => 'debit',
            'type' => 'redemption',
            'reference_type' => 'checkout_redemption',
            'description' => 'Redemption test',
            'created_by' => 'Admin',
        ]);

        $types = ['bookings', 'payments', 'products', 'customers', 'points', 'point_redemptions'];

        foreach ($types as $type) {
            $response = $this->actingAs($this->admin)->get(route('admin.reports.export', [
                'type' => $type,
                'period' => 'month',
                'format' => 'xlsx',
            ]));

            $response->assertOk();
            $this->assertStringContainsString(
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                (string) $response->headers->get('Content-Type'),
                "Failed asserting xlsx Content-Type on report [{$type}]."
            );
            $this->assertStringContainsString(
                "laporan_{$type}_",
                (string) $response->headers->get('Content-Disposition'),
                "Failed asserting filename on report [{$type}]."
            );
            $this->assertStringContainsString(
                '.xlsx',
                (string) $response->headers->get('Content-Disposition')
            );
        }
    }

    public function test_admin_and_owner_can_export_customers_to_xlsx_and_csv_with_filters(): void
    {
        $goldTier = MembershipTier::create([
            'name' => 'Gold',
            'slug' => 'gold',
            'min_lifetime_points' => 500,
            'points_multiplier' => 1.5,
        ]);
        $bronzeTier = MembershipTier::create([
            'name' => 'Bronze',
            'slug' => 'bronze',
            'min_lifetime_points' => 0,
            'points_multiplier' => 1.0,
        ]);

        $goldCustomer = User::factory()->create([
            'name' => 'Pasien Emas',
            'email' => 'emas@example.com',
            'phone' => '0811111111',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $goldTier->id,
            'available_points' => 120,
            'lifetime_points' => 700,
        ]);
        $bronzeCustomer = User::factory()->create([
            'name' => 'Pasien Perunggu',
            'email' => 'perunggu@example.com',
            'phone' => '0822222222',
            'role' => 'customer',
            'status' => 'inactive',
            'membership_tier_id' => $bronzeTier->id,
            'available_points' => 10,
            'lifetime_points' => 10,
        ]);

        // Page toolbar renders active export URL (not inert button)
        $this->actingAs($this->admin)
            ->get(route('admin.customers'))
            ->assertOk()
            ->assertSee(route('admin.customers.export'), false)
            ->assertSee('Ekspor Excel (.xlsx)');

        // Customer role blocked (403)
        $this->actingAs($goldCustomer)
            ->get(route('admin.customers.export'))
            ->assertForbidden();

        // Filtered XLSX export for Gold + Active
        $xlsxResp = $this->actingAs($this->admin)->get(route('admin.customers.export', [
            'tier' => 'Gold',
            'status' => 'Active',
            'format' => 'xlsx',
        ]));
        $xlsxResp->assertOk();
        $xlsxBinary = $xlsxResp->streamedContent();
        $this->assertStringStartsWith('PK', $xlsxBinary);

        $tmpPath = tempnam(sys_get_temp_dir(), 'cust_').'.xlsx';
        file_put_contents($tmpPath, $xlsxBinary);
        try {
            $spreadsheet = IOFactory::load($tmpPath);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('Pasien Emas', $sheet->getCell('C7')->getValue());
            $this->assertSame('', (string) $sheet->getCell('C8')->getValue());
        } finally {
            @unlink($tmpPath);
        }

        // Filtered CSV export for search
        $csvResp = $this->actingAs($this->admin)->get(route('admin.customers.export', [
            'search' => 'Perunggu',
            'format' => 'csv',
        ]));
        $csvResp->assertOk();
        $csvContent = $csvResp->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('Pasien Perunggu', $csvContent);
        $this->assertStringNotContainsString('Pasien Emas', $csvContent);
    }

    public function test_owner_can_export_internal_staff_to_xlsx_and_csv_while_admin_is_forbidden(): void
    {
        $owner = User::factory()->create([
            'name' => 'Pemilik Klinik Utama',
            'email' => 'owner-export@example.com',
            'role' => 'owner',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.export'))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee(route('admin.users.export'), false)
            ->assertSee('Ekspor Excel (.xlsx)');

        $xlsxResp = $this->actingAs($owner)->get(route('admin.users.export', [
            'sort' => 'name_asc',
            'format' => 'xlsx',
        ]));
        $xlsxResp->assertOk();
        $xlsxBinary = $xlsxResp->streamedContent();
        $this->assertStringStartsWith('PK', $xlsxBinary);

        $tmpPath = tempnam(sys_get_temp_dir(), 'usr_').'.xlsx';
        file_put_contents($tmpPath, $xlsxBinary);
        try {
            $sheet = IOFactory::load($tmpPath)->getActiveSheet();
            $this->assertSame('Nama Lengkap', $sheet->getCell('B6')->getValue());
            $this->assertSame('Status Akun', $sheet->getCell('F6')->getValue());
        } finally {
            @unlink($tmpPath);
        }

        $csvResp = $this->actingAs($owner)->get(route('admin.users.export', [
            'search' => 'owner-export@example.com',
            'format' => 'csv',
        ]));
        $csvResp->assertOk();
        $csvContent = $csvResp->streamedContent();
        $this->assertStringContainsString('Pemilik Klinik Utama', $csvContent);
        $this->assertStringNotContainsString($this->admin->email, $csvContent);
    }

    public function test_booking_whatsapp_cta_renders_anchor_and_settings_logo_favicon_match_raster_rules(): void
    {
        Storage::fake('public');

        // Booking page renders WhatsApp button as <a> anchor (never inert <button>)
        $this->get(route('booking'))
            ->assertOk()
            ->assertSee('<a', false)
            ->assertSee('x-bind:href="whatsappUrl"', false)
            ->assertSee('Konfirmasi via WhatsApp');

        // Settings page shows accurate PNG/JPG/WebP description and enforces matching rules
        $owner = User::factory()->create(['role' => 'owner', 'status' => 'active']);
        $this->actingAs($owner)
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Format PNG, JPG, atau WebP (Maks. 2MB)')
            ->assertSee('Format PNG, JPG, atau WebP (Maks. 1MB)');

        $basePayload = [
            'clinic_name' => "D'Aesthetic Clinic",
            'doctor_in_charge' => 'dr. Ummi Hani',
            'clinic_address' => 'Batam Centre',
            'opening_hour' => '09:00',
            'closing_hour' => '18:00',
            'booking_interval' => '30',
            'about_badge' => 'Klinik Resmi',
            'about_title' => 'Tentang Kami',
            'about_description' => 'Deskripsi klinik.',
            'about_vision_title' => 'Visi',
            'about_vision' => 'Visi klinik.',
            'about_mission_title' => 'Misi',
            'about_mission' => 'Misi klinik.',
            'about_facilities_title' => 'Fasilitas',
            'about_facilities_description' => 'Fasilitas nyaman.',
            'about_location_eyebrow' => 'Lokasi',
            'about_location_title' => 'Batam',
            'about_location_description' => 'Ruko Orchard Park.',
            'about_social_label' => 'Sosial',
            'about_reservation_cta' => 'Reservasi',
            'about_whatsapp_cta' => 'WhatsApp',
        ];

        $this->actingAs($owner)
            ->post(route('admin.settings.update'), array_merge($basePayload, [
                'clinic_logo' => UploadedFile::fake()->image('logo.png', 200, 200),
                'clinic_favicon' => UploadedFile::fake()->image('favicon.png', 64, 64),
            ]))
            ->assertRedirect(route('admin.settings'));

        $this->actingAs($owner)
            ->post(route('admin.settings.update'), array_merge($basePayload, [
                'clinic_favicon' => UploadedFile::fake()->create('favicon.ico', 5, 'image/x-icon'),
            ]))
            ->assertSessionHasErrors('clinic_favicon');
    }
}
