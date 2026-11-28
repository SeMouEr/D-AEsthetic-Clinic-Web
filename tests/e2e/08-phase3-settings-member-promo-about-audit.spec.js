import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { loginAs, trackPageErrors } from './helpers.js';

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

test.describe('Verifikasi E2E Perbaikan Fase 3 (Poin 09 - 16)', () => {
    const cleanupState = {
        createdUserIds: [],
        createdEventIds: [],
        settingsBackup: {},
    };

    test.afterAll(() => {
        try {
            runPhpJson(
                `
                foreach ($input['createdUserIds'] ?? [] as $uid) {
                    \\App\\Models\\Notification::where('user_id', $uid)->delete();
                    \\App\\Models\\PointTransaction::where('user_id', $uid)->delete();
                    \\App\\Models\\User::where('id', $uid)->delete();
                }

                $staleUsers = \\App\\Models\\User::where('email', 'like', 'e2e.phase3.%@example.com')->pluck('id')->all();
                if (!empty($staleUsers)) {
                    \\App\\Models\\Notification::whereIn('user_id', $staleUsers)->delete();
                    \\App\\Models\\PointTransaction::whereIn('user_id', $staleUsers)->delete();
                    \\App\\Models\\User::whereIn('id', $staleUsers)->delete();
                }

                if (!empty($input['createdEventIds'])) {
                    \\App\\Models\\Event::whereIn('id', $input['createdEventIds'])->delete();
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

                echo json_encode(['cleaned' => true]);
                `,
                cleanupState
            );
        } catch (err) {
            console.warn('Phase 3 E2E cleanup warning:', err.message);
        }
    });

    test('Poin 09 — Nomor WhatsApp & telepon resmi klinik terpusat di Pengaturan Klinik (read-only di Template WhatsApp)', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        const waBefore = runPhpJson(`
            echo json_encode(['clinic_whatsapp' => (string) \\App\\Models\\Setting::get('clinic_whatsapp', '082322999336')]);
        `);

        await loginAs(page, 'owner@example.com');

        // 1. Pengaturan Klinik menampilkan kolom tunggal
        await page.goto('/admin/settings', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('text=Nomor WhatsApp & telepon resmi klinik')).toBeVisible();
        await expect(page.locator('input[name="clinic_whatsapp"]')).toHaveCount(1);
        await expect(page.locator('input[name="clinic_phone"]')).toHaveCount(0);

        // 2. Pengaturan Template WhatsApp hanya menampilkan kartu info read-only + link ke Pengaturan Klinik
        await page.goto('/admin/settings/whatsapp', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('input[name="clinic_whatsapp"]')).toHaveCount(0);
        await expect(page.locator('text=Nomor WhatsApp Resmi Klinik')).toBeVisible();
        await expect(page.locator('a[href*="/admin/settings"]:has-text("Ubah di Pengaturan Klinik")')).toBeVisible();

        // Simpan template WhatsApp tidak mengubah nomor kontak klinik
        await page.locator('button[type="submit"]:has-text("Simpan Seluruh Template")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('berhasil diperbarui');

        const waAfter = runPhpJson(`
            echo json_encode(['clinic_whatsapp' => (string) \\App\\Models\\Setting::get('clinic_whatsapp', '082322999336')]);
        `);
        expect(waAfter.clinic_whatsapp).toBe(waBefore.clinic_whatsapp);

        expect(pageErrors).toEqual([]);
    });

    test('Poin 10 & 11 — Pengaturan Tentang Kami keluar dari form Tim & Pengaturan Klinik terpisah jadi 4 tab', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        const memberData = runPhpJson(`
            $member = \\App\\Models\\TeamMember::first(['id']);
            echo json_encode(['id' => $member?->id]);
        `);

        await loginAs(page, 'owner@example.com');

        // 1. Poin 10: Form Tambah/Edit Tim bebas dari setting halaman Tentang Kami
        const memberUrls = ['/admin/team-members/create'];
        if (memberData.id) {
            memberUrls.push(`/admin/team-members/${memberData.id}/edit`);
        }

        for (const url of memberUrls) {
            await page.goto(url, { waitUntil: 'domcontentloaded' });
            await expect(page.locator('[name^="about_doctor_"]')).toHaveCount(0);
            await expect(page.locator('[name^="about_beautician_"]')).toHaveCount(0);
            await expect(page.locator('[name="about_credentials_heading"]')).toHaveCount(0);
            await expect(page.locator('[name="about_empty_beautician"]')).toHaveCount(0);
            await expect(page.locator('text=Pengaturan Klinik (tab Konten halaman website)')).toBeVisible();
        }

        // 2. Poin 11: 4 tab Pengaturan Klinik + tata letak bersih tanpa horizontal overflow (desktop & mobile)
        await page.goto('/admin/settings', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('button:has-text("Identitas klinik")')).toBeVisible();
        await expect(page.locator('button:has-text("Jam operasional & booking")')).toBeVisible();
        await expect(page.locator('button:has-text("Konten halaman website")')).toBeVisible();
        await expect(page.locator('button:has-text("Program loyalitas poin")')).toBeVisible();

        // Cek responsive mobile 360px
        await page.setViewportSize({ width: 360, height: 800 });
        const mobileOverflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(mobileOverflow).toBeLessThanOrEqual(2);
        await page.setViewportSize({ width: 1280, height: 800 });

        // Klik Tab Jam operasional & booking -> tidak boleh ada konten halaman Tentang
        await page.locator('button:has-text("Jam operasional & booking")').click();
        await expect(page.locator('input[name="operating_days"]')).toBeVisible();
        await expect(page.locator('input[name="receipt_footer_note"]')).toBeVisible();
        await expect(page.locator('input[name="about_title"]')).toBeHidden();

        // Klik Tab Konten halaman website -> semua field Tentang + pindahan Poin 10 tampil lengkap
        await page.locator('button:has-text("Konten halaman website")').click();
        await expect(page.locator('input[name="about_title"]')).toBeVisible();
        await expect(page.locator('input[name="about_doctor_eyebrow"]')).toBeVisible();
        await expect(page.locator('input[name="about_doctor_heading"]')).toBeVisible();
        await expect(page.locator('input[name="about_credentials_heading"]')).toBeVisible();
        await expect(page.locator('input[name="about_doctor_cta"]')).toBeVisible();
        await expect(page.locator('input[name="about_beautician_eyebrow"]')).toBeVisible();
        await expect(page.locator('input[name="about_beautician_title"]')).toBeVisible();
        await expect(page.locator('textarea[name="about_beautician_description"]')).toBeVisible();
        await expect(page.locator('input[name="about_empty_beautician"]')).toBeVisible();

        expect(pageErrors).toEqual([]);
    });

    test('Poin 12 & 14 — Tombol mati & state yatim hilang, referral dinamis dari Setting, & modal poin punya Lifetime Points', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        const seed = runPhpJson(`
            $keys = ['referral_enabled', 'referral_reward_method', 'referral_fixed_points', 'referral_min_spend'];
            $backup = [];
            foreach ($keys as $k) {
                $row = \\App\\Models\\Setting::where('key', $k)->first();
                $backup[$k] = $row ? ['existed' => true, 'value' => $row->value, 'group' => $row->group] : ['existed' => false];
            }

            \\App\\Models\\Setting::set('referral_enabled', '1', 'loyalty');
            \\App\\Models\\Setting::set('referral_reward_method', 'fixed', 'loyalty');
            \\App\\Models\\Setting::set('referral_fixed_points', '375', 'loyalty');
            \\App\\Models\\Setting::set('referral_min_spend', '150000', 'loyalty');

            $suffix = substr((string) time(), -6);
            $member = \\App\\Models\\User::create([
                'name' => 'Member E2E Tahap3 ' . $suffix,
                'email' => "e2e.phase3.ref.{$suffix}@example.com",
                'phone' => '08190011' . $suffix,
                'role' => 'customer',
                'status' => 'active',
                'available_points' => 100,
                'lifetime_points' => 100,
                'referral_code' => 'DAE-E2E-' . $suffix,
                'password' => bcrypt('password'),
            ]);

            $friend = \\App\\Models\\User::create([
                'name' => 'Teman Pending E2E ' . $suffix,
                'email' => "e2e.phase3.friend.{$suffix}@example.com",
                'phone' => '08190022' . $suffix,
                'role' => 'customer',
                'status' => 'active',
                'referred_by_id' => $member->id,
                'password' => bcrypt('password'),
            ]);

            echo json_encode([
                'member_id' => $member->id,
                'friend_id' => $friend->id,
                'backup' => $backup,
            ]);
        `);

        Object.assign(cleanupState.settingsBackup, seed.backup);
        cleanupState.createdUserIds.push(seed.friend_id, seed.member_id);

        await loginAs(page, 'owner@example.com');

        // 1. Tombol mati "Tambah Customer Baru" sudah dihapus dari /admin/customers
        await page.goto('/admin/customers', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).not.toContainText('Tambah Customer Baru');

        // 2. Detail Member: bebas state yatim showTierModal + referral dinamis (375 poin) + modal Lifetime Points
        await page.goto(`/admin/customers/${seed.member_id}`, { waitUntil: 'domcontentloaded' });
        const htmlContent = await page.content();
        expect(htmlContent).not.toContain('showTierModal');

        await page.locator('button:has-text("Referral Program")').click();
        await expect(page.locator('body')).toContainText('375 poin loyalitas');
        await expect(page.locator('body')).toContainText('Belum cair');
        await expect(page.locator('body')).not.toContainText('bonus 200 poin loyalty');

        // Buka Modal Koreksi Poin & centang affect_lifetime -> harus naikkan available_points & lifetime_points sekaligus
        await page.locator('button:has-text("Penyesuaian Poin Manual")').click();
        const modal = page.locator('form[action*="/admin/points/adjust"]').first();
        await expect(modal).toBeVisible();

        const lifetimeCheckbox = modal.locator('input[name="affect_lifetime"]');
        await expect(lifetimeCheckbox).toBeVisible();
        await lifetimeCheckbox.check();

        await modal.locator('input[name="amount"]').fill('50');
        await modal.locator('textarea[name="reason"]').fill('Kompensasi E2E Poin 12');
        await expect(modal).toContainText('+50 Poin');
        await expect(modal).toContainText('150 Poin');

        await modal.locator('button[type="submit"]:has-text("Simpan Perubahan Poin")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('Berhasil menambahkan 50 poin');

        const updatedMember = runPhpJson(
            `
            $u = \\App\\Models\\User::findOrFail($input['id']);
            echo json_encode(['available_points' => (int) $u->available_points, 'lifetime_points' => (int) $u->lifetime_points]);
            `,
            { id: seed.member_id }
        );
        expect(updatedMember.available_points).toBe(150);
        expect(updatedMember.lifetime_points).toBe(150);

        expect(pageErrors).toEqual([]);
    });

    test('Poin 13 — Opsi lama reset_annual_points tidak tampil di otomatisasi & ditolak validasi 422', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await loginAs(page, 'owner@example.com');
        await page.goto('/admin/settings', { waitUntil: 'domcontentloaded' });
        const csrfToken = await page.locator('input[name="_token"]').first().inputValue();

        const listResp = await requestInPage(page, '/admin/automation');
        expect(listResp.status).toBe(200);
        const listJson = JSON.parse(listResp.body);
        const taskKeys = (listJson.tasks || []).map((t) => t.key);
        expect(taskKeys).toContain('point_expiry');
        expect(taskKeys).toContain('birthdays');
        expect(taskKeys).not.toContain('reset_annual_points');

        const runResp = await requestInPage(page, '/admin/automation/run', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ task: 'reset_annual_points' }),
        });
        expect(runResp.status).toBe(422);
        expect(runResp.body).toContain('task');

        expect(pageErrors).toEqual([]);
    });

    test('Poin 15 — Sisa pendaftaran acara (Event) lama dibersihkan di Admin & Portal Pasien', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        const eventSeed = runPhpJson(`
            $existing = \\App\\Models\\Event::active()->first(['id', 'title']);
            if ($existing) {
                echo json_encode(['id' => $existing->id, 'title' => $existing->title, 'created' => false]);
            } else {
                $ev = \\App\\Models\\Event::create([
                    'title' => 'Promo E2E Tahap 3',
                    'slug' => 'promo-e2e-tahap-3-' . substr((string) time(), -5),
                    'description' => 'Promo uji E2E Tahap 3.',
                    'event_start' => now(),
                    'event_end' => now()->addDays(7),
                    'button_text' => 'Lihat Promo',
                    'registration_required' => false,
                    'is_active' => true,
                ]);
                echo json_encode(['id' => $ev->id, 'title' => $ev->title, 'created' => true]);
            }
        `);
        if (eventSeed.created) {
            cleanupState.createdEventIds.push(eventSeed.id);
        }

        // 1. Cek Form Admin Promo (/admin/events) bebas input hidden legacy
        await loginAs(page, 'admin@example.com');
        await page.goto('/admin/events', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('input[name="registration_required"]')).toHaveCount(0);
        await expect(page.locator('input[name="button_text"]')).toHaveCount(0);

        // 2. Cek Portal Pasien (/account/events & /account/catalog?type=promo) serta 404 pada rute registrasi lama
        await page.context().clearCookies();
        await loginAs(page, 'customertest@example.com');

        await page.goto('/account/events', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText(eventSeed.title);
        expect(await page.locator('body').innerText()).not.toContain('div>');

        await page.goto('/account/catalog?type=promo', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText(eventSeed.title);

        const csrfToken = await page.locator('meta[name="csrf-token"]').getAttribute('content');

        const registerPostResp = await requestInPage(page, `/account/events/${eventSeed.id}/register`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken || '',
                Accept: 'application/json',
            },
        });
        expect(registerPostResp.status).toBe(404);

        const cancelDeleteResp = await requestInPage(page, `/account/events/${eventSeed.id}/register`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken || '',
                Accept: 'application/json',
            },
        });
        expect(cancelDeleteResp.status).toBe(404);

        expect(pageErrors).toEqual([]);
    });

    test('Poin 16 — Label media sosial, tombol CTA, & deskripsi lokasi utuh tampil di /tentang-kami + 2 view yatim terhapus', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        // 1. Pastikan ke-2 file view lama benar-benar tidak ada di disk
        expect(fs.existsSync(path.join(process.cwd(), 'resources', 'views', 'pages', 'admin', 'content', 'homepage.blade.php'))).toBe(false);
        expect(fs.existsSync(path.join(process.cwd(), 'resources', 'views', 'pages', 'customer', 'member', 'index.blade.php'))).toBe(false);

        const snapshot = runPhpJson(`
            $keys = [
                'instagram_url',
                'about_doctor_eyebrow',
                'about_beautician_title',
                'about_social_label',
                'about_reservation_cta',
                'about_whatsapp_cta',
                'about_location_description',
            ];
            $backup = [];
            foreach ($keys as $k) {
                $row = \\App\\Models\\Setting::where('key', $k)->first();
                $backup[$k] = $row ? ['existed' => true, 'value' => $row->value, 'group' => $row->group] : ['existed' => false];
            }
            if (empty(\\App\\Models\\Setting::get('instagram_url'))) {
                \\App\\Models\\Setting::set('instagram_url', 'https://www.instagram.com/daesthetic_clinic/', 'operational');
            }
            echo json_encode($backup);
        `);
        Object.assign(cleanupState.settingsBackup, snapshot);

        await loginAs(page, 'owner@example.com');
        await page.goto('/admin/settings', { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Konten halaman website")').click();

        await page.locator('input[name="about_doctor_eyebrow"]').fill('Dokter Utama E2E');
        await page.locator('input[name="about_beautician_title"]').fill('Tim Beautician E2E');
        await page.locator('input[name="about_social_label"]').fill('Kanal Resmi Uji E2E');
        await page.locator('input[name="about_reservation_cta"]').fill('Booking Konsultasi E2E');
        await page.locator('input[name="about_whatsapp_cta"]').fill('Hubungi Admin E2E');
        await page.locator('textarea[name="about_location_description"]').fill('Layanan konsultasi pukul 09:00 - 17:00 di ruko utama E2E.');

        await page.locator('button[type="submit"]:has-text("Simpan perubahan")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('berhasil disimpan');

        // Verifikasi tampil utuh pada halaman publik /tentang
        await page.goto('/tentang', { waitUntil: 'domcontentloaded' });
        const body = page.locator('body');
        await expect(body).toContainText('Dokter Utama E2E');
        await expect(body).toContainText('Tim Beautician E2E');
        await expect(body).toContainText('Kanal Resmi Uji E2E');
        await expect(body).toContainText('Booking Konsultasi E2E');
        await expect(body).toContainText('Hubungi Admin E2E');
        await expect(body).toContainText('Layanan konsultasi pukul 09:00 - 17:00 di ruko utama E2E.');

        expect(pageErrors).toEqual([]);
    });
});
