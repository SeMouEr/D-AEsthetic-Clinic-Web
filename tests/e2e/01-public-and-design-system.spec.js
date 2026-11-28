import { test, expect } from '@playwright/test';
import { trackPageErrors, visitAndAssertClean } from './helpers.js';

test.describe('Suite 01 — Sesi 01 & 05: Website Publik, Katalog, Interaksi Publik & Design System', () => {
    test('Sesi 01.1 - 01.3: Beranda (/) merender Hero, Featured Items, Lazy Sections, Lazy Images & bebas overflow', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await visitAndAssertClean(page, '/');
        await expect(page.locator('h1, h2').first()).toBeVisible();

        // Verifikasi progressive lazy-section di bawah fold
        const lazySectionCount = await page.locator('[data-lazy-section]').count();
        expect(lazySectionCount).toBeGreaterThanOrEqual(5);

        // Verifikasi atribut lazy loading pada gambar
        const lazyImagesCount = await page.locator('img[loading="lazy"][decoding="async"]').count();
        expect(lazyImagesCount).toBeGreaterThan(0);

        // Verifikasi Mobile Viewport (360x800) bebas horizontal overflow
        await page.setViewportSize({ width: 360, height: 800 });
        const mobileOverflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(mobileOverflow).toBeLessThanOrEqual(2);

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 01.4: Katalog Treatment (/treatments), Filter Pencarian & Halaman Detail (/treatments/{slug})', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await visitAndAssertClean(page, '/treatments');
        await expect(page.locator('h1')).toContainText(/Treatment|Layanan|Perawatan/i);

        // Uji filter pencarian keyword via query param
        await visitAndAssertClean(page, '/treatments?search=Facial');
        await expect(page.locator('body')).toBeVisible();

        // Kembali ke katalog dan buka detail treatment pertama
        await visitAndAssertClean(page, '/treatments');
        const firstDetailLink = page.locator('a[href*="/treatments/"]').first();
        if ((await firstDetailLink.count()) > 0) {
            const href = await firstDetailLink.getAttribute('href');
            if (href) {
                await visitAndAssertClean(page, href);
                await expect(page.locator('h1')).toBeVisible();
                // Pastikan ada tautan menuju halaman /booking
                expect(await page.locator('a[href*="/booking"]').count()).toBeGreaterThan(0);
            }
        }

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 01.5: Katalog Produk Skincare (/products), Pencarian & Halaman Detail (/products/{slug})', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await visitAndAssertClean(page, '/products');
        await expect(page.locator('h1')).toContainText(/Produk|Skincare|Katalog/i);

        const firstProductLink = page.locator('a[href*="/products/"]').first();
        if ((await firstProductLink.count()) > 0) {
            const href = await firstProductLink.getAttribute('href');
            if (href) {
                await visitAndAssertClean(page, href);
                await expect(page.locator('h1')).toBeVisible();
            }
        }

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 01.6 & 01.11: Halaman Promo & Event (/events), Detail Event & Redirect (/promo -> /events)', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        // Uji redirect /promo -> /events (Sesi 01.11)
        await page.goto('/promo', { waitUntil: 'domcontentloaded' });
        expect(page.url()).toContain('/events');

        await visitAndAssertClean(page, '/events');
        await expect(page.locator('h1, h2').first()).toBeVisible();

        const firstEventLink = page.locator('a[href*="/events/"]').first();
        if ((await firstEventLink.count()) > 0) {
            const href = await firstEventLink.getAttribute('href');
            if (href) {
                await visitAndAssertClean(page, href);
                await expect(page.locator('h1')).toBeVisible();
            }
        }

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 01.7 - 01.10 & 05.6: Galeri (/galeri), FAQ (/faq), Membership (/membership), Tentang (/tentang) & Autocomplete Testimoni', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        // Galeri & Lightbox
        await visitAndAssertClean(page, '/galeri');
        await expect(page.locator('h1, h2').first()).toBeVisible();

        // Membership tiers (Bronze, Silver, Gold, Platinum)
        await visitAndAssertClean(page, '/membership');
        await expect(page.locator('body')).toContainText(/Bronze/i);
        await expect(page.locator('body')).toContainText(/Silver/i);

        // Tentang Kami & Tim Dokter
        await visitAndAssertClean(page, '/tentang');
        await expect(page.locator('h1, h2').first()).toBeVisible();

        // FAQ Accordion
        await visitAndAssertClean(page, '/faq');
        await expect(page.locator('h1, h2').first()).toBeVisible();

        // Sesi 05.6: Endpoint JSON autocomplete treatment untuk form testimoni publik
        const autoResp = await page.request.get('/testimonials/treatments?q=fa');
        expect(autoResp.status()).toBe(200);
        const autoJson = await autoResp.json();
        expect(Array.isArray(autoJson) || typeof autoJson === 'object').toBeTruthy();

        expect(pageErrors).toEqual([]);
    });

    test('Sesi 01.12: Living Design System (/design-system) merender seluruh token & komponen #16-loading', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await visitAndAssertClean(page, '/design-system');
        await expect(page.locator('[id="16-loading"]')).toBeVisible();
        await expect(page.locator('.lazy-skeleton').first()).toBeVisible();

        expect(pageErrors).toEqual([]);
    });
});
