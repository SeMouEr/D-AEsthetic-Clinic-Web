import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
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

    const trimmed = output.trim();
    if (!trimmed) return {};
    const lines = trimmed.split(/\r?\n/);
    return JSON.parse(lines[lines.length - 1]);
}

test.describe('Suite 15 — Sinkronisasi TRX Unified, Filter Multi-Hari, & Siklus Booking <-> POS <-> Reopen <-> Refund', () => {
    const cleanup = {
        userIds: [],
        itemIds: [],
        bookingIds: [],
        orderIds: [],
    };

    test.afterAll(() => {
        try {
            runPhpJson(
                `
                if (!empty($input['orderIds'])) {
                    \\App\\Models\\OrderItem::whereIn('order_id', $input['orderIds'])->delete();
                    \\App\\Models\\Order::whereIn('id', $input['orderIds'])->delete();
                }
                if (!empty($input['bookingIds'])) {
                    $apts = $input['bookingIds'];
                    $ordIds = \\App\\Models\\Order::whereIn('booking_id', $apts)->pluck('id')->all();
                    if ($ordIds) {
                        \\App\\Models\\OrderItem::whereIn('order_id', $ordIds)->delete();
                        \\App\\Models\\Order::whereIn('id', $ordIds)->delete();
                    }
                    \\App\\Models\\BookingItem::whereIn('booking_id', $apts)->delete();
                    \\App\\Models\\Booking::whereIn('id', $apts)->delete();
                }
                if (!empty($input['userIds'])) {
                    \\App\\Models\\Notification::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\PointTransaction::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\AuditLog::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\User::whereIn('id', $input['userIds'])->delete();
                }
                if (!empty($input['itemIds'])) {
                    \\App\\Models\\InventoryMovement::whereIn('item_id', $input['itemIds'])->delete();
                    \\App\\Models\\ItemBatch::whereIn('item_id', $input['itemIds'])->delete();
                    \\App\\Models\\Item::whereIn('id', $input['itemIds'])->delete();
                }
                `,
                cleanup
            );
        } catch (err) {
            console.error('Suite 15 cleanup error:', err);
        }
    });

    test('TRX-E2E-01 & 02: Verifikasi kode TRX terpadu, filter multi-hari / range / method pada Orders & Bookings, serta link 2-arah', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await loginAs(page, 'admin@example.com', 'password');

        // 1. Halaman /admin/orders: Pastikan tidak ada teks literal "all" di date-picker dan mendukung preset multi-hari
        await visitAndAssertClean(page, '/admin/orders');
        await expect(page.locator('select option[value="Cash"]')).toHaveCount(1);
        await expect(page.locator('select option[value="Transfer"]')).toHaveCount(1);
        await expect(page.locator('select option[value="7d"]')).toHaveCount(1);
        await expect(page.locator('select option[value="range"]')).toHaveCount(1);
        await expect(page.locator('body')).toContainText(/TRX-\d{8}-\d{4}/);
        await expect(page.locator('body')).not.toContainText(/ORD-\d{8}-\d{4}/);

        // Uji preset "Rentang Tanggal" memunculkan tombol date-picker Dari / Sampai
        const orderDateSelect = page.locator('select[x-model="selectedDate"]').first();
        await orderDateSelect.selectOption('range');
        await expect(page.locator('button:has-text("Tanggal awal")').first()).toBeVisible();

        // Filter metode "QRIS" & pencarian kode TRX di /admin/orders
        await orderDateSelect.selectOption('all');
        await page.locator('select[x-model="selectedMethod"]').first().selectOption('QRIS');
        await expect(page.locator('tbody tr:visible').first()).toContainText('QRIS');
        await page.locator('button:has-text("Reset")').first().click();

        // 2. Halaman /admin/bookings: Sublabel & kode TRX terpadu & filter Refunded + Range
        await visitAndAssertClean(page, '/admin/bookings');
        await expect(page.locator('body')).toContainText('Total seluruh tindakan tuntas');
        await expect(page.locator('body')).toContainText(/TRX-\d{8}-\d{4}/);
        await expect(page.locator('body')).not.toContainText(/APT-\d{6}-\d{4}/);
        await expect(page.locator('button:has-text("Refunded")')).toBeVisible();

        await page.locator('select[x-model="selectedDate"]').first().selectOption('7d');
        await page.locator('select[x-model="selectedDate"]').first().selectOption('range');
        await expect(page.locator('button:has-text("Tanggal awal")').first()).toBeVisible();

        expect(pageErrors).toEqual([]);
    });

    test('TRX-E2E-03: Booking dengan points_used -> POS preload points -> Order TRX sama -> Reopen -> Re-checkout TRX-2', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now();

        const seed = runPhpJson(
            `
            $tr = \\App\\Models\\Item::create([
                'name' => 'Facial E2E Sync ' . $input['suffix'],
                'slug' => 'facial-e2e-sync-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 300000,
                'duration_minutes' => 45,
                'status' => 'active',
                'points_earned' => 30,
            ]);
            $cust = \\App\\Models\\User::factory()->create([
                'name' => 'Pasien E2E Sync ' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'available_points' => 150,
                'lifetime_points' => 150,
            ]);
            $rate = \\App\\Models\\Setting::getPointExchangeRate();
            $disc = 20 * $rate;
            $net = max(0, 300000 - $disc);
            $code = \\App\\Models\\Booking::generateBookingCode();
            $apt = \\App\\Models\\Booking::create([
                'booking_code' => $code,
                'user_id' => $cust->id,
                'item_id' => $tr->id,
                'booking_date' => now()->toDateString(),
                'booking_time' => '11:00',
                'status' => 'confirmed',
                'gross_price' => 300000,
                'price' => $net,
                'points_used' => 20,
                'point_discount_amount' => $disc,
                'payment_status' => 'unpaid',
            ]);
            echo json_encode([
                'trId' => $tr->id,
                'trName' => $tr->name,
                'custId' => $cust->id,
                'aptId' => $apt->id,
                'bookingCode' => $code,
                'expectedNet' => (int) $net,
            ]);
            `,
            { suffix }
        );

        cleanup.itemIds.push(seed.trId);
        cleanup.userIds.push(seed.custId);
        cleanup.bookingIds.push(seed.aptId);

        expect(seed.bookingCode).toMatch(/^TRX-\d{8}-\d{4}$/);

        await loginAs(page, 'admin@example.com', 'password');

        // 1. Buka POS dari ?booking_id=... -> Pastikan toggle pakai poin OTOMATIS aktif & terisi 20 poin
        await visitAndAssertClean(page, `/admin/pos?booking_id=${seed.aptId}`);
        await expect(page.locator('input[x-model="usePoints"]')).toBeChecked();
        await expect(page.locator('input[x-model\\.number="pointsToUse"]')).toHaveValue('20');
        const expectedFormatted = new Intl.NumberFormat('id-ID').format(seed.expectedNet);
        await expect(page.locator('body')).toContainText(`Rp ${expectedFormatted}`);

        // Checkout POS pertama -> order_code harus persis sama dengan booking_code!
        await page.locator('button:has-text("Bayar & Cetak Struk")').click();
        await page.waitForURL(/\/admin\/orders\/\d+/, { timeout: 20000, waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText(seed.bookingCode);

        const order1 = runPhpJson(
            `$o = \\App\\Models\\Order::where('booking_id', $input['aptId'])->first(); echo json_encode(['id' => $o->id, 'code' => $o->order_code, 'ptsUsed' => (int) $o->points_used]);`,
            { aptId: seed.aptId }
        );
        cleanup.orderIds.push(order1.id);
        expect(order1.code).toBe(seed.bookingCode);
        expect(order1.ptsUsed).toBe(20);

        // 2. Buka detail booking lewat klik link dari halaman Orders -> Reopen booking
        await page.locator(`a:has-text("#${seed.bookingCode}")`).click();
        await page.waitForURL(new RegExp(`/admin/bookings/${seed.aptId}`), { waitUntil: 'domcontentloaded' });

        await page.locator('button:has-text("Butuh koreksi? Buka kembali booking")').click();
        await page.locator('textarea[name="reopen_reason"]').fill('Koreksi metode bayar & re-checkout E2E');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('button[type="submit"]:has-text("Ya, Buka Kembali Status")').click(),
        ]);

        // 3. Re-checkout booking via Kasir POS -> mendapatkan suffix -2!
        await page.locator('a:has-text("Buka Kasir POS")').click();
        await page.waitForURL(new RegExp(`/admin/pos\\?booking_id=${seed.aptId}`), { waitUntil: 'load' });
        const reCheckoutBtn = page.locator('button:has-text("Bayar & Cetak Struk")');
        await expect(reCheckoutBtn).toBeEnabled({ timeout: 15000 });
        await Promise.all([
            page.waitForURL(/\/admin\/orders\/\d+/, { timeout: 45000, waitUntil: 'domcontentloaded' }),
            reCheckoutBtn.click(),
        ]);
        await expect(page.locator('body')).toContainText(`${seed.bookingCode}-2`);

        const order2 = runPhpJson(
            `$o = \\App\\Models\\Order::where('booking_id', $input['aptId'])->latest('id')->first(); echo json_encode(['id' => $o->id, 'code' => $o->order_code]);`,
            { aptId: seed.aptId }
        );
        cleanup.orderIds.push(order2.id);
        expect(order2.code).toBe(`${seed.bookingCode}-2`);

        expect(pageErrors).toEqual([]);
    });

    test('NOTIF-E2E-04: Notifikasi validasi POS, Walk-in Booking Modal, Booking Wizard, & Poin muncul tepat di dekat tombol aksi & tetap terlihat saat di-scroll/fullscreen', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await page.setViewportSize({ width: 1280, height: 720 });
        await loginAs(page, 'admin@example.com');

        // 1. Admin POS: scroll ke bawah hingga tombol Bayar & Cetak Struk, klik tanpa pilih member
        await visitAndAssertClean(page, '/admin/pos');
        await page.locator('button:has-text("Pilih")').first().click();

        const payBtn = page.locator('button:has-text("Bayar & Cetak Struk")');
        await payBtn.scrollIntoViewIfNeeded();
        await payBtn.click();

        const posAlert = page.locator('#pos-submit-error-alert');
        await expect(posAlert).toBeVisible();
        await expect(posAlert).toContainText('Silakan pilih member terdaftar terlebih dahulu.');

        const [posAlertBox, payBtnBox] = await Promise.all([
            posAlert.boundingBox(),
            payBtn.boundingBox(),
        ]);
        expect(posAlertBox).toBeTruthy();
        expect(payBtnBox).toBeTruthy();
        expect(posAlertBox.y).toBeGreaterThanOrEqual(0);
        expect(posAlertBox.y + posAlertBox.height).toBeLessThanOrEqual(720);
        expect(posAlertBox.y + posAlertBox.height).toBeLessThanOrEqual(payBtnBox.y + 4);

        // Klik shortcut 'Pilih Member di Atas' -> scroll & fokus ke input pencarian member
        await posAlert.locator('button:has-text("Pilih Member di Atas")').click();
        await page.waitForTimeout(350);
        const memberInput = page.locator('#pos-member-search-input');
        await expect(memberInput).toBeFocused();

        // Pilih member pertama -> alert hilang otomatis
        await page.locator('button:has-text("pts")').first().click();
        await expect(posAlert).toBeHidden();

        // Switch ke Tamu (Walk-in) kosong -> klik Bayar -> alert muncul di atas tombol & hilang saat diisi
        await page.locator('button:has-text("Tamu (Walk-in)")').click();
        await payBtn.scrollIntoViewIfNeeded();
        await payBtn.click();
        await expect(posAlert).toBeVisible();
        await expect(posAlert).toContainText('Nama tamu wajib diisi');
        await page.locator('#pos-guest-name').fill('Tamu Uji Notifikasi');
        await expect(posAlert).toBeHidden();

        // 2. Modal Tambah Booking Manual (/admin/bookings): validasi inline di sticky footer tanpa window.alert
        let unexpectedDialog = false;
        page.on('dialog', () => { unexpectedDialog = true; });
        await visitAndAssertClean(page, '/admin/bookings');
        await page.locator('button:has-text("Tambah Booking Manual")').click();
        const walkInForm = page.locator('form[action$="/admin/bookings"]');
        await expect(walkInForm).toBeVisible();
        const saveWalkInBtn = walkInForm.locator('button[type="submit"]:has-text("Simpan Jadwal Booking")');
        await saveWalkInBtn.click();

        const walkInAlert = walkInForm.locator('[role="alert"]');
        await expect(walkInAlert).toBeVisible();
        await expect(walkInAlert).toContainText('Nama lengkap pasien wajib diisi.');

        await walkInForm.locator('input[name="customer"]').fill('Pasien Uji Inline');
        await walkInForm.locator('input[name="phone"]').fill('081234567890');
        await saveWalkInBtn.click();
        await expect(walkInAlert).toBeVisible();
        await expect(walkInAlert).toContainText('Tambahkan minimal satu treatment ke jadwal booking.');
        expect(unexpectedDialog).toBe(false);
        await walkInForm.locator('button:has-text("Batal")').click();

        // 3. Modal Koreksi Poin (/admin/points): pesan validasi muncul di atas tombol Lanjut Konfirmasi
        await visitAndAssertClean(page, '/admin/points');
        await page.locator('button:has-text("Koreksi poin manual")').click();
        const ptsConfirmBtn = page.locator('button:has-text("Lanjut Konfirmasi")');
        await ptsConfirmBtn.click();
        const ptsAlert = page.locator('[role="alert"]', { hasText: 'Mohon isi jumlah poin minimal 1' });
        await expect(ptsAlert).toBeVisible();
        const [ptsAlertBox, ptsBtnBox] = await Promise.all([
            ptsAlert.boundingBox(),
            ptsConfirmBtn.boundingBox(),
        ]);
        expect(ptsAlertBox.y + ptsAlertBox.height).toBeLessThanOrEqual(ptsBtnBox.y + 4);

        // 4. Booking Wizard (/booking): notifikasi tampil tepat di dekat tombol Lanjut saat di-scroll ke bawah
        await visitAndAssertClean(page, '/booking');
        const nextBtn = page.locator('button:has-text("Lanjut ke Tanggal")').first();
        await nextBtn.scrollIntoViewIfNeeded();
        await nextBtn.click();

        const wizAlert = page.locator('[role="alert"]', { hasText: 'Pilih minimal satu treatment' });
        await expect(wizAlert).toBeVisible();
        const [wizAlertBox, nextBtnBox] = await Promise.all([
            wizAlert.boundingBox(),
            nextBtn.boundingBox(),
        ]);
        expect(wizAlertBox.y).toBeGreaterThanOrEqual(0);
        expect(wizAlertBox.y + wizAlertBox.height).toBeLessThanOrEqual(720);
        expect(wizAlertBox.y + wizAlertBox.height).toBeLessThanOrEqual(nextBtnBox.y + 4);

        expect(pageErrors).toEqual([]);
    });

    test('KPI-SCROLL-01: Sidebar KPI & lembar kanan (/kpi/kelola/indikator) scroll terpisah independen di desktop PC', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await page.setViewportSize({ width: 1280, height: 680 });
        await loginAs(page, 'owner@example.com');
        await visitAndAssertClean(page, '/kpi/kelola/indikator');

        const sidebarBox = await page.locator('#kpi-sidebar').boundingBox();
        const mainScrollBox = await page.locator('#kpi-main-scroll').boundingBox();
        expect(sidebarBox).toBeTruthy();
        expect(mainScrollBox).toBeTruthy();
        expect(Math.round(sidebarBox.height)).toBe(680);

        // 1. Scroll lembar kanan -> hanya #kpi-main-scroll yang terscroll, sidebar & logo tetap diam di top
        await page.mouse.move(mainScrollBox.x + mainScrollBox.width / 2, mainScrollBox.y + mainScrollBox.height / 2);
        await page.mouse.wheel(0, 600);
        await page.waitForTimeout(200);

        const afterMainWheel = await page.evaluate(() => {
            const main = document.getElementById('kpi-main-scroll');
            const nav = document.getElementById('kpi-sidebar-nav');
            const sidebar = document.getElementById('kpi-sidebar');
            return {
                windowY: window.scrollY,
                mainScrollTop: main?.scrollTop || 0,
                mainScrollable: (main?.scrollHeight || 0) > (main?.clientHeight || 0),
                navScrollTop: nav?.scrollTop || 0,
                navScrollable: (nav?.scrollHeight || 0) > (nav?.clientHeight || 0),
                sidebarTop: sidebar?.getBoundingClientRect().top ?? -999,
            };
        });

        expect(afterMainWheel.windowY).toBe(0);
        if (afterMainWheel.mainScrollable) {
            expect(afterMainWheel.mainScrollTop).toBeGreaterThan(0);
        }
        expect(Math.round(afterMainWheel.sidebarTop)).toBe(0);

        // 2. Scroll sidebar -> hanya #kpi-sidebar-nav yang terscroll, #kpi-main-scroll tidak bergeser
        const navBox = await page.locator('#kpi-sidebar-nav').boundingBox();
        const prevMainScrollTop = afterMainWheel.mainScrollTop;
        const prevNavScrollTop = afterMainWheel.navScrollTop;
        await page.mouse.move(navBox.x + navBox.width / 2, navBox.y + navBox.height / 2);
        await page.mouse.wheel(0, 500);
        await page.mouse.wheel(0, 500);
        await page.waitForTimeout(200);

        const afterSidebarWheel = await page.evaluate(() => {
            const main = document.getElementById('kpi-main-scroll');
            const nav = document.getElementById('kpi-sidebar-nav');
            return {
                windowY: window.scrollY,
                mainScrollTop: main?.scrollTop || 0,
                navScrollTop: nav?.scrollTop || 0,
                navScrollable: (nav?.scrollHeight || 0) > (nav?.clientHeight || 0),
            };
        });

        expect(afterSidebarWheel.windowY).toBe(0);
        expect(afterSidebarWheel.mainScrollTop).toBe(prevMainScrollTop);
        if (afterSidebarWheel.navScrollable) {
            expect(afterSidebarWheel.navScrollTop).toBeGreaterThan(prevNavScrollTop);
        }

        expect(pageErrors).toEqual([]);
    });

    test('SETTINGS-UI-01: Tab navigasi /admin/settings tidak bertabrakan di desktop/tablet/mobile & warna ikon kontras pada /admin/settings dan /admin/settings/points-membership', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        await loginAs(page, 'owner@example.com');

        for (const vp of [
            { width: 1280, height: 800, expectSingleRow: true },
            { width: 768, height: 900, expectSingleRow: false },
            { width: 360, height: 780, expectSingleRow: false },
        ]) {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await visitAndAssertClean(page, '/admin/settings');

            const tabAudit = await page.evaluate(() => {
                const nav = document.getElementById('settings-tab-nav');
                const buttons = Array.from(nav.querySelectorAll('button'));
                return buttons.map((btn) => {
                    const rect = btn.getBoundingClientRect();
                    const svg = btn.querySelector('svg');
                    const svgRect = svg ? svg.getBoundingClientRect() : null;
                    const cs = getComputedStyle(btn);
                    const svgCs = svg ? getComputedStyle(svg) : null;
                    return {
                        text: btn.innerText.trim(),
                        scrollWidth: btn.scrollWidth,
                        clientWidth: btn.clientWidth,
                        rect: { x: rect.x, y: rect.y, right: rect.right, bottom: rect.bottom, w: rect.width, h: rect.height },
                        svgInside: svgRect
                            ? svgRect.x >= rect.x - 1 && svgRect.right <= rect.right + 1 && svgRect.y >= rect.y - 1 && svgRect.bottom <= rect.bottom + 1
                            : false,
                        bg: cs.backgroundColor,
                        color: cs.color,
                        svgColor: svgCs?.color || '',
                    };
                });
            });

            expect(tabAudit.length).toBe(4);
            for (const item of tabAudit) {
                expect(item.scrollWidth, `Button "${item.text}" overflowing at ${vp.width}px`).toBeLessThanOrEqual(item.clientWidth + 2);
                expect(item.svgInside, `Icon outside button "${item.text}" at ${vp.width}px`).toBe(true);
                expect(item.svgColor, `Icon color mismatch on "${item.text}"`).toBe(item.color);
            }

            // Pastikan tidak ada tab saling menimpa (tumpang tindih) secara 2D
            for (let i = 0; i < tabAudit.length; i++) {
                for (let j = i + 1; j < tabAudit.length; j++) {
                    const a = tabAudit[i].rect;
                    const b = tabAudit[j].rect;
                    const horizOverlap = a.x < b.right - 1 && b.x < a.right - 1;
                    const vertOverlap = a.y < b.bottom - 1 && b.y < a.bottom - 1;
                    expect(horizOverlap && vertOverlap, `Tab "${tabAudit[i].text}" overlaps "${tabAudit[j].text}" at ${vp.width}px`).toBe(false);
                }
            }

            if (vp.expectSingleRow) {
                const ys = new Set(tabAudit.map((t) => Math.round(t.rect.y)));
                expect(ys.size).toBe(1);
                expect(tabAudit[0].bg).not.toBe(tabAudit[1].bg);
                expect(tabAudit[0].color).not.toBe(tabAudit[1].color);
            }
        }

        // Cek kontras ikon tombol Simpan Perubahan pada /admin/settings/points-membership
        await page.setViewportSize({ width: 1280, height: 800 });
        await visitAndAssertClean(page, '/admin/settings/points-membership');
        const saveHeaderCheck = await page.evaluate(() => {
            const btn = Array.from(document.querySelectorAll('button')).find((b) => b.innerText.includes('Simpan Perubahan'));
            if (!btn) return null;
            const svg = btn.querySelector('svg');
            const btnCs = getComputedStyle(btn);
            const svgCs = svg ? getComputedStyle(svg) : null;
            return {
                btnBg: btnCs.backgroundColor,
                btnColor: btnCs.color,
                svgColor: svgCs?.color || '',
            };
        });
        expect(saveHeaderCheck).not.toBeNull();
        expect(saveHeaderCheck.svgColor).not.toBe(saveHeaderCheck.btnBg);
        expect(saveHeaderCheck.svgColor).toBe(saveHeaderCheck.btnColor);

        expect(pageErrors).toEqual([]);
    });
});
