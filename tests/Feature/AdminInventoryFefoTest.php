<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemBatch;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdminInventoryFefoTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected InventoryService $inventoryService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $this->inventoryService = app(InventoryService::class);
    }

    public function test_admin_can_view_inventory_dashboard_and_table(): void
    {
        $item = Item::create([
            'name' => 'Hyaron Pre-filled Syringe',
            'slug' => 'hyaron-pre-filled-syringe',
            'type' => 'product',
            'inventory_type' => 'treatment_material',
            'unit' => 'Syringe',
            'normal_price' => 250000,
            'stock' => 15,
            'status' => 'active',
        ]);

        ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'HYA-2612',
            'stock' => 15,
            'initial_stock' => 15,
            'expired_date' => Carbon::now()->addMonths(6)->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.inventory'));

        $response->assertOk()
            ->assertSee('Laporan Total Stok Barang & Inventaris')
            ->assertSee('Hyaron Pre-filled Syringe')
            ->assertSee('Syringe')
            ->assertSee('Bahan Tindakan Medis')
            ->assertSee('HYA-2612');
    }

    public function test_inventory_category_loads_items_with_a_single_movement_query(): void
    {
        foreach (['Serum Vitamin C', 'Moisturizer Ceramide', 'Sunscreen SPF 50'] as $index => $name) {
            Item::create([
                'name' => $name,
                'slug' => 'retail-item-'.$index,
                'type' => 'product',
                'inventory_type' => 'retail',
                'unit' => 'Pcs',
                'normal_price' => 0,
                'stock' => 10,
                'status' => 'active',
            ]);
        }

        Item::create([
            'name' => 'Hyaron Pre-filled Syringe',
            'slug' => 'hyaron-performance-test',
            'type' => 'product',
            'inventory_type' => 'treatment_material',
            'unit' => 'Syringe',
            'normal_price' => 250000,
            'stock' => 5,
            'status' => 'active',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($this->admin)->get(route('admin.inventory'));

        $movementQueries = collect(DB::getQueryLog())
            ->filter(fn (array $query): bool => str_contains($query['query'], 'inventory_movements'));
        $batchQueries = collect(DB::getQueryLog())
            ->filter(fn (array $query): bool => str_contains($query['query'], 'item_batches'));
        DB::disableQueryLog();

        $response->assertOk()
            ->assertSee('Serum Vitamin C')
            ->assertSee('Moisturizer Ceramide')
            ->assertSee('Sunscreen SPF 50')
            ->assertSee('Hyaron Pre-filled Syringe')
            ->assertSee('data-inventory-type="treatment_material"', false);
        $this->assertCount(1, $movementQueries);
        $this->assertCount(1, $batchQueries);
    }

    public function test_admin_can_register_new_operational_item(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.inventory.items'), [
            'name' => 'Handscoon Nitrile S',
            'inventory_type' => 'operational',
            'unit' => 'Kotak',
            'sku' => 'BHP-001',
            'initial_stock' => 20,
            'min_stock_alert' => 5,
        ]);

        $response->assertRedirect(route('admin.inventory'));

        $item = Item::where('name', 'Handscoon Nitrile S')->first();
        $this->assertNotNull($item);
        $this->assertEquals('operational', $item->inventory_type);
        $this->assertEquals('Kotak', $item->unit);
        $this->assertEquals(20, $item->stock);
        $this->assertCount(1, $item->batches);
    }

    public function test_admin_can_record_restock_with_expiration_date(): void
    {
        $item = Item::create([
            'name' => 'Pink Glow Mesotherapy',
            'slug' => 'pink-glow-mesotherapy',
            'type' => 'product',
            'inventory_type' => 'treatment_material',
            'unit' => 'Vial',
            'normal_price' => 450000,
            'stock' => 0,
            'status' => 'active',
        ]);

        $expiredDate = Carbon::now()->addYear()->toDateString();

        $response = $this->actingAs($this->admin)->post(route('admin.inventory.stock'), [
            'item_id' => $item->id,
            'quantity' => 10,
            'expired_date' => $expiredDate,
            'batch_code' => 'PG-2027',
            'notes' => 'Faktur #PG-001',
        ]);

        $response->assertRedirect(route('admin.inventory'));

        $item->refresh();
        $this->assertEquals(10, $item->stock);

        $batch = ItemBatch::where('batch_code', 'PG-2027')->first();
        $this->assertNotNull($batch);
        $this->assertEquals(10, $batch->stock);
        $this->assertEquals($expiredDate, $batch->expired_date?->toDateString());

        $movement = InventoryMovement::where('item_id', $item->id)->where('type', 'in')->first();
        $this->assertNotNull($movement);
        $this->assertEquals(10, $movement->quantity);
    }

    public function test_fefo_deducts_from_earliest_expired_batch_first(): void
    {
        $item = Item::create([
            'name' => 'NCTF 135 HA Skin Booster',
            'slug' => 'nctf-135-ha-skin-booster',
            'type' => 'product',
            'inventory_type' => 'treatment_material',
            'unit' => 'Vial',
            'normal_price' => 600000,
            'stock' => 15,
            'status' => 'active',
        ]);

        // Batch 1: Expire in 2 months (Earliest), stock = 5
        $batch1 = ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'BATCH-EXP-EARLY',
            'stock' => 5,
            'initial_stock' => 5,
            'expired_date' => Carbon::now()->addMonths(2)->toDateString(),
            'status' => 'active',
        ]);

        // Batch 2: Expire in 14 months (Later), stock = 10
        $batch2 = ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'BATCH-EXP-LATER',
            'stock' => 10,
            'initial_stock' => 10,
            'expired_date' => Carbon::now()->addMonths(14)->toDateString(),
            'status' => 'active',
        ]);

        // Check FEFO recommendation on Item model
        $rec = $item->fefo_recommendation;
        $this->assertNotNull($rec);
        $this->assertEquals('BATCH-EXP-EARLY', $rec['batch_code']);

        // Deduct 7 units -> should exhaust Batch 1 (5 units) and take 2 units from Batch 2
        $deductions = $this->inventoryService->deductStockFefo(
            $item,
            7,
            'Tindakan treatment pasien dokter',
            'Booking',
            'APT-123',
            $this->admin
        );

        $batch1->refresh();
        $batch2->refresh();
        $item->refresh();

        $this->assertEquals(0, $batch1->stock);
        $this->assertEquals('depleted', $batch1->status);

        $this->assertEquals(8, $batch2->stock);
        $this->assertEquals('active', $batch2->status);

        $this->assertEquals(8, $item->stock);

        $this->assertCount(2, $deductions);
        $this->assertEquals('BATCH-EXP-EARLY', $deductions[0]['batch_code']);
        $this->assertEquals(5, $deductions[0]['quantity']);
        $this->assertEquals('BATCH-EXP-LATER', $deductions[1]['batch_code']);
        $this->assertEquals(2, $deductions[1]['quantity']);
    }

    public function test_admin_can_record_wastage_for_damaged_or_expired_stock(): void
    {
        $item = Item::create([
            'name' => 'Sunscreen SPF 50',
            'slug' => 'sunscreen-spf-50',
            'type' => 'product',
            'inventory_type' => 'retail',
            'unit' => 'Pcs',
            'normal_price' => 120000,
            'stock' => 10,
            'status' => 'active',
        ]);

        $batch = ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'SUN-001',
            'stock' => 10,
            'initial_stock' => 10,
            'expired_date' => Carbon::now()->addMonths(10)->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.inventory.wastage'), [
            'item_id' => $item->id,
            'item_batch_id' => $batch->id,
            'quantity' => 2,
            'type' => 'damaged',
            'reason' => 'Botol retak saat display rak kasir',
        ]);

        $response->assertRedirect(route('admin.inventory'));

        $item->refresh();
        $batch->refresh();

        $this->assertEquals(8, $item->stock);
        $this->assertEquals(8, $batch->stock);

        $this->assertDatabaseHas('inventory_movements', [
            'item_id' => $item->id,
            'type' => 'damaged',
            'quantity' => 2,
            'notes' => 'Botol retak saat display rak kasir',
        ]);
    }

    public function test_admin_can_record_wastage_without_specifying_batch_uses_fefo_and_records_correct_type(): void
    {
        $item = Item::create([
            'name' => 'Pileeng Serum Eksfoliasi',
            'slug' => 'pileeng-serum-eksfoliasi',
            'type' => 'product',
            'inventory_type' => 'retail',
            'unit' => 'Botol',
            'normal_price' => 150000,
            'stock' => 10,
            'status' => 'active',
        ]);

        $batch1 = ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'BATCH-ED-EARLY',
            'stock' => 5,
            'initial_stock' => 5,
            'expired_date' => Carbon::now()->addMonths(2)->toDateString(),
            'status' => 'active',
        ]);

        $batch2 = ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'BATCH-ED-LATER',
            'stock' => 5,
            'initial_stock' => 5,
            'expired_date' => Carbon::now()->addMonths(12)->toDateString(),
            'status' => 'active',
        ]);

        // Wastage without item_batch_id (FEFO automatic)
        $response = $this->actingAs($this->admin)->post(route('admin.inventory.wastage'), [
            'item_id' => $item->id,
            'item_batch_id' => null,
            'quantity' => 2,
            'type' => 'damaged',
            'reason' => 'Pecah saat penataan etalase',
        ]);

        $response->assertRedirect(route('admin.inventory'));

        $item->refresh();
        $batch1->refresh();
        $batch2->refresh();

        $this->assertEquals(8, $item->stock);
        $this->assertEquals(3, $batch1->stock); // Deducted from earliest batch
        $this->assertEquals(5, $batch2->stock); // Untouched

        // CRITICAL: Movement type must be 'damaged', NEVER 'out'
        $this->assertDatabaseHas('inventory_movements', [
            'item_id' => $item->id,
            'item_batch_id' => $batch1->id,
            'type' => 'damaged',
            'quantity' => 2,
        ]);

        $this->assertDatabaseMissing('inventory_movements', [
            'item_id' => $item->id,
            'type' => 'out',
        ]);

        // Check report data logic
        $reportData = $this->inventoryService->getInventoryReportData();
        $itemRow = collect($reportData['rows'])->firstWhere('id', $item->id);
        $this->assertNotNull($itemRow);
        $this->assertEquals(2, $itemRow['rusak']);
        $this->assertEquals(0, $itemRow['keluar']);
    }

    public function test_admin_can_export_inventory_report_to_csv(): void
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

        $response = $this->actingAs($this->admin)->get(route('admin.inventory.export'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Nama Produk', $response->getContent());
        $this->assertStringContainsString('Serum Niacinamide Glowing', $response->getContent());
        $this->assertStringContainsString('Botol', $response->getContent());
        $this->assertStringContainsString('25', $response->getContent());
    }

    public function test_admin_can_import_inventory_from_csv(): void
    {
        $csvContent = implode("\n", [
            'No,Nama Produk,Satuan,Harga,Stok Awal,Masuk,Keluar,Rusak,Stok Akhir,Expired Date,Keterangan',
            '1,Dermaheal SB Skin Brightening,Ampul,350000,0,0,0,0,12,2027-08-15,Bahan Tindakan Klinik',
            '2,Tisu Basah Antiseptik,Pack,15000,0,0,0,0,30,-,Alat Operasional',
        ]);

        $file = UploadedFile::fake()->createWithContent('stok_klinik.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.inventory.import'), [
            'csv_file' => $file,
        ]);

        $response->assertRedirect(route('admin.inventory'));

        $dermaheal = Item::where('name', 'Dermaheal SB Skin Brightening')->first();
        $this->assertNotNull($dermaheal);
        $this->assertEquals('treatment_material', $dermaheal->inventory_type);
        $this->assertEquals(12, $dermaheal->stock);

        $tisu = Item::where('name', 'Tisu Basah Antiseptik')->first();
        $this->assertNotNull($tisu);
        $this->assertEquals('operational', $tisu->inventory_type);
        $this->assertEquals(30, $tisu->stock);
    }

    public function test_batches_json_endpoint_returns_batch_list_with_fefo_priority(): void
    {
        $item = Item::create([
            'name' => 'Acne Clearing Foam',
            'slug' => 'acne-clearing-foam',
            'type' => 'product',
            'inventory_type' => 'retail',
            'unit' => 'Pcs',
            'normal_price' => 95000,
            'stock' => 10,
            'status' => 'active',
        ]);

        ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'ACNE-BATCH-1',
            'stock' => 10,
            'initial_stock' => 10,
            'expired_date' => Carbon::now()->addMonths(5)->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.inventory.batches', $item->id));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'item' => [
                    'id' => $item->id,
                    'name' => 'Acne Clearing Foam',
                    'unit' => 'Pcs',
                    'stock' => 10,
                ],
            ])
            ->assertJsonPath('batches.0.batch_code', 'ACNE-BATCH-1');
    }

    public function test_product_creation_creates_initial_batch_and_movement(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Sunscreen SPF 50 Premium',
            'normal_price' => '125.000',
            'stock' => 20,
            'status' => 'active',
        ]);

        $response->assertRedirect(route('admin.products.index'));

        $product = Item::where('name', 'Sunscreen SPF 50 Premium')->first();
        $this->assertNotNull($product);
        $this->assertEquals(20, $product->stock);
        $this->assertEquals('retail', $product->inventory_type);

        // Verify batch was created
        $batch = ItemBatch::where('item_id', $product->id)->first();
        $this->assertNotNull($batch);
        $this->assertEquals(20, $batch->stock);

        // Verify movement was created
        $movement = InventoryMovement::where('item_id', $product->id)->where('type', 'in')->first();
        $this->assertNotNull($movement);
        $this->assertEquals(20, $movement->quantity);
    }

    public function test_refund_order_restores_inventory_batch_and_records_movement(): void
    {
        $product = Item::create([
            'name' => 'Hydrating Toner Rose',
            'slug' => 'hydrating-toner-rose',
            'type' => 'product',
            'inventory_type' => 'retail',
            'unit' => 'Botol',
            'normal_price' => 80000,
            'stock' => 10,
            'status' => 'active',
        ]);

        $batch = ItemBatch::create([
            'item_id' => $product->id,
            'batch_code' => 'TONER-B1',
            'stock' => 10,
            'initial_stock' => 10,
            'expired_date' => Carbon::now()->addYear()->toDateString(),
            'status' => 'active',
        ]);

        // Deduct 2 via checkout
        $this->inventoryService->deductStockFefo($product, 2, 'Sale Order', 'Order', 'ORD-001', $this->admin);
        $this->assertEquals(8, $product->fresh()->stock);
        $this->assertEquals(8, $batch->fresh()->stock);

        // Create an order and refund it
        $order = Order::create([
            'order_code' => 'ORD-001',
            'customer_name' => 'Budi Santoso',
            'customer_type' => 'guest',
            'subtotal' => 160000,
            'total_amount' => 160000,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
        ]);
        $order->items()->create([
            'item_id' => $product->id,
            'item_type' => 'product',
            'item_name_snapshot' => $product->name,
            'quantity' => 2,
            'unit_price' => 80000,
            'subtotal' => 160000,
        ]);

        app(OrderService::class)->refundOrder($order, 'Salah beli', $this->admin);

        // Stock and batch must be restored
        $this->assertEquals(10, $product->fresh()->stock);
        $this->assertEquals(10, $batch->fresh()->stock);

        // Verify refund movement exists
        $movement = InventoryMovement::where('item_id', $product->id)
            ->where('reference_type', 'RefundReversal')
            ->first();
        $this->assertNotNull($movement);
        $this->assertEquals(2, $movement->quantity);
    }

    public function test_fefo_deduct_strictly_excludes_expired_batches(): void
    {
        $item = Item::create([
            'name' => 'Eye Cream Peptide',
            'slug' => 'eye-cream-peptide',
            'type' => 'product',
            'inventory_type' => 'retail',
            'unit' => 'Tube',
            'normal_price' => 110000,
            'stock' => 15,
            'status' => 'active',
        ]);

        // Batch 1: Expired yesterday
        $expiredBatch = ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'BATCH-EXP',
            'stock' => 5,
            'initial_stock' => 5,
            'expired_date' => Carbon::yesterday()->toDateString(),
            'status' => 'active',
        ]);

        // Batch 2: Valid, expires next year
        $validBatch = ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'BATCH-VALID',
            'stock' => 10,
            'initial_stock' => 10,
            'expired_date' => Carbon::now()->addYear()->toDateString(),
            'status' => 'active',
        ]);

        // Deduct 3 units
        $deductions = $this->inventoryService->deductStockFefo($item, 3, 'Patient Sale', 'Order', 'ORD-EXP-TEST', $this->admin);

        // Deductions must ONLY take from BATCH-VALID, NEVER from BATCH-EXP
        $this->assertCount(1, $deductions);
        $this->assertEquals('BATCH-VALID', $deductions[0]['batch_code']);
        $this->assertEquals(3, $deductions[0]['quantity']);

        // Expired batch stock remains untouched
        $this->assertEquals(5, $expiredBatch->fresh()->stock);
        $this->assertEquals('expired', $expiredBatch->fresh()->status);
        $this->assertEquals(7, $validBatch->fresh()->stock);
    }

    public function test_product_scope_strictly_excludes_treatment_materials_and_operational_items(): void
    {
        Item::create([
            'name' => 'Retail Toner Glowing',
            'slug' => 'retail-toner-glowing',
            'type' => 'product',
            'inventory_type' => 'retail',
            'normal_price' => 50000,
            'stock' => 10,
            'status' => 'active',
        ]);

        Item::create([
            'name' => 'Spuit 3cc Medis',
            'slug' => 'spuit-3cc-medis',
            'type' => 'product',
            'inventory_type' => 'operational',
            'normal_price' => 0,
            'stock' => 100,
            'status' => 'active',
        ]);

        Item::create([
            'name' => 'Filler Juvederm Ultra',
            'slug' => 'filler-juvederm-ultra',
            'type' => 'product',
            'inventory_type' => 'treatment_material',
            'normal_price' => 3000000,
            'stock' => 5,
            'status' => 'active',
        ]);

        $products = Product::all();
        $this->assertCount(1, $products);
        $this->assertEquals('Retail Toner Glowing', $products->first()->name);
    }

    public function test_admin_cannot_delete_item_with_remaining_stock_but_can_delete_when_stock_zero(): void
    {
        $itemWithStock = Item::create([
            'name' => 'Kapas Alkohol Swab',
            'slug' => 'kapas-alkohol-swab',
            'type' => 'product',
            'inventory_type' => 'operational',
            'unit' => 'Box',
            'normal_price' => 20000,
            'stock' => 10,
            'status' => 'active',
        ]);

        // Attempt delete when stock > 0
        $response = $this->actingAs($this->admin)->delete(route('admin.inventory.items.destroy', $itemWithStock->id));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('items', ['id' => $itemWithStock->id]);

        // Now set stock to 0 and attempt delete
        $itemWithStock->update(['stock' => 0]);
        $response2 = $this->actingAs($this->admin)->delete(route('admin.inventory.items.destroy', $itemWithStock->id));
        $response2->assertRedirect(route('admin.inventory'));
        $this->assertDatabaseMissing('items', ['id' => $itemWithStock->id]);
    }

    public function test_is_expiring_soon_and_is_expired_accurate_across_date_boundaries(): void
    {
        $item = Item::create([
            'name' => 'Serum Boundary Test',
            'slug' => 'serum-boundary-test',
            'type' => 'product',
            'inventory_type' => 'retail',
            'unit' => 'Botol',
            'normal_price' => 150000,
            'stock' => 40,
            'status' => 'active',
        ]);

        $batchFarFuture = ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'BATCH-FAR',
            'stock' => 10,
            'initial_stock' => 10,
            'expired_date' => Carbon::today()->addDays(200)->toDateString(),
            'status' => 'active',
        ]);

        $batchExpiringSoon = ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'BATCH-SOON',
            'stock' => 10,
            'initial_stock' => 10,
            'expired_date' => Carbon::today()->addDays(30)->toDateString(),
            'status' => 'active',
        ]);

        $batchToday = ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'BATCH-TODAY',
            'stock' => 10,
            'initial_stock' => 10,
            'expired_date' => Carbon::today()->toDateString(),
            'status' => 'active',
        ]);

        $batchYesterday = ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'BATCH-YESTERDAY',
            'stock' => 10,
            'initial_stock' => 10,
            'expired_date' => Carbon::yesterday()->toDateString(),
            'status' => 'active',
        ]);

        $this->assertFalse($batchFarFuture->isExpired());
        $this->assertFalse($batchFarFuture->isExpiringSoon(90));

        $this->assertFalse($batchExpiringSoon->isExpired());
        $this->assertTrue($batchExpiringSoon->isExpiringSoon(90));

        $this->assertFalse($batchToday->isExpired());
        $this->assertTrue($batchToday->isExpiringSoon(90));

        $this->assertTrue($batchYesterday->isExpired());
        $this->assertFalse($batchYesterday->isExpiringSoon(90));
    }

    public function test_fefo_recommendation_ignores_expired_batch_and_blocks_overselling_into_expired_stock(): void
    {
        $item = Item::create([
            'name' => 'Ampul Vitamin C Medis',
            'slug' => 'ampul-vitamin-c-medis',
            'type' => 'product',
            'inventory_type' => 'treatment_material',
            'unit' => 'Ampul',
            'normal_price' => 200000,
            'stock' => 15,
            'status' => 'active',
        ]);

        ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'AMP-EXPIRED',
            'stock' => 5,
            'initial_stock' => 5,
            'expired_date' => Carbon::yesterday()->toDateString(),
            'status' => 'active',
        ]);

        ItemBatch::create([
            'item_id' => $item->id,
            'batch_code' => 'AMP-USABLE',
            'stock' => 10,
            'initial_stock' => 10,
            'expired_date' => Carbon::today()->addMonths(6)->toDateString(),
            'status' => 'active',
        ]);

        // FEFO recommendation must point to AMP-USABLE, never AMP-EXPIRED
        $this->assertEquals('AMP-USABLE', $item->fefo_recommendation['batch_code']);

        $report = $this->inventoryService->getInventoryReportData();
        $row = collect($report['rows'])->firstWhere('id', $item->id);
        $this->assertEquals('AMP-USABLE', $row['fefo_recommendation']['batch_code']);

        // Requesting 12 units (when only 10 usable units exist) must throw ValidationException
        $this->expectException(ValidationException::class);
        $this->inventoryService->deductStockFefo($item, 12, 'Over-order test', 'Order', 'ORD-OVER', $this->admin);
    }

    public function test_manual_product_transaction_deducts_earliest_fefo_batch_and_records_movement(): void
    {
        $product = Item::create([
            'name' => 'Day Cream UV Filter',
            'slug' => 'day-cream-uv-filter',
            'type' => 'product',
            'inventory_type' => 'retail',
            'unit' => 'Pot',
            'normal_price' => 135000,
            'stock' => 8,
            'status' => 'active',
        ]);

        $batchEarly = ItemBatch::create([
            'item_id' => $product->id,
            'batch_code' => 'DC-EARLY',
            'stock' => 3,
            'initial_stock' => 3,
            'expired_date' => Carbon::today()->addMonths(3)->toDateString(),
            'status' => 'active',
        ]);

        $batchLate = ItemBatch::create([
            'item_id' => $product->id,
            'batch_code' => 'DC-LATE',
            'stock' => 5,
            'initial_stock' => 5,
            'expired_date' => Carbon::today()->addMonths(12)->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.products.transactions.store'), [
            'item_id' => $product->id,
            'quantity' => 4,
            'payment_method' => 'Cash',
            'notes' => 'Pembelian langsung di resepsionis',
        ]);

        $response->assertRedirect(route('admin.products.transactions'));

        $this->assertEquals(4, $product->fresh()->stock);
        $this->assertEquals(0, $batchEarly->fresh()->stock);
        $this->assertEquals('depleted', $batchEarly->fresh()->status);
        $this->assertEquals(4, $batchLate->fresh()->stock);

        $this->assertDatabaseHas('inventory_movements', [
            'item_id' => $product->id,
            'item_batch_id' => $batchEarly->id,
            'type' => 'out',
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'item_id' => $product->id,
            'item_batch_id' => $batchLate->id,
            'type' => 'out',
            'quantity' => 1,
        ]);
    }

    public function test_inventory_item_creation_requires_minimum_one_initial_stock_for_all_types_and_syncs_retail_catalog_fields(): void
    {
        foreach (['retail', 'treatment_material', 'operational'] as $invType) {
            $this->actingAs($this->admin)->post(route('admin.inventory.items'), [
                'name' => "Barang Nol {$invType}",
                'inventory_type' => $invType,
                'unit' => 'Pcs',
                'normal_price' => $invType === 'retail' ? 100000 : null,
                'initial_stock' => 0,
            ])->assertSessionHasErrors('initial_stock');
        }

        // Retail item from inventory modal must require normal_price and sync catalog/loyalty/batch fields (without mandatory ED)
        $this->actingAs($this->admin)->post(route('admin.inventory.items'), [
            'name' => 'Retail Tanpa Harga',
            'inventory_type' => 'retail',
            'unit' => 'Botol',
            'initial_stock' => 5,
        ])->assertSessionHasErrors('normal_price');

        $this->actingAs($this->admin)->post(route('admin.inventory.items'), [
            'name' => 'Night Cream Sync Inventory',
            'inventory_type' => 'retail',
            'unit' => 'Pot',
            'size' => '30 gr',
            'normal_price' => '200.000',
            'promo_price' => '175.000',
            'initial_stock' => 8,
            'min_stock_alert' => 3,
            'description' => 'Krim malam bernutrisi.',
            'benefits' => "Melembapkan\nMencerahkan",
            'status' => 'active',
            'is_featured' => '1',
        ])->assertRedirect(route('admin.inventory'));

        $item = Item::where('name', 'Night Cream Sync Inventory')->firstOrFail();
        $this->assertEquals('retail', $item->inventory_type);
        $this->assertEquals(8, $item->stock);
        $this->assertEquals('Pot', $item->unit);
        $this->assertEquals('30 gr', $item->size);
        $this->assertSame('200000.00', (string) $item->normal_price);
        $this->assertSame('175000.00', (string) $item->promo_price);
        $this->assertSame(Item::calculateDefaultRewardPoints(200000), (int) $item->points_earned);
        $this->assertSame(['Melembapkan', 'Mencerahkan'], $item->benefits);
        $this->assertTrue($item->is_featured);
        $this->assertSame('images/placeholder/product.jpg', $item->image_url);
        $this->assertCount(1, $item->batches);
        $this->assertNull($item->batches->first()->expired_date);
    }

    public function test_inventory_report_and_export_support_standard_sorting_options(): void
    {
        $oldAlpha = Item::create([
            'name' => 'Alpha Toner',
            'slug' => 'alpha-toner-sort',
            'type' => 'product',
            'inventory_type' => 'retail',
            'unit' => 'Botol',
            'normal_price' => 150000,
            'stock' => 0,
            'status' => 'active',
        ]);
        $oldAlpha->timestamps = false;
        $oldAlpha->forceFill(['created_at' => Carbon::now()->subDays(5), 'updated_at' => Carbon::now()->subDays(5)])->save();
        $this->inventoryService->addStockBatch($oldAlpha, 20, Carbon::now()->addDays(120)->toDateString());

        $midZebra = Item::create([
            'name' => 'Zebra Cream',
            'slug' => 'zebra-cream-sort',
            'type' => 'product',
            'inventory_type' => 'retail',
            'unit' => 'Pot',
            'normal_price' => 300000,
            'stock' => 0,
            'status' => 'active',
        ]);
        $midZebra->timestamps = false;
        $midZebra->forceFill(['created_at' => Carbon::now()->subDays(2), 'updated_at' => Carbon::now()->subDays(2)])->save();
        $this->inventoryService->addStockBatch($midZebra, 5, Carbon::now()->addDays(15)->toDateString());

        $newBeta = Item::create([
            'name' => 'Beta Gloves',
            'slug' => 'beta-gloves-sort',
            'type' => 'product',
            'inventory_type' => 'operational',
            'unit' => 'Kotak',
            'normal_price' => 0,
            'stock' => 0,
            'status' => 'active',
        ]);
        $newBeta->timestamps = false;
        $newBeta->forceFill(['created_at' => Carbon::now(), 'updated_at' => Carbon::now()])->save();
        $this->inventoryService->addStockBatch($newBeta, 12, null);

        $namesFor = fn (string $sort): array => collect($this->inventoryService->getInventoryReportData(['sort' => $sort])['rows'])
            ->pluck('name')
            ->all();

        $this->assertSame(['Beta Gloves', 'Zebra Cream', 'Alpha Toner'], $namesFor('newest'));
        $this->assertSame(['Alpha Toner', 'Zebra Cream', 'Beta Gloves'], $namesFor('oldest'));
        $this->assertSame(['Alpha Toner', 'Beta Gloves', 'Zebra Cream'], $namesFor('name_asc'));
        $this->assertSame(['Zebra Cream', 'Beta Gloves', 'Alpha Toner'], $namesFor('name_desc'));
        $this->assertSame(['Zebra Cream', 'Beta Gloves', 'Alpha Toner'], $namesFor('stock_asc'));
        $this->assertSame(['Alpha Toner', 'Beta Gloves', 'Zebra Cream'], $namesFor('stock_desc'));
        $this->assertSame(['Zebra Cream', 'Alpha Toner', 'Beta Gloves'], $namesFor('ed_nearest'));
        $this->assertSame(['Beta Gloves', 'Alpha Toner', 'Zebra Cream'], $namesFor('price_asc'));
        $this->assertSame(['Zebra Cream', 'Alpha Toner', 'Beta Gloves'], $namesFor('price_desc'));
        $this->assertSame('newest', InventoryService::resolveSortOption('invalid_key'));

        $this->actingAs($this->admin)
            ->get(route('admin.inventory', ['sort' => 'name_asc']))
            ->assertOk()
            ->assertSee('name="sort"', false)
            ->assertSee('Nama A–Z');

        $csvResponse = $this->actingAs($this->admin)->get(route('admin.inventory.export', [
            'format' => 'csv',
            'sort' => 'name_asc',
        ]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->getContent();
        $this->assertLessThan(strpos($csvContent, 'Beta Gloves'), strpos($csvContent, 'Alpha Toner'));
        $this->assertLessThan(strpos($csvContent, 'Zebra Cream'), strpos($csvContent, 'Beta Gloves'));
    }

    public function test_admin_can_download_official_excel_import_template(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.inventory.import-template'));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringStartsWith('PK', $content);

        $tmpPath = tempnam(sys_get_temp_dir(), 'tpl_').'.xlsx';
        file_put_contents($tmpPath, $content);

        try {
            $spreadsheet = IOFactory::load($tmpPath);
            $this->assertSame(2, $spreadsheet->getSheetCount());
            $sheet = $spreadsheet->getSheet(0);
            $this->assertSame('Template Import', $sheet->getTitle());
            $this->assertSame('Nama Produk / Barang', $sheet->getCell('B6')->getValue());
            $this->assertSame('Klasifikasi Barang', $sheet->getCell('C6')->getValue());
            $this->assertSame('Stok Masuk', $sheet->getCell('G6')->getValue());
            $this->assertSame('Panduan & Contoh', $spreadsheet->getSheet(1)->getTitle());
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_admin_can_import_inventory_from_xlsx_with_indonesian_dates_and_retail_defaults(): void
    {
        $category = Category::create([
            'name' => 'Serum & Essence',
            'slug' => 'serum-essence',
            'type' => 'product',
        ]);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', "D'AESTHETIC CLINIC BY DR. ENY");
        $sheet->setCellValue('A6', 'No');
        $sheet->setCellValue('B6', 'Nama Produk / Barang');
        $sheet->setCellValue('C6', 'Klasifikasi Barang');
        $sheet->setCellValue('D6', 'Kategori');
        $sheet->setCellValue('E6', 'Satuan');
        $sheet->setCellValue('F6', 'Harga Satuan');
        $sheet->setCellValue('G6', 'Stok Masuk');
        $sheet->setCellValue('H6', 'Expired Date');
        $sheet->setCellValue('I6', 'Keterangan');

        // Row 7: Skincare retail with Rupiah price & dd/mm/yyyy ED
        $sheet->fromArray([1, 'Glow Barrier Serum 30ml', 'Produk Skincare (Retail)', 'Serum & Essence', 'Botol', 'Rp 185.000', 14, '20/05/2027', 'Batch Pertama'], null, 'A7');

        // Row 8: Treatment material with native Excel numeric serial date
        $sheet->fromArray([2, 'Exosome Ampul Pro', 'Bahan Treatment Medis', '', 'Ampul', 0, 8, null, 'Bahan Tindakan Dokter'], null, 'A8');
        $serialDate = ExcelDate::PHPToExcel(new \DateTimeImmutable('2028-03-15'));
        $sheet->setCellValue('H8', $serialDate);
        $sheet->getStyle('H8')->getNumberFormat()->setFormatCode('yyyy-mm-dd');

        // Row 9: Operational BHP with '-' ED
        $sheet->fromArray([3, 'Kapas Wajah Steril', 'Alat Operasional (BHP)', '', 'Pack', 0, 20, '-', 'BHP Ruang'], null, 'A9');

        // Row 10: Summary row that must be ignored
        $sheet->fromArray(['', 'TOTAL KUANTITAS FISIK', '', '', '', '', 42, '', ''], null, 'A10');

        $tmpPath = tempnam(sys_get_temp_dir(), 'imp_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        try {
            $uploaded = new UploadedFile(
                $tmpPath,
                'stok_inventaris.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $response = $this->actingAs($this->admin)->post(route('admin.inventory.import'), [
                'csv_file' => $uploaded,
            ]);

            $response->assertRedirect(route('admin.inventory'));
            $response->assertSessionHas('success', fn (string $msg): bool => str_contains($msg, 'Berhasil mengimpor 3 data barang'));

            $retail = Item::with('batches')->where('name', 'Glow Barrier Serum 30ml')->first();
            $this->assertNotNull($retail);
            $this->assertSame('retail', $retail->inventory_type);
            $this->assertSame($category->id, $retail->category_id);
            $this->assertSame('Botol', $retail->unit);
            $this->assertSame(185000.0, (float) $retail->normal_price);
            $this->assertSame('images/placeholder/product.jpg', $retail->image_url);
            $this->assertGreaterThan(0, (int) $retail->points_earned);
            $this->assertSame(14, (int) $retail->stock);
            $this->assertSame('2027-05-20', $retail->batches->first()?->expired_date?->toDateString());

            $med = Item::with('batches')->where('name', 'Exosome Ampul Pro')->first();
            $this->assertNotNull($med);
            $this->assertSame('treatment_material', $med->inventory_type);
            $this->assertSame(8, (int) $med->stock);
            $this->assertSame('2028-03-15', $med->batches->first()?->expired_date?->toDateString());

            $ops = Item::with('batches')->where('name', 'Kapas Wajah Steril')->first();
            $this->assertNotNull($ops);
            $this->assertSame('operational', $ops->inventory_type);
            $this->assertSame(20, (int) $ops->stock);
            $this->assertNull($ops->batches->first()?->expired_date);

            $this->assertNull(Item::where('name', 'TOTAL KUANTITAS FISIK')->first());
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_admin_can_import_semicolon_csv_and_preserve_existing_classification_when_omitted(): void
    {
        $existingRetail = Item::create([
            'name' => 'Serum Existing Boxless',
            'slug' => 'serum-existing-boxless',
            'type' => 'product',
            'inventory_type' => 'retail',
            'unit' => 'Botol',
            'normal_price' => 210000,
            'points_earned' => 21,
            'image_url' => 'images/placeholder/product.jpg',
            'stock' => 0,
            'status' => 'active',
        ]);
        $this->inventoryService->addStockBatch($existingRetail, 3, '2027-10-01');

        // Legacy 11-col semicolon CSV without Classification column & blank Satuan
        $csvContent = implode("\n", [
            'No;Nama Produk;Satuan;Harga;Stok Awal;Masuk;Keluar;Rusak;Stok Akhir;Expired Date;Keterangan',
            '1;Serum Existing Boxless;;0;0;5;0;0;0;15/11/2027;Restock Semicolon',
            '2;Spuit Medis 3cc;Box;0;0;10;0;0;0;-;Alat Tindakan',
        ]);

        $file = UploadedFile::fake()->createWithContent('stok_semicolon.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.inventory.import'), [
            'csv_file' => $file,
        ]);

        $response->assertRedirect(route('admin.inventory'));
        $existingRetail->refresh();
        $this->assertSame('retail', $existingRetail->inventory_type);
        $this->assertSame('Botol', $existingRetail->unit);
        $this->assertSame(8, (int) $existingRetail->stock);

        $spuit = Item::where('name', 'Spuit Medis 3cc')->first();
        $this->assertNotNull($spuit);
        $this->assertSame('operational', $spuit->inventory_type);
        $this->assertSame(10, (int) $spuit->stock);
    }

    public function test_import_rejects_unsupported_file_extension_and_empty_sheet(): void
    {
        $pdf = UploadedFile::fake()->create('dokumen_salah.pdf', 10, 'application/pdf');
        $this->actingAs($this->admin)
            ->post(route('admin.inventory.import'), ['csv_file' => $pdf])
            ->assertSessionHasErrors('csv_file');

        $templateResp = $this->actingAs($this->admin)->get(route('admin.inventory.import-template'));
        $tmpPath = tempnam(sys_get_temp_dir(), 'empty_').'.xlsx';
        file_put_contents($tmpPath, $templateResp->streamedContent());

        try {
            $emptyUpload = new UploadedFile(
                $tmpPath,
                'template_kosong.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->actingAs($this->admin)
                ->post(route('admin.inventory.import'), ['csv_file' => $emptyUpload])
                ->assertSessionHas('error');
        } finally {
            @unlink($tmpPath);
        }
    }
}
