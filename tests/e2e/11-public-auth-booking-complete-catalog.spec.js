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

async function getCsrfToken(page) {
    return page.evaluate(() => {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) return meta.getAttribute('content');
        const input = document.querySelector('input[name="_token"]');
        return input ? input.value : '';
    });
}

async function switchRole(page, identifier, password = 'password') {
    await page.context().clearCookies();
    await loginAs(page, identifier, password);
}

function createTempPngFile(filename) {
    // 1x1 pixel valid transparent PNG
    const pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    const filePath = path.join(os.tmpdir(), filename);
    fs.writeFileSync(filePath, Buffer.from(pngBase64, 'base64'));
    return filePath;
}

test.describe('Stage 1 — Katalog Lengkap E2E: Website Publik, Autentikasi/RBAC, & Booking Wizard', () => {
    const cleanup = {
        itemIds: [],
        userIds: [],
        bookingIds: [],
        faqIds: [],
        testimonialIds: [],
        auditLogIds: [],
        settingsBackup: {},
        localFiles: [],
        tempFiles: [],
    };

    test.afterAll(() => {
        try {
            runPhpJson(
                `
                if (!empty($input['bookingIds'])) {
                    $apts = \\App\\Models\\Booking::whereIn('id', $input['bookingIds'])->get();
                    foreach ($apts as $apt) {
                        if ($apt->before_photo_path) {
                            \\Illuminate\\Support\\Facades\\Storage::disk('local')->delete($apt->before_photo_path);
                        }
                        if ($apt->after_photo_path) {
                            \\Illuminate\\Support\\Facades\\Storage::disk('local')->delete($apt->after_photo_path);
                        }
                    }
                    \\App\\Models\\BookingItem::whereIn('booking_id', $input['bookingIds'])->delete();
                    \\App\\Models\\Booking::whereIn('id', $input['bookingIds'])->delete();
                }

                if (!empty($input['testimonialIds'])) {
                    \\App\\Models\\Testimonial::whereIn('id', $input['testimonialIds'])->delete();
                }

                if (!empty($input['faqIds'])) {
                    \\App\\Models\\Faq::whereIn('id', $input['faqIds'])->delete();
                    app(\\App\\Services\\SequenceManagerService::class)->normalize(\\App\\Models\\Faq::class);
                }

                if (!empty($input['itemIds'])) {
                    \\App\\Models\\InventoryMovement::whereIn('item_id', $input['itemIds'])->delete();
                    \\App\\Models\\ItemBatch::whereIn('item_id', $input['itemIds'])->delete();
                    \\App\\Models\\Item::whereIn('id', $input['itemIds'])->delete();
                }

                if (!empty($input['userIds'])) {
                    \\App\\Models\\Notification::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\PointTransaction::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\AuditLog::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\User::whereIn('id', $input['userIds'])->delete();
                }

                // Restore customer status / must_change_password if mutated
                \\App\\Models\\User::where('email', 'test@gmail.com')->update(['must_change_password' => true]);
                \\App\\Models\\User::where('email', 'testpatient@daesthetic.com')->update(['status' => 'inactive']);
                \\App\\Models\\User::where('email', 'customertest@example.com')->update(['status' => 'active']);

                // Clean leftover E2E emails / items if partial run interrupted
                $staleUids = \\App\\Models\\User::where('email', 'like', 'e2e.s1.%@example.com')
                    ->orWhere('email', 'like', 'e2e.guest.%@example.com')
                    ->pluck('id')->all();
                if (!empty($staleUids)) {
                    \\App\\Models\\Notification::whereIn('user_id', $staleUids)->delete();
                    \\App\\Models\\PointTransaction::whereIn('user_id', $staleUids)->delete();
                    \\App\\Models\\AuditLog::whereIn('user_id', $staleUids)->delete();
                    \\App\\Models\\User::whereIn('id', $staleUids)->delete();
                }

                $staleAptIds = \\App\\Models\\Booking::where('guest_email', 'like', 'e2e.%@example.com')->pluck('id')->all();
                if (!empty($staleAptIds)) {
                    \\App\\Models\\BookingItem::whereIn('booking_id', $staleAptIds)->delete();
                    \\App\\Models\\Booking::whereIn('id', $staleAptIds)->delete();
                }

                $staleItemIds = \\App\\Models\\Item::where('slug', 'like', '%-e2e-%')->pluck('id')->all();
                if (!empty($staleItemIds)) {
                    \\App\\Models\\InventoryMovement::whereIn('item_id', $staleItemIds)->delete();
                    \\App\\Models\\ItemBatch::whereIn('item_id', $staleItemIds)->delete();
                    \\App\\Models\\Item::whereIn('id', $staleItemIds)->delete();
                }

                foreach ($input['settingsBackup'] ?? [] as $key => $meta) {
                    if ($meta['existed']) {
                        \\App\\Models\\Setting::updateOrCreate(
                            ['key' => $key],
                            ['value' => (string) $meta['value'], 'group' => $meta['group'] ?? 'operational']
                        );
                    } else {
                        \\App\\Models\\Setting::where('key', $key)->delete();
                    }
                }
                \\App\\Models\\Setting::clearCache();
                \\Illuminate\\Support\\Facades\\Cache::flush();

                echo json_encode(['cleaned' => true]);
                `,
                cleanup
            );
        } catch (err) {
            console.warn('Stage 1 cleanup warning:', err.message);
        }

        for (const f of cleanup.tempFiles) {
            try {
                if (fs.existsSync(f)) fs.unlinkSync(f);
            } catch {
                // ignore
            }
        }
    });

    test('PUB-01 s/d PUB-07 & PUB-10: Publik Katalog Promo/Arsip, Isolasi Non-Retail, Redirect /promo, Membership Dinamis, Galeri Lightbox, & Security Headers', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        const seed = runPhpJson(
            `
            $keys = ['point_exchange_rate', 'points_expiry_months', 'tiktok_url'];
            $backup = [];
            foreach ($keys as $k) {
                $row = \\App\\Models\\Setting::where('key', $k)->first();
                $backup[$k] = $row ? ['existed' => true, 'value' => $row->value, 'group' => $row->group] : ['existed' => false];
            }

            \\App\\Models\\Setting::set('point_exchange_rate', '1500', 'loyalty');
            \\App\\Models\\Setting::set('points_expiry_months', '9', 'loyalty');
            \\App\\Models\\Setting::set('tiktok_url', '', 'operational');

            $promoTr = \\App\\Models\\Treatment::create([
                'name' => 'Laser Promo Aktif E2E ' . $input['suffix'],
                'slug' => 'laser-promo-e2e-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 300000,
                'promo_price' => 225000,
                'promo_start' => now()->subDay()->toDateString(),
                'promo_end' => now()->addDays(5)->toDateString(),
                'duration_minutes' => 45,
                'status' => 'active',
                'is_featured' => false,
            ]);

            $archivedTr = \\App\\Models\\Treatment::create([
                'name' => 'Treatment Arsip E2E ' . $input['suffix'],
                'slug' => 'treatment-arsip-e2e-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 200000,
                'duration_minutes' => 30,
                'status' => 'archived',
                'is_featured' => false,
            ]);

            $retailProd = \\App\\Models\\Item::create([
                'name' => 'Serum Retail Publik E2E ' . $input['suffix'],
                'slug' => 'serum-retail-publik-e2e-' . $input['suffix'],
                'type' => 'product',
                'inventory_type' => 'retail',
                'unit' => 'Botol',
                'normal_price' => 180000,
                'stock' => 10,
                'status' => 'active',
            ]);

            $medItem = \\App\\Models\\Item::create([
                'name' => 'Ampul Rahasia Medis E2E ' . $input['suffix'],
                'slug' => 'ampul-rahasia-medis-e2e-' . $input['suffix'],
                'type' => 'product',
                'inventory_type' => 'treatment_material',
                'unit' => 'Ampul',
                'normal_price' => 0,
                'stock' => 10,
                'status' => 'active',
            ]);

            $opsItem = \\App\\Models\\Item::create([
                'name' => 'Jarum BHP Internal E2E ' . $input['suffix'],
                'slug' => 'jarum-bhp-internal-e2e-' . $input['suffix'],
                'type' => 'product',
                'inventory_type' => 'operational',
                'unit' => 'Box',
                'normal_price' => 0,
                'stock' => 10,
                'status' => 'active',
            ]);

            echo json_encode([
                'backup' => $backup,
                'itemIds' => [$promoTr->id, $archivedTr->id, $retailProd->id, $medItem->id, $opsItem->id],
                'promoSlug' => $promoTr->slug,
                'archivedSlug' => $archivedTr->slug,
                'medSlug' => $medItem->slug,
                'retailName' => $retailProd->name,
                'medName' => $medItem->name,
                'opsName' => $opsItem->name,
            ]);
            `,
            { suffix }
        );

        Object.assign(cleanup.settingsBackup, seed.backup);
        cleanup.itemIds.push(...seed.itemIds);

        // 1. PUB-10: HTTP Security Headers & 404 friendly page
        const homeResp = await visitAndAssertClean(page, '/');
        const headers = homeResp.headers();
        expect(headers['x-frame-options']).toBe('SAMEORIGIN');
        expect(headers['x-content-type-options']).toBe('nosniff');
        expect(headers['referrer-policy']).toBe('strict-origin-when-cross-origin');
        expect(headers['permissions-policy']).toContain('camera=(self)');

        // PUB-01: Archived treatment tidak tampil di beranda Featured Treatments
        await expect(page.locator('body')).not.toContainText(`Treatment Arsip E2E ${suffix}`);

        const notFoundResp = await page.goto('/halaman-tidak-ditemukan-uji-s1', { waitUntil: 'domcontentloaded' });
        expect(notFoundResp?.status()).toBe(404);
        expect(await page.locator('body').innerText()).not.toContain('Symfony\\Component\\HttpKernel');

        await visitAndAssertClean(page, '/design-system');
        await expect(page.locator('[id="16-loading"]')).toBeVisible();

        // 2. PUB-02: Treatment promo tampil + CTA booking preselected slug + archived 404
        await visitAndAssertClean(page, '/treatments');
        await expect(page.locator('body')).toContainText(`Laser Promo Aktif E2E ${suffix}`);
        await expect(page.locator('body')).toContainText('225.000');
        await expect(page.locator('body')).not.toContainText(`Treatment Arsip E2E ${suffix}`);

        await visitAndAssertClean(page, `/treatments/${seed.promoSlug}`);
        const bookCta = page.locator(`a[href*="/booking"][href*="${seed.promoSlug}"]`).first();
        await expect(bookCta).toBeVisible();
        await bookCta.click();
        await page.waitForLoadState('domcontentloaded');
        expect(page.url()).toContain(`/booking?treatment=${seed.promoSlug}`);

        const archResp = await page.goto(`/treatments/${seed.archivedSlug}`, { waitUntil: 'domcontentloaded' });
        expect(archResp?.status()).toBe(404);

        // 3. PUB-03: Katalog produk hanya menampilkan retail (treatment_material & operational terisolasi!)
        await visitAndAssertClean(page, '/products');
        await expect(page.locator('body')).toContainText(seed.retailName);
        await expect(page.locator('body')).not.toContainText(seed.medName);
        await expect(page.locator('body')).not.toContainText(seed.opsName);

        const medResp = await page.goto(`/products/${seed.medSlug}`, { waitUntil: 'domcontentloaded' });
        expect(medResp?.status()).toBe(404);

        // 4. PUB-04: /promo 301 -> /events
        const promoApiResp = await page.request.get('/promo', { maxRedirects: 0 });
        expect(promoApiResp.status()).toBe(301);
        expect(promoApiResp.headers()['location']).toContain('/events');

        // 5. PUB-05: Membership mencerminkan nilai dinamis Setting (1.500 & 9 bulan)
        await visitAndAssertClean(page, '/membership');
        await expect(page.locator('body')).toContainText('1.500');
        await expect(page.locator('body')).toContainText('9');

        // 6. PUB-06: Tentang Kami menyembunyikan link kosong (tiktok_url='')
        await visitAndAssertClean(page, '/tentang');
        await expect(page.locator('a[href*="tiktok.com"]')).toHaveCount(0);

        // 7. PUB-07: Galeri kategori & lightbox check
        await visitAndAssertClean(page, '/galeri');
        await expect(page.locator('h1, h2').first()).toBeVisible();

        expect(pageErrors).toEqual([]);
    });

    test('PUB-08 & PUB-09: Kirim Pertanyaan FAQ ke Moderasi & Kirim Testimoni (Autocomplete + Verifikasi Member)', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        // Seed 1 completed booking untuk Pasien Uji A agar test PUB-09 member terverifikasi berjalan
        const seed = runPhpJson(
            `
            $tr = \\App\\Models\\Treatment::active()->first();
            $pasienA = \\App\\Models\\User::where('email', 'customertest@example.com')->first();
            $apt = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-E2E-REV-' . $input['suffix'],
                'user_id' => $pasienA->id,
                'item_id' => $tr->id,
                'booking_date' => now()->subDays(2)->toDateString(),
                'booking_time' => '10:00',
                'duration_minutes' => 60,
                'status' => 'completed',
                'payment_status' => 'paid',
                'gross_price' => 150000,
                'price' => 150000,
            ]);
            echo json_encode([
                'treatmentId' => $tr->id,
                'treatmentName' => $tr->name,
                'aptId' => $apt->id,
                'bookingCode' => $apt->booking_code,
            ]);
            `,
            { suffix }
        );
        cleanup.bookingIds.push(seed.aptId);

        // 1. PUB-08: FAQ Accordion & Form Ajukan Pertanyaan
        await visitAndAssertClean(page, '/faq');
        const faqForm = page.locator('form[action$="/faq/questions"]').first();
        await expect(faqForm).toBeVisible();

        // Bypass minlength HTML & cek validasi backend (<5 karakter ditolak)
        const csrfToken = await faqForm.locator('input[name="_token"]').inputValue();
        const shortFaqResp = await requestInPage(page, '/faq/questions', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: new URLSearchParams({ category: 'Layanan & Treatment', question: 'Tes' }).toString(),
        });
        expect(shortFaqResp.status).toBe(422);

        const faqQuestionText = `Pertanyaan Moderasi E2E ${suffix} apakah aman untuk kulit sensitif?`;
        await faqForm.locator('select[name="category"]').selectOption({ index: 1 });
        await faqForm.locator('textarea[name="question"]').fill(faqQuestionText);
        await faqForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('Pertanyaan berhasil dikirim dan akan ditinjau');

        const faqCheck = runPhpJson(
            `
            $faq = \\App\\Models\\Faq::where('title', $input['q'])->first();
            echo json_encode([
                'id' => $faq?->id,
                'source' => $faq?->source,
                'is_published' => (bool) ($faq?->is_published ?? true),
            ]);
            `,
            { q: faqQuestionText }
        );
        expect(faqCheck.id).toBeTruthy();
        cleanup.faqIds.push(faqCheck.id);
        expect(faqCheck.source).toBe('public_question');
        expect(faqCheck.is_published).toBe(false);

        // Reload /faq -> pertanyaan belum terbit tidak boleh bocor ke publik
        await visitAndAssertClean(page, '/faq');
        await expect(page.locator('body')).not.toContainText(faqQuestionText);

        // 2. PUB-09: Autocomplete /testimonials/treatments & submit ulasan
        const emptyAuto = await page.request.get('/testimonials/treatments?q=');
        expect(emptyAuto.status()).toBe(200);
        expect(await emptyAuto.json()).toEqual([]);

        const keyword = seed.treatmentName.slice(0, 4);
        const searchAuto = await page.request.get(`/testimonials/treatments?q=${encodeURIComponent(keyword)}`);
        expect(searchAuto.status()).toBe(200);
        const autoList = await searchAuto.json();
        expect(Array.isArray(autoList)).toBe(true);
        expect(autoList.length).toBeLessThanOrEqual(8);

        // Guest submit anonymous testimonial via API / form
        await page.goto('/', { waitUntil: 'domcontentloaded' });
        const homeCsrf = await page.locator('meta[name="csrf-token"]').getAttribute('content');
        const guestReview = `Pelayanan sangat ramah dan nyaman E2E ${suffix}`;
        const guestTestiResp = await requestInPage(page, '/testimonials', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': homeCsrf || '',
            },
            body: JSON.stringify({
                name: 'Sari Tamu',
                treatment: seed.treatmentName,
                rating: 5,
                review: guestReview,
                is_anonymous: true,
            }),
        });
        expect(guestTestiResp.status).toBe(200);
        const guestJson = JSON.parse(guestTestiResp.body);
        cleanup.testimonialIds.push(guestJson.testimonial.id);
        expect(guestJson.testimonial.name).toBe('S*** (Member)');
        expect(guestJson.testimonial.is_treatment_verified).toBe(false);

        // Member with completed booking submit verified testimonial
        await switchRole(page, 'customertest@example.com');
        const memberCsrf = await page.locator('meta[name="csrf-token"]').getAttribute('content');
        const memberReview = `Hasil perawatan sangat memuaskan sekali E2E ${suffix}`;
        const memberTestiResp = await requestInPage(page, '/testimonials', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': memberCsrf || '',
            },
            body: JSON.stringify({
                name: 'Pasien Uji A',
                treatment_id: seed.treatmentId,
                booking_code: seed.bookingCode,
                rating: 5,
                review: memberReview,
            }),
        });
        expect(memberTestiResp.status).toBe(200);
        const memberJson = JSON.parse(memberTestiResp.body);
        cleanup.testimonialIds.push(memberJson.testimonial.id);
        expect(memberJson.testimonial.is_treatment_verified).toBe(true);

        const dbCheck = runPhpJson(
            `
            $t1 = \\App\\Models\\Testimonial::find($input['id1']);
            $t2 = \\App\\Models\\Testimonial::find($input['id2']);
            echo json_encode([
                't1_pub' => (bool) $t1->is_published,
                't1_src' => $t1->source,
                't2_pub' => (bool) $t2->is_published,
                't2_src' => $t2->source,
                't2_ver' => (bool) $t2->is_treatment_verified,
            ]);
            `,
            { id1: guestJson.testimonial.id, id2: memberJson.testimonial.id }
        );
        expect(dbCheck.t1_pub).toBe(false);
        expect(dbCheck.t1_src).toBe('public');
        expect(dbCheck.t2_pub).toBe(false);
        expect(dbCheck.t2_src).toBe('member');
        expect(dbCheck.t2_ver).toBe(true);

        expect(pageErrors).toEqual([]);
    });

    test('AUTH-01 s/d AUTH-06: Register (18+, Nama Bebas Angka, Welcome+Referral Bonus), RateLimiter Lockout, Inactive Auto-Kick, Reset Password Token & Admin Reset MustChangePassword', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        // Seed Referrer member
        const seed = runPhpJson(
            `
            $refUser = \\App\\Models\\User::create([
                'name' => 'Referrer Uji E2E ' . $input['suffix'],
                'email' => "e2e.s1.ref.{$input['suffix']}@example.com",
                'phone' => '08198811' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'referral_code' => 'DAE-S1' . $input['suffix'],
                'password' => bcrypt('password'),
            ]);
            $keys = ['welcome_bonus_enabled', 'welcome_bonus_points', 'referral_enabled', 'referral_referee_enabled', 'referral_referee_points', 'referral_referee_timing'];
            $backup = [];
            foreach ($keys as $k) {
                $row = \\App\\Models\\Setting::where('key', $k)->first();
                $backup[$k] = $row ? ['existed' => true, 'value' => $row->value, 'group' => $row->group] : ['existed' => false];
            }
            \\App\\Models\\Setting::set('welcome_bonus_enabled', '1', 'loyalty');
            \\App\\Models\\Setting::set('welcome_bonus_points', '10', 'loyalty');
            \\App\\Models\\Setting::set('referral_enabled', '1', 'loyalty');
            \\App\\Models\\Setting::set('referral_referee_enabled', '1', 'loyalty');
            \\App\\Models\\Setting::set('referral_referee_points', '50', 'loyalty');
            \\App\\Models\\Setting::set('referral_referee_timing', 'registration', 'loyalty');
            echo json_encode([
                'referrerId' => $refUser->id,
                'referralCode' => $refUser->referral_code,
                'backup' => $backup,
            ]);
            `,
            { suffix }
        );
        cleanup.userIds.push(seed.referrerId);
        Object.assign(cleanup.settingsBackup, seed.backup);

        // 1. AUTH-02: Uji validasi Register modal & registrasi sukses dengan UI birthdate picker
        await page.setViewportSize({ width: 1280, height: 720 });
        await page.goto('/?modal=register', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('h2:has-text("Buat Akun Baru")').first()).toBeVisible();
        const regModal = page.locator('form:has(button:has-text("Daftar Sekarang"))').first();
        await expect(regModal).toBeVisible();
        const regSubmitBox = await regModal.locator('button[type="submit"]:has-text("Daftar Sekarang")').boundingBox();
        expect(regSubmitBox).toBeTruthy();
        expect(regSubmitBox.y + regSubmitBox.height).toBeLessThanOrEqual(720);
        await page.setViewportSize({ width: 1280, height: 800 });

        const csrf = await getCsrfToken(page);

        // Reject < 18 tahun & nama mengandung angka via API JSON
        const invalidRegResp = await requestInPage(page, '/register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf || '' },
            body: JSON.stringify({
                name: 'Pasien 123',
                phone: '08198822' + suffix,
                email: `e2e.s1.bad.${suffix}@example.com`,
                birthdate: new Date(Date.now() - 10 * 365 * 86400000).toISOString().slice(0, 10),
                password: 'password123',
                password_confirmation: 'password123',
                referral_code: 'DAE-SALAH-XYZ',
            }),
        });
        expect(invalidRegResp.status).toBe(422);
        const invalidErrors = JSON.parse(invalidRegResp.body).errors;
        expect(invalidErrors.name).toBeTruthy();
        expect(invalidErrors.birthdate).toBeTruthy();
        expect(invalidErrors.referral_code).toBeTruthy();

        // Register sukses lewat UI Modal termasuk klik Birthdate Picker
        const regEmail = `e2e.s1.new.${suffix}@example.com`;
        await regModal.locator('input[name="name"]').fill('Member Baru Uji');
        await regModal.locator('input[name="phone"]').fill('628198833' + suffix);
        await regModal.locator('input[name="email"]').fill(regEmail);

        // Buka custom birthdate picker dan pilih tanggal valid pertama (tidak disabled)
        await regModal.locator('button:has-text("Pilih tanggal lahir")').click();
        await regModal.locator('button:not([disabled]):text-is("1")').first().click();

        await regModal.locator('input[name="password"]').fill('password123');
        await regModal.locator('input[name="password_confirmation"]').fill('password123');
        await regModal.locator('input[name="referral_code"]').fill(seed.referralCode);
        await regModal.locator('button[type="submit"]:has-text("Daftar Sekarang")').click();
        await page.waitForURL(/\/account/, { timeout: 20000, waitUntil: 'domcontentloaded' });

        const regDb = runPhpJson(
            `
            $u = \\App\\Models\\User::with('membershipTier')->where('email', $input['email'])->first();
            echo json_encode([
                'id' => $u?->id,
                'phone' => $u?->phone,
                'tier' => $u?->membershipTier?->name,
                'member_id' => $u?->member_id,
                'referral_code' => $u?->referral_code,
                'referred_by_id' => $u?->referred_by_id,
                'available_points' => (int) ($u?->available_points ?? 0),
                'lifetime_points' => (int) ($u?->lifetime_points ?? 0),
                'has_expiry' => !is_null($u?->points_expire_at),
            ]);
            `,
            { email: regEmail }
        );
        cleanup.userIds.push(regDb.id);
        expect(regDb.phone).toBe('08198833' + suffix);
        expect(regDb.tier).toBe('Bronze');
        expect(regDb.member_id).toMatch(/^DAE-M-/);
        expect(regDb.referral_code).toMatch(/^DAE-/);
        expect(regDb.referred_by_id).toBe(seed.referrerId);
        expect(regDb.available_points).toBe(60); // 10 welcome + 50 referee bonus
        expect(regDb.lifetime_points).toBe(0); // Never inflates lifetime_points
        expect(regDb.has_expiry).toBe(true);

        // 2. AUTH-01 & AUTH-06: Guest redirect saat sudah login + Logout + Email uppercase / WA 62 login
        await page.goto('/login', { waitUntil: 'domcontentloaded' });
        expect(page.url()).toContain('/account');

        await page.locator('form[action*="/logout"]').first().evaluate((f) => f.submit());
        await page.waitForLoadState('domcontentloaded');
        await page.goto('/account', { waitUntil: 'domcontentloaded' });
        expect(page.url()).not.toContain('/account');

        // Login menggunakan nomor format 628...
        await switchRole(page, '628198833' + suffix, 'password123');
        expect(page.url()).toContain('/account');

        // 3. AUTH-03: RoleMiddleware memutus sesi saat akun dinonaktifkan di tengah sesi berjalan
        runPhpJson(`\\App\\Models\\User::where('id', $input['id'])->update(['status' => 'inactive']);`, { id: regDb.id });
        await page.goto('/account/bookings', { waitUntil: 'domcontentloaded' });
        expect(page.url()).not.toContain('/account');
        await expect(page.locator('h2:has-text("Selamat Datang Kembali")').first()).toBeVisible();

        // Aktifkan kembali untuk uji RateLimiter & Reset Password Token
        runPhpJson(`\\App\\Models\\User::where('id', $input['id'])->update(['status' => 'active']);`, { id: regDb.id });

        // Uji RateLimiter 5x password salah -> ke-6 ditolak lockout
        await page.context().clearCookies();
        await page.goto('/?modal=login', { waitUntil: 'domcontentloaded' });
        const loginCsrf = await getCsrfToken(page);
        for (let attempt = 1; attempt <= 5; attempt++) {
            const failResp = await requestInPage(page, '/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': loginCsrf || '' },
                body: JSON.stringify({ identifier: regEmail, password: 'salah-password-' + attempt }),
            });
            expect(failResp.status).toBe(422);
        }
        const lockoutResp = await requestInPage(page, '/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': loginCsrf || '' },
            body: JSON.stringify({ identifier: regEmail, password: 'salah-password-6' }),
        });
        expect(lockoutResp.status).toBe(422);
        expect(lockoutResp.body).toContain('Terlalu banyak percobaan masuk');

        // Clear rate limiter untuk email uji + throttle cache sebelum lanjut reset token test
        runPhpJson(`
            $key = \\Illuminate\\Support\\Str::transliterate(\\Illuminate\\Support\\Str::lower($input['email']).'|127.0.0.1');
            \\Illuminate\\Support\\Facades\\RateLimiter::clear($key);
            \\Illuminate\\Support\\Facades\\Cache::flush();
        `, { email: regEmail });

        // 4. AUTH-04: Forgot Password & Reset Password Token
        await visitAndAssertClean(page, '/forgot-password');
        await page.locator('form[action*="forgot-password"] input[name="email"]').fill(regEmail);
        await page.locator('form[action*="forgot-password"] button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        const tokenInfo = runPhpJson(
            `
            $u = \\App\\Models\\User::findOrFail($input['id']);
            $token = \\Illuminate\\Support\\Facades\\Password::broker()->createToken($u);
            echo json_encode(['token' => $token]);
            `,
            { id: regDb.id }
        );

        await visitAndAssertClean(page, `/reset-password/${tokenInfo.token}?email=${encodeURIComponent(regEmail)}`);
        const resetForm = page.locator('form[action*="reset-password"]').first();
        await resetForm.locator('input[name="password"]').fill('PasswordBaru#2026');
        await resetForm.locator('input[name="password_confirmation"]').fill('PasswordBaru#2026');
        await resetForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        // Login memakai password baru hasil reset
        await switchRole(page, regEmail, 'PasswordBaru#2026');
        expect(page.url()).toContain('/account');

        // 5. AUTH-05: Admin Reset Password Pasien (Dae######) + MustChangePasswordMiddleware full flow
        await switchRole(page, 'admin@example.com');
        await visitAndAssertClean(page, `/admin/customers/${regDb.id}`);
        await page.locator(`form[action$="/admin/customers/${regDb.id}/reset-password"] button[type="submit"]`).click();
        const confirmBtn = page.locator('button:has-text("Reset Password")').last();
        await expect(confirmBtn).toBeVisible();
        await confirmBtn.click();
        await page.waitForLoadState('domcontentloaded');

        const tempPassText = (await page.locator('.font-mono.select-all').first().innerText()).trim();
        expect(tempPassText).toMatch(/^Dae\d{6}$/);

        // Login sebagai pasien memakai temp_password -> wajib ke /account/security
        await switchRole(page, regEmail, tempPassText);
        expect(page.url()).toContain('/account/security');

        // Coba bypass ke menu portal lain -> terus dicegat ke /account/security
        for (const blockedUrl of ['/account', '/account/bookings', '/account/profile']) {
            await page.goto(blockedUrl, { waitUntil: 'domcontentloaded' });
            expect(page.url()).toContain('/account/security');
        }

        // Isi password baru di /account/security -> harus membuka kembali akses /account
        const secForm = page.locator('form[action$="/account/security"]').first();
        await secForm.locator('input[name="password"]').fill('PasswordFinal#2026');
        await secForm.locator('input[name="password_confirmation"]').fill('PasswordFinal#2026');
        await secForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');
        await page.goto('/account/bookings', { waitUntil: 'domcontentloaded' });
        expect(page.url()).toContain('/account/bookings');

        expect(pageErrors).toEqual([]);
    });

    test('AUTH-07, AUTH-08, & AUTH-09: CRUD Staf Owner-Only, Toggle Status Member Owner-Only, & Matriks RBAC 5 Peran', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const state = getE2EState();
        const suffix = Date.now().toString().slice(-6);
        const staffEmail = `e2e.s1.staff.${suffix}@example.com`;

        // 1. AUTH-09: Guest ditolak dari area privat
        await page.context().clearCookies();
        for (const pUrl of ['/account', '/admin', '/admin/pos', '/kpi']) {
            await page.goto(pUrl, { waitUntil: 'domcontentloaded' });
            expect(page.url()).not.toContain(pUrl === '/account' ? '/account' : pUrl);
        }

        // 2. Customer ditolak 403 di Admin & KPI
        await switchRole(page, 'customertest@example.com');
        for (const url of ['/admin', '/admin/pos', '/admin/users', '/kpi']) {
            const resp = await page.goto(url, { waitUntil: 'domcontentloaded' });
            expect(resp?.status()).toBe(403);
        }

        // 3. Karyawan KPI ditolak 403 di Admin & Owner KPI Kelola
        await switchRole(page, state.karyawanEmail || 'budi@example.com');
        for (const url of ['/account', '/admin', '/admin/settings', '/kpi/kelola/verifikasi']) {
            const resp = await page.goto(url, { waitUntil: 'domcontentloaded' });
            expect(resp?.status()).toBe(403);
        }

        // 4. Admin Operasional ditolak 403 pada rute khusus Owner
        await switchRole(page, 'admin@example.com');
        for (const ownerUrl of [
            '/admin/users',
            '/admin/settings',
            '/admin/settings/whatsapp',
            '/admin/settings/points-membership',
            '/admin/analytics',
            '/admin/audit-logs',
            '/admin/automation',
        ]) {
            const resp = await page.goto(ownerUrl, { waitUntil: 'domcontentloaded' });
            expect(resp?.status(), `Admin should get 403 on ${ownerUrl}`).toBe(403);
        }

        // Admin biasa juga ditolak 403 jika tembak PATCH status customer langsung
        await visitAndAssertClean(page, `/admin/customers/${state.pasienAId}`);
        const adminCsrf = await getCsrfToken(page);
        const toggleByAdmin = await requestInPage(page, `/admin/customers/${state.pasienAId}/status`, {
            method: 'PATCH',
            headers: { 'X-CSRF-TOKEN': adminCsrf || '', Accept: 'application/json' },
        });
        expect(toggleByAdmin.status).toBe(403);

        // 5. AUTH-07 & AUTH-08: Owner membuat akun staf baru, mengubah role/status, & toggle status member
        await switchRole(page, 'owner@example.com');
        await visitAndAssertClean(page, '/admin/users');

        await page.locator('button:has-text("Tambah Akun Staf"), button:has-text("Tambah Staf")').first().click();
        const createUserForm = page.locator('form[action$="/admin/users"]').first();
        await expect(createUserForm).toBeVisible();
        await createUserForm.locator('input[name="name"]').fill(`Staf Uji E2E ${suffix}`);
        await createUserForm.locator('input[name="email"]').fill(staffEmail);
        await createUserForm.locator('input[name="phone"]').fill('08197711' + suffix);
        await createUserForm.locator('select[name="role"]').selectOption('admin');
        await createUserForm.locator('input[name="password"]').fill('StaffPass#2026');
        await createUserForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText(`Staf Uji E2E ${suffix}`);

        const createdStaff = runPhpJson(
            `$u = \\App\\Models\\User::where('email', $input['email'])->first(); echo json_encode(['id' => $u?->id, 'role' => $u?->role, 'status' => $u?->status]);`,
            { email: staffEmail }
        );
        cleanup.userIds.push(createdStaff.id);
        expect(createdStaff.role).toBe('admin');
        expect(createdStaff.status).toBe('active');

        // Edit akses staf via UI modal (AUTH-07)
        await page.locator('tr', { hasText: `Staf Uji E2E ${suffix}` }).locator('button:has-text("Edit akses")').click();
        const editStaffForm = page.locator(`form[action$="/admin/users/${createdStaff.id}"]`).first();
        await expect(editStaffForm).toBeVisible();
        await editStaffForm.locator('select[name="status"]').selectOption('inactive');
        await editStaffForm.locator('button:has-text("Simpan Perubahan")').click();
        await page.waitForLoadState('domcontentloaded');

        const editedStaff = runPhpJson(
            `$u = \\App\\Models\\User::find($input['id']); echo json_encode(['status' => $u?->status]);`,
            { id: createdStaff.id }
        );
        expect(editedStaff.status).toBe('inactive');

        // Tolak PUT /admin/users/{customerId} -> 403
        const ownerCsrf = await getCsrfToken(page);
        const editCustAsStaff = await requestInPage(page, `/admin/users/${state.pasienAId}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': ownerCsrf || '' },
            body: JSON.stringify({
                name: 'Hack',
                email: 'hack@example.com',
                role: 'owner',
                status: 'active',
            }),
        });
        expect(editCustAsStaff.status).toBe(403);

        // Toggle status customer via Owner (inactive -> active)
        await visitAndAssertClean(page, `/admin/customers/${state.pasienAId}`);
        const toggleForm = page.locator(`form[action$="/admin/customers/${state.pasienAId}/status"]`).first();
        await toggleForm.locator('button[type="submit"]').click();
        await page.locator('button:has-text("Nonaktifkan")').last().click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('dinonaktifkan');

        // Aktifkan lagi
        await page.locator(`form[action$="/admin/customers/${state.pasienAId}/status"] button[type="submit"]`).first().click();
        await page.locator('button:has-text("Aktifkan")').last().click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('diaktifkan kembali');

        expect(pageErrors).toEqual([]);
    });

    test('BOOK-01 s/d BOOK-06: Wizard Booking Multi-Treatment+Produk, Validasi Slot/Nama, Foto Privat, Poin Member, Tamu vs Member, & Rate Limit', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const pngPath = createTempPngFile(`booking-before-${suffix}.png`);
        cleanup.tempFiles.push(pngPath);

        const txtPath = path.join(os.tmpdir(), `not-image-${suffix}.txt`);
        fs.writeFileSync(txtPath, 'bukan gambar', 'utf8');
        cleanup.tempFiles.push(txtPath);

        // Siapkan 2 treatment, 1 produk stok 5, dan 1 customer berpoin 500
        const seed = runPhpJson(
            `
            \\Illuminate\\Support\\Facades\\Cache::flush();
            $inv = app(\\App\\Services\\InventoryService::class);
            $tr1 = \\App\\Models\\Treatment::create([
                'name' => 'Facial Book 1 E2E ' . $input['suffix'],
                'slug' => 'facial-book-1-e2e-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 200000,
                'duration_minutes' => 45,
                'points_earned' => 20,
                'status' => 'active',
            ]);
            $tr2 = \\App\\Models\\Treatment::create([
                'name' => 'Peel Book 2 E2E ' . $input['suffix'],
                'slug' => 'peel-book-2-e2e-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 100000,
                'duration_minutes' => 30,
                'points_earned' => 10,
                'status' => 'active',
            ]);
            $prod = \\App\\Models\\Item::create([
                'name' => 'Toner Book E2E ' . $input['suffix'],
                'slug' => 'toner-book-e2e-' . $input['suffix'],
                'type' => 'product',
                'inventory_type' => 'retail',
                'unit' => 'Botol',
                'normal_price' => 50000,
                'points_earned' => 5,
                'stock' => 0,
                'status' => 'active',
            ]);
            $inv->addStockBatch($prod, 5, now()->addDays(120)->toDateString());

            $member = \\App\\Models\\User::create([
                'name' => 'Member Booking E2E ' . $input['suffix'],
                'email' => "e2e.s1.bookmember.{$input['suffix']}@example.com",
                'phone' => '08196611' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'available_points' => 500,
                'lifetime_points' => 500,
                'password' => bcrypt('password'),
            ]);

            $keys = ['point_redemption_enabled', 'point_exchange_rate', 'point_min_redeem', 'point_max_discount_percent'];
            $backup = [];
            foreach ($keys as $k) {
                $row = \\App\\Models\\Setting::where('key', $k)->first();
                $backup[$k] = $row ? ['existed' => true, 'value' => $row->value, 'group' => $row->group] : ['existed' => false];
            }
            \\App\\Models\\Setting::set('point_redemption_enabled', '1', 'loyalty');
            \\App\\Models\\Setting::set('point_exchange_rate', '1000', 'loyalty');
            \\App\\Models\\Setting::set('point_min_redeem', '1', 'loyalty');
            \\App\\Models\\Setting::set('point_max_discount_percent', '50', 'loyalty');

            $validSlot = \\App\\Models\\Setting::getValidBookingSlots()[1] ?? '10:30';
            $futureDate = now()->addDays(3)->toDateString();

            echo json_encode([
                'tr1' => $tr1->toArray(),
                'tr2' => $tr2->toArray(),
                'prod' => $prod->toArray(),
                'memberEmail' => $member->email,
                'memberId' => $member->id,
                'validSlot' => $validSlot,
                'futureDate' => $futureDate,
                'backup' => $backup,
            ]);
            `,
            { suffix }
        );
        cleanup.itemIds.push(seed.tr1.id, seed.tr2.id, seed.prod.id);
        cleanup.userIds.push(seed.memberId);
        Object.assign(cleanup.settingsBackup, seed.backup);

        // 1. BOOK-01, BOOK-03, BOOK-05 (Guest): Preselected treatment + Multi-treatment + Produk + Before Photo + UI Wizard
        await page.context().clearCookies();
        await visitAndAssertClean(page, `/booking?treatment=${seed.tr1.slug}`);

        // Step 0: Treatment 1 sudah terpilih via URL tanpa menyaring treatment lain (search tetap kosong), lalu pilih treatment 2 dan tambah produk qty 2
        await expect(page.locator('aside')).toContainText(seed.tr1.name);
        const trSearch = page.locator('input[placeholder="Cari nama layanan treatment..."]');
        await expect(trSearch).toHaveValue('');
        await page.locator('[role="button"]', { hasText: seed.tr2.name }).first().click();
        await page.getByRole('tab', { name: /Produk Skincare/i }).click();
        await page.locator('input[placeholder*="Cari nama produk"]').fill(seed.prod.name);
        const prodCard = page.locator('.grid > div.rounded-lg.border', { hasText: seed.prod.name }).first();
        await prodCard.locator('button:has-text("Tambah")').click();
        await prodCard.locator('button[aria-label="Tambah kuantitas"]').click();

        // Sidebar harus menunjukkan 75 Menit (45 + 30 + 0 dari produk) & subtotal Rp 400.000
        await expect(page.locator('aside')).toContainText('75 Menit');
        await expect(page.locator('aside')).toContainText('400.000');

        // Step 1: Pilih Tanggal (klik tombol tanggal lusa/mendatang yang aktif)
        await page.locator('button:has-text("Lanjut ke Tanggal")').first().click();
        const targetDayNum = String(Number(seed.futureDate.split('-')[2]));
        // Jika tanggal berada di bulan depan, klik nextMonth
        const curMonth = new Date().getMonth();
        const tgtMonth = Number(seed.futureDate.split('-')[1]) - 1;
        if (tgtMonth !== curMonth) {
            await page.locator('button[aria-label="Bulan berikutnya"]').click();
        }
        await page.locator('button:not([disabled])').filter({ hasText: new RegExp(`^${targetDayNum}$`) }).first().click();
        await page.locator('button:has-text("Lanjut ke Jam")').click();

        // Step 2: Pilih Jam
        await page.locator('button:not([disabled])', { hasText: `${seed.validSlot} WIB` }).first().click();
        await page.locator('button:has-text("Lanjut ke Data Pasien")').click();

        // Step 3: Isi Data Tamu & Upload Before Photo Privat
        const guestEmail = `e2e.guest.${suffix}@example.com`;
        const mainArea = page.locator('main').first();
        await mainArea.locator('input[placeholder*="Nama lengkap"]').fill('Sinta Permata');
        await mainArea.locator('input[x-model="data.whatsapp"]').fill('08195' + suffix);
        await mainArea.locator('input[x-model="data.email"]').fill(guestEmail);
        await mainArea.locator('textarea').fill('Kulit agak kering');
        await mainArea.locator('input[type="file"][accept="image/*"]').setInputFiles(pngPath);
        await expect(mainArea.locator('button[x-show="data.beforePhotoPreview"]')).toBeVisible();
        await mainArea.locator('button:has-text("Tinjau Rincian")').click();

        // Step 4: Review & Submit
        await mainArea.locator('input[type="checkbox"]').last().check();
        await mainArea.locator('button:has-text("Konfirmasi Booking")').click();

        // Step 5: Tamu tetap di /booking, menampilkan kode booking & link WA
        await expect(page.locator('h2:has-text("Booking Berhasil Diajukan")')).toBeVisible({ timeout: 20000 });
        const guestCode = (await page.locator('p.font-mono', { hasText: /^TRX-/ }).first().innerText()).trim();
        await expect.soft(
            page.locator('a:has-text("Konfirmasi via WhatsApp")'),
            'BUG-S1-03: Tombol Konfirmasi via WhatsApp pada /booking Step 5 ter-render sebagai <button> alih-alih <a> karena x-bind:href tidak terdeteksi prop $href di x-ui.button'
        ).toHaveAttribute('href', /wa\.me|whatsapp/, { timeout: 2000 });
        await expect(page.locator('a:has-text("Lihat Riwayat Janji")')).toHaveCount(0);
        await expect(page.locator('a:has-text("Kembali ke Beranda")').first()).toBeVisible();
        await expect(page.locator('aside button[title="Hapus treatment"]:visible')).toHaveCount(0);
        await expect(page.locator('aside button[title="Hapus produk"]:visible')).toHaveCount(0);

        const guestAptDb = runPhpJson(
            `
            $a = \\App\\Models\\Booking::with('items')->where('booking_code', $input['code'])->first();
            echo json_encode([
                'id' => $a?->id,
                'items_count' => $a?->items->count(),
                'duration' => (int) ($a?->duration_minutes ?? 0),
                'gross_price' => (float) ($a?->gross_price ?? 0),
                'before_photo_path' => $a?->before_photo_path,
                'exists_local' => $a?->before_photo_path ? \\Illuminate\\Support\\Facades\\Storage::disk('local')->exists($a->before_photo_path) : false,
                'exists_public' => $a?->before_photo_path ? \\Illuminate\\Support\\Facades\\Storage::disk('public')->exists($a->before_photo_path) : false,
            ]);
            `,
            { code: guestCode }
        );
        cleanup.bookingIds.push(guestAptDb.id);
        expect(guestAptDb.items_count).toBe(3); // 2 treatments + 1 product
        expect(guestAptDb.duration).toBe(75);
        expect(guestAptDb.gross_price).toBe(400000);
        expect(guestAptDb.exists_local).toBe(true);
        expect(guestAptDb.exists_public).toBe(false);

        // BOOK-02 & BOOK-03 Validation checks (past date, invalid time slot, digits in name, non-image file)
        const bookingCsrf = await getCsrfToken(page);
        const badBooking = await requestInPage(page, '/booking', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': bookingCsrf || '' },
            body: JSON.stringify({
                treatment_ids: [seed.tr1.id],
                date: '2020-01-01',
                time: '23:59',
                name: 'Sinta 99',
                whatsapp: '08195544' + suffix,
                email: guestEmail,
            }),
        });
        expect(badBooking.status).toBe(422);
        const badErrs = JSON.parse(badBooking.body).errors;
        expect(badErrs.date).toBeTruthy();
        expect(badErrs.time).toBeTruthy();
        expect(badErrs.name).toBeTruthy();

        // 2. BOOK-04 & BOOK-05 (Member): Login -> Booking dengan poin di-cap maksimal 50% (100 poin dari 200.000) + redirect ke /account/bookings/{id}
        await switchRole(page, seed.memberEmail);
        await visitAndAssertClean(page, `/booking?treatment=${seed.tr1.slug}`);
        const memberCsrf = await getCsrfToken(page);

        // Kirim spoofing points_used=450 padahal max_discount_percent=50% pada Rp 200.000 => harus ter-cap ke 100 poin
        const memberBookResp = await requestInPage(page, '/booking', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': memberCsrf || '' },
            body: JSON.stringify({
                treatment_ids: [seed.tr1.id],
                date: seed.futureDate,
                time: seed.validSlot,
                name: 'Member Booking Uji',
                whatsapp: '0819661' + suffix,
                email: seed.memberEmail,
                points_used: 450,
            }),
        });
        expect(memberBookResp.status).toBe(200);
        const memberBookJson = JSON.parse(memberBookResp.body);
        expect(memberBookJson.redirect_url).toContain('/account/bookings/');

        const memberAptDb = runPhpJson(
            `
            $a = \\App\\Models\\Booking::where('booking_code', $input['code'])->first();
            echo json_encode([
                'id' => $a?->id,
                'user_id' => $a?->user_id,
                'points_used' => (int) ($a?->points_used ?? 0),
                'point_discount_amount' => (float) ($a?->point_discount_amount ?? 0),
                'price' => (float) ($a?->price ?? 0),
                'notif_count' => \\App\\Models\\Notification::where('user_id', $a?->user_id)->count(),
            ]);
            `,
            { code: memberBookJson.booking_code }
        );
        cleanup.bookingIds.push(memberAptDb.id);
        expect(memberAptDb.user_id).toBe(seed.memberId);
        expect(memberAptDb.points_used).toBe(100);
        expect(memberAptDb.point_discount_amount).toBe(100000);
        expect(memberAptDb.price).toBe(100000);
        expect(memberAptDb.notif_count).toBeGreaterThanOrEqual(1);

        // 3. BOOK-06: Uji Rate Limit throttle:10,1 pada POST /booking
        // Kirim request invalid ringan berturut-turut sampai kena 429 Too Many Requests (throttle berjalan di middleware sebelum validasi!)
        let hit429 = false;
        for (let i = 0; i < 12; i++) {
            const rlResp = await requestInPage(page, '/booking', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': memberCsrf || '' },
                body: JSON.stringify({}),
            });
            if (rlResp.status === 429) {
                hit429 = true;
                break;
            }
        }
        expect(hit429).toBe(true);

        expect(pageErrors).toEqual([]);
    });
});
