import { test, expect } from '@playwright/test';
import { fetchInPage, getE2EState, loginAs, trackPageErrors, visitAndAssertClean } from './helpers.js';

test.describe('Suite 05 — Sesi 06, 12, 14, 15, 16, 17, 18 & 19: Konsol Owner, Laporan Ekspor, Modul KPI, RBAC 5 Role & 4 Viewport', () => {
    test('Sesi 06, 12 & 14: Owner mengakses Pengaturan Klinik, Loyalty, Analytics, Audit Log, Otomatisasi & Ekspor Laporan (Excel/CSV/PDF)', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await loginAs(page, 'owner@example.com', 'password');
        expect(page.url()).toContain('/admin');

        const ownerAdminRoutes = [
            '/admin/analytics',
            '/admin/audit-logs',
            '/admin/users',
            '/admin/settings',
            '/admin/settings/whatsapp',
            '/admin/settings/points-membership',
            '/admin/reports',
        ];

        for (const route of ownerAdminRoutes) {
            await visitAndAssertClean(page, route);
            await expect(page.locator('main, h1, h2, h3').first()).toBeVisible();
        }

        // Sesi 06.8 - 06.10: Endpoint JSON Otomatisasi & Backup Database (/admin/automation)
        const autoResp = await fetchInPage(page, '/admin/automation');
        expect(autoResp.status).toBe(200);
        expect(autoResp.contentType).toContain('application/json');

        // Sesi 14.2 - 14.5: Verifikasi unduhan Laporan Resmi (CSV, Excel, PDF per-jenis & PDF Menyeluruh)
        const csvResp = await fetchInPage(page, '/admin/reports/export?report=bookings&format=csv');
        expect(csvResp.status).toBe(200);

        const xlsxResp = await fetchInPage(page, '/admin/reports/export?report=bookings&format=xlsx');
        expect(xlsxResp.status).toBe(200);

        const singlePdfResp = await fetchInPage(page, '/admin/reports/pdf?report=bookings');
        expect(singlePdfResp.status).toBe(200);
        expect(singlePdfResp.contentType).toContain('application/pdf');

        const allPdfResp = await fetchInPage(page, '/admin/reports/pdf?report=all');
        expect(allPdfResp.status).toBe(200);
        expect(allPdfResp.contentType).toContain('application/pdf');

        // Verifikasi tombol Ekspor (.xlsx & .csv) pada /admin/users dan /admin/customers + filter Alpine
        await visitAndAssertClean(page, '/admin/users');
        const userSearchInput = page.locator('input[x-model="searchQuery"]').first();
        await userSearchInput.fill('owner');
        const userXlsxLink = page.locator('a:has-text("Ekspor Excel (.xlsx)")').first();
        await expect(userXlsxLink).toHaveAttribute('href', /\/admin\/users\/export\?.*search=owner/);

        const userXlsxDownloadPromise = page.waitForEvent('download');
        await userXlsxLink.click();
        const userXlsxDownload = await userXlsxDownloadPromise;
        expect(userXlsxDownload.suggestedFilename()).toMatch(/^data_akun_staf_.*\.xlsx$/);

        const userCsvDownloadPromise = page.waitForEvent('download');
        await page.locator('a:has-text("CSV")').first().click();
        const userCsvDownload = await userCsvDownloadPromise;
        expect(userCsvDownload.suggestedFilename()).toMatch(/^data_akun_staf_.*\.csv$/);

        await visitAndAssertClean(page, '/admin/customers');
        const custXlsxDownloadPromise = page.waitForEvent('download');
        await page.locator('a:has-text("Ekspor Excel (.xlsx)")').first().click();
        const custXlsxDownload = await custXlsxDownloadPromise;
        expect(custXlsxDownload.suggestedFilename()).toMatch(/^data_customer_klinik_.*\.xlsx$/);

        // Cek zero overflow 360px pada toolbar ekspor /admin/users & /admin/customers
        await page.setViewportSize({ width: 360, height: 800 });
        for (const adminExportRoute of ['/admin/users', '/admin/customers']) {
            await visitAndAssertClean(page, adminExportRoute);
            const mobileOverflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
            expect(mobileOverflow, `Overflow horizontal 360px di ${adminExportRoute}`).toBeLessThanOrEqual(2);
        }
        await page.setViewportSize({ width: 1280, height: 800 });

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 15 & 18.4: Role Karyawan KPI mengakses Lembar KPI, Pendapatan, Reward & Cetak PDF Pribadi, serta ditolak (403) dari Kelola Owner & Admin', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const state = getE2EState();

        await loginAs(page, state.karyawanEmail || 'budi@example.com', 'password');
        expect(page.url()).toContain('/kpi');

        const karyawanKpiRoutes = [
            '/kpi',
            '/kpi/lembar',
            '/kpi/pendapatan',
            '/kpi/reward',
            '/kpi/password',
        ];

        for (const route of karyawanKpiRoutes) {
            await visitAndAssertClean(page, route);
            await expect(page.locator('main, h1, h2, h3').first()).toBeVisible();
        }

        // Sesi 15.10 - 15.11: Cetak PDF Lembar Saya & Slip Reward Saya
        const mySheetPdf = await fetchInPage(page, '/kpi/cetak/lembar-saya');
        expect(mySheetPdf.status).toBe(200);
        expect(mySheetPdf.contentType).toContain('application/pdf');

        const myRewardPdf = await fetchInPage(page, '/kpi/cetak/reward-saya');
        expect(myRewardPdf.status).toBe(200);
        expect(myRewardPdf.contentType).toContain('application/pdf');

        // Sesi 18.4: Karyawan ditolak (403) saat mengakses /kpi/kelola/* dan /admin
        const kelolaResp = await page.goto('/kpi/kelola/verifikasi', { waitUntil: 'domcontentloaded' });
        expect(kelolaResp?.status()).toBe(403);

        const adminResp = await page.goto('/admin', { waitUntil: 'domcontentloaded' });
        expect([403, 302]).toContain(adminResp?.status());

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 16 & 17: Owner mengakses seluruh 10 Menu Kelola KPI (/kpi/kelola/*) & 4 Dokumen PDF Resmi Klinik', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await loginAs(page, 'owner@example.com', 'password');

        const kpiRoutes = [
            '/kpi',
            '/kpi/lembar',
            '/kpi/pendapatan',
            '/kpi/reward',
            '/kpi/kelola/verifikasi',
            '/kpi/kelola/monitoring',
            '/kpi/kelola/rekap',
            '/kpi/kelola/reward',
            '/kpi/kelola/periode',
            '/kpi/kelola/unit',
            '/kpi/kelola/indikator',
            '/kpi/kelola/distribusi',
            '/kpi/kelola/karyawan',
            '/kpi/kelola/setting',
        ];

        for (const route of kpiRoutes) {
            await visitAndAssertClean(page, route);
            await expect(page.locator('main, h1, h2, h3').first()).toBeVisible();
        }

        // Sesi 17.8 - 17.11: Cetak PDF Resmi Khusus Owner
        for (const pdfEndpoint of [
            '/kpi/cetak/klinik',
            '/kpi/cetak/monitoring',
            '/kpi/cetak/rekap',
            '/kpi/cetak/reward-tim',
        ]) {
            const pdfResp = await fetchInPage(page, pdfEndpoint);
            expect(pdfResp.status, `Expected 200 PDF on ${pdfEndpoint}`).toBe(200);
            expect(pdfResp.contentType).toContain('application/pdf');
        }

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 19: Verifikasi Responsivitas 4 Viewport (360px, 768px, 1280px, 1920px) & Halaman Error 404 Ramah Pengguna', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        const viewports = [
            { width: 360, height: 800, label: 'Mobile Small (360x800)' },
            { width: 768, height: 1024, label: 'Tablet Portrait (768x1024)' },
            { width: 1280, height: 800, label: 'Laptop Standar (1280x800)' },
            { width: 1920, height: 1080, label: 'Desktop Lebar (1920x1080)' },
        ];

        for (const vp of viewports) {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await visitAndAssertClean(page, '/');
            const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
            expect(overflow, `Overflow horizontal pada ${vp.label}`).toBeLessThanOrEqual(2);
        }

        // Sesi 19.6: Halaman 404 ramah pengguna (tanpa bocoran stacktrace raw)
        const notFoundResp = await page.goto('/halaman-tidak-ditemukan-uji-404', { waitUntil: 'domcontentloaded' });
        expect(notFoundResp?.status()).toBe(404);
        const bodyText = await page.locator('body').innerText();
        expect(bodyText).not.toContain('Symfony\\Component\\HttpKernel');

        expect(pageErrors).toEqual([]);
    });
});
