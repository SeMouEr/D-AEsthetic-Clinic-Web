import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import {
    loginAs,
    trackPageErrors,
    visitAndAssertClean,
} from './helpers.js';

function runPhpJson(phpBody, inputPayload = null) {
    const bootstrap = `
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
        $input = json_decode(stream_get_contents(STDIN), true) ?: [];
    `;
    const output = execFileSync('php', ['-r', `${bootstrap}\n${phpBody}`], {
        cwd: process.cwd(),
        input: JSON.stringify(inputPayload ?? {}),
        encoding: 'utf8',
    });

    const lines = output.trim().split(/\r?\n/);
    return JSON.parse(lines[lines.length - 1]);
}

async function requestInPage(page, pathUrl, options = {}) {
    return page.evaluate(
        async ({ url, opts }) => {
            const res = await fetch(url, {
                method: opts.method || 'GET',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(opts.headers || {}),
                },
                body: opts.body || undefined,
            });
            const body = await res.text();
            return {
                status: res.status,
                contentType: res.headers.get('content-type') || '',
                body,
            };
        },
        { url: pathUrl, opts: options }
    );
}

async function switchRole(page, email, password = 'password') {
    await page.context().clearCookies();
    await loginAs(page, email, password);
}

function isoDaysFromToday(daysOffset) {
    const d = new Date();
    d.setDate(d.getDate() + daysOffset);
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
}

function parseRupiah(text) {
    const digits = String(text || '').replace(/[^0-9]/g, '');
    return digits ? Number(digits) : 0;
}

async function setDatePickerValue(formLocator, fieldName, isoDate) {
    const hiddenInput = formLocator.locator(`input[name="${fieldName}"]`).first();
    await hiddenInput.evaluate((input, val) => {
        const dpRoot = input.closest('[x-data]');
        if (dpRoot && window.Alpine && typeof window.Alpine.$data === 'function') {
            window.Alpine.$data(dpRoot).value = val;
        } else if (dpRoot && dpRoot._x_dataStack && dpRoot._x_dataStack[0]) {
            dpRoot._x_dataStack[0].value = val;
        }
        input.value = val;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }, isoDate);
}

test.describe('Katalog Lengkap E2E FEFO & Inventaris Multi-Batch (FEFO-01 s/d FEFO-14)', () => {
    const createdState = {
        itemIds: [],
        categoryIds: [],
        orderIds: [],
        productTransactionIds: [],
        bookingIds: [],
        auditItemMarkers: [],
        tempFiles: [],
    };

    test.afterAll(() => {
        try {
            runPhpJson(
                `
                $e2eApptIds = array_unique(array_merge(
                    $input['bookingIds'] ?? [],
                    \\App\\Models\\Booking::where('booking_code', 'like', 'APT-E2E-%')->pluck('id')->all()
                ));

                $e2eOrderIds = array_unique(array_merge(
                    $input['orderIds'] ?? [],
                    \\App\\Models\\Order::whereIn('customer_name', [
                        'Tamu Split FEFO POS',
                        'Pasien Booking AddOn E2E',
                        'Tamu TieBreak FEFO',
                        'Tamu Guard Expired',
                        'Tamu Refund FEFO',
                    ])->orWhereIn('booking_id', $e2eApptIds ?: [0])->pluck('id')->all()
                ));

                if (!empty($e2eOrderIds)) {
                    \\App\\Models\\OrderItem::whereIn('order_id', $e2eOrderIds)->delete();
                    \\App\\Models\\Order::whereIn('id', $e2eOrderIds)->delete();
                }

                $e2ePtxIds = array_unique(array_merge(
                    $input['productTransactionIds'] ?? [],
                    \\App\\Models\\ProductTransaction::where('notes', 'like', '%Uji Jalur 3%')->pluck('id')->all()
                ));
                if (!empty($e2ePtxIds)) {
                    \\App\\Models\\ProductTransaction::whereIn('id', $e2ePtxIds)->delete();
                }

                if (!empty($e2eApptIds)) {
                    \\App\\Models\\BookingItem::whereIn('booking_id', $e2eApptIds)->delete();
                    \\App\\Models\\Booking::whereIn('id', $e2eApptIds)->delete();
                }

                $allItemIds = array_unique(array_merge(
                    $input['itemIds'] ?? [],
                    \\App\\Models\\Item::where('name', 'like', '%Uji E2E%')
                        ->orWhere('name', 'like', '%Import E2E%')
                        ->orWhere('name', 'like', '%TieBreak%')
                        ->orWhere('name', 'like', '%Split POS%')
                        ->orWhere('name', 'like', '%AddOn Booking%')
                        ->orWhere('name', 'like', '%Expired Guard%')
                        ->orWhere('name', 'like', '%Refund E2E%')
                        ->orWhere('name', 'like', '%Kondisi Filter E2E%')
                        ->orWhere('name', 'like', '%Excel Native%')
                        ->pluck('id')
                        ->all()
                ));

                if (!empty($allItemIds)) {
                    \\App\\Models\\OrderItem::whereIn('item_id', $allItemIds)->delete();
                    \\App\\Models\\BookingItem::whereIn('item_id', $allItemIds)->delete();
                    \\App\\Models\\ProductTransaction::whereIn('item_id', $allItemIds)->delete();
                    \\App\\Models\\InventoryMovement::whereIn('item_id', $allItemIds)->delete();
                    \\App\\Models\\ItemBatch::whereIn('item_id', $allItemIds)->delete();
                    \\App\\Models\\Item::whereIn('id', $allItemIds)->delete();
                }

                if (!empty($input['categoryIds'])) {
                    \\App\\Models\\Category::whereIn('id', $input['categoryIds'])->delete();
                }
                \\App\\Models\\Category::where('name', 'like', '%Uji E2E%')->delete();

                \\App\\Models\\AuditLog::where('description', 'like', '%Uji E2E%')
                    ->orWhere('description', 'like', '%Import E2E%')
                    ->orWhere('description', 'like', '%TieBreak%')
                    ->orWhere('description', 'like', '%Split POS%')
                    ->orWhere('description', 'like', '%Expired Guard%')
                    ->orWhere('description', 'like', '%Refund E2E%')
                    ->delete();

                echo json_encode(['cleaned' => true]);
                `,
                createdState
            );
        } catch (err) {
            console.warn('FEFO E2E cleanup warning:', err.message);
        }

        for (const f of createdState.tempFiles) {
            try {
                if (fs.existsSync(f)) {
                    fs.unlinkSync(f);
                }
            } catch {
                // ignore
            }
        }
    });

    test('FEFO-01: Katalog Produk vs Gudang Inventaris (FEFO Lock & Anti-Spoof PUT stock)', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const productName = `Produk Lock FEFO Uji E2E ${suffix}`;

        const seeded = runPhpJson(`
            $inv = app(\\App\\Services\\InventoryService::class);
            $cat = \\App\\Models\\Category::where('type', 'product')->first();
            $item = \\App\\Models\\Item::create([
                'name' => $input['name'],
                'slug' => 'produk-lock-fefo-e2e-' . $input['suffix'],
                'category_id' => $cat?->id,
                'inventory_type' => 'retail',
                'type' => 'product',
                'normal_price' => 175000,
                'stock' => 0,
                'min_stock_alert' => 3,
                'unit' => 'Pot',
                'status' => 'active',
            ]);
            if ($cat) {
                $item->categories()->sync([$cat->id]);
            }
            $inv->addStockBatch($item, 6, now()->addMonths(8)->toDateString(), null, 'Batch Lock E2E');
            echo json_encode(['id' => $item->id]);
        `, { name: productName, suffix });
        createdState.itemIds.push(seeded.id);

        await switchRole(page, 'admin@example.com');
        await page.goto('/admin/products', { waitUntil: 'domcontentloaded' });

        // 1. Cek Modal Tambah Produk: stok awal wajib minimal 1, ED langsung terlihat (opsional), & satuan/batas menipis tersedia
        await page.locator('button:has-text("Tambah Produk")').first().click();
        const createForm = page.locator('form[action$="/admin/products"][method="POST"]').first();
        await expect(createForm).toBeVisible();

        const createStockInput = createForm.locator('input[name="stock"]');
        await expect(createStockInput).toHaveAttribute('min', '1');
        await expect(createStockInput).toHaveAttribute('required', '');
        await expect(createForm.locator('input[name="unit"]')).toHaveValue('Pcs');
        await expect(createForm.locator('text=Tanggal Kedaluwarsa (ED) Stok Awal')).toBeVisible();
        await page.keyboard.press('Escape');

        // Anti-bypass: POST /admin/products dengan stock=0 wajib ditolak validasi
        const csrfCreateToken = await page.locator('input[name="_token"]').first().inputValue();
        const zeroProductRes = await requestInPage(page, '/admin/products', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-TOKEN': csrfCreateToken,
            },
            body: new URLSearchParams({
                name: `Ditolak Stok Nol E2E ${suffix}`,
                normal_price: '120000',
                stock: '0',
            }).toString(),
        });
        expect(zeroProductRes.status).toBe(422);

        // 2. Cek Modal Edit Produk: TIDAK ada input[name="stock"], ada info link ke Inventaris
        await page.goto(`/admin/products?search=${encodeURIComponent(productName)}`, { waitUntil: 'domcontentloaded' });
        const row = page.locator('tr', { hasText: productName }).first();
        await expect(row).toBeVisible();
        await row.locator('button:has-text("Edit")').click();

        const editForm = page.locator(`form[enctype="multipart/form-data"][action$="/admin/products/${seeded.id}"]`);
        await expect(editForm).toBeVisible();
        await expect(editForm.locator('input[name="stock"]')).toHaveCount(0);
        await expect(editForm).toContainText('Stok fisik saat ini (Dikelola di Inventaris)');
        await expect(editForm.locator('a[href*="/admin/inventory?type=retail"]')).toBeVisible();

        // 3. Anti-spoof PUT /admin/products/{id} dengan injeksi stock=999
        const csrfToken = await page.locator('input[name="_token"]').first().inputValue();
        await requestInPage(page, `/admin/products/${seeded.id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: new URLSearchParams({
                _method: 'PUT',
                name: productName,
                normal_price: '190000',
                stock: '999',
                expired_date: '2029-12-31',
            }).toString(),
        });

        const after = runPhpJson(`
            $item = \\App\\Models\\Item::find($input['id']);
            echo json_encode([
                'stock' => (int) $item->stock,
                'price' => (float) $item->normal_price,
                'batches' => $item->batches()->count(),
            ]);
        `, { id: seeded.id });

        expect(after.price).toBe(190000);
        expect(after.stock).toBe(6);
        expect(after.batches).toBe(1);
        expect(pageErrors).toEqual([]);
    });

    test('FEFO-02 & FEFO-03: Tambah Barang 3 Tipe + Auto-LOT + Kelola Kategori Inventaris (Modal 3 & Modal 7)', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const catName = `Kategori Jarum Uji E2E ${suffix}`;
        const retailName = `Serum Retinol Uji E2E ${suffix}`;
        const medName = `Ampul Skinbooster Uji E2E ${suffix}`;
        const opsName = `Sarung Tangan Nitrile Uji E2E ${suffix}`;
        const retailNoEdName = `Toner Tanpa ED Uji E2E ${suffix}`;

        await switchRole(page, 'admin@example.com');
        await visitAndAssertClean(page, '/admin/inventory');

        // --- FEFO-03: Modal 7 Kelola Kategori ---
        await page.locator('button[title="Kelola kategori inventaris klinik"]').click();
        const catModalForm = page.locator('form[action$="/admin/categories"][method="POST"]').first();
        await expect(catModalForm).toBeVisible();
        await catModalForm.locator('input[name="name"]').fill(catName);
        await catModalForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        const createdCat = runPhpJson(`
            $c = \\App\\Models\\Category::where('name', $input['name'])->first();
            echo json_encode(['id' => $c?->id, 'type' => $c?->type]);
        `, { name: catName });
        expect(createdCat.id).toBeTruthy();
        expect(createdCat.type).toBe('inventory');
        createdState.categoryIds.push(createdCat.id);

        // --- FEFO-02 Kasus A: Retail dengan form lengkap katalog skincare (harga, promo, size, deskripsi, manfaat, featured, foto opsional) & stok >= 1 ---
        await page.locator('button:has-text("Tambah Barang Baru")').first().click();
        const itemForm = page.locator('form[action$="/admin/inventory/items"]').first();
        await expect(itemForm).toBeVisible();
        await expect(itemForm.locator('input[name="initial_stock"]')).toHaveAttribute('min', '1');
        await expect(itemForm.locator('input[name="initial_stock"]')).toHaveAttribute('required', '');
        await itemForm.locator('input[name="name"]').fill(retailName);
        await itemForm.locator('select[name="inventory_type"]').selectOption('retail');
        await expect(itemForm.locator(`select[name="category_id"] option[value="${createdCat.id}"]`)).toHaveCount(1);
        await itemForm.locator('select[name="category_id"]').selectOption(String(createdCat.id));
        await itemForm.locator('input[name="unit"]').fill('Botol');
        await itemForm.locator('input[name="normal_price"]').fill('250000');
        await itemForm.locator('input[name="size"]').fill('50 ml');
        await itemForm.locator('input[name="promo_price"]').fill('220000');
        await itemForm.locator('input[name="initial_stock"]').fill('15');
        await setDatePickerValue(itemForm, 'expired_date', isoDaysFromToday(180));
        await itemForm.locator('input[name="min_stock_alert"]').fill('4');
        await itemForm.locator('textarea[name="description"]').fill('Serum Retinol formula klinik uji E2E.');
        await itemForm.locator('textarea[name="benefits"]').fill('Mencerahkan kulit\nMenyamarkan garis halus');
        await itemForm.locator('input[name="is_featured"]').check();
        await itemForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        // --- FEFO-02 Kasus B: Treatment Material (field katalog retail disembunyikan) ---
        await page.locator('button:has-text("Tambah Barang Baru")').first().click();
        await expect(itemForm).toBeVisible();
        await itemForm.locator('select[name="inventory_type"]').selectOption('treatment_material');
        await expect(itemForm.locator('input[name="normal_price"]')).toBeHidden();
        await expect(itemForm.locator('input[name="size"]')).toBeHidden();
        await expect(itemForm.locator('input[name="promo_price"]')).toBeHidden();
        await expect(itemForm.locator('input[name="unit"]')).toHaveValue('Ampul');
        await itemForm.locator('input[name="name"]').fill(medName);
        await itemForm.locator('input[name="initial_stock"]').fill('10');
        await setDatePickerValue(itemForm, 'expired_date', isoDaysFromToday(60));
        await itemForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        // --- FEFO-02 Kasus C: Operational Tanpa ED ---
        await page.locator('button:has-text("Tambah Barang Baru")').first().click();
        await expect(itemForm).toBeVisible();
        await itemForm.locator('select[name="inventory_type"]').selectOption('operational');
        await expect(itemForm).toContainText('Opsional / Tanpa ED');
        await itemForm.locator('input[name="name"]').fill(opsName);
        await itemForm.locator('input[name="unit"]').fill('Kotak');
        await itemForm.locator('input[name="initial_stock"]').fill('20');
        await itemForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        // --- FEFO-02 Kasus D: Tolak initial_stock = 0 untuk semua 3 tipe & izinkan Retail tanpa ED saat stok >= 1 ---
        const invCsrf = await page.locator('input[name="_token"]').first().inputValue();
        for (const invType of ['retail', 'treatment_material', 'operational']) {
            const rejectedRes = await requestInPage(page, '/admin/inventory/items', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': invCsrf,
                },
                body: new URLSearchParams({
                    name: `Ditolak Stok 0 ${invType} ${suffix}`,
                    inventory_type: invType,
                    unit: 'Pcs',
                    normal_price: invType === 'retail' ? '100000' : '',
                    initial_stock: '0',
                }).toString(),
            });
            expect(rejectedRes.status).toBe(422);
        }

        await page.locator('button:has-text("Tambah Barang Baru")').first().click();
        await expect(itemForm).toBeVisible();
        await itemForm.locator('select[name="inventory_type"]').selectOption('retail');
        await itemForm.locator('input[name="name"]').fill(retailNoEdName);
        await itemForm.locator('input[name="normal_price"]').fill('120000');
        await itemForm.locator('input[name="initial_stock"]').fill('3');
        await itemForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        const dbCheck = runPhpJson(`
            $names = $input['names'];
            $res = [];
            foreach ($names as $n) {
                $it = \\App\\Models\\Item::with(['batches', 'movements'])->where('name', $n)->first();
                if ($it) {
                    $b = $it->batches->first();
                    $m = $it->movements->first();
                    $res[$n] = [
                        'id' => $it->id,
                        'inventory_type' => $it->inventory_type,
                        'stock' => (int) $it->stock,
                        'normal_price' => (float) $it->normal_price,
                        'promo_price' => $it->promo_price !== null ? (float) $it->promo_price : null,
                        'size' => $it->size,
                        'points_earned' => (int) $it->points_earned,
                        'image_url' => $it->image_url,
                        'benefits' => $it->benefits,
                        'is_featured' => (bool) $it->is_featured,
                        'batch_count' => $it->batches->count(),
                        'batch_code' => $b?->batch_code,
                        'expired_date' => $b?->expired_date?->toDateString(),
                        'movement_ref' => $m?->reference_type,
                        'movement_type' => $m?->type,
                    ];
                }
            }
            $auditCount = \\App\\Models\\AuditLog::where('action', 'CREATE_INVENTORY_ITEM')
                ->where('description', 'like', '%' . $input['suffix'] . '%')
                ->count();
            $expectedRetailPoints = \\App\\Models\\Item::calculateDefaultRewardPoints(250000);
            echo json_encode(['items' => $res, 'audit_count' => $auditCount, 'expected_retail_points' => $expectedRetailPoints]);
        `, { names: [retailName, medName, opsName, retailNoEdName], suffix });

        for (const n of [retailName, medName, opsName, retailNoEdName]) {
            expect(dbCheck.items[n], `Missing item ${n}`).toBeTruthy();
            createdState.itemIds.push(dbCheck.items[n].id);
        }

        expect(dbCheck.items[retailName].inventory_type).toBe('retail');
        expect(dbCheck.items[retailName].stock).toBe(15);
        expect(dbCheck.items[retailName].normal_price).toBe(250000);
        expect(dbCheck.items[retailName].promo_price).toBe(220000);
        expect(dbCheck.items[retailName].size).toBe('50 ml');
        expect(dbCheck.items[retailName].points_earned).toBe(dbCheck.expected_retail_points);
        expect(dbCheck.items[retailName].image_url).toBe('images/placeholder/product.jpg');
        expect(dbCheck.items[retailName].benefits).toEqual(['Mencerahkan kulit', 'Menyamarkan garis halus']);
        expect(dbCheck.items[retailName].is_featured).toBe(true);
        expect(dbCheck.items[retailName].batch_code).toMatch(/^LOT-\d{6}-\d{3}$/);
        expect(dbCheck.items[retailName].movement_ref).toBe('Restock');

        expect(dbCheck.items[medName].inventory_type).toBe('treatment_material');
        expect(dbCheck.items[medName].stock).toBe(10);
        expect(dbCheck.items[medName].batch_code).toMatch(/^LOT-\d{6}-\d{3}$/);

        expect(dbCheck.items[opsName].inventory_type).toBe('operational');
        expect(dbCheck.items[opsName].stock).toBe(20);
        expect(dbCheck.items[opsName].expired_date).toBeNull();

        expect(dbCheck.items[retailNoEdName].inventory_type).toBe('retail');
        expect(dbCheck.items[retailNoEdName].stock).toBe(3);
        expect(dbCheck.items[retailNoEdName].batch_count).toBe(1);
        expect(dbCheck.items[retailNoEdName].expired_date).toBeNull();
        expect(dbCheck.audit_count).toBeGreaterThanOrEqual(4);

        // --- Hapus kategori uji melalui Modal 7 UI (konfirmasi native dialog) ---
        await page.locator('button[title="Kelola kategori inventaris klinik"]').click();
        const delCatForm = page.locator(`form[action$="/admin/categories/${createdCat.id}"]`).first();
        await expect(delCatForm).toBeVisible();
        // Catat: barang retail masih reference category_id, tidak masalah karena kategori dihapus atau set null; bersihkan item ref dulu bila FK constraint ada
        runPhpJson(`
            \\App\\Models\\Item::where('id', $input['itemId'])->update(['category_id' => null]);
            echo json_encode(['ok' => true]);
        `, { itemId: dbCheck.items[retailName].id });
        page.once('dialog', (d) => d.accept());
        await delCatForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        const catDeleted = runPhpJson(`
            echo json_encode(['exists' => \\App\\Models\\Category::where('id', $input['id'])->exists()]);
        `, { id: createdCat.id });
        expect(catDeleted.exists).toBe(false);
        expect(pageErrors).toEqual([]);
    });

    test('FEFO-04 & FEFO-05: Stok Masuk Multi-Batch, fefo_rank (ED Dekat -> Jauh -> Tanpa ED), & Tie-Breaker ED Sama', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const multiName = `Facial Wash FEFO Uji E2E ${suffix}`;
        const tieName = `Gel Soothing TieBreak ${suffix}`;

        const setup = runPhpJson(`
            $inv = app(\\App\\Services\\InventoryService::class);
            $it1 = \\App\\Models\\Item::create([
                'name' => $input['multiName'],
                'slug' => 'fw-fefo-e2e-' . $input['suffix'],
                'inventory_type' => 'retail',
                'type' => 'product',
                'normal_price' => 110000,
                'stock' => 0,
                'min_stock_alert' => 5,
                'unit' => 'Botol',
                'status' => 'active',
            ]);

            // Tie-breaker item: 2 batch ED sama persis +45d, plus 1 batch sudah ED -3d
            $it2 = \\App\\Models\\Item::create([
                'name' => $input['tieName'],
                'slug' => 'gel-tiebreak-' . $input['suffix'],
                'inventory_type' => 'retail',
                'type' => 'product',
                'normal_price' => 95000,
                'stock' => 0,
                'min_stock_alert' => 2,
                'unit' => 'Tube',
                'status' => 'active',
            ]);
            $sameEd = now()->addDays(45)->toDateString();
            $bTie1 = $inv->addStockBatch($it2, 3, $sameEd, null, 'TieBatch Pertamakali');
            $bTie2 = $inv->addStockBatch($it2, 4, $sameEd, null, 'TieBatch Kedua');
            $bExp  = $inv->addStockBatch($it2, 2, now()->subDays(3)->toDateString(), null, 'ExpiredBatch');

            echo json_encode([
                'multi_id' => $it1->id,
                'tie_id' => $it2->id,
                'b_tie1_id' => $bTie1->id,
                'b_tie2_id' => $bTie2->id,
                'b_exp_id' => $bExp->id,
            ]);
        `, { multiName, tieName, suffix });
        createdState.itemIds.push(setup.multi_id, setup.tie_id);

        await switchRole(page, 'admin@example.com');
        await visitAndAssertClean(page, '/admin/inventory');

        const stockForm = page.locator('form[action$="/admin/inventory/stock"]').first();
        const edNearIso = isoDaysFromToday(25);
        const edFarIso = isoDaysFromToday(200);

        // Input Kloter 1: ED Jauh (+200 hari), qty 20
        const multiRow = page.locator('tr[data-inventory-row]', { hasText: multiName }).first();
        await multiRow.locator('button[title="Tambah Stok Masuk (+)"]').click();
        await expect(stockForm).toBeVisible();
        await expect(stockForm.locator('select[name="item_id"]')).toHaveValue(String(setup.multi_id));
        await stockForm.locator('input[name="quantity"]').fill('20');
        await setDatePickerValue(stockForm, 'expired_date', edFarIso);
        await stockForm.locator('input[name="notes"]').fill('Kloter ED Jauh');
        await stockForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        // Input Kloter 2: ED Dekat (+25 hari <= 90h), qty 10
        await page.locator('tr[data-inventory-row]', { hasText: multiName }).first()
            .locator('button[title="Tambah Stok Masuk (+)"]').click();
        await stockForm.locator('input[name="quantity"]').fill('10');
        await setDatePickerValue(stockForm, 'expired_date', edNearIso);
        await stockForm.locator('input[name="notes"]').fill('Kloter ED Dekat');
        await stockForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        // Input Kloter 3: Tanpa ED (kosong), qty 5
        await page.locator('tr[data-inventory-row]', { hasText: multiName }).first()
            .locator('button[title="Tambah Stok Masuk (+)"]').click();
        await stockForm.locator('input[name="quantity"]').fill('5');
        await setDatePickerValue(stockForm, 'expired_date', '');
        await stockForm.locator('input[name="notes"]').fill('Bonus Tanpa ED');
        await stockForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        // Verifikasi tampilan baris di tabel utama
        const updatedRow = page.locator('tr[data-inventory-row]', { hasText: multiName }).first();
        await expect(updatedRow).toContainText('+35');
        await expect(updatedRow).toContainText('35');
        await expect(updatedRow).toContainText('3 Kloter Stok');
        await expect(updatedRow).toContainText('EXP ≤ 90D');
        await expect(updatedRow).toContainText('Sisa: 10 Botol');
        await expect(updatedRow).toContainText('Ambil stok ED ini lebih dulu');

        // Buka Modal 4: Rincian Kloter Stok
        await updatedRow.locator('button[title*="rincian kloter"]').click();
        const batchModal = page.locator('div[role="dialog"][x-show="showBatchesModal"]').first();
        await expect(batchModal).toBeVisible();
        await expect(batchModal).toContainText('Dipakai Duluan');
        await expect(batchModal).toContainText('Urutan ke-2');
        await expect(batchModal).toContainText('Urutan ke-3');
        await expect(batchModal).toContainText('Tanpa Tanggal ED');

        // Verifikasi JSON endpoint batches: rank 1 (+25d), rank 2 (+200d), rank 3 (null ED)
        const multiBatchesResp = await requestInPage(page, `/admin/inventory/items/${setup.multi_id}/batches`);
        expect(multiBatchesResp.status).toBe(200);
        const multiJson = JSON.parse(multiBatchesResp.body);
        expect(multiJson.batches).toHaveLength(3);
        expect(multiJson.batches[0].stock).toBe(10);
        expect(multiJson.batches[0].fefo_rank).toBe(1);
        expect(multiJson.batches[1].stock).toBe(20);
        expect(multiJson.batches[1].fefo_rank).toBe(2);
        expect(multiJson.batches[2].stock).toBe(5);
        expect(multiJson.batches[2].fefo_rank).toBe(3);

        await batchModal.locator('button:has-text("Tutup Rincian")').click();

        // --- FEFO-05: Tie-Breaker ED Sama & Expired UI button 'Catat Buang' ---
        const tieRow = page.locator('tr[data-inventory-row]', { hasText: tieName }).first();
        await tieRow.locator('button[title*="rincian kloter"]').click();
        const tieModal = page.locator('div[role="dialog"][x-show="showBatchesModal"]').first();
        await expect(tieModal).toBeVisible();
        await expect(tieModal).toContainText('Kedaluwarsa');
        await expect(tieModal).toContainText('Catat Buang');
        await expect(tieModal).toContainText('Dipakai Duluan');
        await tieModal.locator('button:has-text("Tutup Rincian")').click();

        // Beli 3 tube lewat Kasir POS -> wajib memotong habis bTie1_id (yang masuk duluan)
        await page.goto('/admin/pos', { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Tamu (Walk-in)")').click();
        await page.locator('#pos-guest-name').fill('Tamu TieBreak FEFO');
        await page.locator('#pos-search-input').fill(tieName);
        const tieCard = page.locator('div.rounded-lg', { hasText: tieName }).first();
        await tieCard.locator('button:has-text("Pilih")').click();
        await page.locator('button[aria-label="Tambah jumlah"]').first().click();
        await page.locator('button[aria-label="Tambah jumlah"]').first().click();
        await page.locator('button:has-text("Bayar & Cetak Struk")').click();
        await page.waitForURL(/\/admin\/orders\/(\d+)/, { timeout: 15000 });
        createdState.orderIds.push(Number(page.url().match(/\/admin\/orders\/(\d+)/)[1]));

        const tieBatchesAfter = await requestInPage(page, `/admin/inventory/items/${setup.tie_id}/batches`);
        const tieJson = JSON.parse(tieBatchesAfter.body);
        const b1 = tieJson.batches.find((b) => b.id === setup.b_tie1_id);
        const b2 = tieJson.batches.find((b) => b.id === setup.b_tie2_id);
        const bExp = tieJson.batches.find((b) => b.id === setup.b_exp_id);
        expect(b1.stock).toBe(0);
        expect(b1.status).toBe('depleted');
        expect(b2.stock).toBe(4);
        expect(b2.status).toBe('active');
        expect(b2.fefo_rank).toBe(1);
        expect(bExp.stock).toBe(2);
        expect(bExp.status).toBe('expired');

        expect(pageErrors).toEqual([]);
    });

    test('FEFO-06: Multi-Batch Split melalui 3 Pintu Keluar (Kasir POS, Selesai Booking Booking, Produk Manual) & Laporan Omzet', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const posName = `Serum Split POS ${suffix}`;
        const addonName = `Cream AddOn Booking ${suffix}`;

        const setup = runPhpJson(`
            $inv = app(\\App\\Services\\InventoryService::class);

            // Produk A untuk Kasir POS (Batch 1: 2 pcs +20h, Batch 2: 5 pcs +120h)
            $itemA = \\App\\Models\\Item::create([
                'name' => $input['posName'],
                'slug' => 'serum-split-pos-' . $input['suffix'],
                'inventory_type' => 'retail',
                'type' => 'product',
                'normal_price' => 150000,
                'stock' => 0,
                'min_stock_alert' => 2,
                'unit' => 'Botol',
                'status' => 'active',
            ]);
            $bA1 = $inv->addStockBatch($itemA, 2, now()->addDays(20)->toDateString(), null, 'POS Batch Near');
            $bA2 = $inv->addStockBatch($itemA, 5, now()->addDays(120)->toDateString(), null, 'POS Batch Far');

            // Produk B untuk Booking Complete + ProductTransaction (1 Batch: 4 pcs +40h)
            $itemB = \\App\\Models\\Item::create([
                'name' => $input['addonName'],
                'slug' => 'cream-addon-booking-' . $input['suffix'],
                'inventory_type' => 'retail',
                'type' => 'product',
                'normal_price' => 80000,
                'stock' => 0,
                'min_stock_alert' => 1,
                'unit' => 'Tube',
                'status' => 'active',
            ]);
            $bB = $inv->addStockBatch($itemB, 4, now()->addDays(40)->toDateString(), null, 'AddOn Batch');

            $treatment = \\App\\Models\\Item::where('type', 'treatment')->firstOrFail();
            $appt = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-E2E-' . $input['suffix'],
                'guest_name' => 'Pasien Booking AddOn E2E',
                'guest_phone' => '081288899900',
                'item_id' => $treatment->id,
                'booking_date' => now()->toDateString(),
                'booking_time' => '11:00',
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'price' => ((float) $treatment->effective_price) + (2 * 80000),
                'gross_price' => ((float) $treatment->effective_price) + (2 * 80000),
            ]);
            \\App\\Models\\BookingItem::create([
                'booking_id' => $appt->id,
                'item_id' => $treatment->id,
                'item_type' => 'treatment',
                'item_name_snapshot' => $treatment->name,
                'quantity' => 1,
                'price' => (float) $treatment->effective_price,
            ]);
            \\App\\Models\\BookingItem::create([
                'booking_id' => $appt->id,
                'item_id' => $itemB->id,
                'item_type' => 'product',
                'item_name_snapshot' => $itemB->name,
                'quantity' => 2,
                'price' => 80000,
            ]);

            echo json_encode([
                'itemA_id' => $itemA->id,
                'bA1_id' => $bA1->id,
                'bA2_id' => $bA2->id,
                'itemB_id' => $itemB->id,
                'bB_id' => $bB->id,
                'appt_id' => $appt->id,
            ]);
        `, { posName, addonName, suffix });

        createdState.itemIds.push(setup.itemA_id, setup.itemB_id);
        createdState.bookingIds.push(setup.appt_id);

        await switchRole(page, 'admin@example.com');

        // Catat baseline omzet hari ini di /admin/reports
        await page.goto('/admin/reports?period=today', { waitUntil: 'domcontentloaded' });
        const baselineRevenue = parseRupiah(
            await page.locator('article', { hasText: 'Pendapatan terbayar' }).locator('p.text-xl').innerText()
        );

        // Jalur 1: Kasir POS beli 3 Botol Produk A (Rp 450.000) -> split 2 dari bA1 + 1 dari bA2
        await page.goto('/admin/pos', { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Tamu (Walk-in)")').click();
        await page.locator('#pos-guest-name').fill('Tamu Split FEFO POS');
        await page.locator('#pos-search-input').fill(posName);
        await page.locator('div.rounded-lg', { hasText: posName }).first().locator('button:has-text("Pilih")').click();
        await page.locator('button[aria-label="Tambah jumlah"]').first().click();
        await page.locator('button[aria-label="Tambah jumlah"]').first().click();
        await expect(page.locator('strong:has-text("Rp 450.000")').first()).toBeVisible();
        await page.locator('button:has-text("Bayar & Cetak Struk")').click();
        await page.waitForURL(/\/admin\/orders\/(\d+)/, { timeout: 15000 });
        createdState.orderIds.push(Number(page.url().match(/\/admin\/orders\/(\d+)/)[1]));

        // Jalur 2: Selesaikan Booking via UI (dengan custom data-confirm dialog) -> potong 2 Produk B
        await page.goto(`/admin/bookings/${setup.appt_id}`, { waitUntil: 'domcontentloaded' });
        await page.locator(`form[action$="/admin/bookings/${setup.appt_id}/complete"] button[type="submit"]`).click();
        const confirmBtn = page.locator('button:has-text("Selesaikan Treatment")').last();
        await expect(confirmBtn).toBeVisible();
        await confirmBtn.click();
        await page.waitForLoadState('domcontentloaded');

        // Ambil order yang terbentuk oleh booking complete agar ikut ter-cleanup
        const apptDb = runPhpJson(`
            $ord = \\App\\Models\\Order::where('booking_id', $input['apptId'])->first();
            echo json_encode(['order_id' => $ord?->id]);
        `, { apptId: setup.appt_id });
        if (apptDb.order_id) {
            createdState.orderIds.push(apptDb.order_id);
        }

        // Jalur 3: POST /admin/products/transactions (1 pcs Produk B)
        const csrf = await page.locator('input[name="_token"]').first().inputValue();
        const trxResp = await requestInPage(page, '/admin/products/transactions', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-TOKEN': csrf,
            },
            body: new URLSearchParams({
                item_id: String(setup.itemB_id),
                quantity: '1',
                payment_method: 'Cash',
                notes: 'Uji Jalur 3 ProductTransaction',
            }).toString(),
        });
        expect([200, 302]).toContain(trxResp.status);

        // Verifikasi hasil multi-batch split & mutasi di database
        const verify = runPhpJson(`
            $itemA = \\App\\Models\\Item::find($input['itemA_id']);
            $bA1 = \\App\\Models\\ItemBatch::find($input['bA1_id']);
            $bA2 = \\App\\Models\\ItemBatch::find($input['bA2_id']);
            $movsA = \\App\\Models\\InventoryMovement::where('item_id', $input['itemA_id'])
                ->where('reference_type', 'Order')
                ->orderBy('id')
                ->get(['item_batch_id', 'quantity', 'type'])
                ->toArray();

            $itemB = \\App\\Models\\Item::find($input['itemB_id']);
            $movsB = \\App\\Models\\InventoryMovement::where('item_id', $input['itemB_id'])
                ->where('type', 'out')
                ->orderBy('id')
                ->get(['reference_type', 'quantity'])
                ->toArray();

            $trx = \\App\\Models\\ProductTransaction::where('item_id', $input['itemB_id'])->first();

            echo json_encode([
                'itemA_stock' => (int) $itemA->stock,
                'bA1_stock' => (int) $bA1->stock,
                'bA1_status' => $bA1->status,
                'bA2_stock' => (int) $bA2->stock,
                'bA2_status' => $bA2->status,
                'movsA' => $movsA,
                'itemB_stock' => (int) $itemB->stock,
                'movsB' => $movsB,
                'trx_id' => $trx?->id,
            ]);
        `, setup);

        if (verify.trx_id) {
            createdState.productTransactionIds.push(verify.trx_id);
        }

        expect(verify.itemA_stock).toBe(4);
        expect(verify.bA1_stock).toBe(0);
        expect(verify.bA1_status).toBe('depleted');
        expect(verify.bA2_stock).toBe(4);
        expect(verify.bA2_status).toBe('active');
        expect(verify.movsA).toHaveLength(2);
        expect(verify.movsA[0].quantity).toBe(2);
        expect(verify.movsA[1].quantity).toBe(1);

        expect(verify.itemB_stock).toBe(1); // 4 - 2 (Booking) - 1 (ProductTransaction) = 1
        expect(verify.movsB.some((m) => m.reference_type === 'Booking' && m.quantity === 2)).toBe(true);
        expect(verify.movsB.some((m) => m.reference_type === 'ProductTransaction' && m.quantity === 1)).toBe(true);

        // Verifikasi angka omzet di /admin/reports naik tepat >= +450.000 (+ booking total)
        await page.goto('/admin/reports?period=today', { waitUntil: 'domcontentloaded' });
        const updatedRevenue = parseRupiah(
            await page.locator('article', { hasText: 'Pendapatan terbayar' }).locator('p.text-xl').innerText()
        );
        expect(updatedRevenue).toBeGreaterThanOrEqual(baselineRevenue + 450000);
        const productsCsv = await requestInPage(page, '/admin/reports/export?type=products&period=today&format=csv');
        expect(productsCsv.status).toBe(200);
        expect(productsCsv.body).toContain(posName);

        expect(pageErrors).toEqual([]);
    });

    test('FEFO-07: Proteksi Blokir Penjualan Saat Sebagian Batch Kedaluwarsa (usableStock < qty)', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const itemName = `Night Cream Expired Guard ${suffix}`;

        const setup = runPhpJson(`
            $inv = app(\\App\\Services\\InventoryService::class);
            $item = \\App\\Models\\Item::create([
                'name' => $input['name'],
                'slug' => 'night-cream-expired-guard-' . $input['suffix'],
                'inventory_type' => 'retail',
                'type' => 'product',
                'normal_price' => 200000,
                'stock' => 0,
                'min_stock_alert' => 2,
                'unit' => 'Pot',
                'status' => 'active',
            ]);
            // Simulasikan batch ED lewat yg masih berstatus 'active' (sebelum cron/deduct mengecek)
            $bExp = $inv->addStockBatch($item, 7, now()->subDays(5)->toDateString(), null, 'Batch Sudah Lewat ED');
            $bOk  = $inv->addStockBatch($item, 3, now()->addDays(90)->toDateString(), null, 'Batch Layak Pakai');
            echo json_encode([
                'item_id' => $item->id,
                'bExp_id' => $bExp->id,
                'bOk_id' => $bOk->id,
            ]);
        `, { name: itemName, suffix });
        createdState.itemIds.push(setup.item_id);

        await switchRole(page, 'admin@example.com');
        await page.goto('/admin/pos', { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Tamu (Walk-in)")').click();
        await page.locator('#pos-guest-name').fill('Tamu Guard Expired');
        await page.locator('#pos-search-input').fill(itemName);
        await page.locator('div.rounded-lg', { hasText: itemName }).first().locator('button:has-text("Pilih")').click();

        // Tambah qty menjadi 5 (total stock = 10, usableStock hanya 3!)
        for (let i = 0; i < 4; i++) {
            await page.locator('button[aria-label="Tambah jumlah"]').first().click();
        }
        await page.locator('button:has-text("Bayar & Cetak Struk")').click();

        // Harus ditolak dan memunculkan pesan error tentang stok layak pakai & ED
        await expect(page.locator('body')).toContainText('Stok layak pakai');
        await expect(page.locator('body')).toContainText('Kadaluarsa');
        expect(page.url()).toContain('/admin/pos');

        // Kurangi qty dari 5 -> 3 (tepat sama dengan usableStock = 3)
        await page.locator('button[aria-label="Kurangi jumlah"]').first().click();
        await page.locator('button[aria-label="Kurangi jumlah"]').first().click();
        await page.locator('button:has-text("Bayar & Cetak Struk")').click();
        await page.waitForURL(/\/admin\/orders\/(\d+)/, { timeout: 15000 });
        createdState.orderIds.push(Number(page.url().match(/\/admin\/orders\/(\d+)/)[1]));

        // Verifikasi bOk habis (depleted) dan bExp otomatis terkunci berstatus 'expired' (stock tetap 7)
        const after = runPhpJson(`
            $bExp = \\App\\Models\\ItemBatch::find($input['bExp_id']);
            $bOk  = \\App\\Models\\ItemBatch::find($input['bOk_id']);
            echo json_encode([
                'item_stock' => (int) \\App\\Models\\Item::find($input['item_id'])->stock,
                'bExp_stock' => (int) $bExp->stock,
                'bExp_status' => $bExp->status,
                'bOk_stock' => (int) $bOk->stock,
                'bOk_status' => $bOk->status,
            ]);
        `, setup);
        expect(after.item_stock).toBe(7);
        expect(after.bExp_stock).toBe(7);
        expect(after.bExp_status).toBe('expired');
        expect(after.bOk_stock).toBe(0);
        expect(after.bOk_status).toBe('depleted');

        // Percobaan pembelian 1 pcs lagi via POS saat tersisa hanya 7 unit expired -> wajib ditolak!
        const csrf = await page.locator('input[name="_token"]').first().inputValue();
        const extraPos = await requestInPage(page, '/admin/pos', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({
                customer_type: 'guest',
                customer_name: 'Tamu Guard Zero Usable',
                payment_method: 'Cash',
                items: [{ item_id: setup.item_id, quantity: 1 }],
            }),
        });
        expect(extraPos.status).toBe(422);
        expect(extraPos.body).toContain('Kadaluarsa');
        expect(pageErrors).toEqual([]);
    });

    test('FEFO-08 & FEFO-10: Wastage (Batch Spesifik + Validasi Batas & Auto-FEFO) serta Guard Hapus Barang Berstok', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const ampulName = `Ampul Vit C Wastage Uji E2E ${suffix}`;

        const setup = runPhpJson(`
            $inv = app(\\App\\Services\\InventoryService::class);
            $item = \\App\\Models\\Item::create([
                'name' => $input['name'],
                'slug' => 'ampul-vitc-wastage-' . $input['suffix'],
                'inventory_type' => 'treatment_material',
                'type' => 'product',
                'normal_price' => 0,
                'stock' => 0,
                'min_stock_alert' => 2,
                'unit' => 'Ampul',
                'status' => 'active',
            ]);
            $bExp = $inv->addStockBatch($item, 4, now()->subDays(2)->toDateString(), null, 'Ampul ED');
            $bOk  = $inv->addStockBatch($item, 6, now()->addDays(100)->toDateString(), null, 'Ampul Aktif');
            echo json_encode([
                'item_id' => $item->id,
                'bExp_id' => $bExp->id,
                'bOk_id' => $bOk->id,
            ]);
        `, { name: ampulName, suffix });
        createdState.itemIds.push(setup.item_id);

        await switchRole(page, 'admin@example.com');
        await page.goto('/admin/inventory', { waitUntil: 'domcontentloaded' });

        // --- FEFO-10 Guard saat stok > 0 ---
        const itemRow = page.locator('tr[data-inventory-row]', { hasText: ampulName }).first();
        await itemRow.locator('button[title*="Hapus Data Barang"]').click();
        const delModal = page.locator('div[role="dialog"]', { hasText: 'Hapus Barang Inventaris' }).first();
        await expect(delModal).toBeVisible();
        await expect(delModal).toContainText('Tidak Dapat Dihapus');
        await expect(delModal.locator('form button:has-text("Hapus Permanen")')).toHaveCount(0);
        await delModal.locator('button:has-text("Mengerti")').click();

        // Direct DELETE request saat stock = 10 -> wajib ditolak backend
        const csrf = await page.locator('input[name="_token"]').first().inputValue();
        await requestInPage(page, `/admin/inventory/items/${setup.item_id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-TOKEN': csrf,
            },
            body: new URLSearchParams({ _method: 'DELETE' }).toString(),
        });
        const stillExists = runPhpJson(`echo json_encode(['exists' => \\App\\Models\\Item::where('id', $input['id'])->exists()]);`, { id: setup.item_id });
        expect(stillExists.exists).toBe(true);

        // --- FEFO-08 A: Shortcut 'Catat Buang' dari Modal Batch -> isi 5 (> sisa 4) ditolak ---
        await itemRow.locator('button[title*="rincian kloter"]').click();
        const batchModal = page.locator('div[role="dialog"][x-show="showBatchesModal"]').first();
        await expect(batchModal).toBeVisible();
        await batchModal.locator('button:has-text("Catat Buang")').first().click();

        const wastageForm = page.locator('form[action$="/admin/inventory/wastage"]').first();
        await expect(wastageForm).toBeVisible();
        await expect(wastageForm.locator('select[name="item_batch_id"]')).toHaveValue(String(setup.bExp_id));
        await wastageForm.locator('input[name="quantity"]').fill('5');
        await wastageForm.locator('textarea[name="reason"]').fill('Tes melebihi stok batch');
        await wastageForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('tidak mencukupi untuk pengurangan 5');

        // Sekarang isi valid 4 pcs pada Batch ED -> habis sebagai expired_waste
        await page.locator('tr[data-inventory-row]', { hasText: ampulName }).first()
            .locator('button[title="Catat Barang Rusak / Kadaluarsa"]').click();
        await wastageForm.locator('select[name="item_batch_id"]').selectOption(String(setup.bExp_id));
        await wastageForm.locator('select[name="type"]').selectOption('expired_waste');
        await wastageForm.locator('input[name="quantity"]').fill('4');
        await wastageForm.locator('textarea[name="reason"]').fill('Pemusnahan ampul ED sesuai SOP');
        await wastageForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        // --- FEFO-08 B: Auto-FEFO Damaged 2 pcs dari sisa 6 pcs Batch Aktif ---
        await page.locator('tr[data-inventory-row]', { hasText: ampulName }).first()
            .locator('button[title="Catat Barang Rusak / Kadaluarsa"]').click();
        await wastageForm.locator('select[name="item_batch_id"]').selectOption('');
        await wastageForm.locator('select[name="type"]').selectOption('damaged');
        await wastageForm.locator('input[name="quantity"]').fill('2');
        await wastageForm.locator('textarea[name="reason"]').fill('Ampul pecah saat tindakan');
        await wastageForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        const afterWastage = runPhpJson(`
            $item = \\App\\Models\\Item::find($input['item_id']);
            $bExp = \\App\\Models\\ItemBatch::find($input['bExp_id']);
            $bOk  = \\App\\Models\\ItemBatch::find($input['bOk_id']);
            $movs = \\App\\Models\\InventoryMovement::where('item_id', $input['item_id'])->pluck('type')->all();
            echo json_encode([
                'stock' => (int) $item->stock,
                'bExp_stock' => (int) $bExp->stock,
                'bExp_status' => $bExp->status,
                'bOk_stock' => (int) $bOk->stock,
                'mov_types' => $movs,
            ]);
        `, setup);
        expect(afterWastage.stock).toBe(4);
        expect(afterWastage.bExp_stock).toBe(0);
        expect(afterWastage.bExp_status).toBe('expired');
        expect(afterWastage.bOk_stock).toBe(4);
        expect(afterWastage.mov_types).toContain('expired_waste');
        expect(afterWastage.mov_types).toContain('damaged');

        // Nol-kan sisa 4 pcs lalu hapus permanen lewat UI Modal 6
        await page.locator('tr[data-inventory-row]', { hasText: ampulName }).first()
            .locator('button[title="Catat Barang Rusak / Kadaluarsa"]').click();
        await wastageForm.locator('select[name="type"]').selectOption('damaged');
        await wastageForm.locator('input[name="quantity"]').fill('4');
        await wastageForm.locator('textarea[name="reason"]').fill('Nol-kan stok untuk uji hapus');
        await wastageForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        const zeroRow = page.locator('tr[data-inventory-row]', { hasText: ampulName }).first();
        await expect(zeroRow).toContainText('-10');
        await zeroRow.locator('button[title*="Hapus Data Barang"]').click();
        const confirmDelForm = page.locator(`form[action$="/admin/inventory/items/${setup.item_id}"]`).first();
        await expect(confirmDelForm).toBeVisible();
        await confirmDelForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        const deletedCheck = runPhpJson(`
            echo json_encode([
                'item_exists' => \\App\\Models\\Item::where('id', $input['id'])->exists(),
                'audit_delete' => \\App\\Models\\AuditLog::where('action', 'DELETE_INVENTORY_ITEM')->where('record_id', (string) $input['id'])->exists(),
            ]);
        `, { id: setup.item_id });
        expect(deletedCheck.item_exists).toBe(false);
        expect(deletedCheck.audit_delete).toBe(true);
        expect(pageErrors).toEqual([]);
    });

    test('FEFO-09: Refund Transaksi POS Mengaktifkan Kembali Batch Depleted & Fallback Batch RET-', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        const setup = runPhpJson(`
            $inv = app(\\App\\Services\\InventoryService::class);
            $orderService = app(\\App\\Services\\OrderService::class);
            $cashier = \\App\\Models\\User::where('email', 'admin@example.com')->firstOrFail();

            // Skenario A: 1 batch aktif dibeli habis via POS lalu direfund -> batch kembali 'active'
            $itemA = \\App\\Models\\Item::create([
                'name' => 'Toner Refund E2E A ' . $input['suffix'],
                'slug' => 'toner-refund-e2e-a-' . $input['suffix'],
                'inventory_type' => 'retail',
                'type' => 'product',
                'normal_price' => 100000,
                'stock' => 0,
                'unit' => 'Botol',
                'status' => 'active',
            ]);
            $batchA = $inv->addStockBatch($itemA, 3, now()->addDays(90)->toDateString(), null, 'Batch Refund A');
            $orderA = $orderService->createOrder([
                'customer_type' => 'guest',
                'customer_name' => 'Tamu Refund A',
                'payment_method' => 'Cash',
                'items' => [['item_id' => $itemA->id, 'quantity' => 3]],
            ], $cashier);

            // Skenario B: batch lama menjadi expired sebelum refund -> wajib buat batch RET-
            $itemB = \\App\\Models\\Item::create([
                'name' => 'Cream Refund E2E B ' . $input['suffix'],
                'slug' => 'cream-refund-e2e-b-' . $input['suffix'],
                'inventory_type' => 'retail',
                'type' => 'product',
                'normal_price' => 120000,
                'stock' => 0,
                'unit' => 'Pot',
                'status' => 'active',
            ]);
            $batchB = $inv->addStockBatch($itemB, 2, now()->addDays(5)->toDateString(), null, 'Batch Refund B');
            $orderB = $orderService->createOrder([
                'customer_type' => 'guest',
                'customer_name' => 'Tamu Refund B',
                'payment_method' => 'Cash',
                'items' => [['item_id' => $itemB->id, 'quantity' => 2]],
            ], $cashier);
            // Ubah tanggal ED batchB ke kemarin dan status expired agar skenario fallback RET- teruji
            $batchB->update([
                'expired_date' => now()->subDay()->toDateString(),
                'status' => 'expired',
            ]);

            echo json_encode([
                'itemA_id' => $itemA->id,
                'batchA_id' => $batchA->id,
                'orderA_id' => $orderA->id,
                'itemB_id' => $itemB->id,
                'batchB_id' => $batchB->id,
                'orderB_id' => $orderB->id,
            ]);
        `, { suffix });

        createdState.itemIds.push(setup.itemA_id, setup.itemB_id);
        createdState.orderIds.push(setup.orderA_id, setup.orderB_id);

        await switchRole(page, 'admin@example.com');

        // Refund Order A via UI /admin/orders/{id}
        await page.goto(`/admin/orders/${setup.orderA_id}`, { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Batalkan / Refund")').click();
        const refundFormA = page.locator(`form[action$="/admin/orders/${setup.orderA_id}/refund"]`).first();
        await expect(refundFormA).toBeVisible();
        await refundFormA.locator('textarea[name="reason"]').fill('Pasien salah pilih varian');
        await refundFormA.locator('button:has-text("Konfirmasi Refund")').click();
        await page.waitForLoadState('domcontentloaded');

        // Refund Order B via UI /admin/orders/{id}
        await page.goto(`/admin/orders/${setup.orderB_id}`, { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Batalkan / Refund")').click();
        const refundFormB = page.locator(`form[action$="/admin/orders/${setup.orderB_id}/refund"]`).first();
        await expect(refundFormB).toBeVisible();
        await refundFormB.locator('textarea[name="reason"]').fill('Batal transaksi B untuk uji RET batch');
        await refundFormB.locator('button:has-text("Konfirmasi Refund")').click();
        await page.waitForLoadState('domcontentloaded');

        const verify = runPhpJson(`
            $itemA = \\App\\Models\\Item::find($input['itemA_id']);
            $batchA = \\App\\Models\\ItemBatch::find($input['batchA_id']);
            $movA = \\App\\Models\\InventoryMovement::where('item_id', $input['itemA_id'])->where('reference_type', 'RefundReversal')->first();

            $itemB = \\App\\Models\\Item::find($input['itemB_id']);
            $retBatchB = \\App\\Models\\ItemBatch::where('item_id', $input['itemB_id'])->where('batch_code', 'like', 'RET-%')->first();
            $movB = \\App\\Models\\InventoryMovement::where('item_id', $input['itemB_id'])->where('reference_type', 'RefundReversal')->first();

            echo json_encode([
                'itemA_stock' => (int) $itemA->stock,
                'batchA_stock' => (int) $batchA->stock,
                'batchA_status' => $batchA->status,
                'movA_type' => $movA?->type,
                'itemB_stock' => (int) $itemB->stock,
                'retB_code' => $retBatchB?->batch_code,
                'retB_stock' => (int) ($retBatchB?->stock ?? 0),
                'retB_status' => $retBatchB?->status,
                'movB_type' => $movB?->type,
            ]);
        `, setup);

        expect(verify.itemA_stock).toBe(3);
        expect(verify.batchA_stock).toBe(3);
        expect(verify.batchA_status).toBe('active');
        expect(verify.movA_type).toBe('in');

        expect(verify.itemB_stock).toBe(2);
        expect(verify.retB_code).toMatch(/^RET-\d{6}-\d{3}$/);
        expect(verify.retB_stock).toBe(2);
        expect(verify.retB_status).toBe('active');
        expect(verify.movB_type).toBe('in');
        expect(pageErrors).toEqual([]);
    });

    test('FEFO-11, FEFO-12, & FEFO-13: Filter 5 Kondisi, Import CSV Auto-Detect, & Ekspor Excel 15 Kolom / CSV Bebas SKU', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        const seeded = runPhpJson(`
            $inv = app(\\App\\Services\\InventoryService::class);
            $make = fn($name, $invType, $stock, $edDays, $minAlert = 5) => (function() use ($inv, $name, $invType, $stock, $edDays, $minAlert, $input) {
                $it = \\App\\Models\\Item::create([
                    'name' => $name . ' ' . $input['suffix'],
                    'slug' => \\Illuminate\\Support\\Str::slug($name . '-' . $input['suffix'] . '-' . rand(100,999)),
                    'inventory_type' => $invType,
                    'type' => 'product',
                    'normal_price' => $invType === 'retail' ? 120000 : 0,
                    'stock' => 0,
                    'min_stock_alert' => $minAlert,
                    'unit' => 'Pcs',
                    'status' => 'active',
                ]);
                if ($stock > 0) {
                    $ed = $edDays === null ? null : now()->addDays($edDays)->toDateString();
                    $inv->addStockBatch($it, $stock, $ed, null, 'Seed Filter E2E');
                }
                return $it->id;
            })();

            echo json_encode([
                'normal_id' => $make('Kondisi Filter E2E Normal', 'retail', 12, 150, 5),
                'low_id'    => $make('Kondisi Filter E2E Menipis', 'retail', 3, 150, 5),
                'soon_id'   => $make('Kondisi Filter E2E HampirED', 'treatment_material', 8, 30, 5),
                'exp_id'    => $make('Kondisi Filter E2E Expired', 'retail', 6, -10, 5),
                'zero_id'   => $make('Kondisi Filter E2E Habis', 'operational', 0, null, 5),
            ]);
        `, { suffix });
        createdState.itemIds.push(seeded.normal_id, seeded.low_id, seeded.soon_id, seeded.exp_id, seeded.zero_id);

        await switchRole(page, 'admin@example.com');
        await visitAndAssertClean(page, '/admin/inventory');

        // --- FEFO-11: Filter Search, Tab Tipe, Sort Dropdown, Status Dropdown ---
        const searchBox = page.locator('input[type="search"][name="search"]').first();
        await searchBox.fill('Kondisi Filter E2E');
        await expect(page.locator('button:has-text("Reset")')).toBeVisible();

        // Uji pengurutan umum client-side + sinkronisasi URL & link export
        const sortSelect = page.locator('select[name="sort"]').first();
        await expect(sortSelect).toBeVisible();
        await expect(sortSelect).toHaveValue('newest');
        const visibleRowNames = async () => await page
            .locator('tr[data-inventory-row]:not([hidden])')
            .evaluateAll((rows) => rows.map((r) => r.dataset.inventoryName || ''));

        await sortSelect.selectOption('name_asc');
        expect(await visibleRowNames()).toEqual([
            `Kondisi Filter E2E Expired ${suffix}`,
            `Kondisi Filter E2E Habis ${suffix}`,
            `Kondisi Filter E2E HampirED ${suffix}`,
            `Kondisi Filter E2E Menipis ${suffix}`,
            `Kondisi Filter E2E Normal ${suffix}`,
        ]);
        await expect(page).toHaveURL(/sort=name_asc/);
        await expect(page.locator('#inventory-export-link')).toHaveAttribute('href', /sort=name_asc/);

        await sortSelect.selectOption('name_desc');
        expect(await visibleRowNames()).toEqual([
            `Kondisi Filter E2E Normal ${suffix}`,
            `Kondisi Filter E2E Menipis ${suffix}`,
            `Kondisi Filter E2E HampirED ${suffix}`,
            `Kondisi Filter E2E Habis ${suffix}`,
            `Kondisi Filter E2E Expired ${suffix}`,
        ]);

        await sortSelect.selectOption('stock_asc');
        const stockAscNames = await visibleRowNames();
        expect(stockAscNames[0]).toBe(`Kondisi Filter E2E Habis ${suffix}`);
        expect(stockAscNames[stockAscNames.length - 1]).toBe(`Kondisi Filter E2E Normal ${suffix}`);

        await sortSelect.selectOption('ed_nearest');
        const edNearestNames = await visibleRowNames();
        expect(edNearestNames[0]).toBe(`Kondisi Filter E2E Expired ${suffix}`);
        expect(edNearestNames[1]).toBe(`Kondisi Filter E2E HampirED ${suffix}`);

        await sortSelect.selectOption('oldest');
        expect(await visibleRowNames()).toEqual([
            `Kondisi Filter E2E Normal ${suffix}`,
            `Kondisi Filter E2E Menipis ${suffix}`,
            `Kondisi Filter E2E HampirED ${suffix}`,
            `Kondisi Filter E2E Expired ${suffix}`,
            `Kondisi Filter E2E Habis ${suffix}`,
        ]);

        await sortSelect.selectOption('newest');
        expect(await visibleRowNames()).toEqual([
            `Kondisi Filter E2E Habis ${suffix}`,
            `Kondisi Filter E2E Expired ${suffix}`,
            `Kondisi Filter E2E HampirED ${suffix}`,
            `Kondisi Filter E2E Menipis ${suffix}`,
            `Kondisi Filter E2E Normal ${suffix}`,
        ]);

        // Filter ke suffix ini saja (5 items) -> periksa masing-masing status dropdown
        const statusSelect = page.locator('select[name="status"]').first();
        await statusSelect.selectOption('expired');
        await expect(page.locator(`tr[data-inventory-row]:not([hidden])`, { hasText: `Kondisi Filter E2E Expired ${suffix}` })).toBeVisible();
        await expect(page.locator(`tr[data-inventory-row]:not([hidden])`, { hasText: `Kondisi Filter E2E Normal ${suffix}` })).toHaveCount(0);

        await statusSelect.selectOption('expiring_soon');
        await expect(page.locator(`tr[data-inventory-row]:not([hidden])`, { hasText: `Kondisi Filter E2E HampirED ${suffix}` })).toBeVisible();

        await statusSelect.selectOption('low_stock');
        await expect(page.locator(`tr[data-inventory-row]:not([hidden])`, { hasText: `Kondisi Filter E2E Menipis ${suffix}` })).toBeVisible();
        await expect(page.locator(`tr[data-inventory-row]:not([hidden])`, { hasText: `Kondisi Filter E2E Habis ${suffix}` })).toBeVisible();

        // Tab Tipe Bahan Medis + Reset status ke All
        await statusSelect.selectOption('all');
        await page.getByRole('button', { name: 'Bahan Medis', exact: true }).click();
        await expect(page.locator(`tr[data-inventory-row]:not([hidden])`, { hasText: `Kondisi Filter E2E HampirED ${suffix}` })).toBeVisible();
        await expect(page.locator(`tr[data-inventory-row]:not([hidden])`, { hasText: `Kondisi Filter E2E Normal ${suffix}` })).toHaveCount(0);

        // Reset filter
        await page.locator('button:has-text("Reset")').click();

        // --- FEFO-12: Import CSV Massal + Auto-Deteksi Tipe ---
        const importRetail = `Serum Import E2E ${suffix}`;
        const importMed = `Filler Import E2E ${suffix}`;
        const importOps = `Tisu Import E2E ${suffix}`;

        const csvContent = [
            'No,Nama Produk,Satuan,Harga,Stok Awal,Masuk,Keluar,Rusak,Stok Akhir,Expired Date,Keterangan',
            `1,${importRetail},Botol,180000,10,0,0,0,10,2027-12-20,Kloter Awal`,
            `2,${importMed},Syringe,0,5,0,0,0,5,2027-08-15,Bahan Dokter`,
            `3,${importOps},Pack,0,12,0,0,0,12,-,Perlengkapan BHP`,
        ].join('\n');

        const tempCsvPath = path.join(os.tmpdir(), `fefo-import-${suffix}.csv`);
        fs.writeFileSync(tempCsvPath, csvContent, 'utf8');
        createdState.tempFiles.push(tempCsvPath);

        await page.locator('button:has-text("Import Excel")').click();
        const importForm = page.locator('form[action$="/admin/inventory/import"]').first();
        await expect(importForm).toBeVisible();
        await importForm.locator('input[type="file"][name="csv_file"]').setInputFiles(tempCsvPath);
        await importForm.locator('button:has-text("Mulai Impor Data")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('Berhasil mengimpor 3 data barang');

        const importCheck = runPhpJson(`
            $r = [];
            foreach ($input['names'] as $n) {
                $it = \\App\\Models\\Item::with('batches')->where('name', $n)->first();
                $r[$n] = [
                    'id' => $it?->id,
                    'type' => $it?->inventory_type,
                    'stock' => (int) ($it?->stock ?? 0),
                    'ed' => $it?->batches->first()?->expired_date?->toDateString(),
                ];
            }
            echo json_encode($r);
        `, { names: [importRetail, importMed, importOps] });

        createdState.itemIds.push(importCheck[importRetail].id, importCheck[importMed].id, importCheck[importOps].id);
        expect(importCheck[importRetail].type).toBe('retail');
        expect(importCheck[importRetail].stock).toBe(10);
        expect(importCheck[importMed].type).toBe('treatment_material');
        expect(importCheck[importMed].stock).toBe(5);
        expect(importCheck[importOps].type).toBe('operational');
        expect(importCheck[importOps].stock).toBe(12);
        expect(importCheck[importOps].ed).toBeNull();

        // --- FEFO-13: Export Excel (.xlsx) 15 Kolom & CSV Bebas SKU ---
        const downloadPromise = page.waitForEvent('download');
        await page.locator('#inventory-export-link').click();
        const download = await downloadPromise;
        const tempXlsxPath = path.join(os.tmpdir(), `fefo-export-${suffix}.xlsx`);
        await download.saveAs(tempXlsxPath);
        createdState.tempFiles.push(tempXlsxPath);

        const excelCheck = runPhpJson(`
            $spreadsheet = \\PhpOffice\\PhpSpreadsheet\\IOFactory::load($input['path']);
            $sheet = $spreadsheet->getActiveSheet();
            $headers = [];
            foreach (range('A', 'O') as $col) {
                $headers[$col] = trim((string) $sheet->getCell($col . '6')->getValue());
            }
            $extraCol = trim((string) $sheet->getCell('P6')->getValue());
            echo json_encode([
                'count' => count(array_filter($headers)),
                'headers' => $headers,
                'extra_p' => $extraCol,
                'has_sku' => collect($headers)->contains(fn ($h) => str_contains(strtolower($h), 'sku')),
            ]);
        `, { path: tempXlsxPath });

        expect(excelCheck.count).toBe(15);
        expect(excelCheck.extra_p).toBe('');
        expect(excelCheck.headers.A).toBe('No');
        expect(excelCheck.headers.M).toBe('Batch FEFO Terdekat');
        expect(excelCheck.has_sku).toBe(false);

        const csvResp = await requestInPage(page, '/admin/inventory/export?format=csv');
        expect(csvResp.status).toBe(200);
        expect(csvResp.body.toLowerCase()).not.toContain('sku');
        expect(csvResp.body).toContain(importRetail);

        // --- FEFO-13B: Unduh Template Resmi (.xlsx) & Impor File Excel Asli (.xlsx) ---
        await page.locator('button:has-text("Import Excel")').click();
        const xlsxImportForm = page.locator('form[action$="/admin/inventory/import"]').first();
        await expect(xlsxImportForm).toBeVisible();

        const tplDownloadPromise = page.waitForEvent('download');
        await page.locator('#inventory-download-template-link').click();
        const tplDownload = await tplDownloadPromise;
        const tempTemplatePath = path.join(os.tmpdir(), `fefo-template-${suffix}.xlsx`);
        await tplDownload.saveAs(tempTemplatePath);
        createdState.tempFiles.push(tempTemplatePath);

        const xlsxRetail = `Excel Native Retail E2E ${suffix}`;
        const xlsxMed = `Excel Native Medis E2E ${suffix}`;
        runPhpJson(`
            $spreadsheet = \\PhpOffice\\PhpSpreadsheet\\IOFactory::load($input['tpl']);
            $sheet = $spreadsheet->getSheet(0);
            $sheet->fromArray([1, $input['retail'], 'Produk Skincare (Retail)', '', 'Botol', 225000, 9, '25/09/2027', 'Impor XLSX E2E'], null, 'A7');
            $sheet->fromArray([2, $input['med'], 'Bahan Treatment Medis', '', 'Ampul', 0, 4, '-', 'Tanpa ED XLSX'], null, 'A8');
            $writer = new \\PhpOffice\\PhpSpreadsheet\\Writer\\Xlsx($spreadsheet);
            $writer->save($input['out']);
            echo json_encode(['ok' => true]);
        `, {
            tpl: tempTemplatePath,
            out: tempTemplatePath,
            retail: xlsxRetail,
            med: xlsxMed,
        });

        await xlsxImportForm.locator('input[type="file"][name="csv_file"]').setInputFiles(tempTemplatePath);
        await xlsxImportForm.locator('button:has-text("Mulai Impor Data")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('Berhasil mengimpor 2 data barang');

        const xlsxCheck = runPhpJson(`
            $r = [];
            foreach ([$input['retail'], $input['med']] as $n) {
                $it = \\App\\Models\\Item::with('batches')->where('name', $n)->first();
                $r[$n] = [
                    'id' => $it?->id,
                    'type' => $it?->inventory_type,
                    'price' => (float) ($it?->normal_price ?? 0),
                    'image' => $it?->image_url,
                    'points' => (int) ($it?->points_earned ?? 0),
                    'stock' => (int) ($it?->stock ?? 0),
                    'ed' => $it?->batches->first()?->expired_date?->toDateString(),
                ];
            }
            echo json_encode($r);
        `, { retail: xlsxRetail, med: xlsxMed });

        createdState.itemIds.push(xlsxCheck[xlsxRetail].id, xlsxCheck[xlsxMed].id);
        expect(xlsxCheck[xlsxRetail].type).toBe('retail');
        expect(xlsxCheck[xlsxRetail].price).toBe(225000);
        expect(xlsxCheck[xlsxRetail].image).toBe('images/placeholder/product.jpg');
        expect(xlsxCheck[xlsxRetail].points).toBeGreaterThan(0);
        expect(xlsxCheck[xlsxRetail].stock).toBe(9);
        expect(xlsxCheck[xlsxRetail].ed).toBe('2027-09-25');

        expect(xlsxCheck[xlsxMed].type).toBe('treatment_material');
        expect(xlsxCheck[xlsxMed].stock).toBe(4);
        expect(xlsxCheck[xlsxMed].ed).toBeNull();

        expect(pageErrors).toEqual([]);
    });

    test('FEFO-14: Otorisasi RBAC Inventaris (Customer/Karyawan 403) & Responsivitas Mobile (360x800)', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        // Customer dilarang akses inventaris
        await switchRole(page, 'customertest@example.com');
        const custResp = await page.goto('/admin/inventory', { waitUntil: 'domcontentloaded' });
        expect([403, 302]).toContain(custResp?.status());

        // Karyawan KPI dilarang akses inventaris
        await switchRole(page, 'budi@example.com');
        const karyResp = await page.goto('/admin/inventory', { waitUntil: 'domcontentloaded' });
        expect([403, 302]).toContain(karyResp?.status());

        // Admin di viewport mobile 360x800: nol overflow + modal bottom sheet pas layar
        await page.setViewportSize({ width: 360, height: 800 });
        await switchRole(page, 'admin@example.com');
        await visitAndAssertClean(page, '/admin/inventory');

        // Buka Modal Tambah Barang Baru di 360px
        await page.locator('button:has-text("Tambah Barang Baru")').first().click();
        const modal = page.locator('form[action$="/admin/inventory/items"] button[type="submit"]').first();
        await expect(modal).toBeVisible();
        await page.keyboard.press('Escape');

        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow).toBeLessThanOrEqual(2);
        expect(pageErrors).toEqual([]);
    });
});
