import { test, expect } from '@playwright/test';
import { fetchInPage, getE2EState, loginAs, trackPageErrors, visitAndAssertClean } from './helpers.js';

test.describe('Suite 03 — Sesi 03 & 18.2: Portal Pasien / Member (/account/*) & Proteksi Anti-IDOR', () => {
    test('Sesi 03.1 - 03.10: Pasien mengakses seluruh menu Portal Member, 3 Tab Katalog, Alias Rute & Polling Notifikasi', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await loginAs(page, 'customertest@example.com', 'password');
        expect(page.url()).toContain('/account');

        const customerRoutes = [
            '/account',
            '/account/bookings',
            '/account/membership',
            '/account/member',
            '/account/points',
            '/account/catalog',
            '/account/catalog?type=treatment',
            '/account/catalog?type=product',
            '/account/catalog?type=event',
            '/account/events',
            '/account/profile',
            '/account/security',
            '/account/notifications',
        ];

        for (const route of customerRoutes) {
            await visitAndAssertClean(page, route);
            await expect(page.locator('main, [role="main"], h1, h2').first()).toBeVisible();
        }

        // Uji redirect /account/rewards -> /account/points
        await page.goto('/account/rewards', { waitUntil: 'domcontentloaded' });
        expect(page.url()).toContain('/account/points');

        // Sesi 03.10: Endpoint polling JSON notifikasi pasien
        const pollResp = await fetchInPage(page, '/account/notifications/poll');
        expect(pollResp.status).toBe(200);
        expect(pollResp.contentType).toContain('application/json');

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 03.11 & 18.2: Proteksi Anti-IDOR — Pasien A ditolak (403/404) saat mengakses Booking milik Pasien B & Area Admin', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const state = getE2EState();

        await loginAs(page, 'customertest@example.com', 'password');

        // Pasien A mencoba mengakses booking milik Pasien B
        if (state.pasienBBookingId) {
            const idorResp = await page.goto(`/account/bookings/${state.pasienBBookingId}`, {
                waitUntil: 'domcontentloaded',
            });
            expect([403, 404]).toContain(idorResp?.status());
        }

        // Pasien A mencoba mengakses konsol Admin & KPI
        const adminResp = await page.goto('/admin', { waitUntil: 'domcontentloaded' });
        expect([403, 302]).toContain(adminResp?.status());

        const kpiResp = await page.goto('/kpi', { waitUntil: 'domcontentloaded' });
        expect([403, 302]).toContain(kpiResp?.status());

        expect(pageErrors).toEqual([]);
    });
});
