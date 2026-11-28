import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import {
    fetchInPage,
    getE2EState,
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

async function confirmDialogByButton(page, buttonText) {
    const dialogBtn = page.locator('div[x-data="actionDialog"] button').filter({ hasText: buttonText }).last();
    await expect(dialogBtn).toBeVisible({ timeout: 10000 });
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
        dialogBtn.click(),
    ]);
}

test.describe('Stage 2 — Katalog Lengkap E2E: Portal Pasien (/account/*) & Manajemen Booking (/admin/bookings/*)', () => {
    const cleanup = {
        userIds: [],
        itemIds: [],
        bookingIds: [],
        orderIds: [],
        auditLogIds: [],
        avatarPaths: [],
        tempFiles: [],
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
                    $apts = \\App\\Models\\Booking::whereIn('id', $input['bookingIds'])->get();
                    foreach ($apts as $apt) {
                        if ($apt->before_photo_path) {
                            \\Illuminate\\Support\\Facades\\Storage::disk('local')->delete($apt->before_photo_path);
                        }
                        if ($apt->after_photo_path) {
                            \\Illuminate\\Support\\Facades\\Storage::disk('local')->delete($apt->after_photo_path);
                        }
                        \\App\\Models\\OrderItem::whereIn('order_id', \\App\\Models\\Order::where('booking_id', $apt->id)->pluck('id'))->delete();
                        \\App\\Models\\Order::where('booking_id', $apt->id)->delete();
                    }
                    \\App\\Models\\BookingItem::whereIn('booking_id', $input['bookingIds'])->delete();
                    \\App\\Models\\Booking::whereIn('id', $input['bookingIds'])->delete();
                }

                if (!empty($input['itemIds'])) {
                    \\App\\Models\\InventoryMovement::whereIn('item_id', $input['itemIds'])->delete();
                    \\App\\Models\\ItemBatch::whereIn('item_id', $input['itemIds'])->delete();
                    \\App\\Models\\Item::whereIn('id', $input['itemIds'])->delete();
                }

                if (!empty($input['userIds'])) {
                    foreach (\\App\\Models\\User::whereIn('id', $input['userIds'])->get() as $u) {
                        if ($u->avatar_url && !str_starts_with($u->avatar_url, 'http')) {
                            \\Illuminate\\Support\\Facades\\Storage::disk('public')->delete($u->avatar_url);
                        }
                    }
                    \\App\\Models\\Notification::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\PointTransaction::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\AuditLog::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\User::whereIn('id', $input['userIds'])->delete();
                }

                foreach ($input['avatarPaths'] ?? [] as $p) {
                    if ($p) {
                        \\Illuminate\\Support\\Facades\\Storage::disk('public')->delete($p);
                    }
                }

                if (!empty($input['auditLogIds'])) {
                    \\App\\Models\\AuditLog::whereIn('id', $input['auditLogIds'])->delete();
                }

                // Cleanup any walk-in/E2E leftovers matching prefix
                $staleApts = \\App\\Models\\Booking::where('guest_name', 'like', '%E2E S2%')
                    ->orWhere('customer_notes', 'like', '%E2E_S2%')
                    ->get();
                foreach ($staleApts as $sa) {
                    if ($sa->before_photo_path) \\Illuminate\\Support\\Facades\\Storage::disk('local')->delete($sa->before_photo_path);
                    if ($sa->after_photo_path) \\Illuminate\\Support\\Facades\\Storage::disk('local')->delete($sa->after_photo_path);
                    \\App\\Models\\OrderItem::whereIn('order_id', \\App\\Models\\Order::where('booking_id', $sa->id)->pluck('id'))->delete();
                    \\App\\Models\\Order::where('booking_id', $sa->id)->delete();
                    \\App\\Models\\BookingItem::where('booking_id', $sa->id)->delete();
                    $sa->delete();
                }

                \\App\\Models\\Event::where('title', 'like', '%E2E%')->delete();
                $staleItems = \\App\\Models\\Item::where('name', 'like', '%E2E%')->pluck('id')->all();
                if (!empty($staleItems)) {
                    \\App\\Models\\InventoryMovement::whereIn('item_id', $staleItems)->delete();
                    \\App\\Models\\ItemBatch::whereIn('item_id', $staleItems)->delete();
                    \\App\\Models\\Item::whereIn('id', $staleItems)->delete();
                }
                \\App\\Models\\User::where('email', 'like', 'e2e.s2.%@example.com')->delete();

                \\Illuminate\\Support\\Facades\\Cache::flush();
                echo json_encode(['cleaned' => true]);
                `,
                cleanup
            );
        } catch (err) {
            console.warn('Stage 2 cleanup warning:', err.message);
        }

        for (const f of cleanup.tempFiles) {
            try {
                if (fs.existsSync(f)) fs.unlinkSync(f);
            } catch {
                // ignore
            }
        }
    });

    test('PORTAL-01, 02, 05, 06, 07, 09: Dashboard Portal, Tab Janji Temu, PDF Kwitansi & Anti-IDOR, Membership Progress, Poin/Katalog, & Notifikasi Poll', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        const seed = runPhpJson(
            `
            \\Illuminate\\Support\\Facades\\Cache::flush();
            $bronze = \\App\\Models\\MembershipTier::where('name', 'Bronze')->first();
            $silver = \\App\\Models\\MembershipTier::where('name', 'Silver')->first();
            $gold   = \\App\\Models\\MembershipTier::where('name', 'Gold')->first();

            $silverMin = (int) ($silver?->min_points ?? 1000);
            $halfSilver = max(1, (int) floor($silverMin / 2));

            $tr = \\App\\Models\\Treatment::create([
                'name' => 'Portal Facial E2E ' . $input['suffix'],
                'slug' => 'portal-facial-e2e-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 250000,
                'duration_minutes' => 60,
                'points_earned' => 25,
                'status' => 'active',
            ]);
            $prod = \\App\\Models\\Item::create([
                'name' => 'Portal Serum E2E ' . $input['suffix'],
                'slug' => 'portal-serum-e2e-' . $input['suffix'],
                'type' => 'product',
                'inventory_type' => 'retail',
                'unit' => 'Botol',
                'normal_price' => 120000,
                'points_earned' => 12,
                'stock' => 10,
                'status' => 'active',
            ]);
            $promo = \\App\\Models\\Event::create([
                'title' => 'Promo Portal E2E ' . $input['suffix'],
                'slug' => 'promo-portal-e2e-' . $input['suffix'],
                'description' => 'Promo aktif khusus member portal.',
                'is_active' => true,
                'is_featured' => false,
                'is_archived' => false,
                'event_start' => now()->subDay(),
                'event_end' => now()->addDays(10),
            ]);

            $custA = \\App\\Models\\User::create([
                'name' => 'Pasien Portal A ' . $input['suffix'],
                'email' => "e2e.s2.pa.{$input['suffix']}@example.com",
                'phone' => '0817111' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'membership_tier_id' => $bronze?->id,
                'available_points' => $halfSilver,
                'lifetime_points' => $halfSilver,
                'points_expire_at' => now()->addMonths(6),
                'password' => bcrypt('password'),
            ]);
            $custB = \\App\\Models\\User::create([
                'name' => 'Pasien Portal B ' . $input['suffix'],
                'email' => "e2e.s2.pb.{$input['suffix']}@example.com",
                'phone' => '0817222' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'membership_tier_id' => $gold?->id,
                'available_points' => 5000,
                'lifetime_points' => max(5000, (int) ($gold?->min_points ?? 3000) + 500),
                'password' => bcrypt('password'),
            ]);

            // Referral invitee under custA
            $refInvitee = \\App\\Models\\User::create([
                'name' => 'Teman Referral E2E ' . $input['suffix'],
                'email' => "e2e.s2.ref.{$input['suffix']}@example.com",
                'phone' => '0817333' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'referred_by_id' => $custA->id,
                'password' => bcrypt('password'),
            ]);

            \\App\\Models\\PointTransaction::create([
                'user_id' => $custA->id,
                'type' => 'earn',
                'direction' => 'credit',
                'amount' => 100,
                'description' => 'Kredit Poin Uji Portal ' . $input['suffix'],
            ]);
            \\App\\Models\\PointTransaction::create([
                'user_id' => $custA->id,
                'type' => 'redeem',
                'direction' => 'debit',
                'amount' => 20,
                'description' => 'Redeem Poin Uji Portal ' . $input['suffix'],
            ]);

            $mkApt = function ($userId, $status, $offsetDays, $codeSuffix) use ($tr, $input) {
                return \\App\\Models\\Booking::create([
                    'booking_code' => 'APT-S2' . $codeSuffix . '-' . $input['suffix'],
                    'user_id' => $userId,
                    'item_id' => $tr->id,
                    'booking_date' => now()->addDays($offsetDays)->toDateString(),
                    'booking_time' => '11:30',
                    'duration_minutes' => 60,
                    'gross_price' => 250000,
                    'price' => 250000,
                    'points_earned' => 25,
                    'status' => $status,
                    'payment_status' => $status === 'completed' ? 'paid' : 'unpaid',
                    'payment_method' => 'cash',
                ]);
            };

            $aptPending = $mkApt($custA->id, 'pending', 2, 'P');
            $aptConfirmed = $mkApt($custA->id, 'confirmed', 3, 'C');
            $aptCompleted = $mkApt($custA->id, 'completed', -2, 'D');
            $aptCancelled = $mkApt($custA->id, 'cancelled', 4, 'X');
            $aptB = $mkApt($custB->id, 'completed', -1, 'B');

            $orderA = \\App\\Models\\Order::create([
                'order_code' => 'ORD-S2A-' . $input['suffix'],
                'booking_id' => $aptCompleted->id,
                'user_id' => $custA->id,
                'customer_type' => 'member',
                'customer_name' => $custA->name,
                'customer_phone' => $custA->phone,
                'source' => 'booking',
                'subtotal' => 250000,
                'discount_amount' => 0,
                'points_used' => 0,
                'point_discount_amount' => 0,
                'total_amount' => 250000,
                'points_earned' => 25,
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'paid_at' => now(),
            ]);
            $orderB = \\App\\Models\\Order::create([
                'order_code' => 'ORD-S2B-' . $input['suffix'],
                'booking_id' => $aptB->id,
                'user_id' => $custB->id,
                'customer_type' => 'member',
                'customer_name' => $custB->name,
                'customer_phone' => $custB->phone,
                'source' => 'booking',
                'subtotal' => 250000,
                'discount_amount' => 0,
                'points_used' => 0,
                'point_discount_amount' => 0,
                'total_amount' => 250000,
                'points_earned' => 25,
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'paid_at' => now(),
            ]);

            \\App\\Models\\Notification::create([
                'user_id' => $custA->id,
                'type' => 'booking_confirmed',
                'title' => 'Notif Milik A ' . $input['suffix'],
                'message' => 'Pesan notifikasi khusus pasien A.',
                'action_url' => route('customer.booking.show', $aptConfirmed->id),
            ]);
            \\App\\Models\\Notification::create([
                'user_id' => $custB->id,
                'type' => 'booking_confirmed',
                'title' => 'Notif Rahasia B ' . $input['suffix'],
                'message' => 'Tidak boleh muncul di pasien A.',
            ]);

            echo json_encode([
                'custAId' => $custA->id,
                'custAEmail' => $custA->email,
                'custAName' => $custA->name,
                'custAPoints' => $halfSilver,
                'silverMin' => $silverMin,
                'custBId' => $custB->id,
                'custBEmail' => $custB->email,
                'refInviteeId' => $refInvitee->id,
                'trId' => $tr->id,
                'trName' => $tr->name,
                'prodId' => $prod->id,
                'prodName' => $prod->name,
                'promoId' => $promo->id,
                'promoTitle' => $promo->title,
                'aptIds' => [$aptPending->id, $aptConfirmed->id, $aptCompleted->id, $aptCancelled->id, $aptB->id],
                'aptPendingCode' => $aptPending->booking_code,
                'aptConfirmedId' => $aptConfirmed->id,
                'aptBId' => $aptB->id,
                'orderAId' => $orderA->id,
                'orderBId' => $orderB->id,
            ]);
            `,
            { suffix }
        );
        cleanup.userIds.push(seed.custAId, seed.custBId, seed.refInviteeId);
        cleanup.itemIds.push(seed.trId, seed.prodId);
        cleanup.bookingIds.push(...seed.aptIds);
        cleanup.orderIds.push(seed.orderAId, seed.orderBId);

        // Login as Pasien A
        await switchRole(page, seed.custAEmail);

        // PORTAL-01: Beranda Portal Pasien & Mobile 360x800 Bottom Nav
        await visitAndAssertClean(page, '/account');
        await expect(page.locator('body')).toContainText(seed.custAName);
        await expect(page.locator('body')).toContainText('Bronze');
        await expect(page.locator('body')).toContainText(new Intl.NumberFormat('id-ID').format(seed.custAPoints));
        const deadLinks = await page.locator('a[href="#"]').count();
        expect(deadLinks).toBe(0);

        await page.setViewportSize({ width: 360, height: 800 });
        await visitAndAssertClean(page, '/account');
        const mobileBottomNav = page.locator('nav[aria-label="Navigasi pasien"]');
        await expect(mobileBottomNav).toBeVisible();
        await expect(mobileBottomNav.locator('a[href*="/account/bookings"]')).toBeVisible();
        await page.setViewportSize({ width: 1280, height: 800 });

        // PORTAL-02: Daftar Janji Temu Tab Grouping & Detail
        await visitAndAssertClean(page, '/account/bookings');
        await expect(page.locator('body')).toContainText(seed.aptPendingCode);
        await page.locator('[role="tab"]', { hasText: /Riwayat/i }).first().click();
        await expect(page.locator('body')).toContainText(`APT-S2D-${suffix}`);
        await page.locator('[role="tab"]', { hasText: /Dibatalkan/i }).first().click();
        await expect(page.locator('body')).toContainText(`APT-S2X-${suffix}`);

        // Detail by ID & booking_code
        await visitAndAssertClean(page, `/account/bookings/${seed.aptConfirmedId}`);
        await expect(page.locator('body')).toContainText(seed.trName);
        await visitAndAssertClean(page, `/account/bookings/${seed.aptPendingCode}`);
        await expect(page.locator('body')).toContainText(seed.aptPendingCode);

        // PORTAL-05: PDF Kwitansi Sendiri 200 vs Orang Lain 403 + Anti-IDOR
        const ownPdf = await page.request.get(`/account/orders/${seed.orderAId}/receipt-pdf`);
        expect(ownPdf.status()).toBe(200);
        expect(ownPdf.headers()['content-type']).toContain('application/pdf');

        const otherPdf = await page.request.get(`/account/orders/${seed.orderBId}/receipt-pdf`);
        expect(otherPdf.status()).toBe(403);

        const idorShow = await page.request.get(`/account/bookings/${seed.aptBId}`);
        expect([403, 404]).toContain(idorShow.status());

        const csrf = await getCsrfToken(page);
        for (const idorPost of [
            `/account/bookings/${seed.aptBId}/cancel`,
            `/account/bookings/${seed.aptBId}/reschedule`,
        ]) {
            const resp = await requestInPage(page, idorPost, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ reason: 'IDOR Test', new_date: '2027-01-01', new_time: '11:30' }),
            });
            expect([403, 404]).toContain(resp.status);
        }

        // PORTAL-06: Membership Progress Dinamis (Bronze 50% & /account/member alias)
        await visitAndAssertClean(page, '/account/membership');
        const expectedRemaining = seed.silverMin - seed.custAPoints;
        await expect(page.locator('body')).toContainText('50%');
        await expect(page.locator('body')).toContainText(new Intl.NumberFormat('id-ID').format(expectedRemaining));
        await expect(page.locator('body')).toContainText(`Teman Referral E2E ${suffix}`);

        await visitAndAssertClean(page, '/account/member');
        await expect(page.locator('body')).toContainText('50%');

        // PORTAL-07: Points, /rewards redirect, Catalog 3 tabs, Events
        await visitAndAssertClean(page, '/account/points');
        await expect(page.locator('body')).toContainText('+100');
        await expect(page.locator('body')).toContainText('−20');

        await page.goto('/account/rewards', { waitUntil: 'domcontentloaded' });
        expect(page.url()).toContain('/account/points');

        await visitAndAssertClean(page, '/account/catalog');
        await expect(page.locator('body')).toContainText(seed.trName);
        await page.goto('/account/catalog?type=product', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText(seed.prodName);
        await page.goto('/account/catalog?type=promo', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText(seed.promoTitle);
        await visitAndAssertClean(page, '/account/events');

        // PORTAL-09: Polling & Notifications page isolation
        const pollResp = await requestInPage(page, '/account/notifications/poll');
        expect(pollResp.status).toBe(200);
        const pollList = JSON.parse(pollResp.body);
        expect(pollList.some((n) => n.title.includes(`Notif Milik A ${suffix}`))).toBe(true);
        expect(pollList.some((n) => n.title.includes(`Notif Rahasia B ${suffix}`))).toBe(false);

        await visitAndAssertClean(page, '/account/notifications');
        await expect(page.locator('body')).toContainText(`Notif Milik A ${suffix}`);
        await expect(page.locator('body')).not.toContainText(`Notif Rahasia B ${suffix}`);

        // Check Gold Member tier progress = 100%
        await switchRole(page, seed.custBEmail);
        await visitAndAssertClean(page, '/account/membership');
        await expect(page.locator('body')).toContainText('100%');

        // Cleanup Event row
        runPhpJson(`\\App\\Models\\Event::where('id', $input['id'])->delete(); echo json_encode(['ok' => true]);`, { id: seed.promoId });

        expect(pageErrors).toEqual([]);
    });

    test('PORTAL-03, PORTAL-04, & PORTAL-08: Reschedule, Pembatalan + Penjagaan Status, Edit Profil + Avatar & Ubah Kata Sandi', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const pngPath = createTempPngFile(`portal-avatar-${suffix}.png`);
        cleanup.tempFiles.push(pngPath);

        const seed = runPhpJson(
            `
            \\Illuminate\\Support\\Facades\\Cache::flush();
            $tr = \\App\\Models\\Treatment::create([
                'name' => 'Reschedule Facial E2E ' . $input['suffix'],
                'slug' => 'reschedule-facial-e2e-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 200000,
                'duration_minutes' => 45,
                'status' => 'active',
            ]);
            $cust = \\App\\Models\\User::create([
                'name' => 'Pasien Reschedule E2E ' . $input['suffix'],
                'email' => "e2e.s2.pr.{$input['suffix']}@example.com",
                'phone' => '0817444' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'password' => bcrypt('password'),
            ]);
            $aptActive = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-RACT-' . $input['suffix'],
                'user_id' => $cust->id,
                'item_id' => $tr->id,
                'booking_date' => now()->addDays(2)->toDateString(),
                'booking_time' => '11:30',
                'duration_minutes' => 45,
                'gross_price' => 200000,
                'price' => 200000,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
            ]);
            $aptDone = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-RDONE-' . $input['suffix'],
                'user_id' => $cust->id,
                'item_id' => $tr->id,
                'booking_date' => now()->subDays(1)->toDateString(),
                'booking_time' => '11:30',
                'duration_minutes' => 45,
                'gross_price' => 200000,
                'price' => 200000,
                'status' => 'completed',
                'payment_status' => 'paid',
            ]);
            $validSlot = \\App\\Models\\Setting::getValidBookingSlots()[1] ?? '10:30';
            echo json_encode([
                'custId' => $cust->id,
                'custEmail' => $cust->email,
                'trId' => $tr->id,
                'aptActiveId' => $aptActive->id,
                'aptDoneId' => $aptDone->id,
                'validSlot' => $validSlot,
                'futureDate' => now()->addDays(5)->toDateString(),
            ]);
            `,
            { suffix }
        );
        cleanup.userIds.push(seed.custId);
        cleanup.itemIds.push(seed.trId);
        cleanup.bookingIds.push(seed.aptActiveId, seed.aptDoneId);

        await switchRole(page, seed.custEmail);

        // 1. PORTAL-03: Ajukan Reschedule via UI Modal + Penjagaan Status Completed/Invalid Time
        await visitAndAssertClean(page, `/account/bookings/${seed.aptActiveId}`);
        await page.locator('button:has-text("Ajukan Reschedule")').click();
        const rescDialog = page.locator('[role="dialog"][aria-labelledby="reschedule-modal-title"]');
        await expect(rescDialog).toBeVisible();

        // Buka Date Picker di dalam Reschedule Modal & pilih tanggal mendatang
        await rescDialog.locator('button:has-text("Pilih tanggal kunjungan baru")').click();
        const calDialog = page.locator('[role="dialog"][aria-label="Kalender pemilih tanggal"]').last();
        const curM = new Date().getMonth();
        const tgtM = Number(seed.futureDate.split('-')[1]) - 1;
        if (tgtM !== curM) {
            await calDialog.locator('button[aria-label="Bulan berikutnya"]').click();
        }
        const dayNum = String(Number(seed.futureDate.split('-')[2]));
        await calDialog.locator('button:not([disabled])').filter({ hasText: new RegExp(`^${dayNum}$`) }).first().click();

        await rescDialog.locator('textarea[name="reason"]').fill('Bentrok jadwal kerja');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            rescDialog.locator('button[type="submit"]:has-text("Kirim Pengajuan")').click(),
        ]);

        const afterResc = runPhpJson(
            `$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['rs' => $a->reschedule_status, 'reason' => $a->reschedule_reason]);`,
            { id: seed.aptActiveId }
        );
        expect(afterResc.rs).toBe('pending');
        expect(afterResc.reason).toBe('Bentrok jadwal kerja');
        await expect(page.locator('body')).toContainText('Permohonan Reschedule Sedang Diproses');

        // Reject invalid reschedule on completed apt & past time slot
        const csrf = await getCsrfToken(page);
        const badTimeResp = await requestInPage(page, `/account/bookings/${seed.aptActiveId}/reschedule`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ new_date: seed.futureDate, new_time: '23:59', reason: 'Invalid' }),
        });
        expect(badTimeResp.status).toBe(422);

        const completedRescResp = await requestInPage(page, `/account/bookings/${seed.aptDoneId}/reschedule`, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ new_date: seed.futureDate, new_time: seed.validSlot }),
        });
        // Controller redirects back with session error when status is completed
        const doneCheck = runPhpJson(
            `$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['rs' => $a->reschedule_status]);`,
            { id: seed.aptDoneId }
        );
        expect([null, 'none']).toContain(doneCheck.rs);
        expect([200, 302, 422]).toContain(completedRescResp.status);

        // 2. PORTAL-04: Pengajuan Pembatalan (Validasi Reason Kosong, Submit, Blokir Reschedule Saat Pending Batal, Blokir Ganda)
        const emptyCancelResp = await requestInPage(page, `/account/bookings/${seed.aptActiveId}/cancel`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ reason: '' }),
        });
        expect(emptyCancelResp.status).toBe(422);

        await page.locator('button:has-text("Batalkan Reservasi Sepenuhnya"), button:has-text("Ajukan Pembatalan")').first().click();
        const cancelDialog = page.locator('[role="dialog"][aria-labelledby="cancellation-modal-title"]');
        await expect(cancelDialog).toBeVisible();
        await cancelDialog.locator('select[name="reason"]').selectOption('Sakit / Kondisi kesehatan');
        await cancelDialog.locator('textarea[name="note"]').fill('Demam mendadak');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            cancelDialog.locator('button[type="submit"]:has-text("Kirim Permintaan")').click(),
        ]);

        const afterCancel = runPhpJson(
            `$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['status' => $a->status, 'cs' => $a->cancellation_status, 'reason' => $a->cancellation_reason]);`,
            { id: seed.aptActiveId }
        );
        expect(afterCancel.status).toBe('confirmed'); // Must NOT directly cancel!
        expect(afterCancel.cs).toBe('pending');
        expect(afterCancel.reason).toContain('Sakit');
        await expect(page.locator('body')).toContainText('Permohonan Pembatalan Sedang Diproses');

        // Saat cancellation_status = pending, reschedule harus diblokir
        const csrfAfterCancel = await getCsrfToken(page);
        await requestInPage(page, `/account/bookings/${seed.aptActiveId}/reschedule`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrfAfterCancel },
            body: new URLSearchParams({ new_date: seed.futureDate, new_time: seed.validSlot, reason: 'Bypass' }).toString(),
        });
        const stillPendingResc = runPhpJson(
            `$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['cs' => $a->cancellation_status]);`,
            { id: seed.aptActiveId }
        );
        expect(stillPendingResc.cs).toBe('pending');

        // 3. PORTAL-08: Edit Profil + Normalisasi HP + Upload Avatar + Ubah Kata Sandi
        await visitAndAssertClean(page, '/account/profile');
        await page.locator('button[title="Ubah Data Profil"], button:has-text("Edit Profil")').first().click();
        const profForm = page.locator('#edit-profile-form');
        await expect(profForm).toBeVisible();
        expect.soft(await page.locator('body').innerText(), 'BUG-S2-01: Label internal BLR-09 bocor ke UI pasien').not.toContain('BLR-09');

        await profForm.locator('input[name="name"]').fill(`Pasien Profil Baru ${suffix}`);
        await profForm.locator('input[name="phone"]').fill('62813555' + suffix);
        await profForm.locator('textarea[name="address"]').fill('Jl. Kesehatan No. 8 Batam');
        await profForm.locator('#avatar_upload_input').setInputFiles(pngPath);
        await page.evaluate(() => {
            window.__profDiag = { submitEvents: 0, errors: [] };
            const f = document.querySelector('#edit-profile-form');
            f?.addEventListener('submit', (e) => { window.__profDiag.submitEvents++; window.__profDiag.submitterFormId = e.submitter?.form?.id || null; });
            f?.addEventListener('image-compression-error', (e) => { window.__profDiag.errors.push(e.detail?.message || 'comp-err'); });
        });
        const preSubmitState = await page.evaluate(() => {
            const f = document.querySelector('#edit-profile-form');
            const b = document.querySelector('button[form="edit-profile-form"]');
            return {
                btnFormId: b?.form?.id || null,
                btnType: b?.type || null,
                btnDisabled: b?.disabled || false,
                formValid: f?.checkValidity(),
                invalids: [...(f?.querySelectorAll(':invalid') || [])].map((x) => ({ name: x.name, val: x.value, msg: x.validationMessage })),
            };
        });
        let profNavOk = true;
        try {
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 8000 }),
                page.locator('button[form="edit-profile-form"]:has-text("Simpan Perubahan")').click(),
            ]);
        } catch {
            profNavOk = false;
            const postClickDiag = await page.evaluate(() => ({
                diag: window.__profDiag,
                ariaBusy: document.querySelector('#edit-profile-form')?.getAttribute('aria-busy'),
            }));
            console.log('PORTAL-08 submit diag:', JSON.stringify({ preSubmitState, postClickDiag }));
            // Coba kirim via form.submit() langsung agar uji backend upload/remove avatar & password tetap berjalan
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 15000 }),
                page.evaluate(() => { document.querySelector('#edit-profile-form')?.submit(); }),
            ]);
        }
        expect.soft(profNavOk, `BUG-S2-04: Tombol Simpan Perubahan form="edit-profile-form" gagal men-submit form (${JSON.stringify(preSubmitState)})`).toBe(true);

        const profDb = runPhpJson(
            `
            $u = \\App\\Models\\User::find($input['id']);
            echo json_encode([
                'name' => $u->name,
                'phone' => $u->phone,
                'avatar_url' => $u->avatar_url,
                'avatar_exists' => $u->avatar_url ? \\Illuminate\\Support\\Facades\\Storage::disk('public')->exists($u->avatar_url) : false,
            ]);
            `,
            { id: seed.custId }
        );
        cleanup.avatarPaths.push(profDb.avatar_url);
        expect(profDb.name).toBe(`Pasien Profil Baru ${suffix}`);
        expect(profDb.phone).toBe('0813555' + suffix);
        expect(profDb.avatar_exists).toBe(true);

        // Cek apakah modal profil menyediakan tombol UI untuk hapus foto avatar (BUG-S2-01 jika absen)
        await page.locator('button[title="Ubah Data Profil"], button:has-text("Edit Profil")').first().click();
        await expect(profForm).toBeVisible();
        const removeAvatarUiBtn = page.locator('#edit-profile-form button:has-text("Hapus Foto"), #edit-profile-form button[aria-label*="Hapus Foto"], #edit-profile-form button[title*="Hapus Foto"]').first();
        expect(await removeAvatarUiBtn.count(), 'BUG-S2-01: Tidak ada tombol UI hapus foto avatar di Edit Profil meskipun handler remove_avatar tersedia').toBeGreaterThan(0);
        await expect(removeAvatarUiBtn).toBeVisible();
        await removeAvatarUiBtn.click();
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('button[form="edit-profile-form"][type="submit"]').click(),
        ]);

        const afterRemoveDb = runPhpJson(
            `
            $u = \\App\\Models\\User::find($input['id']);
            echo json_encode([
                'avatar_url' => $u->avatar_url,
                'old_exists' => \\Illuminate\\Support\\Facades\\Storage::disk('public')->exists($input['oldPath']),
            ]);
            `,
            { id: seed.custId, oldPath: profDb.avatar_url }
        );
        expect(afterRemoveDb.avatar_url).toBeNull();
        expect(afterRemoveDb.old_exists).toBe(false);

        // Ubah kata sandi via /account/security (salah current_password -> ditolak; benar -> sukses + relogin)
        await visitAndAssertClean(page, '/account/security');
        const secForm = page.locator('form[action$="/account/security"]');
        await secForm.locator('input[name="current_password"]').fill('salah-banget');
        await secForm.locator('input[name="password"]').fill('PasswordBaru#99');
        await secForm.locator('input[name="password_confirmation"]').fill('PasswordBaru#99');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            secForm.locator('button[type="submit"]').click(),
        ]);
        await expect(page.locator('body')).toContainText('salah');

        await secForm.locator('input[name="current_password"]').fill('password');
        await secForm.locator('input[name="password"]').fill('PasswordBaru#99');
        await secForm.locator('input[name="password_confirmation"]').fill('PasswordBaru#99');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            secForm.locator('button[type="submit"]').click(),
        ]);

        await switchRole(page, seed.custEmail, 'PasswordBaru#99');
        expect(page.url()).toContain('/account');

        expect(pageErrors).toEqual([]);
    });

    test('APT-01 s/d APT-04: Walk-In Manual (Auto-Link Member vs Tamu), Konfirmasi/Tolak Pending, Approve/Reject Reschedule, & Cancel + Refund Poin', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        const seed = runPhpJson(
            `
            \\Illuminate\\Support\\Facades\\Cache::flush();
            $inv = app(\\App\\Services\\InventoryService::class);
            $tr1 = \\App\\Models\\Treatment::create([
                'name' => 'WalkIn Laser E2E ' . $input['suffix'],
                'slug' => 'walkin-laser-e2e-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 300000,
                'duration_minutes' => 45,
                'points_earned' => 30,
                'status' => 'active',
            ]);
            $tr2 = \\App\\Models\\Treatment::create([
                'name' => 'WalkIn Masker E2E ' . $input['suffix'],
                'slug' => 'walkin-masker-e2e-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 150000,
                'duration_minutes' => 30,
                'points_earned' => 15,
                'status' => 'active',
            ]);
            $prod = \\App\\Models\\Item::create([
                'name' => 'WalkIn Cream E2E ' . $input['suffix'],
                'slug' => 'walkin-cream-e2e-' . $input['suffix'],
                'type' => 'product',
                'inventory_type' => 'retail',
                'unit' => 'Jar',
                'normal_price' => 100000,
                'points_earned' => 10,
                'stock' => 0,
                'status' => 'active',
            ]);
            $inv->addStockBatch($prod, 10, now()->addDays(90)->toDateString());

            $member = \\App\\Models\\User::create([
                'name' => 'Member Apt E2E ' . $input['suffix'],
                'email' => "e2e.s2.aptm.{$input['suffix']}@example.com",
                'phone' => '0817666' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'available_points' => 200,
                'lifetime_points' => 200,
                'password' => bcrypt('password'),
            ]);

            $aptPending1 = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-P1-' . $input['suffix'],
                'user_id' => $member->id,
                'item_id' => $tr1->id,
                'booking_date' => now()->addDays(2)->toDateString(),
                'booking_time' => '11:30',
                'duration_minutes' => 45,
                'gross_price' => 300000,
                'price' => 300000,
                'points_earned' => 30,
                'status' => 'pending',
                'payment_status' => 'unpaid',
            ]);
            $aptPending2 = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-P2-' . $input['suffix'],
                'user_id' => $member->id,
                'item_id' => $tr1->id,
                'booking_date' => now()->addDays(2)->toDateString(),
                'booking_time' => '14:30',
                'duration_minutes' => 45,
                'gross_price' => 300000,
                'price' => 300000,
                'points_earned' => 30,
                'status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            $targetDate = now()->addDays(6)->toDateString();
            $origDate = now()->addDays(3)->toDateString();
            $aptResc1 = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-RS1-' . $input['suffix'],
                'user_id' => $member->id,
                'item_id' => $tr1->id,
                'booking_date' => $origDate,
                'booking_time' => '11:30',
                'duration_minutes' => 45,
                'gross_price' => 300000,
                'price' => 300000,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'reschedule_status' => 'pending',
                'reschedule_requested_date' => $targetDate,
                'reschedule_requested_time' => '14:30',
                'reschedule_reason' => 'Pindah siang',
            ]);
            $aptResc2 = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-RS2-' . $input['suffix'],
                'user_id' => $member->id,
                'item_id' => $tr1->id,
                'booking_date' => $origDate,
                'booking_time' => '11:30',
                'duration_minutes' => 45,
                'gross_price' => 300000,
                'price' => 300000,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'reschedule_status' => 'pending',
                'reschedule_requested_date' => $targetDate,
                'reschedule_requested_time' => '14:30',
                'reschedule_reason' => 'Ingin geser',
            ]);

            // Cancel request with redeemed points (25 pts) already debited
            $aptCan1 = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-CN1-' . $input['suffix'],
                'user_id' => $member->id,
                'item_id' => $tr1->id,
                'booking_date' => $origDate,
                'booking_time' => '11:30',
                'duration_minutes' => 45,
                'gross_price' => 300000,
                'points_used' => 25,
                'point_discount_amount' => 25000,
                'point_rate_snapshot' => 1000,
                'price' => 275000,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'cancellation_status' => 'pending',
                'cancellation_reason' => 'Urusan keluarga',
            ]);
            app(\\App\\Services\\LoyaltyPointService::class)->redeemPointsForBooking($aptCan1, 25);

            $aptCan2 = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-CN2-' . $input['suffix'],
                'user_id' => $member->id,
                'item_id' => $tr1->id,
                'booking_date' => $origDate,
                'booking_time' => '11:30',
                'duration_minutes' => 45,
                'gross_price' => 300000,
                'price' => 300000,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'cancellation_status' => 'pending',
                'cancellation_reason' => 'Berubah pikiran',
            ]);

            echo json_encode([
                'tr1' => $tr1->toArray(),
                'tr2' => $tr2->toArray(),
                'prod' => $prod->toArray(),
                'memberId' => $member->id,
                'memberName' => $member->name,
                'memberPhone' => $member->phone,
                'aptIds' => [$aptPending1->id, $aptPending2->id, $aptResc1->id, $aptResc2->id, $aptCan1->id, $aptCan2->id],
                'aptPending1Id' => $aptPending1->id,
                'aptPending2Id' => $aptPending2->id,
                'aptResc1Id' => $aptResc1->id,
                'aptResc2Id' => $aptResc2->id,
                'aptCan1Id' => $aptCan1->id,
                'aptCan2Id' => $aptCan2->id,
                'targetDate' => $targetDate,
                'origDate' => $origDate,
            ]);
            `,
            { suffix }
        );
        cleanup.itemIds.push(seed.tr1.id, seed.tr2.id, seed.prod.id);
        cleanup.userIds.push(seed.memberId);
        cleanup.bookingIds.push(...seed.aptIds);

        await switchRole(page, 'admin@example.com');

        // 1. APT-01: Search + Filter Status + Walk-In Manual (Kasus A Member Auto-Link, Kasus B Guest)
        await visitAndAssertClean(page, '/admin/bookings');
        await page.locator('input[name="search"]').fill(`APT-P1-${suffix}`);
        await expect(page.locator('body')).toContainText(`APT-P1-${suffix}`);
        await page.locator('input[name="search"]').fill('');

        // Kasus A: Phone milik Member terdaftar
        await page.locator('button:has-text("Tambah Booking Manual")').click();
        const walkInForm = page.locator('form[action$="/admin/bookings"]');
        await expect(walkInForm).toBeVisible();
        await walkInForm.locator('input[name="customer"]').fill(seed.memberName);
        await walkInForm.locator('input[name="phone"]').fill(seed.memberPhone);
        await walkInForm.locator('input[name="notes"]').fill(`E2E_S2 Member WalkIn ${suffix}`);
        // Pilih 2 treatment + 1 produk
        await walkInForm.locator('div.group, div.flex.items-center.justify-between', { hasText: seed.tr1.name }).first().locator('button:has-text("Tambah")').click();
        await walkInForm.locator('div.group, div.flex.items-center.justify-between', { hasText: seed.tr2.name }).first().locator('button:has-text("Tambah")').click();
        await walkInForm.locator('button:has-text("+ Produk Skincare")').click();
        await walkInForm.locator('div.group, div.flex.items-center.justify-between', { hasText: seed.prod.name }).first().locator('button:has-text("Tambah")').click();
        await walkInForm.locator('button[type="submit"]:has-text("Simpan Jadwal Booking")').click();
        await page.waitForLoadState('domcontentloaded');

        // Kasus B: Phone tidak terdaftar (Guest)
        await page.locator('button:has-text("Tambah Booking Manual")').click();
        await expect(walkInForm).toBeVisible();
        await walkInForm.locator('input[name="customer"]').fill(`Tamu E2E S2 ${suffix}`);
        await walkInForm.locator('input[name="phone"]').fill('08991122' + suffix);
        await walkInForm.locator('input[name="notes"]').fill(`E2E_S2 Guest WalkIn ${suffix}`);
        await walkInForm.locator('div.group, div.flex.items-center.justify-between', { hasText: seed.tr1.name }).first().locator('button:has-text("Tambah")').click();
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            walkInForm.locator('button[type="submit"]:has-text("Simpan Jadwal Booking")').click(),
        ]);

        const walkInDb = runPhpJson(
            `
            $aMember = \\App\\Models\\Booking::with('items')->where('customer_notes', $input['noteA'])->first();
            $aGuest = \\App\\Models\\Booking::with('items')->where('customer_notes', $input['noteB'])->first();
            echo json_encode([
                'aId' => $aMember?->id,
                'aUserId' => $aMember?->user_id,
                'aStatus' => $aMember?->status,
                'aItems' => $aMember?->items->count(),
                'aDur' => (int) ($aMember?->duration_minutes ?? 0),
                'bId' => $aGuest?->id,
                'bUserId' => $aGuest?->user_id,
                'bGuestPhone' => $aGuest?->guest_phone,
            ]);
            `,
            { noteA: `E2E_S2 Member WalkIn ${suffix}`, noteB: `E2E_S2 Guest WalkIn ${suffix}` }
        );
        if (walkInDb.aId) cleanup.bookingIds.push(walkInDb.aId);
        if (walkInDb.bId) cleanup.bookingIds.push(walkInDb.bId);
        expect(walkInDb.aUserId).toBe(seed.memberId);
        expect(walkInDb.aStatus).toBe('confirmed');
        expect(walkInDb.aItems).toBe(3);
        expect(walkInDb.aDur).toBe(75);
        expect(walkInDb.bUserId).toBeNull();
        expect(walkInDb.bGuestPhone).toBe('08991122' + suffix);

        // 2. APT-02: Confirm pending & Reject pending
        await visitAndAssertClean(page, `/admin/bookings/${seed.aptPending1Id}`);
        await page.locator('button:has-text("Konfirmasi Booking")').click();
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('button[type="submit"]:has-text("Ya, Konfirmasi")').click(),
        ]);
        const p1Db = runPhpJson(`$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['status' => $a->status]);`, { id: seed.aptPending1Id });
        expect(p1Db.status).toBe('confirmed');

        await visitAndAssertClean(page, `/admin/bookings/${seed.aptPending2Id}`);
        await page.locator('button:has-text("Tolak Reservasi")').first().click();
        await page.locator('textarea[name="rejection_reason"]').fill('Slot dokter penuh');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('form[action$="/reject"] button[type="submit"]').click(),
        ]);
        const p2Db = runPhpJson(`$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['status' => $a->status]);`, { id: seed.aptPending2Id });
        expect(p2Db.status).toBe('rejected');

        // 3. APT-03: Approve & Reject Reschedule
        await visitAndAssertClean(page, `/admin/bookings/${seed.aptResc1Id}`);
        await page.locator('button:has-text("Setujui Pindah Jadwal")').click();
        await confirmDialogByButton(page, 'Setujui Pindah Jadwal');
        await page.waitForLoadState('domcontentloaded');
        const rs1Db = runPhpJson(
            `$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['rs' => $a->reschedule_status, 'date' => $a->booking_date?->format('Y-m-d'), 'time' => substr((string)$a->booking_time, 0, 5)]);`,
            { id: seed.aptResc1Id }
        );
        expect(rs1Db.rs).toBe('approved');
        expect(rs1Db.date).toBe(seed.targetDate);
        expect(rs1Db.time).toBe('14:30');

        await visitAndAssertClean(page, `/admin/bookings/${seed.aptResc2Id}`);
        await page.locator('button:has-text("Tolak Reschedule")').click();
        await confirmDialogByButton(page, 'Tolak Reschedule');
        await page.waitForLoadState('domcontentloaded');
        const rs2Db = runPhpJson(
            `$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['rs' => $a->reschedule_status, 'date' => $a->booking_date?->format('Y-m-d')]);`,
            { id: seed.aptResc2Id }
        );
        expect(rs2Db.rs).toBe('rejected');
        expect(rs2Db.date).toBe(seed.origDate);

        // 4. APT-04: Approve Cancel (Refund Poin 25, No Double Refund) & Reject Cancel & Direct Cancel
        await visitAndAssertClean(page, `/admin/bookings/${seed.aptCan1Id}`);
        await page.locator('button:has-text("Setujui Pembatalan")').click();
        await confirmDialogByButton(page, 'Ya, Batalkan Booking');
        await page.waitForLoadState('domcontentloaded');

        const can1Db = runPhpJson(
            `
            $a = \\App\\Models\\Booking::find($input['id']);
            $u = \\App\\Models\\User::find($input['uid']);
            echo json_encode(['status' => $a->status, 'cs' => $a->cancellation_status, 'pts' => (int) $u->available_points]);
            `,
            { id: seed.aptCan1Id, uid: seed.memberId }
        );
        expect(can1Db.status).toBe('cancelled');
        expect(can1Db.cs).toBe('approved');
        expect(can1Db.pts).toBe(200); // 175 + 25 refunded

        await visitAndAssertClean(page, `/admin/bookings/${seed.aptCan2Id}`);
        await page.locator('button:has-text("Tolak Permohonan")').click();
        await confirmDialogByButton(page, 'Tolak Pembatalan');
        await page.waitForLoadState('domcontentloaded');

        // Direct cancel on aptCan2
        await page.locator('form[action$="/cancel"] button:has-text("Batalkan")').click();
        await confirmDialogByButton(page, 'Ya, Batalkan');
        await page.waitForLoadState('domcontentloaded');
        const can2Db = runPhpJson(`$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['status' => $a->status]);`, { id: seed.aptCan2Id });
        expect(can2Db.status).toBe('cancelled');

        expect(pageErrors).toEqual([]);
    });

    test('APT-05 s/d APT-09: Add/Remove Item, Upload Foto Privat & RBAC, Payment Update & Unik Reference, Complete + Upgrade Tier + Nota PDF, & Reopen + Clawback', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const beforePng = createTempPngFile(`apt-before-${suffix}.png`);
        const afterPng1 = createTempPngFile(`apt-after-1-${suffix}.png`);
        const afterPng2 = createTempPngFile(`apt-after-2-${suffix}.png`);
        cleanup.tempFiles.push(beforePng, afterPng1, afterPng2);

        const seed = runPhpJson(
            `
            \\Illuminate\\Support\\Facades\\Cache::flush();
            $inv = app(\\App\\Services\\InventoryService::class);
            $bronze = \\App\\Models\\MembershipTier::where('name', 'Bronze')->first();
            $silver = \\App\\Models\\MembershipTier::where('name', 'Silver')->first();
            $silverMin = (int) ($silver?->min_points ?? 1000);

            $trMain = \\App\\Models\\Treatment::create([
                'name' => 'Apt Main Treatment E2E ' . $input['suffix'],
                'slug' => 'apt-main-e2e-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 200000,
                'duration_minutes' => 40,
                'points_earned' => 40,
                'status' => 'active',
            ]);
            $trAddon = \\App\\Models\\Treatment::create([
                'name' => 'Apt Addon Treatment E2E ' . $input['suffix'],
                'slug' => 'apt-addon-e2e-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 100000,
                'duration_minutes' => 20,
                'points_earned' => 10,
                'status' => 'active',
            ]);
            $prod = \\App\\Models\\Item::create([
                'name' => 'Apt Toner E2E ' . $input['suffix'],
                'slug' => 'apt-toner-e2e-' . $input['suffix'],
                'type' => 'product',
                'inventory_type' => 'retail',
                'unit' => 'Botol',
                'normal_price' => 50000,
                'points_earned' => 5,
                'stock' => 0,
                'status' => 'active',
            ]);
            $inv->addStockBatch($prod, 10, now()->addDays(120)->toDateString());

            // Member Bronze tepat di bawah ambang Silver agar saat complete naik tier ke Silver
            $startLifetime = max(0, $silverMin - 15);
            $cust = \\App\\Models\\User::create([
                'name' => 'Pasien Tier Naik E2E ' . $input['suffix'],
                'email' => "e2e.s2.tier.{$input['suffix']}@example.com",
                'phone' => '0817888' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'membership_tier_id' => $bronze?->id,
                'available_points' => 200,
                'lifetime_points' => $startLifetime,
                'password' => bcrypt('password'),
            ]);

            $aptMain = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-MAIN-' . $input['suffix'],
                'user_id' => $cust->id,
                'item_id' => $trMain->id,
                'booking_date' => now()->addDays(2)->toDateString(),
                'booking_time' => '11:30',
                'duration_minutes' => 40,
                'gross_price' => 200000,
                'price' => 200000,
                'points_earned' => 40,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
            ]);
            $aptOther = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-OTH-' . $input['suffix'],
                'user_id' => $cust->id,
                'item_id' => $trMain->id,
                'booking_date' => now()->addDays(3)->toDateString(),
                'booking_time' => '11:30',
                'duration_minutes' => 40,
                'gross_price' => 200000,
                'price' => 200000,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
            ]);
            $aptPending = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-PEND-' . $input['suffix'],
                'user_id' => $cust->id,
                'item_id' => $trMain->id,
                'booking_date' => now()->addDays(4)->toDateString(),
                'booking_time' => '11:30',
                'duration_minutes' => 40,
                'gross_price' => 200000,
                'price' => 200000,
                'status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            echo json_encode([
                'trMain' => $trMain->toArray(),
                'trAddon' => $trAddon->toArray(),
                'prod' => $prod->toArray(),
                'custId' => $cust->id,
                'custEmail' => $cust->email,
                'startLifetime' => $startLifetime,
                'aptMainId' => $aptMain->id,
                'aptOtherId' => $aptOther->id,
                'aptPendingId' => $aptPending->id,
            ]);
            `,
            { suffix }
        );
        cleanup.itemIds.push(seed.trMain.id, seed.trAddon.id, seed.prod.id);
        cleanup.userIds.push(seed.custId);
        cleanup.bookingIds.push(seed.aptMainId, seed.aptOtherId, seed.aptPendingId);

        await switchRole(page, 'admin@example.com');
        await visitAndAssertClean(page, `/admin/bookings/${seed.aptMainId}`);

        // 1. APT-05: Add Treatment Addon + Product qty 2 + Add Product qty 1 lagi (Akumulasi jadi qty 3) -> Remove Addon
        await page.locator('button:has-text("Tambah Item")').click();
        const addItemForm = page.locator(`form[action$="/admin/bookings/${seed.aptMainId}/items"]`);
        await expect(addItemForm).toBeVisible();
        await addItemForm.locator('select[name="item_id"]').selectOption(String(seed.trAddon.id));
        await addItemForm.locator('input[name="quantity"]').fill('1');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            addItemForm.locator('button[type="submit"]:has-text("Tambahkan Item")').click(),
        ]);

        // Tambah produk qty 2
        await page.locator('button:has-text("Tambah Item")').click();
        await addItemForm.locator('select[name="item_id"]').selectOption(String(seed.prod.id));
        await addItemForm.locator('input[name="quantity"]').fill('2');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            addItemForm.locator('button[type="submit"]:has-text("Tambahkan Item")').click(),
        ]);

        // Tambah produk yang sama qty 1 lagi (harus gabung jadi qty 3!)
        await page.locator('button:has-text("Tambah Item")').click();
        await addItemForm.locator('select[name="item_id"]').selectOption(String(seed.prod.id));
        await addItemForm.locator('input[name="quantity"]').fill('1');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            addItemForm.locator('button[type="submit"]:has-text("Tambahkan Item")').click(),
        ]);

        const afterAddDb = runPhpJson(
            `
            $a = \\App\\Models\\Booking::with('items')->find($input['id']);
            $prodLine = $a->items->where('item_id', $input['prodId'])->first();
            $addonLine = $a->items->where('item_id', $input['addonId'])->first();
            echo json_encode([
                'lines' => $a->items->count(),
                'prodQty' => (int) ($prodLine?->quantity ?? 0),
                'gross' => (float) $a->gross_price,
                'dur' => (int) $a->duration_minutes,
                'addonRowId' => $addonLine?->id,
            ]);
            `,
            { id: seed.aptMainId, prodId: seed.prod.id, addonId: seed.trAddon.id }
        );
        expect(afterAddDb.lines).toBe(3); // trMain + trAddon + prod
        expect(afterAddDb.prodQty).toBe(3);
        expect(afterAddDb.gross).toBe(450000); // 200k + 100k + (50k * 3)
        expect(afterAddDb.dur).toBe(60); // 40 + 20

        // Remove Addon Treatment
        await page.locator(`form[action$="/items/${afterAddDb.addonRowId}"] button[type="submit"]`).click();
        await confirmDialogByButton(page, 'Hapus Item');
        await page.waitForLoadState('domcontentloaded');

        const afterRemoveDb = runPhpJson(
            `$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['gross' => (float) $a->gross_price, 'dur' => (int) $a->duration_minutes]);`,
            { id: seed.aptMainId }
        );
        expect(afterRemoveDb.gross).toBe(350000); // 200k + 150k
        expect(afterRemoveDb.dur).toBe(40);

        // 2. APT-06: Upload Before & After Photo + Replace After Photo (hapus file lama) + Proteksi RBAC Foto
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('input[name="before_photo"]').setInputFiles(beforePng),
        ]);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('input[name="after_photo"]').setInputFiles(afterPng1),
        ]);

        const firstPhotos = runPhpJson(
            `$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['before' => $a->before_photo_path, 'after1' => $a->after_photo_path]);`,
            { id: seed.aptMainId }
        );
        expect(firstPhotos.before).toBeTruthy();
        expect(firstPhotos.after1).toBeTruthy();

        // Replace After photo
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('input[name="after_photo"]').setInputFiles(afterPng2),
        ]);

        const replacedCheck = runPhpJson(
            `
            $a = \\App\\Models\\Booking::find($input['id']);
            echo json_encode([
                'after2' => $a->after_photo_path,
                'oldExists' => \\Illuminate\\Support\\Facades\\Storage::disk('local')->exists($input['oldAfter']),
                'newExists' => \\Illuminate\\Support\\Facades\\Storage::disk('local')->exists($a->after_photo_path),
            ]);
            `,
            { id: seed.aptMainId, oldAfter: firstPhotos.after1 }
        );
        expect(replacedCheck.after2).not.toBe(firstPhotos.after1);
        expect(replacedCheck.oldExists).toBe(false);
        expect(replacedCheck.newExists).toBe(true);

        // Cek gambar before & after render naturalWidth > 0 untuk admin (tunggu lazy-load selesai dimuat)
        const photoImgs = page.locator('img[src*="/photos/"]');
        const photoCount = await photoImgs.count();
        expect(photoCount).toBeGreaterThanOrEqual(2);
        for (let i = 0; i < photoCount; i++) {
            await photoImgs.nth(i).scrollIntoViewIfNeeded();
        }
        await expect.poll(
            async () => page.evaluate(() => {
                const photos = Array.from(document.querySelectorAll('img[src*="/photos/"]'));
                return photos.length >= 2 && photos.every((img) => img.complete && img.naturalWidth > 0);
            }),
            { timeout: 10000 }
        ).toBe(true);

        // Invalid photo param -> 404
        const badPhoto = await page.request.get(`/admin/bookings/${seed.aptMainId}/photos/hack`);
        expect(badPhoto.status()).toBe(404);

        // RBAC Foto: Customer ditolak 403, Guest redirect login
        await switchRole(page, seed.custEmail);
        const custPhotoResp = await page.request.get(`/admin/bookings/${seed.aptMainId}/photos/after`);
        expect(custPhotoResp.status()).toBe(403);

        await page.context().clearCookies();
        const guestPhotoResp = await page.request.get(`/admin/bookings/${seed.aptMainId}/photos/after`, { maxRedirects: 0 });
        expect([302, 401, 403]).toContain(guestPhotoResp.status());

        // 3. APT-07: Payment Update API + Unik transaction_code + Refund Sync
        await switchRole(page, 'admin@example.com');
        await visitAndAssertClean(page, `/admin/bookings/${seed.aptOtherId}`);
        const csrfAdmin = await getCsrfToken(page);
        const uniqueRef = `TRX-S2-${suffix}`;
        const payResp = await requestInPage(page, `/admin/bookings/${seed.aptOtherId}/payment`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrfAdmin },
            body: new URLSearchParams({
                payment_status: 'paid',
                payment_method: 'QRIS',
                transaction_code: uniqueRef,
                payment_notes: 'Lunas QRIS Uji E2E',
            }).toString(),
        });
        expect(payResp.status).toBe(200);

        // Duplicate transaction_code pada aptMain harus ditolak 422 JSON
        const dupPayResp = await requestInPage(page, `/admin/bookings/${seed.aptMainId}/payment`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfAdmin },
            body: JSON.stringify({
                payment_status: 'paid',
                payment_method: 'QRIS',
                transaction_code: uniqueRef,
            }),
        });
        expect(dupPayResp.status).toBe(422);

        // Set refunded pada aptOther
        await requestInPage(page, `/admin/bookings/${seed.aptOtherId}/payment`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrfAdmin },
            body: new URLSearchParams({ payment_status: 'refunded' }).toString(),
        });
        const othDb = runPhpJson(`$a = \\App\\Models\\Booking::find($input['id']); echo json_encode(['ps' => $a->getRawOriginal('payment_status')]);`, { id: seed.aptOtherId });
        expect(othDb.ps).toBe('refunded');

        // 4. APT-08: Tolak Complete Pending (422), Complete Confirmed -> Tier Upgrade Silver + Order + Receipt PDF + Idempotent
        const compPendResp = await requestInPage(page, `/admin/bookings/${seed.aptPendingId}/complete`, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfAdmin },
        });
        expect(compPendResp.status).toBe(422);

        await visitAndAssertClean(page, `/admin/bookings/${seed.aptMainId}`);
        await page.locator(`form[action$="/admin/bookings/${seed.aptMainId}/complete"] button[type="submit"]`).click();
        await confirmDialogByButton(page, 'Selesaikan Treatment');

        const compDb = runPhpJson(
            `
            $a = \\App\\Models\\Booking::with('order.items')->find($input['id']);
            $u = \\App\\Models\\User::with('membershipTier')->find($input['uid']);
            echo json_encode([
                'status' => $a->status,
                'ps' => $a->getRawOriginal('payment_status'),
                'orderCode' => $a->order?->order_code,
                'orderId' => $a->order?->id,
                'orderItems' => $a->order?->items->count() ?? 0,
                'tier' => $u->membershipTier?->name,
                'availPts' => (int) $u->available_points,
                'lifePts' => (int) $u->lifetime_points,
            ]);
            `,
            { id: seed.aptMainId, uid: seed.custId }
        );
        expect(compDb.status).toBe('completed');
        expect(compDb.ps).toBe('paid');
        expect(compDb.orderId).toBeTruthy();
        expect(compDb.orderItems).toBe(2); // trMain + prod
        expect(compDb.tier).toBe('Silver');
        expect(compDb.lifePts).toBeGreaterThan(seed.startLifetime);

        // Receipt PDF 200
        const pdfResp = await page.request.get(`/admin/bookings/${seed.aptMainId}/receipt-pdf`);
        expect(pdfResp.status()).toBe(200);
        expect(pdfResp.headers()['content-type']).toContain('application/pdf');

        // Idempotent complete ulang -> tidak membuat Order kedua
        const csrfComp = await getCsrfToken(page);
        await requestInPage(page, `/admin/bookings/${seed.aptMainId}/complete`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfComp },
        });
        const orderCount = runPhpJson(
            `echo json_encode(['count' => \\App\\Models\\Order::where('booking_id', $input['id'])->count()]);`,
            { id: seed.aptMainId }
        );
        expect(orderCount.count).toBe(1);

        // Add/Remove Item ditolak 422 pada completed booking
        const addAfterDone = await requestInPage(page, `/admin/bookings/${seed.aptMainId}/items`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfComp },
            body: JSON.stringify({ item_id: seed.trAddon.id, quantity: 1 }),
        });
        expect(addAfterDone.status).toBe(422);

        // 5. APT-09: Reopen Booking + Validasi alasan < 5 char + Clawback Poin + Refund Order + AuditLog
        const badReopen = await requestInPage(page, `/admin/bookings/${seed.aptMainId}/reopen`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfComp },
            body: JSON.stringify({ reopen_reason: 'abc' }),
        });
        expect(badReopen.status).toBe(422);

        await visitAndAssertClean(page, `/admin/bookings/${seed.aptMainId}`);
        await page.locator('button:has-text("Butuh koreksi? Buka kembali booking")').click();
        await page.locator('textarea[name="reopen_reason"]').fill('Salah input metode pembayaran & dokter');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('button[type="submit"]:has-text("Ya, Buka Kembali Status")').click(),
        ]);

        const reopenDb = runPhpJson(
            `
            $a = \\App\\Models\\Booking::with('order')->find($input['id']);
            $u = \\App\\Models\\User::find($input['uid']);
            $log = \\App\\Models\\AuditLog::where('action', 'booking.reopened')
                ->where('description', 'like', '%' . $a->booking_code . '%')
                ->latest('id')
                ->first();
            echo json_encode([
                'status' => $a->status,
                'ps' => $a->getRawOriginal('payment_status'),
                'orderPs' => $a->order?->payment_status,
                'availPts' => (int) $u->available_points,
                'lifePts' => (int) $u->lifetime_points,
                'logId' => $log?->id,
            ]);
            `,
            { id: seed.aptMainId, uid: seed.custId }
        );
        if (reopenDb.logId) cleanup.auditLogIds.push(reopenDb.logId);
        expect(reopenDb.status).toBe('confirmed');
        expect(reopenDb.ps).toBe('unpaid');
        expect(reopenDb.orderPs).toBe('refunded');
        expect.soft(reopenDb.availPts, `BUG-S2-03: Over-clawback poin saat reopen booking (start 200, actual availPts=${reopenDb.availPts} akibat selisih Order.points_earned vs LoyaltyPointService)`).toBe(200);
        expect.soft(reopenDb.lifePts, `BUG-S2-03: lifetime_points tidak kembali utuh saat reopen (expected ${seed.startLifetime}, got ${reopenDb.lifePts})`).toBe(seed.startLifetime);
        expect(reopenDb.logId).toBeTruthy();

        expect(pageErrors).toEqual([]);
    });
});
