import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import {
    loginAs,
    trackPageErrors,
} from './helpers.js';

function parseRupiah(text) {
    const digits = String(text || '').replace(/[^0-9]/g, '');
    return digits ? Number(digits) : 0;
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

/**
 * Helper untuk menjalankan potongan kode PHP di dalam konteks aplikasi Laravel
 * secara non-destruktif (hanya membuat/membaca/membersihkan record uji spesifik).
 */
function runPhpJson(phpBody) {
    const bootstrap = `
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
    `;
    const output = execFileSync('php', ['-r', `${bootstrap}\n${phpBody}`], {
        cwd: process.cwd(),
        encoding: 'utf8',
    });

    const trimmed = output.trim();
    const lines = trimmed.split(/\r?\n/);
    return JSON.parse(lines[lines.length - 1]);
}

test.describe('Verifikasi E2E Perbaikan Fase 1 (Poin 01 - 04)', () => {
    const createdState = {
        productIds: [],
        orderIds: [],
        userIds: [],
        notificationIds: [],
        originalExpirySetting: null,
        tempFiles: [],
    };

    test.afterAll(() => {
        // Bersihkan seluruh data sementara hasil pengujian secara non-destruktif
        try {
            runPhpJson(`
                $state = json_decode('${JSON.stringify({
                    productIds: createdState.productIds,
                    orderIds: createdState.orderIds,
                    userIds: createdState.userIds,
                    notificationIds: createdState.notificationIds,
                    originalExpirySetting: createdState.originalExpirySetting,
                })}', true);

                if (!empty($state['orderIds'])) {
                    $orderIds = $state['orderIds'];
                    \\App\\Models\\InventoryMovement::where(function ($q) use ($orderIds) {
                        foreach ($orderIds as $oid) {
                            $q->orWhere('notes', 'like', '%TRX-%')
                                ->orWhere('notes', 'like', '%ORD-%');
                        }
                    })->whereIn('item_id', $state['productIds'] ?: [0])->delete();

                    \\App\\Models\\OrderItem::whereIn('order_id', $orderIds)->delete();
                    \\App\\Models\\Order::whereIn('id', $orderIds)->delete();
                }

                if (!empty($state['productIds'])) {
                    \\App\\Models\\InventoryMovement::whereIn('item_id', $state['productIds'])->delete();
                    \\App\\Models\\ItemBatch::whereIn('item_id', $state['productIds'])->delete();
                    \\App\\Models\\Item::whereIn('id', $state['productIds'])->delete();
                }

                $staleItemIds = \\App\\Models\\Item::where('name', 'like', 'Serum E2E FEFO Phase1%')
                    ->orWhere('name', 'like', 'Produk E2E Lock Stok%')
                    ->pluck('id')
                    ->all();
                if (!empty($staleItemIds)) {
                    \\App\\Models\\InventoryMovement::whereIn('item_id', $staleItemIds)->delete();
                    \\App\\Models\\ItemBatch::whereIn('item_id', $staleItemIds)->delete();
                    \\App\\Models\\Item::whereIn('id', $staleItemIds)->delete();
                }

                if (!empty($state['notificationIds'])) {
                    \\App\\Models\\Notification::whereIn('id', $state['notificationIds'])->delete();
                }

                if (!empty($state['userIds'])) {
                    \\App\\Models\\Notification::whereIn('user_id', $state['userIds'])->delete();
                    \\App\\Models\\PointTransaction::whereIn('user_id', $state['userIds'])->delete();
                    \\App\\Models\\User::whereIn('id', $state['userIds'])->delete();
                }

                // Bersihkan juga user uji E2E yang mungkin tertinggal bila setup terputus
                $staleUserIds = \\App\\Models\\User::where('email', 'like', 'e2e.12m.%@example.com')
                    ->orWhere('email', 'like', 'e2e.6m.%@example.com')
                    ->pluck('id')
                    ->all();
                if (!empty($staleUserIds)) {
                    \\App\\Models\\Notification::whereIn('user_id', $staleUserIds)->delete();
                    \\App\\Models\\PointTransaction::whereIn('user_id', $staleUserIds)->delete();
                    \\App\\Models\\User::whereIn('id', $staleUserIds)->delete();
                }

                if ($state['originalExpirySetting'] !== null) {
                    \\App\\Models\\Setting::set(
                        'points_expiry_months',
                        (string) $state['originalExpirySetting'],
                        'integer',
                        'loyalty'
                    );
                }

                echo json_encode(['cleaned' => true]);
            `);
        } catch (err) {
            console.warn('Cleanup warning:', err.message);
        }

        for (const file of createdState.tempFiles) {
            try {
                if (fs.existsSync(file)) {
                    fs.unlinkSync(file);
                }
            } catch {
                // ignore
            }
        }
    });

    test('1. Pelunasan melalui Kasir POS memotong stok batch FEFO terdekat dan omzet langsung masuk ke AdminReportController', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        // Siapkan 1 produk uji dengan 2 batch aktif berbeda tanggal ED:
        // Batch A (ED +2 bulan, stok 2) -> harus habis terpotong lebih dulu (Prioritas FEFO #1)
        // Batch B (ED +10 bulan, stok 5) -> harus terpotong 1 (sisa 4) saat dibeli 3 unit
        const seed = runPhpJson(`
            $inv = app(\\App\\Services\\InventoryService::class);
            $suffix = substr((string) time(), -5);
            $item = \\App\\Models\\Item::create([
                'name' => 'Serum E2E FEFO Phase1 ' . $suffix,
                'slug' => 'serum-e2e-fefo-phase1-' . $suffix,
                'inventory_type' => 'retail',
                'type' => 'product',
                'normal_price' => 150000,
                'stock' => 0,
                'min_stock_alert' => 2,
                'unit' => 'Botol',
                'status' => 'active',
            ]);

            $batchNear = $inv->addStockBatch(
                $item,
                2,
                now()->addMonths(2)->toDateString(),
                null,
                'Batch FEFO Terdekat E2E'
            );

            $batchFar = $inv->addStockBatch(
                $item,
                5,
                now()->addMonths(10)->toDateString(),
                null,
                'Batch FEFO Jauh E2E'
            );

            echo json_encode([
                'item_id' => $item->id,
                'item_name' => $item->name,
                'price' => (float) $item->normal_price,
                'batch_near_id' => $batchNear->id,
                'batch_near_code' => $batchNear->batch_code,
                'batch_far_id' => $batchFar->id,
                'batch_far_code' => $batchFar->batch_code,
            ]);
        `);
        createdState.productIds.push(seed.item_id);

        // Login sebagai Admin Operasional
        await loginAs(page, 'admin@example.com');

        // 1. Cek baseline Pendapatan Terbayar hari ini di /admin/reports?period=today
        await page.goto('/admin/reports?period=today');
        const revenueCardBefore = page.locator('article', { hasText: 'Pendapatan terbayar' });
        await expect(revenueCardBefore).toBeVisible();
        const revenueTextBefore = await revenueCardBefore.locator('p.text-xl').innerText();
        const baselineRevenue = parseRupiah(revenueTextBefore);

        // 2. Buka Kasir POS (/admin/pos) dan lakukan transaksi pembelian 3 unit (Rp 450.000)
        await page.goto('/admin/pos');
        await expect(page.locator('h1', { hasText: 'Kasir' })).toBeVisible();

        // Pilih mode Tamu (Walk-in)
        await page.locator('button', { hasText: 'Tamu (Walk-in)' }).click();
        const guestName = 'Tamu E2E POS FEFO';
        await page.locator('#pos-guest-name').fill(guestName);
        await page.locator('#pos-guest-phone').fill('081277778888');

        // Cari produk uji di katalog POS
        const searchInput = page.locator('#pos-search-input');
        await searchInput.fill(seed.item_name);

        const productCard = page.locator('div.rounded-lg', { hasText: seed.item_name }).first();
        await expect(productCard).toBeVisible();
        await productCard.locator('button', { hasText: 'Pilih' }).click();

        // Tambah kuantitas menjadi 3 unit (2 dari Batch Near + 1 dari Batch Far)
        const plusBtn = page.locator('button[aria-label="Tambah jumlah"]').first();
        await plusBtn.click();
        await plusBtn.click();

        // Pastikan total pembayaran Rp 450.000
        const expectedOrderTotal = 3 * seed.price; // 450000
        await expect(page.locator('strong', { hasText: 'Rp 450.000' }).first()).toBeVisible();

        // Klik Bayar & Cetak Struk
        await page.locator('button', { hasText: 'Bayar & Cetak Struk' }).click();
        await page.waitForURL(/\/admin\/orders\/(\d+)/, { timeout: 15000 });

        const urlMatch = page.url().match(/\/admin\/orders\/(\d+)/);
        expect(urlMatch).not.toBeNull();
        const orderId = Number(urlMatch[1]);
        createdState.orderIds.push(orderId);

        // Pastikan halaman struk POS menampilkan status LUNAS dan nama produk
        await expect(page.locator('body')).toContainText(seed.item_name);
        await expect(page.locator('body')).toContainText(guestName);

        // 3. Verifikasi pemotongan stok batch FEFO melalui endpoint JSON rincian batch & database
        const batchResponse = await requestInPage(page, `/admin/inventory/items/${seed.item_id}/batches`);
        expect(batchResponse.status).toBe(200);
        const batchData = JSON.parse(batchResponse.body);
        expect(batchData.item.stock).toBe(4);

        const nearBatchAfter = batchData.batches.find((b) => b.id === seed.batch_near_id);
        const farBatchAfter = batchData.batches.find((b) => b.id === seed.batch_far_id);

        expect(nearBatchAfter).toBeDefined();
        expect(nearBatchAfter.stock).toBe(0);
        expect(nearBatchAfter.status).toBe('depleted');

        expect(farBatchAfter).toBeDefined();
        expect(farBatchAfter.stock).toBe(4);
        expect(farBatchAfter.status).toBe('active');
        expect(farBatchAfter.fefo_rank).toBe(1);

        // 4. Verifikasi angka penjualan langsung muncul di Laporan Omzet (AdminReportController)
        await page.goto('/admin/reports?period=today');
        const revenueCardAfter = page.locator('article', { hasText: 'Pendapatan terbayar' });
        await expect(revenueCardAfter).toBeVisible();
        const revenueTextAfter = await revenueCardAfter.locator('p.text-xl').innerText();
        const updatedRevenue = parseRupiah(revenueTextAfter);

        expect(updatedRevenue).toBe(baselineRevenue + expectedOrderTotal);

        // Verifikasi juga export CSV Pembayaran & Penjualan Produk di AdminReportController memuat transaksi POS tersebut
        const paymentsCsv = await requestInPage(page, '/admin/reports/export?type=payments&period=today&format=csv');
        expect(paymentsCsv.status).toBe(200);
        expect(paymentsCsv.body).toContain(guestName);
        expect(paymentsCsv.body).toContain(seed.item_name);

        const productsCsv = await requestInPage(page, '/admin/reports/export?type=products&period=today&format=csv');
        expect(productsCsv.status).toBe(200);
        expect(productsCsv.body).toContain(guestName);
        expect(productsCsv.body).toContain(seed.item_name);

        expect(pageErrors).toEqual([]);
    });

    test('2. NotifyExpiringPoints menghitung jatuh tempo poin sesuai konfigurasi aktif di Aturan Poin (6 bulan), bukan 12 bulan', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        // Siapkan konfigurasi aktif 6 bulan dan 2 member uji:
        // - Member A: transaksi poin 11 bulan 10 hari lalu (jika pakai aturan lama 12 bulan, jatuh tempo 20 hari lagi; tapi dengan aturan 6 bulan sudah lewat 5 bulan lalu -> TIDAK boleh dikirim pengingat)
        // - Member B: masa aktif poin jatuh tempo 20 hari lagi menurut aturan 6 bulan -> WAJIB menerima notifikasi point_expiry_reminder
        const setup = runPhpJson(`
            $original = \\App\\Models\\Setting::getPointsExpiryMonths();
            \\App\\Models\\Setting::set('points_expiry_months', '6', 'integer', 'loyalty');

            $suffix = substr((string) time(), -5);

            // Member A (uji aturan 12 bulan lama vs 6 bulan aktif via fallback transaksi)
            $memberOld12m = \\App\\Models\\User::create([
                'name' => 'Member Uji 12M Legacy ' . $suffix,
                'email' => "e2e.12m.{$suffix}@example.com",
                'phone' => '08130001' . $suffix,
                'password' => bcrypt('password'),
                'role' => 'customer',
                'available_points' => 120,
                'lifetime_points' => 120,
            ]);
            // Kosongkan points_expire_at untuk menguji kalkulasi addMonthsNoOverflow($expiryMonths) pada PointTransaction
            $memberOld12m->forceFill(['points_expire_at' => null])->save();

            $tx11m = \\App\\Models\\PointTransaction::create([
                'user_id' => $memberOld12m->id,
                'amount' => 120,
                'type' => 'earn',
                'description' => 'Poin 11 Bulan Lalu',
            ]);
            $tx11m->forceFill([
                'created_at' => now()->subMonthsNoOverflow(12)->addDays(20),
                'updated_at' => now()->subMonthsNoOverflow(12)->addDays(20),
            ])->save();

            // Member B (uji jatuh tempo 6 bulan aktif: transaksi dibuat 5 bulan 10 hari lalu -> jatuh tempo 20 hari lagi)
            $memberActive6m = \\App\\Models\\User::create([
                'name' => 'Member Uji 6M Aktif ' . $suffix,
                'email' => "e2e.6m.{$suffix}@example.com",
                'phone' => '08130002' . $suffix,
                'password' => bcrypt('password'),
                'role' => 'customer',
                'available_points' => 250,
                'lifetime_points' => 250,
            ]);
            $memberActive6m->forceFill(['points_expire_at' => null])->save();

            $tx5m = \\App\\Models\\PointTransaction::create([
                'user_id' => $memberActive6m->id,
                'amount' => 250,
                'type' => 'earn',
                'description' => 'Poin 5 Bulan Lalu (Aturan 6 Bulan)',
            ]);
            $earnedAt6m = now()->subMonthsNoOverflow(6)->addDays(20);
            $tx5m->forceFill([
                'created_at' => $earnedAt6m,
                'updated_at' => $earnedAt6m,
            ])->save();

            $expectedExpiryFormatted = $earnedAt6m->copy()->addMonthsNoOverflow(6)->translatedFormat('d F Y');

            echo json_encode([
                'original_expiry' => $original,
                'member_12m_id' => $memberOld12m->id,
                'member_12m_name' => $memberOld12m->name,
                'member_6m_id' => $memberActive6m->id,
                'member_6m_name' => $memberActive6m->name,
                'expected_expiry_formatted' => $expectedExpiryFormatted,
            ]);
        `);

        createdState.originalExpirySetting = setup.original_expiry;
        createdState.userIds.push(setup.member_12m_id, setup.member_6m_id);

        // Login sebagai Owner untuk memeriksa halaman Aturan Poin & menjalankan scheduler NotifyExpiringPoints
        await loginAs(page, 'owner@example.com');

        await page.goto('/admin/settings/points-membership');
        await expect(page.locator('input[name="points_expiry_months"]')).toHaveValue('6');

        // Jalankan command NotifyExpiringPoints melalui endpoint otomasi (/admin/automation/run)
        const csrfToken = await page.locator('input[name="_token"]').first().inputValue();
        const autoRes = await requestInPage(page, '/admin/automation/run', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: JSON.stringify({ task: 'expiring_points' }),
        });

        expect(autoRes.status).toBe(200);
        const autoJson = JSON.parse(autoRes.body);
        expect(autoJson.success).toBe(true);

        // Pastikan output command menampilkan "(Masa aktif: 6 bulan)" dan hanya mengirim notifikasi ke Member 6M Aktif
        expect(autoJson.output).toContain('(Masa aktif: 6 bulan)');
        expect(autoJson.output).toContain(setup.member_6m_name);
        expect(autoJson.output).not.toContain(setup.member_12m_name);

        // Verifikasi database Notification
        const verifyDb = runPhpJson(`
            $notif12m = \\App\\Models\\Notification::where('user_id', ${setup.member_12m_id})
                ->where('type', 'point_expiry_reminder')
                ->first();

            $notif6m = \\App\\Models\\Notification::where('user_id', ${setup.member_6m_id})
                ->where('type', 'point_expiry_reminder')
                ->latest('id')
                ->first();

            echo json_encode([
                'has_12m_notif' => $notif12m !== null,
                'has_6m_notif' => $notif6m !== null,
                'notif_6m_id' => $notif6m?->id,
                'notif_6m_message' => $notif6m?->message,
            ]);
        `);

        if (verifyDb.notif_6m_id) {
            createdState.notificationIds.push(verifyDb.notif_6m_id);
        }

        expect(verifyDb.has_12m_notif).toBe(false);
        expect(verifyDb.has_6m_notif).toBe(true);
        expect(verifyDb.notif_6m_message).toContain(setup.expected_expiry_formatted);

        expect(pageErrors).toEqual([]);
    });

    test('3. Katalog produk mengunci mutasi stok tanpa ED saat tambah/edit, dan export Excel inventaris bebas kolom SKU', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await loginAs(page, 'admin@example.com');
        await page.goto('/admin/products');
        await expect(page.locator('h1', { hasText: 'Katalog Produk' })).toBeVisible();

        // 1. Buka Modal Tambah Produk Skincare Baru
        await page.locator('button', { hasText: 'Tambah Produk' }).first().click();

        const createForm = page.locator('form[action$="/admin/products"]').first();
        await expect(createForm).toBeVisible();

        // Pastikan stok awal wajib >= 1 dan field ED langsung terlihat (opsional diisi)
        const createStockInput = createForm.locator('input[name="stock"]');
        await expect(createStockInput).toHaveAttribute('min', '1');
        await expect(createStockInput).toHaveAttribute('required', '');
        await expect(createForm.locator('text=Tanggal Kedaluwarsa (ED) Stok Awal')).toBeVisible();
        await createStockInput.fill('6');
        await expect(createStockInput).toHaveValue('6');

        // Buat produk uji baru dengan stok awal 6 dan ED valid untuk diuji di Modal Edit
        const suffix = String(Date.now()).slice(-5);
        const productName = `Produk E2E Lock Stok ${suffix}`;
        const expiredDate = '2027-09-30';

        const createdProduct = runPhpJson(`
            $inv = app(\\App\\Services\\InventoryService::class);
            $cat = \\App\\Models\\Category::where('type', 'product')->first();
            $item = \\App\\Models\\Item::create([
                'name' => '${productName}',
                'slug' => 'produk-e2e-lock-stok-${suffix}',
                'category_id' => $cat?->id,
                'inventory_type' => 'retail',
                'type' => 'product',
                'normal_price' => 185000,
                'stock' => 0,
                'min_stock_alert' => 3,
                'unit' => 'Pot',
                'status' => 'active',
            ]);
            if ($cat) {
                $item->categories()->sync([$cat->id]);
            }
            $inv->addStockBatch($item, 6, '${expiredDate}', null, 'Stok Awal Uji E2E');
            echo json_encode(['id' => $item->id, 'stock' => (int) $item->fresh()->stock]);
        `);
        createdState.productIds.push(createdProduct.id);
        expect(createdProduct.stock).toBe(6);

        // Reload halaman katalog produk dan buka Modal Edit pada produk tersebut
        await page.goto(`/admin/products?search=${encodeURIComponent(productName)}`);
        const productRow = page.locator('tr', { hasText: productName }).first();
        await expect(productRow).toBeVisible();
        await productRow.locator('button', { hasText: 'Edit' }).click();

        // 2. Pastikan Modal Edit Produk TIDAK memiliki input[name="stock"] yang bisa diedit
        await expect(page.locator('h3', { hasText: 'Edit Produk Skincare' })).toBeVisible();
        const editForm = page.locator(`form[enctype="multipart/form-data"][action$="/admin/products/${createdProduct.id}"]`);
        await expect(editForm).toBeVisible();
        await expect(editForm.locator('input[name="stock"]')).toHaveCount(0);
        await expect(editForm).toContainText('Stok fisik saat ini (Dikelola di Inventaris)');
        await expect(editForm.locator('a[href*="/admin/inventory?type=retail"]')).toBeVisible();

        // Uji juga pengiriman payload spoofing stock=999 ke PUT /admin/products/{id} -> stok wajib tetap 6!
        const csrfToken = await page.locator('input[name="_token"]').first().inputValue();
        await requestInPage(page, `/admin/products/${createdProduct.id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: new URLSearchParams({
                _method: 'PUT',
                name: productName,
                normal_price: '190000',
                stock: '999',
                expired_date: '2029-01-01',
            }).toString(),
        });

        const afterSpoofUpdate = runPhpJson(`
            $item = \\App\\Models\\Item::find(${createdProduct.id});
            echo json_encode([
                'stock' => (int) $item->stock,
                'price' => (float) $item->normal_price,
                'batch_count' => $item->batches()->count(),
            ]);
        `);
        expect(afterSpoofUpdate.price).toBe(190000);
        expect(afterSpoofUpdate.stock).toBe(6); // Stok tidak berubah menjadi 999!
        expect(afterSpoofUpdate.batch_count).toBe(1); // Tidak ada batch tanpa ED baru!

        // 3. Verifikasi file hasil export Excel inventaris (/admin/inventory/export?format=xlsx) tidak memiliki kolom SKU
        await page.goto('/admin/inventory');
        const downloadPromise = page.waitForEvent('download');
        await page.locator('a[href*="/admin/inventory/export"]', { hasText: 'Export Excel (.xlsx)' }).click();
        const download = await downloadPromise;

        const tempXlsxPath = path.join(os.tmpdir(), `e2e-inv-export-${Date.now()}.xlsx`);
        await download.saveAs(tempXlsxPath);
        createdState.tempFiles.push(tempXlsxPath);

        const excelCheck = runPhpJson(`
            $spreadsheet = \\PhpOffice\\PhpSpreadsheet\\IOFactory::load(${JSON.stringify(tempXlsxPath)});
            $sheet = $spreadsheet->getActiveSheet();
            $headers = [];
            foreach (range('A', 'P') as $col) {
                $val = trim((string) $sheet->getCell($col . '6')->getValue());
                if ($val !== '') {
                    $headers[$col] = $val;
                }
            }
            echo json_encode([
                'headers' => $headers,
                'col_a' => $headers['A'] ?? null,
                'col_b' => $headers['B'] ?? null,
                'has_sku' => collect($headers)->contains(fn ($h) => str_contains(strtolower($h), 'sku')),
            ]);
        `);

        expect(excelCheck.col_a).toBe('No');
        expect(excelCheck.col_b).toBe('Nama Barang / Produk');
        expect(excelCheck.has_sku).toBe(false);

        expect(pageErrors).toEqual([]);
    });
});
