import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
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

test.describe('Verifikasi E2E Perbaikan Fase 2 (Poin 05 - 08)', () => {
    const cleanupState = {
        createdItemIds: [],
        createdFaqIds: [],
        periodSnapshots: [],
        revenueSnapshots: [],
        realizationSnapshots: [],
    };

    test.afterAll(() => {
        try {
            runPhpJson(
                `
                foreach ($input['createdItemIds'] ?? [] as $itemId) {
                    \\App\\Models\\InventoryMovement::where('item_id', $itemId)->delete();
                    \\App\\Models\\ItemBatch::where('item_id', $itemId)->delete();
                    \\App\\Models\\Item::where('id', $itemId)->delete();
                }

                if (!empty($input['createdFaqIds'])) {
                    \\App\\Models\\Faq::whereIn('id', $input['createdFaqIds'])->delete();
                    app(\\App\\Services\\SequenceManagerService::class)->normalize(\\App\\Models\\Faq::class);
                }

                foreach ($input['revenueSnapshots'] ?? [] as $revSnap) {
                    if ($revSnap['existed']) {
                        \\App\\Models\\Kpi\\KpiRevenueEntry::updateOrCreate(
                            [
                                'period_id' => $revSnap['period_id'],
                                'unit_id' => $revSnap['unit_id'],
                                'month' => $revSnap['month'],
                                'source_code' => $revSnap['source_code'],
                            ],
                            [
                                'amount_idr' => $revSnap['amount_idr'],
                                'input_by' => $revSnap['input_by'],
                                'notes' => $revSnap['notes'],
                            ]
                        );
                    } else {
                        \\App\\Models\\Kpi\\KpiRevenueEntry::where('period_id', $revSnap['period_id'])
                            ->where('unit_id', $revSnap['unit_id'])
                            ->where('month', $revSnap['month'])
                            ->where('source_code', $revSnap['source_code'])
                            ->delete();
                    }
                }

                foreach ($input['realizationSnapshots'] ?? [] as $realSnap) {
                    if ($realSnap['existed']) {
                        \\App\\Models\\Kpi\\KpiRealization::where('id', $realSnap['id'])->update([
                            'value' => $realSnap['value'],
                            'status' => $realSnap['status'],
                            'input_by' => $realSnap['input_by'],
                        ]);
                    } else {
                        \\App\\Models\\Kpi\\KpiRealization::where('indicator_id', $realSnap['indicator_id'])
                            ->where('quarter', $realSnap['quarter'])
                            ->whereNull('employee_user_id')
                            ->delete();
                    }
                }

                // Restore KPI period parameters & status, then resync targets cleanly
                foreach (array_reverse($input['periodSnapshots'] ?? []) as $pSnap) {
                    $period = \\App\\Models\\Kpi\\KpiPeriod::find($pSnap['id']);
                    if ($period) {
                        $wasLocked = $period->isLocked();
                        if ($wasLocked) {
                            $period->update(['status' => \\App\\Enums\\Kpi\\PeriodStatus::BERJALAN]);
                        }
                        if (array_key_exists('target_revenue_q1_million', $pSnap) && $pSnap['target_revenue_q1_million'] !== null) {
                            \\App\\Models\\Kpi\\KpiPeriodParameter::updateOrCreate(
                                ['period_id' => $period->id, 'key' => 'target_revenue_q1_million'],
                                ['value' => (string) $pSnap['target_revenue_q1_million']]
                            );
                            app(\\App\\Services\\Kpi\\TargetResolver::class)->syncPeriodTargets($period->fresh());
                        }
                        $period->update(['status' => $pSnap['status']]);
                    }
                }

                echo json_encode(['cleaned' => true]);
                `,
                cleanupState
            );
        } catch (err) {
            console.warn('Phase 2 E2E cleanup warning:', err.message);
        }
    });

    test('Poin 05 — Poin produk & treatment dihitung otomatis dari Aturan Poin tanpa kotak input manual', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        const policy = runPhpJson(`
            echo json_encode([
                'threshold' => \\App\\Models\\Setting::getTreatmentSpendThreshold(),
                'ptsPerThreshold' => \\App\\Models\\Setting::getTreatmentPointsPerThreshold(),
            ]);
        `);

        await loginAs(page, 'admin@example.com');

        // 1. Produk Skincare (/admin/products)
        await page.goto('/admin/products', { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Tambah produk")').first().click();

        await expect(page.locator('h3:has-text("Tambah Produk Skincare Baru")')).toBeVisible();
        await expect(page.locator('input[name="points_earned"]')).toHaveCount(0);
        await expect(page.locator('text=Dihitung otomatis dari harga & Aturan Poin').first()).toBeVisible();

        const suffix = Date.now().toString().slice(-6);
        const productName = `Skincare E2E AutoPoin ${suffix}`;
        const createForm = page.locator('form[action$="/admin/products"][method="POST"]').first();
        await createForm.locator('input[name="name"]').fill(productName);
        const catOptions = createForm.locator('select[name="category_id"] option');
        if ((await catOptions.count()) > 1) {
            const firstCatVal = await catOptions.nth(1).getAttribute('value');
            if (firstCatVal) {
                await createForm.locator('select[name="category_id"]').selectOption(firstCatVal);
            }
        }
        await createForm.locator('input[name="normal_price"]').fill('200000');
        const stockInput = createForm.locator('input[name="stock"]');
        await expect(stockInput).toHaveAttribute('min', '1');
        await expect(stockInput).toHaveAttribute('required', '');
        await stockInput.fill('5');

        await createForm.locator('button[type="submit"]:has-text("Simpan produk")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText(productName);

        const created = runPhpJson(
            `
            $item = \\App\\Models\\Item::where('name', $input['name'])->first();
            echo json_encode([
                'id' => $item?->id,
                'points_earned' => $item?->points_earned,
                'stock' => $item?->stock,
            ]);
            `,
            { name: productName }
        );

        expect(created.id).toBeTruthy();
        cleanupState.createdItemIds.push(created.id);

        const expectedPoints = Math.floor(200000 / policy.threshold) * policy.ptsPerThreshold;
        expect(created.points_earned).toBe(expectedPoints);
        expect(created.stock).toBe(5);

        // Edit modal juga tidak menampilkan input manual points_earned maupun edit stok bebas
        const row = page.locator('tr', { hasText: productName }).first();
        await row.locator('button:has-text("Edit"), button[title="Edit"]').first().click();
        await expect(page.locator('h3:has-text("Edit")').first()).toBeVisible();
        await expect(page.locator('input[name="points_earned"]')).toHaveCount(0);

        // 2. Layanan Treatment (/admin/treatments)
        await page.goto('/admin/treatments', { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Tambah treatment")').first().click();
        await expect(page.locator('h3:has-text("Tambah Layanan Treatment Baru")')).toBeVisible();
        await page.locator('button:has-text("3. Medis & Poin")').click();

        await expect(page.locator('input[name="points_earned"]')).toHaveCount(0);
        await expect(page.locator('text=Dihitung otomatis sesuai harga & Aturan Poin').first()).toBeVisible();

        expect(pageErrors).toEqual([]);
    });

    test('Poin 06 — Kotak ketik sort_order dihapus dari 4 menu CMS & urutan baru diset otomatis', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await loginAs(page, 'admin@example.com');

        // 1. Banner Beranda
        await page.goto('/admin/hero-slides/create', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('input[name="sort_order"]')).toHaveCount(0);
        await expect(page.locator('text=Urutan tampil diatur otomatis')).toBeVisible();

        // 2. Tim & Dokter
        await page.goto('/admin/team-members/create', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('input[name="sort_order"]')).toHaveCount(0);
        await expect(page.locator('text=Urutan tampil diatur otomatis')).toBeVisible();

        // 3. Galeri
        await page.goto('/admin/gallery', { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Tambah foto galeri")').first().click();
        await expect(page.locator('h3:has-text("Tambah foto galeri baru")')).toBeVisible();
        await expect(page.locator('input[name="sort_order"]')).toHaveCount(0);

        // 4. FAQ + simpan tanpa sort_order manual
        await page.goto('/admin/faq', { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Tambah FAQ")').first().click();
        await expect(page.locator('h3:has-text("Tambah FAQ baru")')).toBeVisible();
        await expect(page.locator('input[name="sort_order"]')).toHaveCount(0);

        const suffix = Date.now().toString().slice(-6);
        const faqTitle = `Pertanyaan E2E AutoSort ${suffix}`;
        const faqForm = page.locator('form[action$="/admin/faq"][method="POST"]').first();
        await faqForm.locator('input[name="title"]').fill(faqTitle);
        await faqForm.locator('textarea[name="body"]').fill('Jawaban otomatis untuk pengujian E2E Fase 2.');
        await faqForm.locator('button[type="submit"]:has-text("Simpan FAQ")').click();

        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText(faqTitle);

        const faqDb = runPhpJson(
            `
            $faq = \\App\\Models\\Faq::where('title', $input['title'])->first();
            echo json_encode(['id' => $faq?->id, 'sort_order' => $faq?->sort_order]);
            `,
            { title: faqTitle }
        );
        expect(faqDb.id).toBeTruthy();
        expect(faqDb.sort_order).toBeGreaterThanOrEqual(1);
        cleanupState.createdFaqIds.push(faqDb.id);

        expect(pageErrors).toEqual([]);
    });

    test('Poin 07 — Realisasi pendapatan KPI auto-sync terkunci readonly di Lembar KPI & kebal dari overwrite draf', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        const seed = runPhpJson(`
            $period = \\App\\Models\\Kpi\\KpiPeriod::where('status', \\App\\Enums\\Kpi\\PeriodStatus::BERJALAN->value)->first()
                ?? \\App\\Models\\Kpi\\KpiPeriod::orderByDesc('year')->firstOrFail();

            $originalStatus = $period->status->value;
            if ($period->isLocked()) {
                $period->update(['status' => \\App\\Enums\\Kpi\\PeriodStatus::BERJALAN]);
            }

            // Pilih indikator pendapatan unit auto-sync (U1 #1 -> DOKTER)
            $unit = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U1')->firstOrFail();
            $indicator = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $period->id)
                ->where('scope', \\App\\Enums\\Kpi\\IndicatorScope::UNIT->value)
                ->where('unit_id', $unit->id)
                ->where('number', 1)
                ->firstOrFail();

            $quarter = (int) ($period->active_quarter ?: 1);
            $month = (($quarter - 1) * 3) + 1;
            $sourceCode = $indicator->autoSyncedSourceCode('U1');

            $existingEntry = \\App\\Models\\Kpi\\KpiRevenueEntry::where('period_id', $period->id)
                ->where('unit_id', $unit->id)
                ->where('month', $month)
                ->where('source_code', $sourceCode)
                ->first();

            $revenueSnapshot = $existingEntry ? [
                'existed' => true,
                'period_id' => $period->id,
                'unit_id' => $unit->id,
                'month' => $month,
                'source_code' => $sourceCode,
                'amount_idr' => $existingEntry->amount_idr,
                'input_by' => $existingEntry->input_by,
                'notes' => $existingEntry->notes,
            ] : [
                'existed' => false,
                'period_id' => $period->id,
                'unit_id' => $unit->id,
                'month' => $month,
                'source_code' => $sourceCode,
            ];

            if (!$existingEntry) {
                $owner = \\App\\Models\\User::where('role', 'owner')->first();
                \\App\\Models\\Kpi\\KpiRevenueEntry::create([
                    'period_id' => $period->id,
                    'unit_id' => $unit->id,
                    'month' => $month,
                    'source_code' => $sourceCode,
                    'amount_idr' => 25000000,
                    'input_by' => $owner?->id,
                    'notes' => 'Seed sementara E2E Poin 07',
                ]);
            }

            $existingRealization = \\App\\Models\\Kpi\\KpiRealization::where('indicator_id', $indicator->id)
                ->where('quarter', $quarter)
                ->whereNull('employee_user_id')
                ->first();

            $realSnapshot = $existingRealization ? [
                'existed' => true,
                'id' => $existingRealization->id,
                'indicator_id' => $indicator->id,
                'quarter' => $quarter,
                'value' => $existingRealization->value,
                'status' => $existingRealization->status->value,
                'input_by' => $existingRealization->input_by,
            ] : [
                'existed' => false,
                'indicator_id' => $indicator->id,
                'quarter' => $quarter,
            ];

            // Pastikan status bukan terkunci diajukan/terverifikasi selama uji tamper saveDraft
            if ($existingRealization && in_array($existingRealization->status->value, ['diajukan', 'terverifikasi'], true)) {
                $existingRealization->update(['status' => \\App\\Enums\\Kpi\\RealizationStatus::DRAFT]);
            }

            $allEntries = \\App\\Models\\Kpi\\KpiRevenueEntry::where('period_id', $period->id)
                ->where('unit_id', $unit->id)
                ->where('source_code', $sourceCode)
                ->get()
                ->toArray();
            $expectedAgg = app(\\App\\Services\\Kpi\\RealizationAggregator::class)->aggregateRevenueToQuarter($allEntries, $quarter);

            echo json_encode([
                'period_id' => $period->id,
                'original_status' => $originalStatus,
                'unit_id' => $unit->id,
                'indicator_id' => $indicator->id,
                'quarter' => $quarter,
                'expected_million' => (float) $expectedAgg['amount_million'],
                'revenue_snapshot' => $revenueSnapshot,
                'realization_snapshot' => $realSnapshot,
            ]);
        `);

        cleanupState.periodSnapshots.push({ id: seed.period_id, status: seed.original_status });
        cleanupState.revenueSnapshots.push(seed.revenue_snapshot);
        cleanupState.realizationSnapshots.push(seed.realization_snapshot);

        await loginAs(page, 'owner@example.com');
        await page.goto(`/kpi/lembar?period_id=${seed.period_id}&unit_id=${seed.unit_id}`, { waitUntil: 'domcontentloaded' });

        const desktopInput = page.locator(`input[name="realizations[${seed.indicator_id}]"]`).first();
        await expect(desktopInput).toBeVisible();
        await expect(desktopInput).toHaveAttribute('readonly', /^(readonly|)$/);
        await expect(page.locator(`a[href*="/kpi/pendapatan"]`).first()).toBeVisible();

        // Kirim POST /kpi/lembar/draft dengan nilai palsu 99999 -> harus ditolak/diabaikan oleh perlindungan KpiSheetController
        const csrfToken = await page.locator('input[name="_token"]').first().inputValue();
        const formBody = new URLSearchParams();
        formBody.set('_token', csrfToken);
        formBody.set('period_id', String(seed.period_id));
        formBody.set('quarter', String(seed.quarter));
        formBody.set(`realizations[${seed.indicator_id}]`, '99999');

        const saveResp = await requestInPage(page, '/kpi/lembar/draft', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: formBody.toString(),
        });
        expect([200, 302]).toContain(saveResp.status);

        const afterDb = runPhpJson(
            `
            $real = \\App\\Models\\Kpi\\KpiRealization::where('indicator_id', $input['indicator_id'])
                ->where('quarter', $input['quarter'])
                ->whereNull('employee_user_id')
                ->first();
            echo json_encode(['value' => $real ? (float) $real->value : null]);
            `,
            { indicator_id: seed.indicator_id, quarter: seed.quarter }
        );

        expect(afterDb.value).not.toBe(99999);
        expect(Math.abs(afterDb.value - seed.expected_million)).toBeLessThan(0.01);

        expect(pageErrors).toEqual([]);
    });

    test('Poin 08 — Mode target otomatis KPI readonly, opsi link_unit tersedia, & simpan Asumsi menyinkronkan target berantai', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        const baseline = runPhpJson(`
            $period = \\App\\Models\\Kpi\\KpiPeriod::where('status', \\App\\Enums\\Kpi\\PeriodStatus::BERJALAN->value)->first()
                ?? \\App\\Models\\Kpi\\KpiPeriod::orderByDesc('year')->firstOrFail();

            $originalStatus = $period->status->value;
            if ($period->isLocked()) {
                $period->update(['status' => \\App\\Enums\\Kpi\\PeriodStatus::BERJALAN]);
            }

            $origRevQ1 = \\App\\Models\\Kpi\\KpiPeriodParameter::where('period_id', $period->id)
                ->where('key', 'target_revenue_q1_million')
                ->value('value') ?? '330';

            $clinicRevTarget = \\App\\Models\\Kpi\\KpiIndicatorTarget::whereHas('indicator', function ($q) use ($period) {
                $q->where('period_id', $period->id)
                  ->where('scope', \\App\\Enums\\Kpi\\IndicatorScope::CLINIC->value)
                  ->where('number', 1);
            })->where('quarter', 1)->first();

            $u1 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U1')->first();
            $unitRevTarget = $u1 ? \\App\\Models\\Kpi\\KpiIndicatorTarget::whereHas('indicator', function ($q) use ($period, $u1) {
                $q->where('period_id', $period->id)
                  ->where('scope', \\App\\Enums\\Kpi\\IndicatorScope::UNIT->value)
                  ->where('unit_id', $u1->id)
                  ->where('number', 1);
            })->where('quarter', 1)->first() : null;

            echo json_encode([
                'period_id' => $period->id,
                'original_status' => $originalStatus,
                'orig_rev_q1_million' => (float) $origRevQ1,
                'clinic_target_before' => $clinicRevTarget ? (float) $clinicRevTarget->value : null,
                'unit_target_before' => $unitRevTarget ? (float) $unitRevTarget->value : null,
                'clinic_mode' => $clinicRevTarget?->mode,
                'unit_mode' => $unitRevTarget?->mode,
            ]);
        `);

        cleanupState.periodSnapshots.push({
            id: baseline.period_id,
            status: baseline.original_status,
            target_revenue_q1_million: baseline.orig_rev_q1_million,
        });

        await loginAs(page, 'owner@example.com');

        // 1. Cek Master Indikator (/kpi/kelola/indikator): mode otomatis readonly + opsi link_unit ada
        await page.goto(`/kpi/kelola/indikator?period_id=${baseline.period_id}`, { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Tambah Indikator")').first().click();

        const modeSelect = page.locator('select[name="target_modes[1]"]');
        const targetInput = page.locator('input[name="targets[1]"]');
        await expect(modeSelect.locator('option[value="link_unit"]')).toHaveCount(1);

        await modeSelect.selectOption('derived');
        await expect(targetInput).toHaveAttribute('readonly', /^(readonly|)$/);
        await expect(page.locator('text=Otomatis dihitung sistem').first()).toBeVisible();

        await modeSelect.selectOption('manual');
        await expect(targetInput).not.toHaveAttribute('readonly', /^(readonly|)$/);

        // 2. Cek Distribusi Unit & Faktor Beautician (/kpi/kelola/distribusi)
        await page.goto(`/kpi/kelola/distribusi?period_id=${baseline.period_id}`, { waitUntil: 'domcontentloaded' });
        await expect(page.locator('h3:has-text("Faktor Pembagian Target Beautician")')).toBeVisible();
        await expect(page.locator('body')).toContainText('langsung diperbarui otomatis');

        // 3. Ubah Asumsi Periode (/kpi/kelola/periode) -> verifikasi target Klinik & Unit sinkron berantai otomatis
        await page.goto(`/kpi/kelola/periode?period_id=${baseline.period_id}`, { waitUntil: 'domcontentloaded' });
        const revQ1Input = page.locator('#rev_q1');
        const bumpedRevQ1 = Math.round(baseline.orig_rev_q1_million) + 100;
        await revQ1Input.fill(String(bumpedRevQ1));

        await page.locator('button[type="submit"]:has-text("Simpan Perubahan Asumsi")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('diperbarui');

        const afterSync = runPhpJson(
            `
            $period = \\App\\Models\\Kpi\\KpiPeriod::findOrFail($input['period_id']);
            $clinicRevTarget = \\App\\Models\\Kpi\\KpiIndicatorTarget::whereHas('indicator', function ($q) use ($period) {
                $q->where('period_id', $period->id)
                  ->where('scope', \\App\\Enums\\Kpi\\IndicatorScope::CLINIC->value)
                  ->where('number', 1);
            })->where('quarter', 1)->first();

            $u1 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U1')->first();
            $unitRevTarget = $u1 ? \\App\\Models\\Kpi\\KpiIndicatorTarget::whereHas('indicator', function ($q) use ($period, $u1) {
                $q->where('period_id', $period->id)
                  ->where('scope', \\App\\Enums\\Kpi\\IndicatorScope::UNIT->value)
                  ->where('unit_id', $u1->id)
                  ->where('number', 1);
            })->where('quarter', 1)->first() : null;

            echo json_encode([
                'clinic_target_after' => $clinicRevTarget ? (float) $clinicRevTarget->value : null,
                'unit_target_after' => $unitRevTarget ? (float) $unitRevTarget->value : null,
            ]);
            `,
            { period_id: baseline.period_id }
        );

        if (baseline.clinic_mode === 'derived' && baseline.clinic_target_before !== null) {
            expect(afterSync.clinic_target_after).toBeGreaterThan(baseline.clinic_target_before);
        }
        if (baseline.unit_mode === 'share' && baseline.unit_target_before !== null) {
            expect(afterSync.unit_target_after).toBeGreaterThan(baseline.unit_target_before);
        }

        expect(pageErrors).toEqual([]);
    });
});
