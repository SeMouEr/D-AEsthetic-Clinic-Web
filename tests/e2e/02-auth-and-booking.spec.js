import { test, expect } from '@playwright/test';
import { getE2EState, loginAs, trackPageErrors, visitAndAssertClean } from './helpers.js';

test.describe('Suite 02 — Sesi 02 & 07: Autentikasi, Keamanan Akun, Middleware & Booking Online', () => {
    test('Sesi 02.1 - 02.4 & 02.8: Halaman Login, Register, Register Success, Forgot Password & Reset Password Token', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await visitAndAssertClean(page, '/?modal=login');
        await expect(page.locator('input[name="identifier"]').first()).toBeVisible();

        await visitAndAssertClean(page, '/?modal=register');
        await expect(page.locator('input[name="email"]').first()).toBeVisible();

        await visitAndAssertClean(page, '/register/success');
        await expect(page.locator('body')).toBeVisible();

        await visitAndAssertClean(page, '/forgot-password');
        await expect(page.locator('form').first()).toBeVisible();

        await visitAndAssertClean(page, '/reset-password/token-uji-e2e?email=customertest@example.com');
        await expect(page.locator('form').first()).toBeVisible();

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 02.6 & 02.7: Login password salah ditolak & Login akun berstatus inactive ditolak', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const state = getE2EState();

        // Sesi 02.6: Password salah
        await loginAs(page, 'customertest@example.com', 'password-salah-123', { expectSuccess: false });
        expect(page.url()).not.toMatch(/\/account$/);

        // Sesi 02.7: Akun berstatus inactive ditolak masuk ke /account
        await loginAs(page, state.inactiveEmail || 'testpatient@daesthetic.com', 'password', { expectSuccess: false });
        expect(page.url()).not.toMatch(/\/account$/);

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 02.5 & 02.12: Login menggunakan Nomor HP berhasil & Logout mengakhiri sesi', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        // Sesi 02.5: Login via Nomor HP Pasien A (081277778881)
        await loginAs(page, '081277778881', 'password');
        expect(page.url()).toContain('/account');

        // Sesi 02.12: Logout lalu coba akses /account kembali -> redirect ke /?modal=login (login modal terbuka)
        const logoutForm = page.locator('form[action*="/logout"]').first();
        if ((await logoutForm.count()) > 0) {
            await logoutForm.evaluate((form) => form.submit());
            await page.waitForLoadState('domcontentloaded');
        }
        await page.goto('/account', { waitUntil: 'domcontentloaded' });
        expect(page.url()).not.toContain('/account');
        await expect(page.locator('input[name="identifier"]').first()).toBeVisible();

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 02.10 - 02.11: MustChangePasswordMiddleware mencegat akun wajib ganti password ke /account/security', async ({ page }) => {
        const pageErrors = trackPageErrors(page);
        const state = getE2EState();

        await loginAs(page, state.mustChangeEmail || 'test@gmail.com', 'password');
        await page.goto('/account/bookings', { waitUntil: 'domcontentloaded' });
        expect(page.url()).toContain('/account/security');
        await expect(page.locator('form').first()).toBeVisible();

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 07.1 - 07.5: Wizard Booking Online (/booking) merender daftar treatment, stepper & bebas overflow mobile', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await visitAndAssertClean(page, '/booking');
        await expect(page.locator('h1, h2').first()).toBeVisible();

        // Verifikasi Mobile Viewport (360x800) bebas horizontal overflow
        await page.setViewportSize({ width: 360, height: 800 });
        const mobileOverflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(mobileOverflow).toBeLessThanOrEqual(2);

        expect(pageErrors).toEqual([]);
    });
});
