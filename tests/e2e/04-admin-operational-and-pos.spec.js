import { test, expect } from '@playwright/test';
import { fetchInPage, getE2EState, loginAs, trackPageErrors, visitAndAssertClean } from './helpers.js';

test.describe('Suite 04 — Sesi 04, 05, 08, 09, 10, 11 & 13: Operasional Admin, Katalog, CMS, POS, Inventori FEFO & Notifikasi', () => {
    test('Sesi 04, 05, 08 & 09: Admin mengakses Dashboard, Booking Detail, Master Katalog & CMS tanpa error', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const state = getE2EState();

        await loginAs(page, 'admin@example.com', 'password');
        expect(page.url()).toContain('/admin');

        const adminRoutes = [
            '/admin',
            '/admin/bookings',
            '/admin/bookings?status=pending',
            '/admin/customers',
            '/admin/treatments',
            '/admin/products',
            '/admin/products/transactions',
            '/admin/events',
            '/admin/hero-slides',
            '/admin/team-members',
            '/admin/gallery',
            '/admin/faq',
            '/admin/testimonials',
            '/admin/profile',
        ];

        for (const route of adminRoutes) {
            await visitAndAssertClean(page, route);
            await expect(page.locator('main, h1, h2').first()).toBeVisible();
        }

        // Sesi 08 & 09: Buka halaman Detail Booking (/admin/bookings/{id})
        if (state.pasienBBookingId) {
            await visitAndAssertClean(page, `/admin/bookings/${state.pasienBBookingId}`);
            await expect(page.locator('body')).toContainText(new RegExp(state.pasienBBookingCode || 'TRX-', 'i'));
        }

        // Sesi 12: Buka halaman Detail Pasien (/admin/customers/{id})
        if (state.pasienAId) {
            await visitAndAssertClean(page, `/admin/customers/${state.pasienAId}`);
            await expect(page.locator('body')).toContainText(/Pasien Uji A/i);
        }

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 10, 11 & 13: Kasir POS (/admin/pos), Order, Inventori FEFO & Ekspor Excel, serta Notifikasi Operasional', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await loginAs(page, 'admin@example.com', 'password');

        // Sesi 10: Kasir POS, Pencarian Real-time & Riwayat Order/Pembayaran
        await visitAndAssertClean(page, '/admin/pos');
        const posSearch = page.locator('input[placeholder*="Cari"]').first();
        if ((await posSearch.count()) > 0) {
            await posSearch.fill('Facial');
            await expect(posSearch).toHaveValue('Facial');
            await posSearch.fill('');
        }

        await visitAndAssertClean(page, '/admin/orders');
        await visitAndAssertClean(page, '/admin/payments');

        // Sesi 11: Inventori & Batch FEFO + Ekspor Excel Inventori
        await visitAndAssertClean(page, '/admin/inventory');
        const invExportResp = await fetchInPage(page, '/admin/inventory/export');
        expect(invExportResp.status).toBe(200);

        // Sesi 12 & 13: Memberships, Points Ledger, Notifications & Polling JSON
        await visitAndAssertClean(page, '/admin/memberships');
        await visitAndAssertClean(page, '/admin/points');
        await visitAndAssertClean(page, '/admin/notifications');
        await visitAndAssertClean(page, '/admin/notifications?filter=unread');
        await visitAndAssertClean(page, '/admin/notifications?filter=read');

        const notifStatusResp = await fetchInPage(page, '/admin/notifications/status');
        expect(notifStatusResp.status).toBe(200);
        expect(notifStatusResp.contentType).toContain('application/json');

        // Sesi 18.3: Verifikasi Admin ditolak (403) pada rute khusus Owner & KPI
        for (const ownerOnlyRoute of [
            '/admin/settings',
            '/admin/users',
            '/admin/audit-logs',
            '/admin/analytics',
            '/admin/automation',
            '/kpi',
        ]) {
            const resp = await page.goto(ownerOnlyRoute, { waitUntil: 'domcontentloaded' });
            expect(resp?.status(), `Admin harus menerima 403 pada ${ownerOnlyRoute}`).toBe(403);
        }

        expect(pageErrors).toEqual([]);
    });
});
