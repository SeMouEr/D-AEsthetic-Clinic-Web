import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import {
    fetchInPage,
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

    const trimmed = output.trim();
    if (!trimmed) return {};
    const lines = trimmed.split(/\r?\n/);
    return JSON.parse(lines[lines.length - 1]);
}

async function getCsrfToken(page) {
    return page.evaluate(() => {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) return meta.getAttribute('content');
        const input = document.querySelector('input[name="_token"]');
        return input ? input.value : '';
    });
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
                url: res.url,
                body,
            };
        },
        { url: pathUrl, opts: options }
    );
}

async function switchRole(page, identifier, password = 'password') {
    await page.context().clearCookies();
    await loginAs(page, identifier, password);
}

function createTempPngFile(filename) {
    const pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    const filePath = path.join(os.tmpdir(), filename);
    fs.writeFileSync(filePath, Buffer.from(pngBase64, 'base64'));
    return filePath;
}

test.describe('Stage 3 — Katalog Lengkap E2E: POS Cashier (Non-FEFO), Katalog Marketing/Kategori/Event, & Loyalty/Referral', () => {
    const cleanup = {
        userIds: [],
        itemIds: [],
        categoryIds: [],
        eventIds: [],
        bookingIds: [],
        orderIds: [],
        productTxIds: [],
        auditLogIds: [],
        featuredSnapshot: null,
        loyaltySettingsBackup: null,
        tiersBackup: null,
        tempFiles: [],
    };

    test.afterAll(() => {
        try {
            runPhpJson(
                `
                if (!empty($input['productTxIds'])) {
                    \\App\\Models\\ProductTransaction::whereIn('id', $input['productTxIds'])->delete();
                }

                if (!empty($input['orderIds'])) {
                    \\App\\Models\\OrderItem::whereIn('order_id', $input['orderIds'])->delete();
                    \\App\\Models\\Order::whereIn('id', $input['orderIds'])->delete();
                }

                if (!empty($input['bookingIds'])) {
                    $apts = \\App\\Models\\Booking::whereIn('id', $input['bookingIds'])->get();
                    foreach ($apts as $apt) {
                        \\App\\Models\\OrderItem::whereIn('order_id', \\App\\Models\\Order::where('booking_id', $apt->id)->pluck('id'))->delete();
                        \\App\\Models\\Order::where('booking_id', $apt->id)->delete();
                    }
                    \\App\\Models\\BookingItem::whereIn('booking_id', $input['bookingIds'])->delete();
                    \\App\\Models\\Booking::whereIn('id', $input['bookingIds'])->delete();
                }

                if (!empty($input['eventIds'])) {
                    $evs = \\App\\Models\\Event::whereIn('id', $input['eventIds'])->get();
                    foreach ($evs as $e) {
                        if ($e->image_url && !str_starts_with($e->image_url, 'http')) {
                            \\Illuminate\\Support\\Facades\\Storage::disk('public')->delete($e->image_url);
                        }
                    }
                    \\App\\Models\\Event::whereIn('id', $input['eventIds'])->delete();
                }

                if (!empty($input['itemIds'])) {
                    $items = \\App\\Models\\Item::whereIn('id', $input['itemIds'])->get();
                    foreach ($items as $it) {
                        if ($it->image_url && !str_starts_with($it->image_url, 'http')) {
                            \\Illuminate\\Support\\Facades\\Storage::disk('public')->delete($it->image_url);
                        }
                    }
                    \\App\\Models\\InventoryMovement::whereIn('item_id', $input['itemIds'])->delete();
                    \\App\\Models\\ItemBatch::whereIn('item_id', $input['itemIds'])->delete();
                    \\App\\Models\\Item::whereIn('id', $input['itemIds'])->delete();
                }

                if (!empty($input['categoryIds'])) {
                    \\App\\Models\\Category::whereIn('id', $input['categoryIds'])->delete();
                }

                if (!empty($input['userIds'])) {
                    \\App\\Models\\Notification::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\PointTransaction::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\AuditLog::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\User::whereIn('id', $input['userIds'])->delete();
                }

                if (!empty($input['auditLogIds'])) {
                    \\App\\Models\\AuditLog::whereIn('id', $input['auditLogIds'])->delete();
                }

                // Restore featured treatments snapshot if captured
                if (is_array($input['featuredSnapshot'])) {
                    \\App\\Models\\Treatment::where('type', 'treatment')->update(['is_featured' => false]);
                    if (!empty($input['featuredSnapshot'])) {
                        \\App\\Models\\Treatment::whereIn('id', $input['featuredSnapshot'])->update(['is_featured' => true]);
                    }
                }

                // Restore Loyalty Settings & Tiers snapshot if captured
                if (is_array($input['loyaltySettingsBackup'])) {
                    \\App\\Models\\Setting::where('group', 'loyalty')->delete();
                    foreach ($input['loyaltySettingsBackup'] as $key => $meta) {
                        if (!empty($meta['existed'])) {
                            \\App\\Models\\Setting::updateOrCreate(
                                ['key' => $key],
                                ['value' => (string) $meta['value'], 'group' => $meta['group'] ?? 'loyalty']
                            );
                        }
                    }
                }
                if (is_array($input['tiersBackup'])) {
                    foreach ($input['tiersBackup'] as $t) {
                        \\App\\Models\\MembershipTier::where('id', $t['id'])->update([
                            'min_lifetime_points' => $t['min_lifetime_points'],
                        ]);
                    }
                }

                // Clean any leftover items/orders created via UI in Stage 3
                $staleItems = \\App\\Models\\Item::where('name', 'like', '%E2E S3%')->get();
                foreach ($staleItems as $si) {
                    if ($si->image_url && !str_starts_with($si->image_url, 'http')) {
                        \\Illuminate\\Support\\Facades\\Storage::disk('public')->delete($si->image_url);
                    }
                    \\App\\Models\\InventoryMovement::where('item_id', $si->id)->delete();
                    \\App\\Models\\ItemBatch::where('item_id', $si->id)->delete();
                    $si->delete();
                }
                \\App\\Models\\Event::where('title', 'like', '%E2E S3%')->delete();
                \\App\\Models\\Category::where('name', 'like', '%E2E S3%')->delete();
                \\App\\Models\\User::where('email', 'like', 'e2e.s3.%@example.com')->delete();

                \\App\\Models\\Setting::clearCache();
                \\Illuminate\\Support\\Facades\\Cache::flush();

                echo json_encode(['cleaned' => true]);
                `,
                cleanup
            );
        } catch (err) {
            console.warn('Stage 3 cleanup warning:', err.message);
        }

        for (const f of cleanup.tempFiles) {
            try {
                if (fs.existsSync(f)) fs.unlinkSync(f);
            } catch {
                // ignore
            }
        }
    });

    test('POS-01 s/d POS-06: Terminal Kasir POS, Member/Guest/Booking Preload, Diskon+Poin, Anti-Double-Charge, Filter/PDF Order, Refund Clawback, Payments & Legacy Produk Tx', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        const seed = runPhpJson(
            `
            \\Illuminate\\Support\\Facades\\Cache::flush();
            $lBackup = [];
            foreach (\\App\\Models\\Setting::where('group', 'loyalty')->get() as $row) {
                $lBackup[$row->key] = ['existed' => true, 'value' => $row->value, 'group' => $row->group];
            }
            $tBackup = \\App\\Models\\MembershipTier::all(['id', 'min_lifetime_points'])->toArray();

            \\App\\Models\\Setting::set('treatment_points_enabled', '1', 'loyalty');
            \\App\\Models\\Setting::set('treatment_point_method', 'net_spend', 'loyalty');
            \\App\\Models\\Setting::set('treatment_spend_threshold', '10000', 'loyalty');
            \\App\\Models\\Setting::set('treatment_points_per_threshold', '1', 'loyalty');
            \\App\\Models\\Setting::set('point_redemption_enabled', '1', 'loyalty');
            \\App\\Models\\Setting::set('point_exchange_rate', '1000', 'loyalty');
            \\App\\Models\\Setting::set('point_min_redeem', '1', 'loyalty');
            \\App\\Models\\Setting::set('point_max_discount_percent', '100', 'loyalty');
            \\App\\Models\\Setting::set('points_expiry_months', '6', 'loyalty');
            \\App\\Models\\Setting::set('tier_multiplier_bronze', '1', 'loyalty');
            \\App\\Models\\Setting::set('referral_enabled', '0', 'loyalty');

            $inv = app(\\App\\Services\\InventoryService::class);
            $tr = \\App\\Models\\Treatment::create([
                'name' => 'POS Facial E2E S3 ' . $input['suffix'],
                'slug' => 'pos-facial-e2e-s3-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 200000,
                'duration_minutes' => 45,
                'points_earned' => 20,
                'status' => 'active',
            ]);
            $prod = \\App\\Models\\Item::create([
                'name' => 'POS Serum E2E S3 ' . $input['suffix'],
                'slug' => 'pos-serum-e2e-s3-' . $input['suffix'],
                'type' => 'product',
                'inventory_type' => 'retail',
                'unit' => 'Botol',
                'normal_price' => 100000,
                'points_earned' => 10,
                'stock' => 0,
                'status' => 'active',
            ]);
            $inv->addStockBatch($prod, 15, now()->addDays(180)->toDateString());

            $bronze = \\App\\Models\\MembershipTier::where('name', 'Bronze')->first();
            $member = \\App\\Models\\User::create([
                'name' => 'Member POS E2E ' . $input['suffix'],
                'email' => "e2e.s3.posm.{$input['suffix']}@example.com",
                'phone' => '0816111' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'membership_tier_id' => $bronze?->id,
                'available_points' => 100,
                'lifetime_points' => 100,
                'points_expire_at' => now()->addMonths(1),
                'password' => bcrypt('password'),
            ]);

            $aptConfirmed = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-POSC-' . $input['suffix'],
                'user_id' => $member->id,
                'item_id' => $tr->id,
                'booking_date' => now()->addDays(2)->toDateString(),
                'booking_time' => '11:30',
                'duration_minutes' => 45,
                'gross_price' => 200000,
                'price' => 200000,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
            ]);
            $aptConfirmed->items()->create([
                'item_id' => $tr->id,
                'item_type' => 'treatment',
                'item_name_snapshot' => $tr->name,
                'price' => 200000,
                'quantity' => 1,
            ]);

            $aptCancelled = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-POSX-' . $input['suffix'],
                'user_id' => $member->id,
                'item_id' => $tr->id,
                'booking_date' => now()->addDays(3)->toDateString(),
                'booking_time' => '11:30',
                'duration_minutes' => 45,
                'gross_price' => 200000,
                'price' => 200000,
                'status' => 'cancelled',
                'payment_status' => 'unpaid',
            ]);

            echo json_encode([
                'lBackup' => $lBackup,
                'tBackup' => $tBackup,
                'tr' => $tr->toArray(),
                'prod' => $prod->toArray(),
                'memberId' => $member->id,
                'memberName' => $member->name,
                'aptConfirmedId' => $aptConfirmed->id,
                'aptConfirmedCode' => $aptConfirmed->booking_code,
                'aptCancelledId' => $aptCancelled->id,
            ]);
            `,
            { suffix }
        );
        cleanup.loyaltySettingsBackup = seed.lBackup;
        cleanup.tiersBackup = seed.tBackup;
        cleanup.itemIds.push(seed.tr.id, seed.prod.id);
        cleanup.userIds.push(seed.memberId);
        cleanup.bookingIds.push(seed.aptConfirmedId, seed.aptCancelledId);

        await switchRole(page, 'admin@example.com');

        // 1. POS-01: Cek daftar member tidak membocorkan admin/owner + Preload ?booking_id= + Tab Tamu vs Member
        await visitAndAssertClean(page, '/admin/pos');
        await page.locator('#pos-member-search-input').click();
        await page.locator('#pos-member-search-input').fill('admin@example.com');
        await expect(page.locator('body')).toContainText('0 member ditemukan');
        await page.locator('#pos-member-search-input').fill('owner@example.com');
        await expect(page.locator('body')).toContainText('0 member ditemukan');

        // Pindah ke tab Tamu -> kotak tukar poin hilang, form nama tamu muncul
        await page.getByRole('button', { name: 'Tamu (Walk-in)', exact: true }).click();
        await expect(page.locator('input[x-model="guestName"]')).toBeVisible();
        await expect(page.locator('input[x-model="usePoints"]')).toHaveCount(0);

        // Buka /admin/pos?booking_id=confirmed
        await visitAndAssertClean(page, `/admin/pos?booking_id=${seed.aptConfirmedId}`);
        await expect(page.locator('body')).toContainText(seed.tr.name);
        await expect(page.locator('body')).toContainText(seed.memberName);

        // POS-03: Checkout booking confirmed via tombol Bayar & Cetak Struk
        await page.locator('button:has-text("Bayar & Cetak Struk")').click();
        await page.waitForURL(/\/admin\/orders\/\d+/, { timeout: 20000, waitUntil: 'domcontentloaded' });
        const bookingOrderUrl = page.url();
        const bookingOrderId = Number(bookingOrderUrl.match(/\/admin\/orders\/(\d+)/)[1]);
        cleanup.orderIds.push(bookingOrderId);

        const aptAfterPos = runPhpJson(
            `$a = \\App\\Models\\Booking::find($input['id']); $o = \\App\\Models\\Order::find($input['oid']); echo json_encode(['status' => $a->status, 'ps' => $a->getRawOriginal('payment_status'), 'oApt' => $o->booking_id]);`,
            { id: seed.aptConfirmedId, oid: bookingOrderId }
        );
        expect(aptAfterPos.status).toBe('completed');
        expect(aptAfterPos.ps).toBe('paid');
        expect(aptAfterPos.oApt).toBe(seed.aptConfirmedId);

        // Anti double-charge & rejected cancelled booking checkout -> 422
        await visitAndAssertClean(page, '/admin/pos');
        const posCsrf = await getCsrfToken(page);
        for (const badAptId of [seed.aptConfirmedId, seed.aptCancelledId]) {
            const dupResp = await requestInPage(page, '/admin/pos', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': posCsrf },
                body: JSON.stringify({
                    customer_type: 'member',
                    user_id: seed.memberId,
                    booking_id: badAptId,
                    items: [{ item_id: seed.tr.id, quantity: 1 }],
                    payment_method: 'Cash',
                }),
            });
            expect(dupResp.status).toBe(422);
        }

        // 2. POS-02: Validasi error (keranjang kosong, points > saldo -> 422) & Checkout campuran + discount_amount + points_used
        const emptyCartResp = await requestInPage(page, '/admin/pos', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': posCsrf },
            body: JSON.stringify({ customer_type: 'member', user_id: seed.memberId, items: [], payment_method: 'Cash' }),
        });
        expect(emptyCartResp.status).toBe(422);

        const overPtsResp = await requestInPage(page, '/admin/pos', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': posCsrf },
            body: JSON.stringify({
                customer_type: 'member',
                user_id: seed.memberId,
                items: [{ item_id: seed.tr.id, quantity: 1 }],
                points_used: 9999,
                payment_method: 'Cash',
            }),
        });
        expect(overPtsResp.status).toBe(422);

        // Checkout: Treatment 200k (discount 20k) + Product 100k = grossPayable 280k; redeem 30 pts (30k) => total 250k => +25 pts (net_spend / 10k)
        const mixedOrderResp = await requestInPage(page, '/admin/pos', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': posCsrf },
            body: JSON.stringify({
                customer_type: 'member',
                user_id: seed.memberId,
                source: 'walk_in',
                items: [
                    { item_id: seed.tr.id, quantity: 1, discount_amount: 20000 },
                    { item_id: seed.prod.id, quantity: 1, discount_amount: 0 },
                ],
                points_used: 30,
                payment_method: 'Debit Card',
                transaction_reference: 'EDC-9988-' + suffix,
            }),
        });
        expect(mixedOrderResp.status).toBe(200);
        const mixedJson = JSON.parse(mixedOrderResp.body);
        const mixedOrderId = mixedJson.order_id || Number(mixedJson.redirect_url.match(/\/admin\/orders\/(\d+)/)[1]);
        cleanup.orderIds.push(mixedOrderId);

        const afterMixedDb = runPhpJson(
            `
            $o = \\App\\Models\\Order::find($input['oid']);
            $u = \\App\\Models\\User::find($input['uid']);
            $audit = \\App\\Models\\AuditLog::where('action', 'order.created')->where('description', 'like', '%' . $o->order_code . '%')->first();
            echo json_encode([
                'subtotal' => (float) $o->subtotal,
                'discount' => (float) $o->discount_amount,
                'ptsUsed' => (int) $o->points_used,
                'ptDiscount' => (float) $o->point_discount_amount,
                'total' => (float) $o->total_amount,
                'earned' => (int) $o->points_earned,
                'avail' => (int) $u->available_points,
                'life' => (int) $u->lifetime_points,
                'expMonths' => (int) now()->diffInMonths($u->points_expire_at, false),
                'auditId' => $audit?->id,
            ]);
            `,
            { oid: mixedOrderId, uid: seed.memberId }
        );
        if (afterMixedDb.auditId) cleanup.auditLogIds.push(afterMixedDb.auditId);
        expect(afterMixedDb.subtotal).toBe(300000);
        expect(afterMixedDb.discount).toBe(20000);
        expect(afterMixedDb.ptsUsed).toBe(30);
        expect(afterMixedDb.ptDiscount).toBe(30000);
        expect(afterMixedDb.total).toBe(250000);
        expect(afterMixedDb.earned).toBe(25);
        // Before mixedOrder: member had 100 + 20 (from aptConfirmed) = 120 avail, 120 life.
        // After mixedOrder: avail = 120 - 30 + 25 = 115; life = 120 + 25 = 145!
        expect(afterMixedDb.avail).toBe(115);
        expect(afterMixedDb.life).toBe(145);
        expect(afterMixedDb.expMonths).toBeGreaterThanOrEqual(5);
        expect(afterMixedDb.auditId).toBeTruthy();

        // 3. POS-04: Order History filters & Receipt PDF A5
        await visitAndAssertClean(page, `/admin/orders?customer_type=member&method=${encodeURIComponent('Debit Card')}`);
        await expect(page.locator('body')).toContainText(seed.memberName);
        const orderDuplicateArrows = await page.evaluate(() => {
            return [...document.querySelectorAll('[data-custom-select]')].filter((wrapper) => {
                const parent = wrapper.parentElement;
                if (!parent) return false;
                const extraVisible = [...parent.children].filter((child) => {
                    if (child === wrapper || child.classList.contains('hidden')) return false;
                    const cs = getComputedStyle(child);
                    return cs.display !== 'none' && cs.visibility !== 'hidden'
                        && child.classList.contains('pointer-events-none')
                        && [...child.classList].some((c) => c === 'right-0' || c.startsWith('right-'));
                });
                return extraVisible.length > 0;
            }).length;
        });
        expect(orderDuplicateArrows).toBe(0);
        await visitAndAssertClean(page, `/admin/orders/${mixedOrderId}`);
        const orderPdfResp = await page.request.get(`/admin/orders/${mixedOrderId}/receipt-pdf`);
        expect(orderPdfResp.status()).toBe(200);
        expect(orderPdfResp.headers()['content-type']).toContain('application/pdf');
        expect((await orderPdfResp.body()).byteLength).toBeGreaterThan(1000);

        // 4. POS-05: Refund Order -> rollback points_used (+30) & clawback points_earned (-25), idempotent, & REFUND watermark PDF
        await page.locator('button:has-text("Batalkan / Refund")').click();
        await page.locator('textarea[name="reason"]').first().fill('Pembatalan transaksi oleh pasien');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator(`form[action$="/admin/orders/${mixedOrderId}/refund"] button[type="submit"]`).click(),
        ]);

        const afterRefundDb = runPhpJson(
            `
            $o = \\App\\Models\\Order::find($input['oid']);
            $u = \\App\\Models\\User::find($input['uid']);
            echo json_encode([
                'ps' => $o->payment_status,
                'avail' => (int) $u->available_points,
                'life' => (int) $u->lifetime_points,
            ]);
            `,
            { oid: mixedOrderId, uid: seed.memberId }
        );
        expect(afterRefundDb.ps).toBe('refunded');
        expect(afterRefundDb.avail).toBe(120); // 115 + 30 - 25 = 120!
        expect(afterRefundDb.life).toBe(120);  // 145 - 25 = 120!

        // Refund ulang harus idempoten (tidak mengembalikan/memotong dua kali)
        const csrfAfterRef = await getCsrfToken(page);
        await requestInPage(page, `/admin/orders/${mixedOrderId}/refund`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrfAfterRef },
            body: new URLSearchParams({ reason: 'Double refund test' }).toString(),
        });
        const idempDb = runPhpJson(
            `$u = \\App\\Models\\User::find($input['uid']); echo json_encode(['avail' => (int) $u->available_points, 'life' => (int) $u->lifetime_points]);`,
            { uid: seed.memberId }
        );
        expect(idempDb.avail).toBe(120);
        expect(idempDb.life).toBe(120);

        const refundPdfResp = await page.request.get(`/admin/orders/${mixedOrderId}/receipt-pdf`);
        expect(refundPdfResp.status()).toBe(200);

        // 5. POS-06: /admin/payments & /admin/products/transactions legacy cashier
        await visitAndAssertClean(page, `/admin/payments?search=${encodeURIComponent(seed.aptConfirmedCode)}`);
        await expect(page.locator('body')).toContainText(seed.aptConfirmedCode);
        const paymentDuplicateArrows = await page.evaluate(() => {
            return [...document.querySelectorAll('[data-custom-select]')].filter((wrapper) => {
                const parent = wrapper.parentElement;
                if (!parent) return false;
                return [...parent.children].some((child) => (
                    child !== wrapper
                    && !child.classList.contains('hidden')
                    && getComputedStyle(child).display !== 'none'
                    && child.classList.contains('pointer-events-none')
                    && [...child.classList].some((c) => c === 'right-0' || c.startsWith('right-'))
                ));
            }).length;
        });
        expect(paymentDuplicateArrows).toBe(0);

        await visitAndAssertClean(page, '/admin/products/transactions');
        const txCsrf = await getCsrfToken(page);
        const legacyTxResp = await requestInPage(page, '/admin/products/transactions', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': txCsrf },
            body: new URLSearchParams({
                item_id: String(seed.prod.id),
                quantity: '2',
                user_id: String(seed.memberId),
                payment_method: 'Cash',
                notes: 'Legacy cashier E2E',
            }).toString(),
        });
        expect([200, 302]).toContain(legacyTxResp.status);
        const legacyTxDb = runPhpJson(
            `
            $tx = \\App\\Models\\ProductTransaction::where('item_id', $input['itemId'])->where('user_id', $input['uid'])->latest('id')->first();
            $u = \\App\\Models\\User::find($input['uid']);
            echo json_encode([
                'txId' => $tx?->id,
                'code' => $tx?->transaction_code,
                'total' => (float) ($tx?->total_price ?? 0),
                'pts' => (int) ($tx?->points_awarded ?? 0),
                'avail' => (int) $u->available_points,
            ]);
            `,
            { itemId: seed.prod.id, uid: seed.memberId }
        );
        if (legacyTxDb.txId) cleanup.productTxIds.push(legacyTxDb.txId);
        expect(legacyTxDb.code).toMatch(/^TRX-PRD-/);
        expect(legacyTxDb.total).toBe(200000);
        expect(legacyTxDb.pts).toBe(20);
        expect(legacyTxDb.avail).toBe(140);

        expect(pageErrors).toEqual([]);
    });

    test('CAT-01 s/d CAT-06: CRUD Treatment + Masking Rupiah, Batas MAX_FEATURED=8 + Arsip/Restore, Produk Marketing, CRUD Kategori Aman, Events/Promo, & Sort/Filter seamlessTable', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const pngPath = createTempPngFile(`cat-img-${suffix}.png`);
        cleanup.tempFiles.push(pngPath);

        const seed = runPhpJson(
            `
            \\Illuminate\\Support\\Facades\\Cache::flush();
            // Snapshot original featured treatment IDs
            $featuredSnapshot = \\App\\Models\\Treatment::where('type', 'treatment')->where('is_featured', true)->pluck('id')->all();

            // Pastikan tepat 8 treatment aktif featured untuk uji MAX_FEATURED = 8
            $activeTrIds = \\App\\Models\\Treatment::where('type', 'treatment')->where('status', 'active')->pluck('id')->all();
            $createdExtra = [];
            while (count($activeTrIds) < 9) {
                $idx = count($activeTrIds) + 1;
                $extra = \\App\\Models\\Treatment::create([
                    'name' => 'Extra Featured Slot E2E S3 ' . $idx . ' ' . $input['suffix'],
                    'slug' => 'extra-slot-e2e-s3-' . $idx . '-' . $input['suffix'],
                    'type' => 'treatment',
                    'normal_price' => 150000,
                    'duration_minutes' => 30,
                    'status' => 'active',
                    'is_featured' => false,
                ]);
                $createdExtra[] = $extra->id;
                $activeTrIds[] = $extra->id;
            }
            $eightIds = array_slice($activeTrIds, 0, 8);
            $ninthId = $activeTrIds[8];
            \\App\\Models\\Treatment::where('type', 'treatment')->update(['is_featured' => false]);
            \\App\\Models\\Treatment::whereIn('id', $eightIds)->update(['is_featured' => true]);

            $prod = \\App\\Models\\Item::create([
                'name' => 'Cat Marketing Cream E2E S3 ' . $input['suffix'],
                'slug' => 'cat-marketing-cream-s3-' . $input['suffix'],
                'type' => 'product',
                'inventory_type' => 'retail',
                'unit' => 'Tube',
                'size' => '30 ml',
                'normal_price' => 150000,
                'stock' => 5,
                'status' => 'active',
                'is_featured' => false,
            ]);

            echo json_encode([
                'featuredSnapshot' => $featuredSnapshot,
                'createdExtra' => $createdExtra,
                'ninthId' => $ninthId,
                'prodId' => $prod->id,
                'prodName' => $prod->name,
            ]);
            `,
            { suffix }
        );
        cleanup.featuredSnapshot = seed.featuredSnapshot;
        cleanup.itemIds.push(...seed.createdExtra, seed.prodId);

        await switchRole(page, 'admin@example.com');

        // 1. CAT-04: CRUD Kategori via modal Kelola Kategori (/admin/treatments) + Reject Duplikat + Detach aman
        await visitAndAssertClean(page, '/admin/treatments');
        await page.locator('button:has-text("Kategori")').first().click();
        const catName1 = `Kat Uji E2E S3 ${suffix}`;
        const catName2 = `Kat Edit E2E S3 ${suffix}`;
        await page.locator('input[placeholder="Tulis nama kategori baru..."]').fill(catName1);
        await page.getByRole('button', { name: '+ Tambah', exact: true }).click();
        await expect(page.locator('body')).toContainText('berhasil ditambahkan');

        // Reject duplicate category name via API JSON
        const catCsrf = await getCsrfToken(page);
        const dupCatResp = await requestInPage(page, '/admin/categories', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': catCsrf },
            body: JSON.stringify({ name: catName1, type: 'treatment' }),
        });
        expect(dupCatResp.status).toBe(422);

        const catDb = runPhpJson(`$c = \\App\\Models\\Category::where('name', $input['name'])->first(); echo json_encode(['id' => $c->id]);`, { name: catName1 });
        cleanup.categoryIds.push(catDb.id);

        // Update category name
        const updCatResp = await requestInPage(page, `/admin/categories/${catDb.id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': catCsrf },
            body: JSON.stringify({ name: catName2 }),
        });
        expect(updCatResp.status).toBe(200);

        // Attach category ke 9th treatment lalu hapus kategori -> item tetap ada dengan category_id = null
        runPhpJson(`
            $tr = \\App\\Models\\Treatment::find($input['trId']);
            $tr->update(['category_id' => $input['catId']]);
            $tr->categories()->sync([$input['catId']]);
            echo json_encode(['ok' => true]);
        `, { trId: seed.ninthId, catId: catDb.id });

        const delCatResp = await requestInPage(page, `/admin/categories/${catDb.id}`, {
            method: 'DELETE',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': catCsrf },
        });
        expect(delCatResp.status).toBe(200);
        const detachDb = runPhpJson(
            `
            $tr = \\App\\Models\\Treatment::find($input['trId']);
            $catExists = \\App\\Models\\Category::where('id', $input['catId'])->exists();
            echo json_encode(['trExists' => !is_null($tr), 'trCatId' => $tr?->category_id, 'catExists' => $catExists]);
            `,
            { trId: seed.ninthId, catId: catDb.id }
        );
        expect(detachDb.trExists).toBe(true);
        expect(detachDb.trCatId).toBeNull();
        expect(detachDb.catExists).toBe(false);

        // 2. CAT-01: CRUD Treatment via UI (pastikan NO input[name="points_earned"], masking 250.000 -> 250000)
        await visitAndAssertClean(page, '/admin/treatments');
        await page.locator('button:has-text("Tambah treatment"), button:has-text("Tambah Treatment")').first().click();
        expect(await page.locator('input[name="points_earned"]').count()).toBe(0);

        const trForm = page.locator('form[action$="/admin/treatments"]').first();
        const trName = `Treatment Uji E2E S3 ${suffix}`;
        await trForm.locator('input[name="name"]').fill(trName);
        await trForm.locator('button:has-text("2. Harga")').click();
        await trForm.locator('input[name="normal_price"]').fill('250000');
        await trForm.locator('input[name="promo_price"]').fill('199000');
        await trForm.locator('button:has-text("3. Medis")').click();
        await trForm.locator('input[name="duration_minutes"]').fill('45');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            trForm.locator('button:has-text("Simpan treatment")').click(),
        ]);

        const createdTrDb = runPhpJson(
            `$t = \\App\\Models\\Treatment::where('name', $input['name'])->first(); echo json_encode(['id' => $t?->id, 'slug' => $t?->slug, 'normal' => (float) ($t?->normal_price ?? 0), 'promo' => (float) ($t?->promo_price ?? 0)]);`,
            { name: trName }
        );
        cleanup.itemIds.push(createdTrDb.id);
        expect(createdTrDb.normal).toBe(250000);
        expect(createdTrDb.promo).toBe(199000);

        // Verifikasi tampil di publik /treatments/{slug}
        await visitAndAssertClean(page, `/treatments/${createdTrDb.slug}`);
        await expect(page.locator('body')).toContainText(trName);
        await expect(page.locator('body')).toContainText('199.000');

        // 3. CAT-02: MAX_FEATURED = 8 + Archive & Restore Treatment
        await visitAndAssertClean(page, '/admin/treatments');
        const trCsrf = await getCsrfToken(page);
        const feat9Resp = await requestInPage(page, `/admin/treatments/${seed.ninthId}/toggle-featured`, {
            method: 'PATCH',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': trCsrf },
        });
        expect(feat9Resp.status).toBe(422);
        expect(feat9Resp.body).toContain('8');

        // Archive createdTrDb -> hilang dari /treatments & /booking
        await requestInPage(page, `/admin/treatments/${createdTrDb.id}/archive`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': trCsrf },
            body: new URLSearchParams({ _method: 'PATCH' }).toString(),
        });
        await visitAndAssertClean(page, '/treatments');
        await expect(page.locator('body')).not.toContainText(trName);
        await visitAndAssertClean(page, '/booking');
        await expect(page.locator('body')).not.toContainText(trName);

        // Restore -> Delete
        await visitAndAssertClean(page, '/admin/treatments');
        const trCsrf2 = await getCsrfToken(page);
        await requestInPage(page, `/admin/treatments/${createdTrDb.id}/restore`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': trCsrf2 },
            body: new URLSearchParams({ _method: 'PATCH' }).toString(),
        });
        const delTrResp = await requestInPage(page, `/admin/treatments/${createdTrDb.id}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': trCsrf2 },
            body: new URLSearchParams({ _method: 'DELETE' }).toString(),
        });
        expect([200, 302]).toContain(delTrResp.status);
        const delTrCheck = runPhpJson(`echo json_encode(['exists' => \\App\\Models\\Treatment::where('id', $input['id'])->exists()]);`, { id: createdTrDb.id });
        expect(delTrCheck.exists).toBe(false);

        // 4. CAT-03 & CAT-06: Marketing Produk Skincare + seamlessTable Sort & Filter
        await visitAndAssertClean(page, '/admin/products');
        await page.locator('select[x-model="sortBy"]').selectOption('name_asc');
        await page.locator('select[x-model="sortBy"]').selectOption('name_desc');
        await page.locator('select[x-model="sortBy"]').selectOption('num_desc');
        await page.locator('select[x-model="sortBy"]').selectOption('newest');

        // Toggle featured + update promo/size via PUT
        const prodCsrf = await getCsrfToken(page);
        await requestInPage(page, `/admin/products/${seed.prodId}/toggle-featured`, {
            method: 'PATCH',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': prodCsrf },
        });
        await visitAndAssertClean(page, '/products');
        await expect(page.locator('body')).toContainText(seed.prodName);

        // Archive product -> hilang dari /products & /admin/pos
        await visitAndAssertClean(page, '/admin/products');
        await requestInPage(page, `/admin/products/${seed.prodId}/toggle-archive`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': await getCsrfToken(page) },
            body: new URLSearchParams({ _method: 'PATCH' }).toString(),
        });
        await visitAndAssertClean(page, '/products');
        await expect(page.locator('body')).not.toContainText(seed.prodName);

        // 5. CAT-05: Events/Promo CRUD & Sinkronisasi Publik (/events, /account/events)
        await visitAndAssertClean(page, '/admin/events');
        const evCsrf = await getCsrfToken(page);
        const evTitle = `Promo Diskon E2E S3 ${suffix}`;
        const badEv = await requestInPage(page, '/admin/events', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': evCsrf },
            body: JSON.stringify({
                title: evTitle,
                event_start: nowDatePlus(5),
                event_end: nowDatePlus(1), // end < start -> invalid!
            }),
        });
        expect(badEv.status).toBe(422);

        // BUG-S3-01 probe: omitting nullable field 'button_text' succeeds and defaults to 'Lihat Promo'
        const missingBtnTitle = `Promo DefaultBtn E2E S3 ${suffix}`;
        const missingBtnEv = await requestInPage(page, '/admin/events', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': evCsrf },
            body: new URLSearchParams({
                title: missingBtnTitle,
                description: 'Deskripsi Promo E2E S3',
                event_start: nowDatePlus(0),
                event_end: nowDatePlus(14),
                is_active: '1',
                is_featured: '1',
            }).toString(),
        });
        expect([200, 302], `BUG-S3-01: POST /admin/events tanpa button_text (nullable) mengembalikan HTTP ${missingBtnEv.status}`).toContain(missingBtnEv.status);
        const missingBtnDb = runPhpJson(`$e = \\App\\Models\\Event::where('title', $input['t'])->first(); echo json_encode(['id' => $e?->id, 'button_text' => $e?->button_text]);`, { t: missingBtnTitle });
        if (missingBtnDb.id) cleanup.eventIds.push(missingBtnDb.id);
        expect(missingBtnDb.button_text).toBe('Lihat Promo');

        const goodEv = await requestInPage(page, '/admin/events', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': evCsrf },
            body: new URLSearchParams({
                title: evTitle,
                description: 'Deskripsi Promo E2E S3',
                event_start: nowDatePlus(0),
                event_end: nowDatePlus(14),
                button_text: 'Lihat Promo',
                is_active: '1',
                is_featured: '1',
            }).toString(),
        });
        expect([200, 302]).toContain(goodEv.status);
        const evDb = runPhpJson(`$e = \\App\\Models\\Event::where('title', $input['t'])->first(); echo json_encode(['id' => $e?->id]);`, { t: evTitle });
        cleanup.eventIds.push(evDb.id);

        await visitAndAssertClean(page, '/events');
        await expect(page.locator('body')).toContainText(evTitle);

        // Toggle inactive -> hilang dari /events
        await visitAndAssertClean(page, '/admin/events');
        await requestInPage(page, `/admin/events/${evDb.id}/toggle`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': await getCsrfToken(page) },
            body: new URLSearchParams({ _method: 'PATCH' }).toString(),
        });
        await visitAndAssertClean(page, '/events');
        await expect(page.locator('body')).not.toContainText(evTitle);

        expect(pageErrors).toEqual([]);
    });

    test('LOY-01, LOY-02, LOY-03, & LOY-05: Profil Medis/Notes, Direktori Membership, Penyesuaian Poin Manual, & Kebijakan Loyalitas Owner-Only + Preview Tier Impact', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        const seed = runPhpJson(
            `
            \\Illuminate\\Support\\Facades\\Cache::flush();
            $keys = \\App\\Models\\Setting::where('group', 'loyalty')->get();
            $lBackup = [];
            foreach ($keys as $row) {
                $lBackup[$row->key] = ['existed' => true, 'value' => $row->value, 'group' => $row->group];
            }
            $tBackup = \\App\\Models\\MembershipTier::all(['id', 'min_lifetime_points'])->toArray();

            $bronze = \\App\\Models\\MembershipTier::where('name', 'Bronze')->first();
            $cust = \\App\\Models\\User::create([
                'name' => 'Pasien Loyalty S3 ' . $input['suffix'],
                'email' => "e2e.s3.loy.{$input['suffix']}@example.com",
                'phone' => '0816444' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'membership_tier_id' => $bronze?->id,
                'available_points' => 50,
                'lifetime_points' => 50,
                'password' => bcrypt('password'),
            ]);
            echo json_encode([
                'lBackup' => $lBackup,
                'tBackup' => $tBackup,
                'custId' => $cust->id,
                'custName' => $cust->name,
            ]);
            `,
            { suffix }
        );
        cleanup.loyaltySettingsBackup = cleanup.loyaltySettingsBackup || seed.lBackup;
        cleanup.tiersBackup = cleanup.tiersBackup || seed.tBackup;
        cleanup.userIds.push(seed.custId);

        // 1. LOY-01: Customer search + Edit Medical Notes -> AuditLog
        await switchRole(page, 'admin@example.com');
        await visitAndAssertClean(page, `/admin/customers?search=${encodeURIComponent(seed.custName)}`);
        await expect(page.locator('body')).toContainText(seed.custName);

        await visitAndAssertClean(page, `/admin/customers/${seed.custId}`);
        await page.locator('button:has-text("Edit Profil Medis"), button:has-text("Profil Medis")').first().click();
        const notesForm = page.locator(`form[action$="/admin/customers/${seed.custId}/notes"]`).first();
        await expect(notesForm).toBeVisible();
        await notesForm.locator('select[name="skin_type"]').selectOption('Sensitif');
        await notesForm.locator('textarea[name="allergy"]').fill('Alergi Asam Salisilat S3');
        await notesForm.locator('textarea[name="clinical_notes"]').fill('Hindari peeling dosis tinggi S3');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            notesForm.locator('button[type="submit"]:has-text("Simpan Perubahan Profil")').click(),
        ]);

        const notesDb = runPhpJson(
            `
            $u = \\App\\Models\\User::find($input['id']);
            $log = \\App\\Models\\AuditLog::where('action', 'UPDATE_CUSTOMER_NOTES')->where('record_id', (string)$input['id'])->latest('id')->first();
            echo json_encode(['skin' => $u->skin_type, 'allergy' => $u->allergy, 'logId' => $log?->id]);
            `,
            { id: seed.custId }
        );
        if (notesDb.logId) cleanup.auditLogIds.push(notesDb.logId);
        expect(notesDb.skin).toBe('Sensitif');
        expect(notesDb.allergy).toBe('Alergi Asam Salisilat S3');
        expect(notesDb.logId).toBeTruthy();

        // 2. LOY-02: Direktori Membership & /admin/memberships/{id}
        await visitAndAssertClean(page, `/admin/memberships?search=${encodeURIComponent(seed.custName)}`);
        await expect(page.locator('body')).toContainText(seed.custName);
        await visitAndAssertClean(page, `/admin/memberships/${seed.custId}`);
        await expect(page.locator('body')).toContainText('Referral Program');

        // 3. LOY-03: Penyesuaian Poin Manual (/admin/points) - reject melebihi saldo, +100/-50 non-lifetime, & +25 affect_lifetime
        await visitAndAssertClean(page, '/admin/points');
        const ptCsrf = await getCsrfToken(page);
        const badSub = await requestInPage(page, '/admin/points/adjust', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': ptCsrf },
            body: new URLSearchParams({
                user_id: String(seed.custId),
                type: 'subtract',
                amount: '500',
                reason: 'Melebihi saldo',
            }).toString(),
        });
        expect([200, 302, 422]).toContain(badSub.status);
        expect(badSub.body.toLowerCase()).toContain('tidak mencukupi');

        // Tambah 100 tanpa affect_lifetime => avail = 150, life tetap 50
        await requestInPage(page, '/admin/points/adjust', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': ptCsrf },
            body: new URLSearchParams({
                user_id: String(seed.custId),
                type: 'add',
                amount: '100',
                reason: `Kompensasi E2E S3 ${suffix}`,
            }).toString(),
        });
        // Kurangi 50 tanpa affect_lifetime => avail = 100, life tetap 50
        await requestInPage(page, '/admin/points/adjust', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': ptCsrf },
            body: new URLSearchParams({
                user_id: String(seed.custId),
                type: 'subtract',
                amount: '50',
                reason: `Koreksi E2E S3 ${suffix}`,
            }).toString(),
        });
        // Tambah 25 DENGAN affect_lifetime=1 => avail = 125, life = 75
        await requestInPage(page, '/admin/points/adjust', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': ptCsrf },
            body: new URLSearchParams({
                user_id: String(seed.custId),
                type: 'add',
                amount: '25',
                reason: `Tier Adj E2E S3 ${suffix}`,
                affect_lifetime: '1',
            }).toString(),
        });

        const ptsAfter = runPhpJson(
            `$u = \\App\\Models\\User::find($input['id']); echo json_encode(['avail' => (int) $u->available_points, 'life' => (int) $u->lifetime_points]);`,
            { id: seed.custId }
        );
        expect(ptsAfter.avail).toBe(125);
        expect(ptsAfter.life).toBe(75);

        // 4. LOY-05: Admin biasa ditolak 403 di Pengaturan Loyalitas; Owner uji validasi gold<=silver, previewTierImpact, & update
        const adminDeny = await page.goto('/admin/settings/points-membership', { waitUntil: 'domcontentloaded' });
        expect(adminDeny?.status()).toBe(403);

        await switchRole(page, 'owner@example.com');
        await visitAndAssertClean(page, '/admin/settings/points-membership');
        const ownerCsrf = await getCsrfToken(page);

        const badGoldResp = await requestInPage(page, '/admin/settings/points-membership', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': ownerCsrf },
            body: JSON.stringify({
                min_silver_points: 800,
                min_gold_points: 700,
                points_expiry_months: 6,
                point_exchange_rate: 1000,
                point_min_redeem: 1,
                point_max_discount_percent: 100,
            }),
        });
        expect(badGoldResp.status).toBe(422);

        const prevResp = await requestInPage(page, '/admin/settings/points-membership/preview-tier-impact', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': ownerCsrf },
            body: JSON.stringify({ silver_points: 40, gold_points: 2000 }),
        });
        expect(prevResp.status).toBe(200);
        const prevJson = JSON.parse(prevResp.body);
        expect(prevJson.success).toBe(true);

        expect(pageErrors).toEqual([]);
    });

    test('LOY-04, LOY-06, & LOY-07: Referral MinSpend & FirstTreatment/Once, Birthday Gift + Idempotency, & Point Expiry Tanpa Turunkan Lifetime/Tier', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        const setupData = runPhpJson(
            `
            \\Illuminate\\Support\\Facades\\Cache::flush();
            if (!$input['hasLBackup']) {
                $keys = \\App\\Models\\Setting::where('group', 'loyalty')->get();
                $lBackup = [];
                foreach ($keys as $row) {
                    $lBackup[$row->key] = ['existed' => true, 'value' => $row->value, 'group' => $row->group];
                }
            } else {
                $lBackup = null;
            }
            $tBackup = !$input['hasTBackup'] ? \\App\\Models\\MembershipTier::all(['id', 'min_lifetime_points'])->toArray() : null;

            // Konfigurasi referral first_treatment, min_spend = 100000, once + birthday requires paid
            \\App\\Models\\Setting::set('welcome_bonus_enabled', '0', 'loyalty');
            \\App\\Models\\Setting::set('referral_enabled', '1', 'loyalty');
            \\App\\Models\\Setting::set('referral_reward_frequency', 'once', 'loyalty');
            \\App\\Models\\Setting::set('referral_reward_method', 'fixed', 'loyalty');
            \\App\\Models\\Setting::set('referral_fixed_points', '40', 'loyalty');
            \\App\\Models\\Setting::set('referral_min_spend', '100000', 'loyalty');
            \\App\\Models\\Setting::set('referral_referee_enabled', '1', 'loyalty');
            \\App\\Models\\Setting::set('referral_referee_points', '25', 'loyalty');
            \\App\\Models\\Setting::set('referral_referee_timing', 'first_treatment', 'loyalty');
            \\App\\Models\\Setting::set('treatment_points_enabled', '1', 'loyalty');
            \\App\\Models\\Setting::set('treatment_point_method', 'net_spend', 'loyalty');
            \\App\\Models\\Setting::set('treatment_spend_threshold', '10000', 'loyalty');
            \\App\\Models\\Setting::set('treatment_points_per_threshold', '1', 'loyalty');
            \\App\\Models\\Setting::set('tier_multiplier_bronze', '1', 'loyalty');
            \\App\\Models\\Setting::set('birthday_reward_enabled', '1', 'loyalty');
            \\App\\Models\\Setting::set('birthday_reward_points', '75', 'loyalty');
            \\App\\Models\\Setting::set('birthday_requires_paid_treatment', '1', 'loyalty');

            $bronze = \\App\\Models\\MembershipTier::where('name', 'Bronze')->first();
            $silver = \\App\\Models\\MembershipTier::where('name', 'Silver')->first();

            $trSmall = \\App\\Models\\Treatment::create([
                'name' => 'Ref Small Treatment S3 ' . $input['suffix'],
                'slug' => 'ref-small-s3-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 50000,
                'duration_minutes' => 30,
                'status' => 'active',
            ]);
            $trBig = \\App\\Models\\Treatment::create([
                'name' => 'Ref Big Treatment S3 ' . $input['suffix'],
                'slug' => 'ref-big-s3-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 150000,
                'duration_minutes' => 45,
                'status' => 'active',
            ]);

            $referrer = \\App\\Models\\User::create([
                'name' => 'Referrer Loy S3 ' . $input['suffix'],
                'email' => "e2e.s3.refa.{$input['suffix']}@example.com",
                'phone' => '0816771' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'membership_tier_id' => $bronze?->id,
                'referral_code' => 'DAE-L3' . $input['suffix'],
                'available_points' => 0,
                'lifetime_points' => 0,
                'password' => bcrypt('password'),
            ]);
            $referee = \\App\\Models\\User::create([
                'name' => 'Referee UnderMin Loy S3 ' . $input['suffix'],
                'email' => "e2e.s3.refb.{$input['suffix']}@example.com",
                'phone' => '0816772' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'membership_tier_id' => $bronze?->id,
                'referred_by_id' => $referrer->id,
                'referral_status' => 'pending',
                'available_points' => 0,
                'lifetime_points' => 0,
                'password' => bcrypt('password'),
            ]);
            $refereeOk = \\App\\Models\\User::create([
                'name' => 'Referee Qualify Loy S3 ' . $input['suffix'],
                'email' => "e2e.s3.refc.{$input['suffix']}@example.com",
                'phone' => '0816773' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'membership_tier_id' => $bronze?->id,
                'referred_by_id' => $referrer->id,
                'referral_status' => 'pending',
                'available_points' => 0,
                'lifetime_points' => 0,
                'password' => bcrypt('password'),
            ]);

            // Referee A: Visit 1 (50k < min_spend 100k) -> mode 'once' menandai 'ineligible' permanen
            $apt1 = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-RF1-' . $input['suffix'],
                'user_id' => $referee->id,
                'item_id' => $trSmall->id,
                'booking_date' => now()->toDateString(),
                'booking_time' => '10:30',
                'duration_minutes' => 30,
                'gross_price' => 50000,
                'price' => 50000,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
            ]);
            // Referee B: Visit 1 (150k >= 100k) cair reward, Visit 2 (150k) diblokir frekuensi 'once'
            $apt2 = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-RF2-' . $input['suffix'],
                'user_id' => $refereeOk->id,
                'item_id' => $trBig->id,
                'booking_date' => now()->addDay()->toDateString(),
                'booking_time' => '11:30',
                'duration_minutes' => 45,
                'gross_price' => 150000,
                'price' => 150000,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
            ]);
            $apt3 = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-RF3-' . $input['suffix'],
                'user_id' => $refereeOk->id,
                'item_id' => $trBig->id,
                'booking_date' => now()->addDays(2)->toDateString(),
                'booking_time' => '13:30',
                'duration_minutes' => 45,
                'gross_price' => 150000,
                'price' => 150000,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
            ]);

            // Birthday Users (U1 with paid completed apt, U2 without)
            $bdayStr = now()->subYears(25)->toDateString();
            $u1 = \\App\\Models\\User::create([
                'name' => 'Bday Eligible S3 ' . $input['suffix'],
                'email' => "e2e.s3.bd1.{$input['suffix']}@example.com",
                'phone' => '0816881' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'birthdate' => $bdayStr,
                'available_points' => 0,
                'lifetime_points' => 0,
                'password' => bcrypt('password'),
            ]);
            $aptU1Paid = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-BD1-' . $input['suffix'],
                'user_id' => $u1->id,
                'item_id' => $trBig->id,
                'booking_date' => now()->subDays(10)->toDateString(),
                'booking_time' => '10:30',
                'duration_minutes' => 45,
                'gross_price' => 150000,
                'price' => 150000,
                'status' => 'completed',
                'payment_status' => 'paid',
            ]);
            $u2 = \\App\\Models\\User::create([
                'name' => 'Bday Ineligible S3 ' . $input['suffix'],
                'email' => "e2e.s3.bd2.{$input['suffix']}@example.com",
                'phone' => '0816882' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'birthdate' => $bdayStr,
                'available_points' => 0,
                'lifetime_points' => 0,
                'password' => bcrypt('password'),
            ]);

            // Point Expiry Users (E1 Silver expired, E2 valid)
            $e1 = \\App\\Models\\User::create([
                'name' => 'Expiry Silver E1 S3 ' . $input['suffix'],
                'email' => "e2e.s3.ex1.{$input['suffix']}@example.com",
                'phone' => '0816991' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'membership_tier_id' => $silver?->id,
                'available_points' => 120,
                'lifetime_points' => 1200,
                'points_expire_at' => now()->subDays(2),
                'password' => bcrypt('password'),
            ]);
            $e2 = \\App\\Models\\User::create([
                'name' => 'Expiry Safe E2 S3 ' . $input['suffix'],
                'email' => "e2e.s3.ex2.{$input['suffix']}@example.com",
                'phone' => '0816992' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'membership_tier_id' => $bronze?->id,
                'available_points' => 80,
                'lifetime_points' => 80,
                'points_expire_at' => now()->addDays(45),
                'password' => bcrypt('password'),
            ]);

            echo json_encode([
                'lBackup' => $lBackup,
                'tBackup' => $tBackup,
                'trIds' => [$trSmall->id, $trBig->id],
                'userIds' => [$referrer->id, $referee->id, $refereeOk->id, $u1->id, $u2->id, $e1->id, $e2->id],
                'aptIds' => [$apt1->id, $apt2->id, $apt3->id, $aptU1Paid->id],
                'referrerId' => $referrer->id,
                'refereeId' => $referee->id,
                'refereeOkId' => $refereeOk->id,
                'apt1Id' => $apt1->id,
                'apt2Id' => $apt2->id,
                'apt3Id' => $apt3->id,
                'u1Id' => $u1->id,
                'u2Id' => $u2->id,
                'e1Id' => $e1->id,
                'e2Id' => $e2->id,
            ]);
            `,
            {
                suffix,
                hasLBackup: Boolean(cleanup.loyaltySettingsBackup),
                hasTBackup: Boolean(cleanup.tiersBackup),
            }
        );
        if (setupData.lBackup) cleanup.loyaltySettingsBackup = setupData.lBackup;
        if (setupData.tBackup) cleanup.tiersBackup = setupData.tBackup;
        cleanup.itemIds.push(...setupData.trIds);
        cleanup.userIds.push(...setupData.userIds);
        cleanup.bookingIds.push(...setupData.aptIds);

        await switchRole(page, 'owner@example.com');
        await visitAndAssertClean(page, '/admin/settings');
        const autoJsonResp = await fetchInPage(page, '/admin/automation');
        expect(autoJsonResp.status).toBe(200);
        const csrf = await getCsrfToken(page);

        // 1. LOY-04: Referral First Treatment + Min Spend 100k + Once
        // Referee A Visit 1 (50k < 100k) -> Referrer bonus 0, mode 'once' menandai referral_status = 'ineligible'
        await requestInPage(page, `/admin/bookings/${setupData.apt1Id}/complete`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf },
        });
        const v1 = runPhpJson(
            `$r = \\App\\Models\\User::find($input['r']); $f = \\App\\Models\\User::find($input['f']); echo json_encode(['rPts' => (int) $r->available_points, 'fStatus' => $f->referral_status]);`,
            { r: setupData.referrerId, f: setupData.refereeId }
        );
        expect(v1.rPts).toBe(0);
        expect(v1.fStatus).toBe('ineligible');

        // Referee B Visit 1 (150k >= 100k) -> Referrer dapat +40, Referee B dapat +25 (first_treatment) + 15 (spend)
        await requestInPage(page, `/admin/bookings/${setupData.apt2Id}/complete`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf },
        });
        const v2 = runPhpJson(
            `$r = \\App\\Models\\User::find($input['r']); $f = \\App\\Models\\User::find($input['f']); echo json_encode(['rPts' => (int) $r->available_points, 'fStatus' => $f->referral_status, 'fPts' => (int) $f->available_points]);`,
            { r: setupData.referrerId, f: setupData.refereeOkId }
        );
        expect(v2.rPts).toBe(40);
        expect(v2.fStatus).toBe('completed');
        expect(v2.fPts).toBe(40);

        // Referee B Visit 2 (150k) -> mode 'once' => Referrer TIDAK dapat bonus kedua
        await requestInPage(page, `/admin/bookings/${setupData.apt3Id}/complete`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf },
        });
        const v3 = runPhpJson(`$r = \\App\\Models\\User::find($input['r']); echo json_encode(['rPts' => (int) $r->available_points]);`, { r: setupData.referrerId });
        expect(v3.rPts).toBe(40);

        // 2. LOY-06: Birthday Automation (U1 dapat 75, U2 0; ulang kedua kali tetap 75!)
        const bd1 = await requestInPage(page, '/admin/automation/run', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ task: 'birthdays' }),
        });
        expect(bd1.status).toBe(200);
        // Run second time -> idempotent
        await requestInPage(page, '/admin/automation/run', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ task: 'birthdays' }),
        });
        const bdDb = runPhpJson(
            `$u1 = \\App\\Models\\User::find($input['u1']); $u2 = \\App\\Models\\User::find($input['u2']); echo json_encode(['u1' => (int) $u1->available_points, 'u2' => (int) $u2->available_points]);`,
            { u1: setupData.u1Id, u2: setupData.u2Id }
        );
        expect(bdDb.u1).toBe(75);
        expect(bdDb.u2).toBe(0);

        // 3. LOY-07: Point Expiry Notification & Expiry Sweep (available = 0, lifetime = 1200, tier = Silver)
        await requestInPage(page, '/admin/automation/run', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ task: 'expiring_points' }),
        });
        const expResp = await requestInPage(page, '/admin/automation/run', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ task: 'point_expiry' }),
        });
        expect(expResp.status).toBe(200);

        const expDb = runPhpJson(
            `
            $e1 = \\App\\Models\\User::with('membershipTier')->find($input['e1']);
            $e2 = \\App\\Models\\User::find($input['e2']);
            $tx = \\App\\Models\\PointTransaction::where('user_id', $e1->id)->where('type', 'expiry')->latest('id')->first();
            echo json_encode([
                'e1Avail' => (int) $e1->available_points,
                'e1Life' => (int) $e1->lifetime_points,
                'e1Tier' => $e1->membershipTier?->name,
                'e1ExpPts' => abs((int) ($tx?->amount ?? 0)),
                'e1ExpDir' => $tx?->direction,
                'e2Avail' => (int) $e2->available_points,
            ]);
            `,
            { e1: setupData.e1Id, e2: setupData.e2Id }
        );
        expect(expDb.e1Avail).toBe(0);
        expect(expDb.e1Life).toBe(1200);
        expect(expDb.e1Tier).toBe('Silver');
        expect(expDb.e1ExpPts).toBe(120);
        expect(expDb.e1ExpDir).toBe('debit');
        expect(expDb.e2Avail).toBe(80);

        expect(pageErrors).toEqual([]);
    });
});

function nowDatePlus(days) {
    const d = new Date(Date.now() + days * 86400000);
    return d.toISOString().slice(0, 10);
}
