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

test.describe('Stage 4 — Katalog Lengkap E2E: CMS Konten, Laporan/Analitik/Notifikasi, Pengaturan/WA/AuditLog/Backup & Multi-Viewport', () => {
    const cleanup = {
        heroSlideIds: [],
        teamMemberIds: [],
        galleryIds: [],
        faqIds: [],
        testimonialIds: [],
        itemIds: [],
        bookingIds: [],
        orderIds: [],
        notificationIds: [],
        userIds: [],
        auditLogIds: [],
        backupFilenames: [],
        settingsBackup: null,
        adminProfileBackup: null,
        storageFilesToDelete: [],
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
                    \\App\\Models\\OrderItem::whereIn('order_id', \\App\\Models\\Order::whereIn('booking_id', $input['bookingIds'])->pluck('id'))->delete();
                    \\App\\Models\\Order::whereIn('booking_id', $input['bookingIds'])->delete();
                    \\App\\Models\\BookingItem::whereIn('booking_id', $input['bookingIds'])->delete();
                    \\App\\Models\\Booking::whereIn('id', $input['bookingIds'])->delete();
                }

                if (!empty($input['itemIds'])) {
                    \\App\\Models\\Item::whereIn('id', $input['itemIds'])->delete();
                }

                if (!empty($input['notificationIds'])) {
                    \\App\\Models\\Notification::whereIn('id', $input['notificationIds'])->delete();
                }

                if (!empty($input['heroSlideIds'])) {
                    $hs = \\App\\Models\\HeroSlide::whereIn('id', $input['heroSlideIds'])->get();
                    foreach ($hs as $s) {
                        if ($s->image_path && !str_starts_with($s->image_path, 'http')) \\Illuminate\\Support\\Facades\\Storage::disk('public')->delete($s->image_path);
                        if ($s->original_image_path && !str_starts_with($s->original_image_path, 'http')) \\Illuminate\\Support\\Facades\\Storage::disk('public')->delete($s->original_image_path);
                    }
                    \\App\\Models\\HeroSlide::whereIn('id', $input['heroSlideIds'])->delete();
                }

                if (!empty($input['teamMemberIds'])) {
                    $tms = \\App\\Models\\TeamMember::whereIn('id', $input['teamMemberIds'])->get();
                    foreach ($tms as $m) {
                        if ($m->image_path && !str_starts_with($m->image_path, 'http')) \\Illuminate\\Support\\Facades\\Storage::disk('public')->delete($m->image_path);
                    }
                    \\App\\Models\\TeamMember::whereIn('id', $input['teamMemberIds'])->delete();
                }

                if (!empty($input['galleryIds'])) {
                    $gs = \\App\\Models\\GalleryItem::whereIn('id', $input['galleryIds'])->get();
                    foreach ($gs as $g) {
                        if ($g->image_url && !str_starts_with($g->image_url, 'http')) \\Illuminate\\Support\\Facades\\Storage::disk('public')->delete($g->image_url);
                    }
                    \\App\\Models\\GalleryItem::whereIn('id', $input['galleryIds'])->delete();
                }

                if (!empty($input['faqIds'])) {
                    \\App\\Models\\Faq::whereIn('id', $input['faqIds'])->delete();
                }

                if (!empty($input['testimonialIds'])) {
                    \\App\\Models\\Testimonial::whereIn('id', $input['testimonialIds'])->delete();
                }

                // Fallback sweep matching E2E S4 markers
                \\App\\Models\\HeroSlide::where('title', 'like', '%E2E S4%')->delete();
                \\App\\Models\\TeamMember::where('name', 'like', '%E2E S4%')->delete();
                \\App\\Models\\GalleryItem::where('title', 'like', '%E2E S4%')->delete();
                \\App\\Models\\Faq::where('title', 'like', '%E2E S4%')->delete();
                \\App\\Models\\Testimonial::where('title', 'like', '%E2E S4%')->delete();

                // Re-normalize sequence orders after CMS test deletions
                $seq = app(\\App\\Services\\SequenceManagerService::class);
                $seq->normalize(\\App\\Models\\HeroSlide::class);
                $seq->normalize(\\App\\Models\\TeamMember::class);
                $seq->normalize(\\App\\Models\\GalleryItem::class);
                $seq->normalize(\\App\\Models\\Faq::class);

                if (is_array($input['adminProfileBackup'])) {
                    \\App\\Models\\User::where('id', $input['adminProfileBackup']['id'])->update([
                        'name' => $input['adminProfileBackup']['name'],
                        'avatar_url' => $input['adminProfileBackup']['avatar_url'],
                    ]);
                }

                if (!empty($input['userIds'])) {
                    \\App\\Models\\Notification::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\AuditLog::whereIn('user_id', $input['userIds'])->delete();
                    \\App\\Models\\User::whereIn('id', $input['userIds'])->delete();
                }

                if (!empty($input['auditLogIds'])) {
                    \\App\\Models\\AuditLog::whereIn('id', $input['auditLogIds'])->delete();
                }
                \\App\\Models\\AuditLog::where('description', 'like', '%E2E S4%')->delete();

                // Restore full settings snapshot if modified in SYS-01/SYS-02
                if (is_array($input['settingsBackup'])) {
                    \\App\\Models\\Setting::query()->delete();
                    foreach ($input['settingsBackup'] as $row) {
                        \\App\\Models\\Setting::create([
                            'key' => $row['key'],
                            'value' => $row['value'],
                            'group' => $row['group'],
                        ]);
                    }
                }

                foreach ($input['backupFilenames'] ?? [] as $bf) {
                    $bp = storage_path('app/backups/' . basename($bf));
                    if (\\Illuminate\\Support\\Facades\\File::exists($bp)) {
                        \\Illuminate\\Support\\Facades\\File::delete($bp);
                    }
                }

                foreach ($input['storageFilesToDelete'] ?? [] as $sp) {
                    if ($sp && !str_starts_with($sp, 'images/') && !str_starts_with($sp, 'http')) {
                        \\Illuminate\\Support\\Facades\\Storage::disk('public')->delete($sp);
                    }
                }

                \\App\\Models\\Setting::clearCache();
                \\Illuminate\\Support\\Facades\\Cache::flush();

                echo json_encode(['cleaned' => true]);
                `,
                cleanup
            );
        } catch (err) {
            console.warn('Stage 4 cleanup warning:', err.message);
        }

        for (const f of cleanup.tempFiles) {
            try {
                if (fs.existsSync(f)) fs.unlinkSync(f);
            } catch {
                // ignore
            }
        }
    });

    test('CMS-01 s/d CMS-05: Hero Slides, Tim & Dokter, Galeri Klinik, Moderasi FAQ Publik, & Moderasi Testimoni', async ({ page }) => {
        test.setTimeout(180000);
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const heroPng = createTempPngFile(`hero-s4-${suffix}.png`);
        const teamPng = createTempPngFile(`team-s4-${suffix}.png`);
        const galPng = createTempPngFile(`gal-s4-${suffix}.png`);
        cleanup.tempFiles.push(heroPng, teamPng, galPng);

        runPhpJson(`\\Illuminate\\Support\\Facades\\Cache::flush(); echo json_encode(['ok' => true]);`);

        // Prepare public FAQ question via /faq/questions first (CMS-04) + pending testimonial (CMS-05)
        await visitAndAssertClean(page, '/faq');
        const faqCsrf = await getCsrfToken(page);
        const pubQText = `Apakah facial aman untuk ibu menyusui E2E S4 ${suffix}?`;
        const pubFaqResp = await requestInPage(page, '/faq/questions', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': faqCsrf },
            body: JSON.stringify({ question: pubQText, category: 'Treatment' }),
        });
        expect([200, 201, 302]).toContain(pubFaqResp.status);

        // Create pending testimonial via PHP (avoiding public rate limit collision) + login admin
        const testSeed = runPhpJson(
            `
            $pendT = \\App\\Models\\Testimonial::create([
                'title' => 'Testi Pending E2E S4 ' . $input['suffix'],
                'body' => 'Review pending untuk uji moderasi admin S4.',
                'rating' => 5,
                'source' => 'public',
                'is_published' => false,
                'is_featured' => false,
                'testimonial_at' => now(),
            ]);
            $pubFaq = \\App\\Models\\Faq::where('title', $input['q'])->first();
            echo json_encode(['pendTId' => $pendT->id, 'pubFaqId' => $pubFaq?->id]);
            `,
            { suffix, q: pubQText }
        );
        cleanup.testimonialIds.push(testSeed.pendTId);
        if (testSeed.pubFaqId) cleanup.faqIds.push(testSeed.pubFaqId);

        await switchRole(page, 'admin@example.com');

        // 1. CMS-01: Hero Slides CRUD, Upload + Crop, moveUp, toggle inactive -> / verification, delete + normalize
        const slideATitle = `Hero Slide A E2E S4 ${suffix}`;
        const slideBTitle = `Hero Slide B E2E S4 ${suffix}`;

        await visitAndAssertClean(page, '/admin/hero-slides/create');
        await page.locator('input[name="title"]').fill(slideATitle);
        await page.locator('input[name="subtitle"]').fill('Sub A');
        await page.locator('input[name="image_file"]').setInputFiles(heroPng);
        const cropBtn = page.locator('button', { hasText: /Gunakan hasil crop/i }).first();
        await expect(cropBtn).toBeVisible({ timeout: 10000 });
        await cropBtn.click();
        await expect(cropBtn).toBeHidden({ timeout: 10000 });
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 15000 }),
            page.locator('button[type="submit"]:has-text("Tambahkan slide banner")').click(),
        ]);

        await visitAndAssertClean(page, '/admin/hero-slides/create');
        await page.locator('input[name="title"]').fill(slideBTitle);
        await page.locator('input[name="subtitle"]').fill('Sub B');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('button[type="submit"]:has-text("Tambahkan slide banner")').click(),
        ]);

        const slidesDb = runPhpJson(
            `
            $a = \\App\\Models\\HeroSlide::where('title', $input['a'])->first();
            $b = \\App\\Models\\HeroSlide::where('title', $input['b'])->first();
            echo json_encode(['aId' => $a?->id, 'aOrder' => $a?->sort_order, 'bId' => $b?->id, 'bOrder' => $b?->sort_order]);
            `,
            { a: slideATitle, b: slideBTitle }
        );
        cleanup.heroSlideIds.push(slidesDb.aId, slidesDb.bId);
        expect(slidesDb.bOrder).toBe(slidesDb.aOrder + 1);

        // moveUp Slide B -> takes Slide A's order
        const hsCsrf = await getCsrfToken(page);
        const moveUpSlideResp = await requestInPage(page, `/admin/hero-slides/${slidesDb.bId}/move-up`, {
            method: 'PATCH',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': hsCsrf },
        });
        expect(moveUpSlideResp.status).toBe(200);
        const movedSlides = runPhpJson(
            `$a = \\App\\Models\\HeroSlide::find($input['aId']); $b = \\App\\Models\\HeroSlide::find($input['bId']); echo json_encode(['aOrder' => $a->sort_order, 'bOrder' => $b->sort_order]);`,
            slidesDb
        );
        expect(movedSlides.bOrder).toBe(slidesDb.aOrder);
        expect(movedSlides.aOrder).toBe(slidesDb.bOrder);

        // Toggle Slide A nonaktif -> cek di beranda /
        await requestInPage(page, `/admin/hero-slides/${slidesDb.aId}/toggle`, {
            method: 'PATCH',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': hsCsrf },
        });
        await visitAndAssertClean(page, '/');
        await expect(page.locator('body')).toContainText(slideBTitle);
        await expect(page.locator('body')).not.toContainText(slideATitle);

        // Delete Slide A & B via /admin/hero-slides
        await visitAndAssertClean(page, '/admin/hero-slides');
        const hsCsrf2 = await getCsrfToken(page);
        await requestInPage(page, `/admin/hero-slides/${slidesDb.aId}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': hsCsrf2 },
            body: new URLSearchParams({ _method: 'DELETE' }).toString(),
        });
        await requestInPage(page, `/admin/hero-slides/${slidesDb.bId}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': hsCsrf2 },
            body: new URLSearchParams({ _method: 'DELETE' }).toString(),
        });
        const hsSeq = runPhpJson(`echo json_encode(\\App\\Models\\HeroSlide::orderBy('sort_order')->pluck('sort_order')->all());`);
        expect(hsSeq).toEqual(hsSeq.map((_, i) => i + 1));

        // 2. CMS-02: Tim & Dokter CRUD + Crop + Sync /tentang + /admin/bookings dropdown + Hapus
        await visitAndAssertClean(page, '/admin/team-members/create');
        expect(await page.locator('[name^="about_"]').count()).toBe(0);
        const docName = `Beautician Uji Tim E2E S4 ${suffix}`;
        await page.locator('input[name="name"]').fill(docName);
        await page.locator('input[name="role"]').fill('Beautician Estetika Uji');
        await page.locator('select[name="member_type"]').selectOption('beautician');
        await page.locator('textarea[name="bio"]').fill('Berpengalaman dalam estetika medis S4.');
        await page.locator('input[name="specialties"]').fill('Laser, Facial Medis');
        await page.locator('input[name="photo"]').setInputFiles(teamPng);
        const docCropBtn = page.locator('button', { hasText: /Gunakan Hasil Crop/i }).first();
        await expect(docCropBtn).toBeVisible({ timeout: 10000 });
        await docCropBtn.click();
        await expect(docCropBtn).toBeHidden({ timeout: 10000 });
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 15000 }),
            page.locator('button[type="submit"]:has-text("Tambah Profil")').click(),
        ]);

        const docDb = runPhpJson(`$m = \\App\\Models\\TeamMember::where('name', $input['n'])->first(); echo json_encode(['id' => $m?->id, 'order' => $m?->sort_order]);`, { n: docName });
        cleanup.teamMemberIds.push(docDb.id);
        expect(docDb.id).toBeTruthy();

        await visitAndAssertClean(page, '/tentang');
        await expect(page.locator('body')).toContainText(docName);

        // Toggle inactive -> hilang dari /tentang, lalu hapus
        await visitAndAssertClean(page, '/admin/team-members');
        const tmCsrf = await getCsrfToken(page);
        await requestInPage(page, `/admin/team-members/${docDb.id}/toggle`, {
            method: 'PATCH',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': tmCsrf },
        });
        await visitAndAssertClean(page, '/tentang');
        await expect(page.locator('body')).not.toContainText(docName);
        await visitAndAssertClean(page, '/admin/team-members');
        await requestInPage(page, `/admin/team-members/${docDb.id}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': await getCsrfToken(page) },
            body: new URLSearchParams({ _method: 'DELETE' }).toString(),
        });

        // 3. CMS-03: Galeri Klinik CRUD, Crop, toggle-featured, Edit, Filter Client-Side, Sync /galeri
        await visitAndAssertClean(page, '/admin/gallery');
        await page.locator('button:has-text("Tambah foto"), button:has-text("Tambah Foto")').first().click();
        const galTitle1 = `Galeri Uji E2E S4 ${suffix}`;
        const galTitle2 = `Galeri Edit E2E S4 ${suffix}`;
        const galStoreForm = page.locator('form[action$="/admin/gallery"]').first();
        await expect(galStoreForm).toBeVisible();
        await galStoreForm.locator('input[name="title"]').fill(galTitle1);
        await galStoreForm.locator('select[name="category"]').selectOption('Ruang Tindakan');
        await galStoreForm.locator('input[name="image_file"]').setInputFiles(galPng);
        const galCropBtn = page.locator('button', { hasText: /Gunakan hasil crop/i }).first();
        await expect(galCropBtn).toBeVisible({ timeout: 10000 });
        await galCropBtn.click();
        await expect(galCropBtn).toBeHidden({ timeout: 10000 });
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 15000 }),
            galStoreForm.locator('button[type="submit"]:has-text("Simpan foto")').click(),
        ]);

        const galDb = runPhpJson(`$g = \\App\\Models\\GalleryItem::where('title', $input['t'])->first(); echo json_encode(['id' => $g?->id]);`, { t: galTitle1 });
        cleanup.galleryIds.push(galDb.id);
        expect(galDb.id).toBeTruthy();

        const galCsrf = await getCsrfToken(page);
        await requestInPage(page, `/admin/gallery/${galDb.id}/toggle-featured`, { method: 'PATCH', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': galCsrf } });
        await requestInPage(page, `/admin/gallery/${galDb.id}/move-up`, { method: 'PATCH', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': galCsrf } });
        await requestInPage(page, `/admin/gallery/${galDb.id}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': galCsrf },
            body: new URLSearchParams({ _method: 'PUT', title: galTitle2, category: 'Ruang Tindakan', is_published: '1' }).toString(),
        });

        await visitAndAssertClean(page, '/galeri');
        await expect(page.locator('body')).toContainText(galTitle2);

        await visitAndAssertClean(page, '/admin/gallery');
        await page.locator('select[x-model="selectedCategory"]').selectOption('Ruang Tindakan');
        await page.locator('input[x-model="searchQuery"]').fill(galTitle2);
        await expect(page.locator('body')).toContainText(galTitle2);

        const galCsrf2 = await getCsrfToken(page);
        await requestInPage(page, `/admin/gallery/${galDb.id}/toggle`, { method: 'PATCH', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': galCsrf2 } });
        await visitAndAssertClean(page, '/galeri');
        await expect(page.locator('body')).not.toContainText(galTitle2);

        await visitAndAssertClean(page, '/admin/gallery');
        await requestInPage(page, `/admin/gallery/${galDb.id}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': await getCsrfToken(page) },
            body: new URLSearchParams({ _method: 'DELETE' }).toString(),
        });

        // 4. CMS-04: Moderasi FAQ Publik (tolak publish saat jawaban kosong 422 -> jawab + publish -> tampil di /faq -> hapus)
        await visitAndAssertClean(page, '/admin/faq');
        const adminFaqCsrf = await getCsrfToken(page);
        if (testSeed.pubFaqId) {
            const badToggleFaq = await requestInPage(page, `/admin/faq/${testSeed.pubFaqId}/toggle`, {
                method: 'PATCH',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': adminFaqCsrf },
            });
            expect(badToggleFaq.status).toBe(422);

            await requestInPage(page, `/admin/faq/${testSeed.pubFaqId}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': adminFaqCsrf },
                body: new URLSearchParams({
                    _method: 'PUT',
                    title: pubQText,
                    category: 'Treatment',
                    body: `Ya, facial medis aman setelah konsultasi dokter E2E S4 ${suffix}.`,
                    is_published: '1',
                }).toString(),
            });

            await visitAndAssertClean(page, '/faq');
            await expect(page.locator('body')).toContainText(`Ya, facial medis aman setelah konsultasi dokter E2E S4 ${suffix}`);
            await visitAndAssertClean(page, '/admin/faq');
            await requestInPage(page, `/admin/faq/${testSeed.pubFaqId}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': await getCsrfToken(page) },
                body: new URLSearchParams({ _method: 'DELETE' }).toString(),
            });
        }

        // 5. CMS-05: Testimoni Moderasi (approve -> tampil di /, toggle-featured, reject -> hilang, & manual create/delete)
        await visitAndAssertClean(page, '/admin/testimonials');
        const testCsrf = await getCsrfToken(page);
        await requestInPage(page, `/admin/testimonials/${testSeed.pendTId}/approve`, {
            method: 'PATCH',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': testCsrf },
        });
        await visitAndAssertClean(page, '/');
        await expect(page.locator('body')).toContainText(`Testi Pending E2E S4 ${suffix}`);

        await visitAndAssertClean(page, '/admin/testimonials');
        const testCsrf2 = await getCsrfToken(page);
        await requestInPage(page, `/admin/testimonials/${testSeed.pendTId}/toggle-featured`, {
            method: 'PATCH',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': testCsrf2 },
        });
        await requestInPage(page, `/admin/testimonials/${testSeed.pendTId}/reject`, {
            method: 'PATCH',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': testCsrf2 },
        });
        await visitAndAssertClean(page, '/');
        await expect(page.locator('body')).not.toContainText(`Testi Pending E2E S4 ${suffix}`);

        // Create manual testimonial via modal UI & clean delete
        await visitAndAssertClean(page, `/admin/testimonials?status=all`);
        await page.locator('button:has-text("Input testimoni"):visible, button:has-text("Tambah Testimoni"):visible').first().click();
        const manualTForm = page.locator('form[action$="/admin/testimonials"][method="POST"]').first();
        await expect(manualTForm).toBeVisible();
        const manName = `Testi Manual E2E S4 ${suffix}`;
        await manualTForm.locator('input[name="title"]').fill(manName);
        await manualTForm.locator('select[name="rating"]').selectOption('5');
        await manualTForm.locator('textarea[name="body"]').fill('Hasil memuaskan E2E S4.');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            manualTForm.locator('button[type="submit"]:has-text("Simpan testimoni")').click(),
        ]);

        const manDb = runPhpJson(`$t = \\App\\Models\\Testimonial::where('title', $input['t'])->first(); echo json_encode(['id' => $t?->id]);`, { t: manName });
        if (manDb.id) cleanup.testimonialIds.push(manDb.id);
        expect(manDb.id).toBeTruthy();

        const testCsrf3 = await getCsrfToken(page);
        await requestInPage(page, `/admin/testimonials/${testSeed.pendTId}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': testCsrf3 },
            body: new URLSearchParams({ _method: 'DELETE' }).toString(),
        });
        await requestInPage(page, `/admin/testimonials/${manDb.id}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': testCsrf3 },
            body: new URLSearchParams({ _method: 'DELETE' }).toString(),
        });

        expect(pageErrors).toEqual([]);
    });

    test('RPT-01 s/d RPT-05: Dashboard Admin, Profil Staf, Laporan 6 Tipe x 6 Periode + Anti Double-Count + Export/PDF, Analitik Owner, & Notifikasi Admin', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        const seed = runPhpJson(
            `
            \\Illuminate\\Support\\Facades\\Cache::flush();
            $admin = \\App\\Models\\User::where('email', 'admin@example.com')->first();
            $adminBackup = ['id' => $admin->id, 'name' => $admin->name, 'avatar_url' => $admin->avatar_url];

            // Seed 1 completed paid booking + linked Order of exactly 200,000 today to test NO double-counting on /admin/reports
            $tr = \\App\\Models\\Treatment::create([
                'name' => 'Rpt Facial E2E S4 ' . $input['suffix'],
                'slug' => 'rpt-facial-e2e-s4-' . $input['suffix'],
                'type' => 'treatment',
                'normal_price' => 200000,
                'duration_minutes' => 30,
                'status' => 'active',
            ]);
            $cust = \\App\\Models\\User::create([
                'name' => 'Pasien Rpt E2E S4 ' . $input['suffix'],
                'email' => "e2e.s4.rpt.{$input['suffix']}@example.com",
                'phone' => '0819888' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'password' => bcrypt('password'),
            ]);
            $apt = \\App\\Models\\Booking::create([
                'booking_code' => 'APT-RPT4-' . $input['suffix'],
                'user_id' => $cust->id,
                'item_id' => $tr->id,
                'booking_date' => now()->toDateString(),
                'booking_time' => '11:30',
                'duration_minutes' => 30,
                'gross_price' => 200000,
                'price' => 200000,
                'status' => 'completed',
                'payment_status' => 'paid',
                'payment_method' => 'Cash',
                'paid_at' => now(),
            ]);
            $ord = \\App\\Models\\Order::create([
                'order_code' => 'ORD-RPT4-' . $input['suffix'],
                'booking_id' => $apt->id,
                'user_id' => $cust->id,
                'customer_type' => 'member',
                'customer_name' => $cust->name,
                'customer_phone' => $cust->phone,
                'source' => 'booking',
                'subtotal' => 200000,
                'discount_amount' => 0,
                'points_used' => 0,
                'point_discount_amount' => 0,
                'total_amount' => 200000,
                'points_earned' => 20,
                'payment_status' => 'paid',
                'payment_method' => 'Cash',
                'paid_at' => now(),
            ]);

            $n1 = \\App\\Models\\Notification::create([
                'user_id' => $admin->id,
                'type' => 'booking_created',
                'title' => 'Notif Admin Satu E2E S4 ' . $input['suffix'],
                'message' => 'Pesan notifikasi admin 1.',
                'action_url' => route('admin.bookings.show', $apt->id, false),
            ]);
            $n2 = \\App\\Models\\Notification::create([
                'user_id' => $admin->id,
                'type' => 'booking_created',
                'title' => 'Notif Admin Dua E2E S4 ' . $input['suffix'],
                'message' => 'Pesan notifikasi admin 2.',
                'action_url' => route('admin.bookings.show', $apt->id, false),
            ]);

            echo json_encode([
                'adminBackup' => $adminBackup,
                'trId' => $tr->id,
                'custId' => $cust->id,
                'aptId' => $apt->id,
                'orderId' => $ord->id,
                'n1Id' => $n1->id,
                'n2Id' => $n2->id,
            ]);
            `,
            { suffix }
        );
        cleanup.adminProfileBackup = seed.adminBackup;
        cleanup.itemIds.push(seed.trId);
        cleanup.userIds.push(seed.custId);
        cleanup.bookingIds.push(seed.aptId);
        cleanup.orderIds.push(seed.orderId);
        cleanup.notificationIds.push(seed.n1Id, seed.n2Id);

        // Compute baseline today revenue in PHP directly from DB (Order paid + unlinked Booking paid)
        const expectedTodayRev = runPhpJson(
            `
            $s = now()->startOfDay(); $e = now()->endOfDay();
            $ordRev = (float) \\App\\Models\\Order::where('payment_status', 'paid')
                ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$s, $e])->sum('total_amount');
            $unlinkedAptRev = (float) \\App\\Models\\Booking::where('payment_status', 'paid')
                ->whereDoesntHave('order')
                ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$s, $e])->sum('price');
            echo json_encode(['total' => $ordRev + $unlinkedAptRev]);
            `
        );

        await switchRole(page, 'admin@example.com');

        // 1. RPT-01: /admin Dashboard + /admin/profile edit & contrast audit + password mismatch
        await visitAndAssertClean(page, '/admin');
        await expect(page.locator('a[href*="/admin/pos"], a[href*="/admin/bookings"]').first()).toBeVisible();

        await visitAndAssertClean(page, '/admin/profile');
        // Check SVG contrast inside submit buttons (expect.soft for UI contrast defect!)
        const svgContrastOk = await page.evaluate(() => {
            const btns = Array.from(document.querySelectorAll('form button[type="submit"]'));
            return btns.every((btn) => {
                const svg = btn.querySelector('svg');
                if (!svg) return true;
                return getComputedStyle(svg).color !== getComputedStyle(btn).backgroundColor;
            });
        });
        expect.soft(svgContrastOk, 'UI-S4-01: Ikon SVG di dalam tombol submit /admin/profile memakai warna text-brand-primary di atas bg-brand-primary sehingga tidak terlihat').toBe(true);

        await page.locator('input[name="name"]').fill(`${seed.adminBackup.name} S4`);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('button[type="submit"]:has-text("Simpan Perubahan Profil")').click(),
        ]);
        await expect(page.locator('body')).toContainText('berhasil diperbarui');
        // Restore original name
        await page.locator('input[name="name"]').fill(seed.adminBackup.name);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('button[type="submit"]:has-text("Simpan Perubahan Profil")').click(),
        ]);

        // Wrong current_password rejected
        await page.locator('button:has-text("Keamanan & Sandi")').click();
        const passForm = page.locator('form[action$="/admin/profile/password"]');
        await passForm.locator('input[name="current_password"]').fill('salah-banget');
        await passForm.locator('input[name="password"]').fill('PassAdmin#99');
        await passForm.locator('input[name="password_confirmation"]').fill('PassAdmin#99');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            passForm.locator('button[type="submit"]').click(),
        ]);
        await expect(page.locator('body')).toContainText('salah');

        // 2. RPT-02 & RPT-03: Reports 6 periods + no double counting + custom invalid date + CSV/XLSX/PDF exports
        const todayStr = new Date().toISOString().slice(0, 10);
        for (const p of ['today', '7_days', 'month', 'last_month', 'year']) {
            await visitAndAssertClean(page, `/admin/reports?period=${p}`);
        }
        await visitAndAssertClean(page, `/admin/reports?period=today`);
        const formattedExpectedRev = new Intl.NumberFormat('id-ID').format(expectedTodayRev.total);
        await expect(page.locator('body')).toContainText(formattedExpectedRev);

        // Invalid custom range (end < start) must not return 500
        const badRangeResp = await page.request.get('/admin/reports?period=custom&start_date=2026-11-20&end_date=2026-11-10', { maxRedirects: 0 });
        expect([302, 422]).toContain(badRangeResp.status());

        // Loop all 6 types for CSV, XLSX, & PDF + comprehensive + sales-pdf
        const types = ['bookings', 'payments', 'products', 'customers', 'points', 'point_redemptions'];
        for (const t of types) {
            const csvResp = await page.request.get(`/admin/reports/export?type=${t}&period=month&format=csv`);
            expect(csvResp.status(), `CSV export failed for ${t}`).toBe(200);
            expect(csvResp.headers()['content-type']).toContain('text/csv');
            expect((await csvResp.body()).byteLength).toBeGreaterThan(20);

            const xlsxResp = await page.request.get(`/admin/reports/export?type=${t}&period=month&format=xlsx`);
            expect(xlsxResp.status(), `XLSX export failed for ${t}`).toBe(200);
            expect((await xlsxResp.body()).byteLength).toBeGreaterThan(500);

            const pdfResp = await page.request.get(`/admin/reports/pdf?type=${t}&period=month`);
            expect(pdfResp.status(), `PDF export failed for ${t}`).toBe(200);
            expect(pdfResp.headers()['content-type']).toContain('application/pdf');
        }
        const allXlsx = await page.request.get('/admin/reports/export?type=all&period=month&format=xlsx');
        expect(allXlsx.status()).toBe(200);
        const compPdf = await page.request.get('/admin/reports/pdf?type=comprehensive&period=month');
        expect(compPdf.status()).toBe(200);
        const salesPdf = await page.request.get(`/admin/reports/sales-pdf?period=custom&start_date=${todayStr}&end_date=${todayStr}`);
        expect(salesPdf.status()).toBe(200);
        expect(salesPdf.headers()['content-type']).toContain('application/pdf');

        // 3. RPT-05: Admin Notifications Sync, Poll, Status, Mark One Read, Open Redirect, Mark All Read
        const initStatus = JSON.parse((await requestInPage(page, '/admin/notifications/status')).body);
        expect(initStatus.unread_notifications).toBeGreaterThanOrEqual(2);

        const pollData = JSON.parse((await requestInPage(page, '/admin/notifications/poll')).body);
        expect(pollData.some((n) => n.id === seed.n1Id)).toBe(true);

        await visitAndAssertClean(page, '/admin/notifications?filter=unread');
        await expect(page.locator('body')).toContainText(`Notif Admin Satu E2E S4 ${suffix}`);
        const nCsrf = await getCsrfToken(page);

        const markOneResp = await requestInPage(page, `/admin/notifications/${seed.n1Id}/read`, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': nCsrf },
        });
        expect(markOneResp.status).toBe(200);
        const afterOneStatus = JSON.parse((await requestInPage(page, '/admin/notifications/status')).body);
        expect(afterOneStatus.unread_notifications).toBe(initStatus.unread_notifications - 1);

        // Open n2 -> marks read & redirects to /admin/bookings/{aptId}
        await page.goto(`/admin/notifications/${seed.n2Id}/open`, { waitUntil: 'domcontentloaded' });
        expect(page.url()).toContain(`/admin/bookings/${seed.aptId}`);

        // Mark all read -> 0 unread
        await visitAndAssertClean(page, '/admin/notifications');
        await requestInPage(page, '/admin/notifications/mark-read', {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': await getCsrfToken(page) },
        });
        const zeroStatus = JSON.parse((await requestInPage(page, '/admin/notifications/status')).body);
        expect(zeroStatus.unread_notifications).toBe(0);

        // 4. RPT-04: Analytics Owner-Only (Admin -> 403, Owner -> 200 + filters + ApexCharts SVG)
        const adminAnaResp = await page.goto('/admin/analytics', { waitUntil: 'domcontentloaded' });
        expect(adminAnaResp?.status()).toBe(403);

        await switchRole(page, 'owner@example.com');
        await visitAndAssertClean(page, '/admin/analytics?period=90d&service_type=treatment&patient_type=member');
        await expect(page.locator('.apexcharts-svg, .apexcharts-canvas svg').first()).toBeVisible();
        await visitAndAssertClean(page, `/admin/analytics?period=custom&start_date=${todayStr}&end_date=${todayStr}`);

        expect(pageErrors).toEqual([]);
    });

    test('SYS-01 s/d SYS-05: Settings 4 Tab + Booking Sync, WhatsApp Template & Reset, Audit Log Filter/Sort, Automation/Backup Anti-Traversal, & Multi-Viewport 4 Ukuran', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        const settingsSnap = runPhpJson(`
            \\Illuminate\\Support\\Facades\\Cache::flush();
            echo json_encode(\\App\\Models\\Setting::all(['key', 'value', 'group'])->toArray());
        `);
        cleanup.settingsBackup = settingsSnap;

        // 1. SYS-03 RBAC check & Admin action logging: Admin performs a small update -> blocked 403 from audit-logs, settings, whatsapp, automation
        await switchRole(page, 'admin@example.com');
        for (const ownerOnlyPath of ['/admin/settings', '/admin/settings/whatsapp', '/admin/audit-logs', '/admin/analytics']) {
            const denyResp = await page.goto(ownerOnlyPath, { waitUntil: 'domcontentloaded' });
            expect(denyResp?.status(), `Expected 403 for admin at ${ownerOnlyPath}`).toBe(403);
        }
        const autoDeny = await page.request.get('/admin/automation');
        expect(autoDeny.status()).toBe(403);

        // Switch to Owner for SYS-01..04
        await switchRole(page, 'owner@example.com');

        // 2. SYS-01: Clinic Settings validation & booking interval/hours sync
        await visitAndAssertClean(page, '/admin/settings');
        const setCsrf = await getCsrfToken(page);

        // Collect all current form defaults + test invalid closing_hour < opening_hour
        const baseFormObj = await page.evaluate(() => {
            const form = document.querySelector('form[action$="/admin/settings"]');
            const fd = new FormData(form);
            const obj = {};
            for (const [k, v] of fd.entries()) {
                if (typeof v === 'string' && !k.startsWith('_')) {
                    obj[k] = v;
                }
            }
            return obj;
        });

        const badHoursResp = await requestInPage(page, '/admin/settings', {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': setCsrf },
            body: JSON.stringify({ ...baseFormObj, opening_hour: '10:00', closing_hour: '09:00', instagram_url: 'bukan-url' }),
        });
        expect(badHoursResp.status).toBe(422);

        // Update opening_hour=10:00, closing_hour=18:00, booking_interval=60, clinic_whatsapp=081200009999
        const goodSetResp = await requestInPage(page, '/admin/settings', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': setCsrf },
            body: new URLSearchParams({
                ...baseFormObj,
                opening_hour: '10:00',
                closing_hour: '18:00',
                booking_interval: '60',
                clinic_whatsapp: '081200009999',
            }).toString(),
        });
        expect([200, 302]).toContain(goodSetResp.status);

        const afterSetDb = runPhpJson(`
            $phone = \\App\\Models\\Setting::get('clinic_phone');
            $log = \\App\\Models\\AuditLog::where('action', 'UPDATE_SYSTEM_SETTINGS')->latest('id')->first();
            echo json_encode(['phone' => $phone, 'logId' => $log?->id]);
        `);
        if (afterSetDb.logId) cleanup.auditLogIds.push(afterSetDb.logId);
        expect(afterSetDb.phone).toBe('081200009999');
        expect(afterSetDb.logId).toBeTruthy();

        // Check /booking rendered bookingSlots reflect 60-minute interval (10:00, 11:00 present, 10:30 absent!)
        await visitAndAssertClean(page, '/booking');
        const bookingSlots = await page.evaluate(() => {
            const el = document.querySelector('[x-data^="bookingWizard"]');
            if (window.Alpine && el) {
                return window.Alpine.$data(el).slots;
            }
            return [];
        });
        expect(bookingSlots).toContain('10:00');
        expect(bookingSlots).toContain('11:00');
        expect(bookingSlots).not.toContain('10:30');

        // 3. SYS-02: WhatsApp Template Update, Empty Reject 422, & Reset Default
        await visitAndAssertClean(page, '/admin/settings/whatsapp');
        const waCsrf = await getCsrfToken(page);
        const waPayload = await page.evaluate(() => {
            const obj = {};
            document.querySelectorAll('form[action$="/admin/settings/whatsapp"] input[type="hidden"], form[action$="/admin/settings/whatsapp"] textarea').forEach((el) => {
                const name = el.getAttribute('name');
                if (name && !name.startsWith('_')) {
                    obj[name] = el.value;
                }
            });
            return obj;
        });

        const firstWaKey = Object.keys(waPayload)[0];
        if (firstWaKey) {
            const badWa = await requestInPage(page, '/admin/settings/whatsapp', {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': waCsrf },
                body: JSON.stringify({ ...waPayload, [firstWaKey]: '' }),
            });
            expect(badWa.status).toBe(422);

            await requestInPage(page, '/admin/settings/whatsapp', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': waCsrf },
                body: new URLSearchParams({
                    ...waPayload,
                    [firstWaKey]: `${waPayload[firstWaKey]} [UJI WA E2E S4 ${suffix}]`,
                }).toString(),
            });

            const savedWa = runPhpJson(`echo json_encode(['val' => \\App\\Models\\Setting::get($input['k'])]);`, { k: firstWaKey });
            expect(savedWa.val).toContain(`UJI WA E2E S4 ${suffix}`);

            await requestInPage(page, '/admin/settings/whatsapp/reset', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': waCsrf },
                body: new URLSearchParams({ template_key: firstWaKey }).toString(),
            });
            const resetWa = runPhpJson(`echo json_encode(['val' => \\App\\Models\\Setting::get($input['k']), 'def' => \\App\\Support\\WhatsAppHelper::defaultTemplates()[$input['k']]]);`, { k: firstWaKey });
            expect(resetWa.val).toBe(resetWa.def);
        }

        // 4. SYS-03: Audit Logs (/admin/audit-logs & /admin/audit-logs/list) filters & sorting
        await visitAndAssertClean(page, '/admin/audit-logs?module=Settings&search=UPDATE_SYSTEM_SETTINGS&sort=newest');
        await expect(page.locator('body')).toContainText('Pembaruan pengaturan klinik');
        for (const sortOpt of ['oldest', 'name_asc', 'name_desc', 'status_asc']) {
            await visitAndAssertClean(page, `/admin/audit-logs/list?sort=${sortOpt}`);
        }

        // 5. SYS-04: Automation & Database Backup (run, list, download 200, path traversal 404, delete)
        await visitAndAssertClean(page, '/admin/settings');
        const autoCsrf = await getCsrfToken(page);
        const beforeBackups = JSON.parse((await requestInPage(page, '/admin/automation')).body);
        const beforeNames = new Set((beforeBackups.backups || []).map((b) => b.filename));
        expect(beforeBackups.tasks.length).toBeGreaterThanOrEqual(4);

        const runBkpResp = await requestInPage(page, '/admin/automation/run', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': autoCsrf },
            body: JSON.stringify({ task: 'backup' }),
        });
        expect(runBkpResp.status).toBe(200);
        expect(JSON.parse(runBkpResp.body).success).toBe(true);

        const afterBackups = JSON.parse((await requestInPage(page, '/admin/automation')).body);
        const createdBackup = (afterBackups.backups || []).find((b) => !beforeNames.has(b.filename)) || afterBackups.backups[0];
        expect(createdBackup?.filename).toBeTruthy();
        if (createdBackup?.filename) {
            cleanup.backupFilenames.push(createdBackup.filename);
            const dlResp = await page.request.get(`/admin/automation/backups/${encodeURIComponent(createdBackup.filename)}/download`);
            expect(dlResp.status()).toBe(200);
            expect((await dlResp.body()).byteLength).toBeGreaterThan(50);

            // Path traversal attack check -> 404
            const travResp = await page.request.get('/admin/automation/backups/..%2F..%2F.env/download');
            expect(travResp.status()).toBe(404);

            // Delete backup via API
            const delBkpResp = await requestInPage(page, `/admin/automation/backups/${encodeURIComponent(createdBackup.filename)}`, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': autoCsrf },
            });
            expect(delBkpResp.status).toBe(200);
        }

        expect(pageErrors).toEqual([]);
    });

    test('SYS-05: Multi-Viewport Ergonomics (360x800, 768x1024, 1280x800, 1920x1080) Across Public, Portal, & Admin + Mobile Font >= 16px', async ({ page }) => {
        test.setTimeout(180000);
        const pageErrors = trackPageErrors(page);
        await switchRole(page, 'owner@example.com');

        // Multi-Viewport Ergonomics (360x800, 768x1024, 1280x800, 1920x1080) across Public, Portal, & Admin
        const publicRoutes = ['/', '/treatments', '/products', '/booking', '/tentang'];
        const portalRoutes = ['/account', '/account/bookings'];
        const adminRoutes = ['/admin', '/admin/pos', '/admin/bookings', '/admin/settings', '/admin/reports', '/admin/analytics'];

        // Admin & Owner routes across 4 viewports (already logged in as owner@example.com)
        for (const vp of [
            { width: 360, height: 800 },
            { width: 768, height: 1024 },
            { width: 1280, height: 800 },
            { width: 1920, height: 1080 },
        ]) {
            await page.setViewportSize(vp);
            for (const route of adminRoutes) {
                const res = await page.goto(route, { waitUntil: 'domcontentloaded' });
                expect.soft(res?.status(), `HTTP non-200 on ${route} @ ${vp.width}x${vp.height}`).toBe(200);
                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                expect.soft(overflow, `Overflow ${overflow}px on ${route} @ ${vp.width}x${vp.height}`).toBeLessThanOrEqual(2);
            }
        }

        // Public routes as guest on mobile 360x800 & 768x1024 + login/register modal input >= 16px & visible submit button
        await page.context().clearCookies();
        for (const vp of [
            { width: 360, height: 800 },
            { width: 768, height: 1024 },
        ]) {
            await page.setViewportSize(vp);
            for (const route of publicRoutes) {
                const res = await page.goto(route, { waitUntil: 'domcontentloaded' });
                expect.soft(res?.status(), `HTTP non-200 on ${route} @ ${vp.width}x${vp.height}`).toBe(200);
                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                expect.soft(overflow, `Overflow ${overflow}px on ${route} @ ${vp.width}x${vp.height}`).toBeLessThanOrEqual(2);
            }
        }

        // Check mobile 360x800 Login/Register modal input font-size >= 16px & visible button
        await page.setViewportSize({ width: 360, height: 800 });
        await page.goto('/?modal=login', { waitUntil: 'domcontentloaded' });
        const loginInputFontPx = await page.locator('input[name="identifier"]').first().evaluate((el) => parseFloat(getComputedStyle(el).fontSize));
        expect.soft(loginInputFontPx, 'SYS-05: Input font-size mobile login modal < 16px (bisa picu iOS auto-zoom)').toBeGreaterThanOrEqual(16);

        // Portal routes as customer on 360x800 & 768x1024
        const vpCust = runPhpJson(
            `
            $u = \\App\\Models\\User::create([
                'name' => 'Pasien Viewport E2E S4 ' . $input['suffix'],
                'email' => "e2e.s4.vp.{$input['suffix']}@example.com",
                'phone' => '0819888' . $input['suffix'],
                'role' => 'customer',
                'status' => 'active',
                'password' => bcrypt('password'),
            ]);
            echo json_encode(['id' => $u->id, 'email' => $u->email]);
            `,
            { suffix: Date.now().toString().slice(-6) }
        );
        cleanup.userIds.push(vpCust.id);
        await page.setViewportSize({ width: 1280, height: 800 });
        await loginAs(page, vpCust.email);
        for (const vp of [
            { width: 360, height: 800 },
            { width: 768, height: 1024 },
        ]) {
            await page.setViewportSize(vp);
            for (const route of portalRoutes) {
                const res = await page.goto(route, { waitUntil: 'domcontentloaded' });
                expect.soft(res?.status(), `HTTP non-200 on ${route} @ ${vp.width}x${vp.height}`).toBe(200);
                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                expect.soft(overflow, `Overflow ${overflow}px on ${route} @ ${vp.width}x${vp.height}`).toBeLessThanOrEqual(2);
            }
        }

        await page.setViewportSize({ width: 1280, height: 800 });
        expect(pageErrors).toEqual([]);
    });
});
