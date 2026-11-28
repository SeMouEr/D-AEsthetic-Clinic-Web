import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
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
                url: res.url,
            };
        },
        { url: pathUrl, opts: options }
    );
}

async function switchRole(page, email, password = 'password') {
    await page.goto('about:blank');
    await page.context().clearCookies();
    await loginAs(page, email, password);
}

test.describe('Katalog Lengkap E2E Modul KPI (KPI-01 s/d KPI-16)', () => {
    const baseline = {
        snapshot: null,
        createdUserIds: [],
        createdPeriodIds: [],
        createdIndicatorIds: [],
        createdOverrideIds: [],
    };

    test.beforeAll(() => {
        baseline.snapshot = runPhpJson(`
            $period = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            $params = \\App\\Models\\Kpi\\KpiPeriodParameter::where('period_id', $period->id)->pluck('value', 'key')->toArray();
            $units = \\App\\Models\\Kpi\\KpiUnit::orderBy('id')->get(['id', 'code', 'name', 'head_title', 'duties'])->toArray();
            $shares = \\App\\Models\\Kpi\\KpiDistributionShare::where('period_id', $period->id)->get(['id', 'share_percent', 'is_remainder'])->toArray();
            $factors = \\App\\Models\\Kpi\\KpiBeauticianFactor::where('period_id', $period->id)->get(['id', 'treatment_factor', 'infus_weight'])->toArray();
            $rewardParam = \\App\\Models\\Kpi\\KpiRewardParameter::where('period_id', $period->id)->first();
            $rewardPositions = \\App\\Models\\Kpi\\KpiRewardPosition::where('period_id', $period->id)->get(['id', 'allowance_cap_idr', 'bonus_points'])->toArray();
            $settings = \\App\\Models\\Kpi\\KpiSetting::all(['key', 'value'])->toArray();
            $maxLogId = (int) (\\App\\Models\\Kpi\\KpiActivityLog::max('id') ?? 0);

            // Snapshot any existing realizations / revenue entries (expected 0 on clean DB)
            $existingRealizations = \\App\\Models\\Kpi\\KpiRealization::all()->toArray();
            $existingRevenues = \\App\\Models\\Kpi\\KpiRevenueEntry::all()->toArray();
            $existingOverrides = \\App\\Models\\Kpi\\KpiRewardOverride::all()->toArray();

            echo json_encode([
                'period' => [
                    'id' => $period->id,
                    'status' => $period->status->value,
                    'active_quarter' => (int) $period->active_quarter,
                    'locked_at' => $period->locked_at?->toDateTimeString(),
                    'set_at' => $period->set_at?->toDateTimeString(),
                    'set_by' => $period->set_by,
                ],
                'params' => $params,
                'units' => $units,
                'shares' => $shares,
                'factors' => $factors,
                'rewardParam' => $rewardParam ? $rewardParam->only(['id', 'bonus_percent_revenue', 'bonus_percent_excess', 'min_unit_score', 'partial_share']) : null,
                'rewardPositions' => $rewardPositions,
                'settings' => $settings,
                'maxLogId' => $maxLogId,
                'realizationsCount' => count($existingRealizations),
                'revenuesCount' => count($existingRevenues),
                'overridesCount' => count($existingOverrides),
            ]);
        `);
    });

    test.afterAll(() => {
        try {
            runPhpJson(
                `
                $snap = $input['snapshot'];

                // 1. Delete created users & profiles & realizations
                $tempUserIds = array_unique(array_merge(
                    $input['createdUserIds'] ?? [],
                    \\App\\Models\\User::where('email', 'like', 'kpi.e2e.%@example.com')->pluck('id')->all()
                ));
                if (!empty($tempUserIds)) {
                    \\App\\Models\\Kpi\\KpiRewardOverride::whereIn('employee_user_id', $tempUserIds)->delete();
                    \\App\\Models\\Kpi\\KpiRealization::whereIn('employee_user_id', $tempUserIds)->delete();
                    \\App\\Models\\Kpi\\KpiEmployeeProfile::whereIn('user_id', $tempUserIds)->delete();
                    \\App\\Models\\User::whereIn('id', $tempUserIds)->delete();
                }

                // 2. Delete created overrides, realizations, revenue entries created during E2E
                if (!empty($input['createdOverrideIds'])) {
                    \\App\\Models\\Kpi\\KpiRewardOverride::whereIn('id', $input['createdOverrideIds'])->delete();
                }
                \\App\\Models\\Kpi\\KpiRewardOverride::where('reason', 'like', '%Uji E2E%')->orWhere('reason', 'like', '%uji E2E%')->delete();

                if ($snap['revenuesCount'] === 0) {
                    \\App\\Models\\Kpi\\KpiRevenueEntry::query()->delete();
                }
                if ($snap['realizationsCount'] === 0) {
                    \\App\\Models\\Kpi\\KpiRealization::query()->delete();
                }

                // 3. Delete temporary copied periods & created indicators
                $tempPeriodIds = array_unique(array_merge(
                    $input['createdPeriodIds'] ?? [],
                    \\App\\Models\\Kpi\\KpiPeriod::where('year', '>=', 2030)->pluck('id')->all()
                ));
                if (!empty($tempPeriodIds)) {
                    $indIds = \\App\\Models\\Kpi\\KpiIndicator::whereIn('period_id', $tempPeriodIds)->pluck('id')->all();
                    if (!empty($indIds)) {
                        \\App\\Models\\Kpi\\KpiIndicatorTarget::whereIn('indicator_id', $indIds)->delete();
                    }
                    \\App\\Models\\Kpi\\KpiDistributionShare::whereIn('period_id', $tempPeriodIds)->delete();
                    \\App\\Models\\Kpi\\KpiBeauticianFactor::whereIn('period_id', $tempPeriodIds)->delete();
                    \\App\\Models\\Kpi\\KpiPeriodParameter::whereIn('period_id', $tempPeriodIds)->delete();
                    \\App\\Models\\Kpi\\KpiIndicator::whereIn('period_id', $tempPeriodIds)->delete();
                    \\App\\Models\\Kpi\\KpiPeriod::whereIn('id', $tempPeriodIds)->delete();
                }

                $tempIndIds = array_unique(array_merge(
                    $input['createdIndicatorIds'] ?? [],
                    \\App\\Models\\Kpi\\KpiIndicator::where('name', 'like', '%Uji Indikator E2E%')->pluck('id')->all()
                ));
                if (!empty($tempIndIds)) {
                    \\App\\Models\\Kpi\\KpiIndicatorTarget::whereIn('indicator_id', $tempIndIds)->delete();
                    \\App\\Models\\Kpi\\KpiIndicator::whereIn('id', $tempIndIds)->delete();
                }

                // 4. Restore Period, Parameters, Shares, Factors, Units, Reward, Settings
                $p = \\App\\Models\\Kpi\\KpiPeriod::find($snap['period']['id']);
                if ($p) {
                    $p->update(['status' => \\App\\Enums\\Kpi\\PeriodStatus::BERJALAN]);

                    foreach ($snap['params'] as $k => $v) {
                        \\App\\Models\\Kpi\\KpiPeriodParameter::updateOrCreate(
                            ['period_id' => $p->id, 'key' => $k],
                            ['value' => $v]
                        );
                    }
                    foreach ($snap['shares'] as $s) {
                        \\App\\Models\\Kpi\\KpiDistributionShare::where('id', $s['id'])->update([
                            'share_percent' => $s['share_percent'],
                            'is_remainder' => $s['is_remainder'],
                        ]);
                    }
                    foreach ($snap['factors'] as $f) {
                        \\App\\Models\\Kpi\\KpiBeauticianFactor::where('id', $f['id'])->update([
                            'treatment_factor' => $f['treatment_factor'],
                            'infus_weight' => $f['infus_weight'],
                        ]);
                    }
                    app(\\App\\Services\\Kpi\\TargetResolver::class)->syncPeriodTargets($p->fresh());

                    $p->update([
                        'status' => $snap['period']['status'],
                        'active_quarter' => $snap['period']['active_quarter'],
                        'locked_at' => $snap['period']['locked_at'],
                        'set_at' => $snap['period']['set_at'],
                        'set_by' => $snap['period']['set_by'],
                    ]);
                }

                foreach ($snap['units'] as $u) {
                    \\App\\Models\\Kpi\\KpiUnit::find($u['id'])?->update([
                        'name' => $u['name'],
                        'head_title' => $u['head_title'],
                        'duties' => $u['duties'],
                    ]);
                }

                if ($snap['rewardParam']) {
                    \\App\\Models\\Kpi\\KpiRewardParameter::where('id', $snap['rewardParam']['id'])->update([
                        'bonus_percent_revenue' => $snap['rewardParam']['bonus_percent_revenue'],
                        'bonus_percent_excess' => $snap['rewardParam']['bonus_percent_excess'],
                        'min_unit_score' => $snap['rewardParam']['min_unit_score'],
                        'partial_share' => $snap['rewardParam']['partial_share'],
                    ]);
                }
                foreach ($snap['rewardPositions'] as $rp) {
                    \\App\\Models\\Kpi\\KpiRewardPosition::where('id', $rp['id'])->update([
                        'allowance_cap_idr' => $rp['allowance_cap_idr'],
                        'bonus_points' => $rp['bonus_points'],
                    ]);
                }
                foreach ($snap['settings'] as $st) {
                    \\App\\Models\\Kpi\\KpiSetting::updateOrCreate(['key' => $st['key']], ['value' => $st['value']]);
                }

                \\App\\Models\\Kpi\\KpiActivityLog::where('id', '>', (int) $snap['maxLogId'])->delete();

                echo json_encode(['restored' => true]);
                `,
                baseline
            );
        } catch (err) {
            console.warn('KPI E2E cleanup warning:', err.message);
        }
    });

    test('KPI-01: Matriks Otorisasi RBAC 4 Peran & Proteksi Anti-Spoof Lintas Unit', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        // 1. Customer ditolak 403 di /kpi
        await switchRole(page, 'customertest@example.com');
        const custKpi = await page.goto('/kpi', { waitUntil: 'domcontentloaded' });
        expect(custKpi?.status()).toBe(403);

        // 2. Admin backoffice biasa ditolak 403 di seluruh modul KPI
        await switchRole(page, 'admin@example.com');
        for (const r of ['/kpi', '/kpi/lembar', '/kpi/kelola/periode']) {
            const resp = await page.goto(r, { waitUntil: 'domcontentloaded' });
            expect(resp?.status(), `Admin expected 403 on ${r}`).toBe(403);
        }

        // 3. Karyawan KPI (budi@example.com -> U1) akses rute miliknya = 200, rute owner & /admin = 403
        await switchRole(page, 'budi@example.com');
        for (const r of ['/kpi', '/kpi/lembar', '/kpi/pendapatan', '/kpi/reward']) {
            await visitAndAssertClean(page, r);
        }
        for (const ownerUrl of ['/kpi/kelola/verifikasi', '/kpi/kelola/monitoring', '/kpi/kelola/rekap', '/kpi/kelola/reward', '/admin']) {
            const resp = await page.goto(ownerUrl, { waitUntil: 'domcontentloaded' });
            expect(resp?.status(), `Karyawan expected 403 on ${ownerUrl}`).toBe(403);
        }

        // 4. Anti-Spoof POST lintas unit: Budi (U1) coba kirim indikator U3 ke /kpi/lembar/draft & unit U3 ke /kpi/pendapatan
        await page.goto('/kpi/lembar', { waitUntil: 'domcontentloaded' });
        const csrf = await page.locator('input[name="_token"]').first().inputValue();
        const spoofs = runPhpJson(`
            $u3 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U3')->firstOrFail();
            $u3Ind = \\App\\Models\\Kpi\\KpiIndicator::where('unit_id', $u3->id)->firstOrFail();
            echo json_encode(['u3_id' => $u3->id, 'u3_ind_id' => $u3Ind->id, 'period_id' => $u3Ind->period_id]);
        `);

        const sheetSpoof = await requestInPage(page, '/kpi/lembar/draft', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-TOKEN': csrf,
            },
            body: new URLSearchParams({
                period_id: String(spoofs.period_id),
                quarter: '1',
                [`realizations[${spoofs.u3_ind_id}]`]: '99',
            }).toString(),
        });
        expect(sheetSpoof.status).toBe(403);

        const revSpoof = await requestInPage(page, '/kpi/pendapatan', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-TOKEN': csrf,
            },
            body: new URLSearchParams({
                period_id: String(spoofs.period_id),
                unit_id: String(spoofs.u3_id),
                'entries[0][source_code]': 'FRONT_OFFICE',
                'entries[0][month]': '1',
                'entries[0][amount_idr]': '10000000',
            }).toString(),
        });
        expect(revSpoof.status).toBe(403);

        expect(pageErrors).toEqual([]);
    });

    test('KPI-02: Manajemen Akun Karyawan KPI & Alur Wajib Ganti Kata Sandi Awal (/kpi/password)', async ({ page }) => {
        test.setTimeout(180_000);
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);
        const empEmail = `kpi.e2e.${suffix}@example.com`;
        const empName = `Beautician Uji E2E ${suffix}`;

        const ids = runPhpJson(`
            echo json_encode([
                'u1_id' => \\App\\Models\\Kpi\\KpiUnit::where('code', 'U1')->firstOrFail()->id,
                'u2_id' => \\App\\Models\\Kpi\\KpiUnit::where('code', 'U2')->firstOrFail()->id,
            ]);
        `);

        await switchRole(page, 'owner@example.com');
        await visitAndAssertClean(page, '/kpi/kelola/karyawan');

        // 1. Buka Modal Tambah Karyawan: cek kondisional dropdown Kualifikasi (U1 tersembunyi, U2 tampil)
        await page.locator('button:has-text("Tambah Karyawan Baru")').click();
        const empForm = page.locator('form[method="POST"][action$="/kpi/kelola/karyawan"]').first();
        await expect(empForm).toBeVisible();

        await empForm.locator('select[name="unit_id"]').selectOption(String(ids.u1_id));
        await expect(empForm.locator('select[name="qualification"]')).toBeHidden();

        await empForm.locator('select[name="unit_id"]').selectOption(String(ids.u2_id));
        await expect(empForm.locator('select[name="qualification"]')).toBeVisible();

        // Buat akun U2 Perawat/Bidan
        await empForm.locator('input[name="name"]').fill(empName);
        await empForm.locator('input[name="email"]').fill(empEmail);
        await empForm.locator('input[name="phone"]').fill('08123450001');
        await empForm.locator('input[name="position"]').fill('Terapis Infus Uji');
        await empForm.locator('select[name="qualification"]').selectOption('perawat_bidan');
        await empForm.locator('button:has-text("Simpan Akun Karyawan")').click();
        await page.waitForLoadState('domcontentloaded');

        // Ambil temp_password dari session banner di halaman!
        await expect(page.locator('text=Kata Sandi Sementara Berhasil Dibuat')).toBeVisible();
        const createdEmp = runPhpJson(`
            $u = \\App\\Models\\User::where('email', $input['email'])->firstOrFail();
            echo json_encode(['id' => $u->id, 'must_change' => (bool) $u->must_change_password]);
        `, { email: empEmail });
        baseline.createdUserIds.push(createdEmp.id);
        expect(createdEmp.must_change).toBe(true);

        // Tangkap kode temp_password langsung dari banner kuning
        const tempPassword = (await page.locator('div.font-mono.select-all').first().innerText()).trim();
        expect(tempPassword.length).toBe(10);

        // 2. Login sebagai akun baru -> redirect paksa ke /kpi/password!
        await switchRole(page, empEmail, tempPassword);
        await expect(page).toHaveURL(/\/kpi\/password/);

        // Coba bypass akses /kpi/lembar sebelum ganti password -> paksa redirect kembali ke /kpi/password
        await page.goto('/kpi/lembar', { waitUntil: 'domcontentloaded' });
        await expect(page).toHaveURL(/\/kpi\/password/);

        // Uji validasi gagal (password < 8)
        await page.locator('#current_password').fill(tempPassword);
        await page.locator('#password').fill('123');
        await page.locator('#password_confirmation').fill('123');
        await page.locator('button:has-text("Simpan Password & Masuk ke Modul KPI")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('minimal 8 karakter');

        // Ganti password valid -> redirect ke /kpi & boleh buka /kpi/lembar
        await page.locator('#current_password').fill(tempPassword);
        await page.locator('#password').fill('PasswordBaru123!');
        await page.locator('#password_confirmation').fill('PasswordBaru123!');
        await page.locator('button:has-text("Simpan Password & Masuk ke Modul KPI")').click();
        await page.waitForURL(/\/kpi$/);

        await visitAndAssertClean(page, '/kpi/lembar');
        await expect(page.locator('h1')).toContainText(empName);

        // 3. Login Owner -> uji Toggle Status (Nonaktifkan) & Reset Password via UI
        await switchRole(page, 'owner@example.com');
        await page.goto(`/kpi/kelola/karyawan?search=${encodeURIComponent(empEmail)}`, { waitUntil: 'domcontentloaded' });
        const empRow = page.locator('tr', { hasText: empEmail }).first();
        await expect(empRow).toBeVisible();

        page.once('dialog', (d) => d.accept());
        await empRow.locator(`form[action$="/kpi/kelola/karyawan/${createdEmp.id}/toggle"] button[type="submit"]`).click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('tr', { hasText: empEmail }).first()).toContainText('Nonaktif');

        page.once('dialog', (d) => d.accept());
        await page.locator('tr', { hasText: empEmail }).first()
            .locator(`form[action$="/kpi/kelola/karyawan/${createdEmp.id}/reset-password"] button[type="submit"]`).click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('text=Kata Sandi Sementara Berhasil Dibuat')).toBeVisible();

        expect(pageErrors).toEqual([]);
    });

    test('KPI-03, KPI-04, & KPI-05: Beranda & Notifikasi Tolak, Parameter Asumsi Derived (#1,#2,#8,#9), Lock/Unlock/Copy Periode', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        // --- KPI-03: Banner Penolakan di Beranda Karyawan ---
        const budiInd = runPhpJson(`
            $u1 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U1')->firstOrFail();
            $ind = \\App\\Models\\Kpi\\KpiIndicator::where('unit_id', $u1->id)->where('number', 2)->firstOrFail();
            $real = \\App\\Models\\Kpi\\KpiRealization::updateOrCreate(
                ['indicator_id' => $ind->id, 'quarter' => 1, 'employee_user_id' => null],
                ['value' => 100, 'status' => 'ditolak', 'reject_reason' => 'Bukti kunjungan uji E2E belum dilampirkan', 'input_by' => 13]
            );
            echo json_encode(['real_id' => $real->id]);
        `);

        await switchRole(page, 'budi@example.com');
        await visitAndAssertClean(page, '/kpi');
        await expect(page.locator('text=Perhatian: Terdapat 1 Realisasi Indikator Ditolak oleh Owner')).toBeVisible();
        await expect(page.locator('text=Bukti kunjungan uji E2E belum dilampirkan')).toBeVisible();
        await expect(page.locator('a:has-text("Perbaiki Realisasi")')).toHaveAttribute('href', /\/kpi\/lembar/);

        // Bersihkan realization uji KPI-03
        runPhpJson(`\\App\\Models\\Kpi\\KpiRealization::where('id', $input['id'])->delete(); echo json_encode(['ok' => true]);`, { id: budiInd.real_id });

        // --- KPI-04: Parameter Asumsi Periode & Rumus Derived (#1, #2, #8, #9) ---
        await switchRole(page, 'owner@example.com');
        await visitAndAssertClean(page, '/kpi/kelola/periode');

        // Peringatan skala > 50.000 muncul secara real-time di Alpine
        await page.locator('#rev_last').fill('60000');
        await expect(page.locator('text=Nilai terlalu besar (>50.000)')).toBeVisible();

        // Isi parameter bersih & mudah dihitung exact
        await page.locator('#rev_last').fill('1000');
        await page.locator('#rev_q1').fill('250');
        await page.locator('#rev_growth').fill('0.20');
        await page.locator('#vis_last').fill('4000');
        await page.locator('#vis_growth').fill('0.25');
        await page.locator('#pat_last').fill('1000');
        await page.locator('#pat_growth').fill('0.20');

        const paramForm = page.locator('form[action*="/kpi/kelola/periode/"]').filter({ has: page.locator('#rev_last') }).first();
        await paramForm.locator('input[name="cumulative_share_q1"]').fill('0.20');
        await paramForm.locator('input[name="cumulative_share_q2"]').fill('0.45');
        await paramForm.locator('input[name="cumulative_share_q3"]').fill('0.70');
        await paramForm.locator('input[name="cumulative_share_q4"]').fill('1.00');
        await paramForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        const derivedDb = runPhpJson(`
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            $getTargets = function($num) use ($p) {
                $ind = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)
                    ->where('scope', 'clinic')->where('number', $num)->firstOrFail();
                return $ind->targets->pluck('value', 'quarter')->map(fn($v) => (float) $v)->toArray();
            };
            echo json_encode([
                'period_id' => $p->id,
                'ind1' => $getTargets(1),
                'ind2' => $getTargets(2),
                'ind8' => $getTargets(8),
                'ind9' => $getTargets(9),
            ]);
        `);
        expect(derivedDb.ind1[1]).toBe(250);
        expect(derivedDb.ind1[2]).toBe(550);
        expect(derivedDb.ind1[3]).toBe(910);
        expect(derivedDb.ind1[4]).toBe(1342);
        expect(derivedDb.ind2[1]).toBe(0.342);
        expect(derivedDb.ind8[1]).toBe(1000);
        expect(derivedDb.ind8[2]).toBe(2250);
        expect(derivedDb.ind8[3]).toBe(3500);
        expect(derivedDb.ind8[4]).toBe(5000);
        expect(derivedDb.ind9[1]).toBe(240);
        expect(derivedDb.ind9[4]).toBe(1200);

        // --- Ubah TW dinilai ---
        await page.locator('#tw-select').selectOption('2');
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('#tw-select')).toHaveValue('2');
        await page.locator('#tw-select').selectOption('1');
        await page.waitForLoadState('domcontentloaded');

        // --- KPI-05: Lock & Unlock & Copy Periode ---
        // 1. Uji penolakan Lock bila ada lembar yang total bobot != 100%
        const u1Extra = runPhpJson(`
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            $u1 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U1')->firstOrFail();
            $ind = \\App\\Models\\Kpi\\KpiIndicator::create([
                'period_id' => $p->id, 'scope' => 'unit', 'unit_id' => $u1->id,
                'qualification_scope' => 'all', 'number' => 98, 'name' => 'Uji Indikator E2E Bobot Invalid',
                'uom' => '%', 'nature' => 'cumulative', 'direction' => 'higher', 'weight' => 0.10, 'is_active' => true,
            ]);
            echo json_encode(['id' => $ind->id]);
        `);
        baseline.createdIndicatorIds.push(u1Extra.id);

        await page.goto('/kpi/kelola/periode', { waitUntil: 'domcontentloaded' });
        const lockBtnDisabled = page.locator(`form[action$="/kpi/kelola/periode/${derivedDb.period_id}/lock"] button[type="submit"]`);
        await expect(lockBtnDisabled).toBeDisabled();

        // Hapus indikator bobot ekstra -> total bobot kembali 100% -> kini tombol Lock aktif!
        runPhpJson(`\\App\\Models\\Kpi\\KpiIndicator::where('id', $input['id'])->delete(); echo json_encode(['ok' => true]);`, { id: u1Extra.id });
        await page.goto('/kpi/kelola/periode', { waitUntil: 'domcontentloaded' });

        page.once('dialog', (d) => d.accept());
        await page.locator(`form[action$="/kpi/kelola/periode/${derivedDb.period_id}/lock"] button[type="submit"]`).click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('text=Status: Ditetapkan')).toBeVisible();

        // Verifikasi saat terkunci: simpan parameter & simpan draf ditolak!
        const csrf = await page.locator('input[name="_token"]').first().inputValue();
        const lockedRevResp = await requestInPage(page, `/kpi/kelola/periode/${derivedDb.period_id}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrf },
            body: new URLSearchParams({
                _method: 'PUT',
                revenue_last_year_million: '1300',
                target_revenue_q1_million: '330',
                target_revenue_growth_per_quarter: '0.1',
                visits_last_year: '6000',
                target_visits_growth: '0.15',
                new_patients_last_year: '1500',
                target_new_patients_growth: '0.2',
                cumulative_share_q1: '0.23',
                cumulative_share_q2: '0.48',
                cumulative_share_q3: '0.73',
                cumulative_share_q4: '1',
            }).toString(),
        });
        expect(lockedRevResp.body).toContain('terkunci');

        // Buka Kunci dengan alasan >= 5 karakter
        await page.locator('button:has-text("Buka Kunci Periode")').click();
        const unlockForm = page.locator(`form[action$="/kpi/kelola/periode/${derivedDb.period_id}/unlock"]`).first();
        await expect(unlockForm).toBeVisible();
        await unlockForm.locator('#unlock_reason').fill('Koreksi pengujian E2E selesai');
        await unlockForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('text=Status: Berjalan')).toBeVisible();

        // Uji Salin Indikator ke Periode baru 2035 (copyPrevious)
        const targetPeriod = runPhpJson(`
            $newP = \\App\\Models\\Kpi\\KpiPeriod::create([
                'year' => 2035,
                'label' => 'Periode Uji Copy 2035',
                'status' => \\App\\Enums\\Kpi\\PeriodStatus::DRAFT,
                'active_quarter' => 1,
            ]);
            echo json_encode(['id' => $newP->id]);
        `);
        baseline.createdPeriodIds.push(targetPeriod.id);

        await page.goto(`/kpi/kelola/periode?period_id=${targetPeriod.id}`, { waitUntil: 'domcontentloaded' });
        await page.locator('button:has-text("Salin Indikator Lalu")').click();
        const copyForm = page.locator(`form[action$="/kpi/kelola/periode/${targetPeriod.id}/copy"]`).first();
        await copyForm.locator('#from_period_select').selectOption(String(derivedDb.period_id));
        await copyForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');

        const copiedCheck = runPhpJson(`
            $pid = $input['id'];
            echo json_encode([
                'ind_count' => \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $pid)->count(),
                'share_count' => \\App\\Models\\Kpi\\KpiDistributionShare::where('period_id', $pid)->count(),
                'factor_count' => \\App\\Models\\Kpi\\KpiBeauticianFactor::where('period_id', $pid)->count(),
            ]);
        `, { id: targetPeriod.id });
        expect(copiedCheck.ind_count).toBeGreaterThanOrEqual(100);
        expect(copiedCheck.share_count).toBeGreaterThanOrEqual(10);
        expect(copiedCheck.factor_count).toBe(2);

        expect(pageErrors).toEqual([]);
    });

    test('KPI-06, KPI-07, KPI-08, & KPI-09: Master Unit, Indikator 5 Mode + Bobot 100%, Distribusi Share Remainder, & Faktor Beautician U2', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        await switchRole(page, 'owner@example.com');

        // --- KPI-06: Kelola Master Unit (U5) ---
        await visitAndAssertClean(page, '/kpi/kelola/unit');
        const u5Id = runPhpJson(`echo json_encode(['id' => \\App\\Models\\Kpi\\KpiUnit::where('code', 'U5')->firstOrFail()->id]);`).id;
        await page.locator('button', { hasText: 'U5' }).first().click();
        const u5Form = page.locator(`form[action$="/kpi/kelola/unit/${u5Id}"]`).first();
        await expect(u5Form).toBeVisible();
        await u5Form.locator('input[name="head_title"]').fill('PJ Farmasi Uji E2E');
        await u5Form.locator('button:has-text("Tambah Butir")').click();
        await u5Form.locator('input[name="duties[]"]').last().fill('Audit Stok FEFO Mingguan Uji E2E');
        await u5Form.locator('button:has-text("Simpan Data Unit U5")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('berhasil diperbarui');

        // --- KPI-07: Kelola Master Indikator (5 mode readonly/manual, Tambah #99, Toggle Nonaktif, Hapus) ---
        await visitAndAssertClean(page, '/kpi/kelola/indikator?sheet=clinic');
        // Edit Klinik #1 (mode derived) -> input target harus readonly
        const rowClinic1 = page.locator('tr', { hasText: 'Pendapatan Total Klinik' }).first();
        await rowClinic1.locator('button[title="Ubah Indikator"]').click();
        const indModalForm = page.locator('form[method="POST"][action*="/kpi/kelola/indikator"]').filter({ has: page.locator('input[name="number"]') }).first();
        await expect(indModalForm).toBeVisible();
        await expect(indModalForm.locator('input[name="targets[1]"]')).toHaveAttribute('readonly', /^(readonly|)$/);
        await expect(indModalForm).toContainText('Otomatis dihitung sistem');
        await indModalForm.locator('select[name="target_modes[1]"]').selectOption('manual');
        await expect(indModalForm.locator('input[name="targets[1]"]')).not.toHaveAttribute('readonly', /.*/);
        await indModalForm.locator('button:has-text("Batal")').click();

        // Pindah ke Unit U1 -> Tambah Indikator #99 berbobot 0.05 -> Bobot U1 menjadi 105% (Periksa: harus 100%)
        const u1Id = runPhpJson(`echo json_encode(['id' => \\App\\Models\\Kpi\\KpiUnit::where('code', 'U1')->firstOrFail()->id]);`).id;
        await visitAndAssertClean(page, `/kpi/kelola/indikator?sheet=unit_${u1Id}`);
        await page.locator('button:has-text("Tambah Indikator")').click();
        const addIndForm = page.locator('form[method="POST"][action$="/kpi/kelola/indikator"]').filter({ has: page.locator('input[name="number"]') }).first();
        await addIndForm.locator('input[name="number"]').fill('99');
        await addIndForm.locator('input[name="name"]').fill('Uji Indikator E2E Sementara');
        await addIndForm.locator('input[name="uom"]').fill('%');
        await addIndForm.locator('input[name="weight"]').fill('0.05');
        await addIndForm.locator('input[name="targets[1]"]').fill('100');
        await addIndForm.locator('button:has-text("Simpan Indikator")').click();
        await page.waitForLoadState('domcontentloaded');

        await expect(page.locator('body')).toContainText('105%');
        await expect(page.locator('body')).toContainText('Periksa: harus 100%');

        const createdInd99 = runPhpJson(`
            $ind = \\App\\Models\\Kpi\\KpiIndicator::where('name', 'Uji Indikator E2E Sementara')->firstOrFail();
            echo json_encode(['id' => $ind->id]);
        `);
        baseline.createdIndicatorIds.push(createdInd99.id);

        // Toggle Nonaktif indikator #99 -> Total bobot kembali OK (100%)
        await page.locator(`form[action$="/kpi/kelola/indikator/${createdInd99.id}/toggle"] button[type="submit"]`).first().click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('OK (100%)');

        // Hapus indikator #99 via UI
        page.once('dialog', (d) => d.accept());
        await page.locator(`form[action$="/kpi/kelola/indikator/${createdInd99.id}"] button[type="submit"]`).first().click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('text=Uji Indikator E2E Sementara')).toHaveCount(0);

        // --- KPI-08 & KPI-09: Distribusi Porsi Klinik ke Unit (Share + Remainder) & Faktor Beautician ---
        // Pastikan asumsi parameter awal 2027 aktif agar Clinic #1 TW1 = 330 Juta
        runPhpJson(`
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            foreach ($input['params'] as $k => $v) {
                \\App\\Models\\Kpi\\KpiPeriodParameter::updateOrCreate(['period_id' => $p->id, 'key' => $k], ['value' => $v]);
            }
            app(\\App\\Services\\Kpi\\TargetResolver::class)->syncPeriodTargets($p);
            echo json_encode(['ok' => true]);
        `, { params: baseline.snapshot.params });

        await visitAndAssertClean(page, '/kpi/kelola/distribusi');
        await expect(page.locator('text=Penampung sisa').first()).toBeVisible();
        await expect(page.locator('text=Sesuai target klinik (').first()).toBeVisible();

        // Simpan Distribusi Share (verifikasi sinkronisasi jumlah total unit == target klinik)
        await page.locator('button:has-text("Simpan Perubahan Porsi Distribusi")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('text=Persentase distribusi target klinik berhasil diperbarui')).toBeVisible();

        // Buat 2 Perawat/Bidan + 1 Non-Medis U2 sementara untuk menguji exact math KPI-09 (2 * 0.90 + 1 * 1.00 = 2.80)
        const u2TargetsCheck = runPhpJson(`
            $u2 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U2')->firstOrFail();
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();

            // Set Target Unit U2 #1 (Treatment) TW1 = 140 Juta, #2 (Infus) TW1 = 60 Juta sementara lewat mode share check via sync
            // Cukup tambah 2 Perawat/Bidan + 1 Non-Medis aktif dan jalankan simpan Faktor Beautician di UI
            $mkUser = function($name, $email, $qual) use ($u2) {
                $u = \\App\\Models\\User::create([
                    'name' => $name, 'email' => $email, 'password' => bcrypt('password'),
                    'role' => 'karyawan', 'status' => 'active', 'must_change_password' => false,
                ]);
                \\App\\Models\\Kpi\\KpiEmployeeProfile::create([
                    'user_id' => $u->id, 'unit_id' => $u2->id, 'position' => 'Beautician',
                    'qualification' => $qual, 'is_unit_head' => false, 'is_active' => true,
                ]);
                return $u->id;
            };
            $pb1 = $mkUser('Uji PB 1', 'kpi.e2e.pb1@example.com', 'perawat_bidan');
            $pb2 = $mkUser('Uji PB 2', 'kpi.e2e.pb2@example.com', 'perawat_bidan');
            $nm1 = $mkUser('Uji NM 1', 'kpi.e2e.nm1@example.com', 'non_medis');

            $u2Ind1 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('unit_id', $u2->id)->where('number', 1)->firstOrFail();
            $u2Ind2 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('unit_id', $u2->id)->where('number', 2)->firstOrFail();
            $u2Ind1Val = (float) $u2Ind1->targets->firstWhere('quarter', 1)->value;
            $u2Ind2Val = (float) $u2Ind2->targets->firstWhere('quarter', 1)->value;

            echo json_encode([
                'user_ids' => [$pb1, $pb2, $nm1],
                'u2_ind1_q1' => $u2Ind1Val,
                'u2_ind2_q1' => $u2Ind2Val,
            ]);
        `);
        baseline.createdUserIds.push(...u2TargetsCheck.user_ids);

        // Klik "Simpan Faktor Beautician" di UI (/kpi/kelola/distribusi)
        await page.locator('button:has-text("Simpan Faktor Beautician")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('text=Faktor pembagian target Beautician berhasil disimpan')).toBeVisible();

        const indBeautyTargets = runPhpJson(`
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            $getIndVal = function($num, $qual) use ($p) {
                $ind = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)
                    ->where('scope', 'individual')
                    ->where('number', $num)
                    ->where('qualification_scope', $qual)
                    ->firstOrFail();
                $val = $ind->targets->firstWhere('quarter', 1)?->value;
                return $val !== null ? (float) $val : null;
            };
            echo json_encode([
                'pb_t1' => $getIndVal(1, 'perawat_bidan'),
                'nm_t1' => $getIndVal(1, 'non_medis'),
                'pb_infus2' => $getIndVal(2, 'perawat_bidan'),
                'nm_infus2' => $getIndVal(2, 'non_medis'),
                'nm_ktd10' => $getIndVal(10, 'non_medis'),
                'nm_sop11' => $getIndVal(11, 'non_medis'),
            ]);
        `);

        const expectedPb1 = Number((u2TargetsCheck.u2_ind1_q1 * (0.90 / 2.80)).toFixed(4));
        const expectedNm1 = Number((u2TargetsCheck.u2_ind1_q1 * (1.00 / 2.80)).toFixed(4));
        const expectedPbInfus = Number((u2TargetsCheck.u2_ind2_q1 * (1.00 / 2.00)).toFixed(4));

        expect(indBeautyTargets.pb_t1).toBeCloseTo(expectedPb1, 3);
        expect(indBeautyTargets.nm_t1).toBeCloseTo(expectedNm1, 3);
        expect(indBeautyTargets.pb_infus2).toBeCloseTo(expectedPbInfus, 3);
        expect(indBeautyTargets.nm_infus2).toBeNull();
        expect(indBeautyTargets.nm_ktd10).toBeNull();
        expect(indBeautyTargets.nm_sop11).toBeNull();
        expect(pageErrors).toEqual([]);
    });

    test('KPI-10, KPI-11, & KPI-12: Auto-Sync Pendapatan 5 Kode Sumber + Readonly Anti-Tamper, Lembar KPI + Skala Juta Rp, & 5 Aksi Verifikasi Owner', async ({ page }) => {
        test.setTimeout(240_000);
        const pageErrors = trackPageErrors(page);
        const suffix = Date.now().toString().slice(-6);

        // Siapkan karyawan Uji U5 (tidak punya pendapatan), karyawan Uji U3 (FO), dan karyawan Uji U2 Non-Medis
        const setup = runPhpJson(`
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            $u2 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U2')->firstOrFail();
            $u3 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U3')->firstOrFail();
            $u5 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U5')->firstOrFail();

            $mkStaff = function($name, $email, $unitId, $qual = null) {
                $u = \\App\\Models\\User::create([
                    'name' => $name, 'email' => $email, 'password' => bcrypt('password'),
                    'role' => 'karyawan', 'status' => 'active', 'must_change_password' => false,
                ]);
                \\App\\Models\\Kpi\\KpiEmployeeProfile::create([
                    'user_id' => $u->id, 'unit_id' => $unitId, 'position' => 'Staf Uji E2E',
                    'qualification' => $qual, 'is_unit_head' => false, 'is_active' => true,
                ]);
                return $u->id;
            };

            $u5UserId = $mkStaff('Staf U5 Uji', "kpi.e2e.u5.{$input['suffix']}@example.com", $u5->id);
            $u3UserId = $mkStaff('Staf U3 Uji', "kpi.e2e.u3.{$input['suffix']}@example.com", $u3->id);
            $nmUserId = $mkStaff('Staf NM Uji', "kpi.e2e.nm.{$input['suffix']}@example.com", $u2->id, 'non_medis');

            $u2Ind1 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('unit_id', $u2->id)->where('number', 1)->firstOrFail();
            $u2Ind2 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('unit_id', $u2->id)->where('number', 2)->firstOrFail();

            $u3Inds = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('unit_id', $u3->id)->orderBy('number')->get();
            $nmInd1 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('scope', 'individual')->where('qualification_scope', 'non_medis')->where('number', 1)->firstOrFail();
            $nmInd5 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('scope', 'individual')->where('qualification_scope', 'non_medis')->where('number', 5)->firstOrFail();

            echo json_encode([
                'period_id' => $p->id,
                'u2_id' => $u2->id,
                'u3_id' => $u3->id,
                'u5_email' => "kpi.e2e.u5.{$input['suffix']}@example.com",
                'u3_email' => "kpi.e2e.u3.{$input['suffix']}@example.com",
                'nm_email' => "kpi.e2e.nm.{$input['suffix']}@example.com",
                'user_ids' => [$u5UserId, $u3UserId, $nmUserId],
                'u2_ind1_id' => $u2Ind1->id,
                'u2_ind2_id' => $u2Ind2->id,
                'u3_ind2_id' => $u3Inds->firstWhere('number', 2)->id,
                'u3_ind3_id' => $u3Inds->firstWhere('number', 3)->id,
                'u3_ind5_id' => $u3Inds->firstWhere('number', 5)->id,
                'u3_ind8_id' => $u3Inds->firstWhere('number', 8)->id,
                'nm_ind1_id' => $nmInd1->id,
                'nm_ind5_id' => $nmInd5->id,
            ]);
        `, { suffix });
        baseline.createdUserIds.push(...setup.user_ids);

        // --- KPI-10 A: Unit U5 tidak punya modul pendapatan ---
        await switchRole(page, setup.u5_email);
        await visitAndAssertClean(page, '/kpi/pendapatan');
        await expect(page.locator('text=Tidak Ada Modul Pendapatan untuk Unit Ini')).toBeVisible();

        // --- KPI-10 B: Owner isi 2 sumber Unit U2 (BEAUTICIAN = 75 Jt, INFUS = 30 Jt) -> Auto-Sync ke U2 #1 & U2 #2 ---
        await switchRole(page, 'owner@example.com');
        await visitAndAssertClean(page, `/kpi/pendapatan?unit_id=${setup.u2_id}`);
        await page.locator('input[name="entries[BEAUTICIAN_1][amount_idr]"]').fill('20000000'); // BEAUTICIAN Jan
        await page.locator('input[name="entries[BEAUTICIAN_2][amount_idr]"]').fill('25000000'); // BEAUTICIAN Feb
        await page.locator('input[name="entries[BEAUTICIAN_3][amount_idr]"]').fill('30000000'); // BEAUTICIAN Mar -> 75 Jt
        await page.locator('input[name="entries[INFUS_1][amount_idr]"]').fill('10000000'); // INFUS Jan
        await page.locator('input[name="entries[INFUS_2][amount_idr]"]').fill('15000000'); // INFUS Feb
        await page.locator('input[name="entries[INFUS_3][amount_idr]"]').fill('5000000'); // INFUS Mar -> 30 Jt
        await page.locator('button[type="submit"]:has-text("Simpan & Sinkronkan ke Lembar KPI")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('disinkronkan otomatis ke indikator KPI unit');

        // Verifikasi Lembar Unit U2 menampilkan nilai readonly 75 & 30 + Anti-Tamper
        await visitAndAssertClean(page, `/kpi/lembar?unit_id=${setup.u2_id}`);
        const u2Input1 = page.locator(`form#sheet-form table input[name="realizations[${setup.u2_ind1_id}]"]`);
        const u2Input2 = page.locator(`form#sheet-form table input[name="realizations[${setup.u2_ind2_id}]"]`);
        await expect(u2Input1).toHaveValue('75');
        await expect(u2Input2).toHaveValue('30');
        await expect(u2Input1).toHaveAttribute('readonly', /^(readonly|)$/);
        await expect(u2Input2).toHaveAttribute('readonly', /^(readonly|)$/);

        // Anti-tamper POST /kpi/lembar/draft menyuntikkan nilai palsu 9999 -> wajib tetap 75!
        const csrfOwner = await page.locator('input[name="_token"]').first().inputValue();
        await requestInPage(page, '/kpi/lembar/draft', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrfOwner },
            body: new URLSearchParams({
                period_id: String(setup.period_id),
                quarter: '1',
                [`realizations[${setup.u2_ind1_id}]`]: '9999',
            }).toString(),
        });
        const revVerify = runPhpJson(`
            $r = \\App\\Models\\Kpi\\KpiRealization::where('indicator_id', $input['id'])->where('quarter', 1)->first();
            echo json_encode(['val' => (float) $r->value]);
        `, { id: setup.u2_ind1_id });
        expect(revVerify.val).toBe(75);

        // --- KPI-11: Pengisian Lembar KPI (Beautician Non-Medis & FO Unit U3) ---
        await switchRole(page, setup.nm_email);
        await visitAndAssertClean(page, '/kpi/lembar');

        // Cek TW 2 terkunci saat activeQuarter = 1
        await page.locator('button:has-text("TW 2")').click();
        await expect(page.locator('button[form="sheet-form"]:has-text("Simpan Draf")')).toBeDisabled();
        await page.locator('button:has-text("TW 1")').click();

        // Uji warning skala Juta Rp (ketik 50000000 pada #1 Individu)
        const nmInput1 = page.locator(`form#sheet-form table input[name="realizations[${setup.nm_ind1_id}]"]`);
        await nmInput1.fill('50000000');
        await expect(page.locator('text=Ketik angka dalam Juta')).toBeVisible();
        await nmInput1.fill('50');
        await page.locator(`form#sheet-form table input[name="realizations[${setup.nm_ind5_id}]"]`).fill('320');
        await page.locator('button[form="sheet-form"]:has-text("Simpan Draf")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('text=Draf realisasi Triwulan 1 berhasil disimpan')).toBeVisible();

        // Ajukan Semua -> status menjadi DIAJUKAN & input disabled
        page.once('dialog', (d) => d.accept());
        await page.locator('button:has-text("Ajukan Semua")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(nmInput1).toBeDisabled();

        // Sekarang login sebagai Staf U3, isi 4 indikator dan Ajukan Semua untuk diuji 5 aksi verifikasi Owner!
        await switchRole(page, setup.u3_email);
        await page.goto('/kpi/lembar', { waitUntil: 'domcontentloaded' });
        await page.locator(`form#sheet-form table input[name="realizations[${setup.u3_ind2_id}]"]`).fill('0.25');
        await page.locator(`form#sheet-form table input[name="realizations[${setup.u3_ind3_id}]"]`).fill('1.00');
        await page.locator(`form#sheet-form table input[name="realizations[${setup.u3_ind5_id}]"]`).fill('166');
        await page.locator(`form#sheet-form table input[name="realizations[${setup.u3_ind8_id}]"]`).fill('15');
        await page.locator('button[form="sheet-form"]:has-text("Simpan Draf")').click();
        await page.waitForLoadState('domcontentloaded');
        page.once('dialog', (d) => d.accept());
        await page.locator('button:has-text("Ajukan Semua")').click();
        await page.waitForLoadState('domcontentloaded');

        // --- KPI-12: 5 Aksi Verifikasi Owner ---
        await switchRole(page, 'owner@example.com');
        await visitAndAssertClean(page, '/kpi/kelola/verifikasi');

        const u3Reals = runPhpJson(`
            $getId = fn($indId) => \\App\\Models\\Kpi\\KpiRealization::where('indicator_id', $indId)->where('quarter', 1)->firstOrFail()->id;
            echo json_encode([
                'r2' => $getId($input['u3_ind2_id']),
                'r3' => $getId($input['u3_ind3_id']),
                'r5' => $getId($input['u3_ind5_id']),
                'r8' => $getId($input['u3_ind8_id']),
            ]);
        `, setup);

        // Aksi 1: Approve #2 (r2)
        await page.locator(`form[action$="/kpi/kelola/verifikasi/${u3Reals.r2}/approve"] button[type="submit"]`).click();
        await page.waitForLoadState('domcontentloaded');

        // Aksi 2: Reject #3 (r3) dengan alasan wajib (scoped ke baris r3 milik U3)
        const rowR3 = page.locator('tr', { has: page.locator(`form[action$="/kpi/kelola/verifikasi/${u3Reals.r3}/approve"]`) }).first();
        await rowR3.locator('button[title="Tolak Pengajuan Realisasi"]').click();
        await page.locator('#reject_reason').fill('Kas belum dilampirkan pada rekap harian');
        await page.locator('button:has-text("Konfirmasi Tolak")').click();
        await page.waitForLoadState('domcontentloaded');

        // Aksi 3: Correct #5 (r5) -> ubah menjadi 180 (scoped ke baris r5 milik U3 agar tidak bentrok dg Beautician NM #5)
        const rowR5 = page.locator('tr', { has: page.locator(`form[action$="/kpi/kelola/verifikasi/${u3Reals.r5}/approve"]`) }).first();
        await rowR5.locator('button[title="Koreksi Nilai Realisasi"]').click();
        await page.locator('#correct_value').fill('180');
        await page.locator('#correct_notes').fill('Koreksi owner sesuai rekonsiliasi FO');
        await page.locator('button:has-text("Simpan & Verifikasi")').click();
        await page.waitForLoadState('domcontentloaded');

        // Aksi 4: Bulk Approve sisa antrean (termasuk lembar individu Beautician + U3 #8)
        const bulkBtns = page.locator('form[action$="/kpi/kelola/verifikasi/bulk-approve"] button[type="submit"]');
        while ((await bulkBtns.count()) > 0) {
            page.once('dialog', (d) => d.accept());
            await bulkBtns.first().click();
            await page.waitForLoadState('domcontentloaded');
        }
        await expect(page.locator('text=Antrean Verifikasi Bersih')).toBeVisible();

        // Aksi 5: Input Langsung Owner (Direct Input) pada salah satu indikator
        await page.locator('button:has-text("Input Langsung Owner")').click();
        await page.locator('#direct_indicator_id').selectOption(String(setup.u3_ind8_id));
        await page.locator('#direct_value').fill('18');
        await page.locator('#direct_notes').fill('Direct input E2E');
        await page.locator('button:has-text("Simpan Terverifikasi")').last().click();
        await page.waitForLoadState('domcontentloaded');

        // Verifikasi Status di DB + Siklus Perbaikan Karyawan pada item yang ditolak (r3)
        const verDb = runPhpJson(`
            $r2 = \\App\\Models\\Kpi\\KpiRealization::find($input['r2']);
            $r3 = \\App\\Models\\Kpi\\KpiRealization::find($input['r3']);
            $r5 = \\App\\Models\\Kpi\\KpiRealization::find($input['r5']);
            $r8 = \\App\\Models\\Kpi\\KpiRealization::find($input['r8']);
            echo json_encode([
                'r2_status' => $r2->status->value,
                'r3_status' => $r3->status->value,
                'r3_reason' => $r3->reject_reason,
                'r5_status' => $r5->status->value,
                'r5_val' => (float) $r5->value,
                'r8_status' => $r8->status->value,
                'r8_val' => (float) $r8->value,
            ]);
        `, u3Reals);
        expect(verDb.r2_status).toBe('terverifikasi');
        expect(verDb.r3_status).toBe('ditolak');
        expect(verDb.r3_reason).toBe('Kas belum dilampirkan pada rekap harian');
        expect(verDb.r5_status).toBe('terverifikasi');
        expect(verDb.r5_val).toBe(180);
        expect(verDb.r8_status).toBe('terverifikasi');
        expect(verDb.r8_val).toBe(18);

        // Karyawan U3 membuka lembarnya: input #3 yang ditolak terbuka kembali, sementara #2, #5, #8 terkunci!
        await switchRole(page, setup.u3_email);
        await page.goto('/kpi/lembar', { waitUntil: 'domcontentloaded' });
        await expect(page.locator(`form#sheet-form table input[name="realizations[${setup.u3_ind3_id}]"]`)).toBeEnabled();
        await expect(page.locator(`form#sheet-form table input[name="realizations[${setup.u3_ind2_id}]"]`)).toBeDisabled();
        await expect(page.locator('body')).toContainText('Ditolak: Kas belum dilampirkan pada rekap harian');

        expect(pageErrors).toEqual([]);
    });

    test('KPI-13 & KPI-14: Monitoring 28 Indikator Klinik (5 Agregasi vs 23 Manual, Skor Resmi vs Sementara) & Rekap Higher/Lower + Cap 120% + Saling Isi FO <-> MKT', async ({ page }) => {
        const pageErrors = trackPageErrors(page);

        // Siapkan data terukur untuk U3 (FO) & U4 (Marketing) + indikator Lower & Cap 120% + gabungan Resmi vs Sementara
        const setup = runPhpJson(`
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            $u3 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U3')->firstOrFail();
            $u4 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U4')->firstOrFail();
            $u1 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U1')->firstOrFail();

            // Pastikan U3 #1 target=50, U4 #1 target=81 (total 131).
            // Set U3 #1 realization = 25 (mandiri 50%) berstatus TERVERIFIKASI
            // Set U4 #1 realization = 106 (mandiri min(130.86%, 120%) = 120%) berstatus DIAJUKAN (untuk menguji Resmi < Sementara di Monitoring!)
            // Gabungan #1: (25 + 106) / (50 + 81) = 131 / 131 = 100.0% -> di Rekap, FO #1 naik dari 50% menjadi 100%!
            $u3Ind1 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('unit_id', $u3->id)->where('number', 1)->firstOrFail();
            $u4Ind1 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('unit_id', $u4->id)->where('number', 1)->firstOrFail();

            // U4 #5 (Lower: Target 10 Menit) -> isi Realisasi = 0 menit -> harus menghasilkan Capaian = 120% (Cap)!
            $u4Ind5 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('unit_id', $u4->id)->where('number', 5)->firstOrFail();
            // U1 #5 (Lower: Target 0 KTD) -> isi Realisasi = 0 -> Capaian = 100%
            $u1Ind5 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('unit_id', $u1->id)->where('number', 5)->firstOrFail();

            $clinicInd1 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('scope', 'clinic')->where('number', 1)->firstOrFail();
            $clinicInd3 = \\App\\Models\\Kpi\\KpiIndicator::where('period_id', $p->id)->where('scope', 'clinic')->where('number', 3)->firstOrFail();

            $upsert = fn($indId, $val, $status) => \\App\\Models\\Kpi\\KpiRealization::updateOrCreate(
                ['indicator_id' => $indId, 'quarter' => 1, 'employee_user_id' => null],
                ['value' => $val, 'status' => $status, 'input_by' => 1]
            );
            $upsert($u3Ind1->id, 25, 'terverifikasi');
            $upsert($u4Ind1->id, 106, 'diajukan');
            $upsert($u4Ind5->id, 0, 'terverifikasi');
            $upsert($u1Ind5->id, 0, 'terverifikasi');

            echo json_encode([
                'clinic_ind1_id' => $clinicInd1->id,
                'clinic_ind3_id' => $clinicInd3->id,
            ]);
        `);

        await switchRole(page, 'owner@example.com');

        // --- KPI-13: Monitoring 28 Indikator Klinik ---
        await visitAndAssertClean(page, '/kpi/kelola/monitoring');

        // Baris #1 (Otomatis dari unit) memiliki label "Otomatis" dan TANPA tombol "Input"
        const rowM1 = page.locator('tr', { hasText: 'Pendapatan Total Klinik' }).first();
        await expect(rowM1).toContainText('Otomatis');
        await expect(rowM1.locator('button:has-text("Input")')).toHaveCount(0);

        // Uji blokir backend direct-input ke Klinik #1 (agregasi) -> harus ditolak!
        const csrf = await page.locator('input[name="_token"]').first().inputValue();
        const blockAgg = await requestInPage(page, '/kpi/kelola/monitoring/direct-input', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrf },
            body: new URLSearchParams({
                indicator_id: String(setup.clinic_ind1_id),
                quarter: '1',
                value: '999',
            }).toString(),
        });
        expect(blockAgg.body).toContain('tidak dapat diubah manual');

        // Input manual untuk Klinik #3 (Margin Laba Bersih -> Target 0.15, isi 0.25 -> Cap 120%!) via UI Modal
        const rowM3 = page.locator('tr', { hasText: 'Margin Laba Bersih' }).first();
        await rowM3.locator('button:has-text("Input")').click();
        const monForm = page.locator('form[action$="/kpi/kelola/monitoring/direct-input"]').first();
        await expect(monForm).toBeVisible();
        await monForm.locator('#modal_value').fill('0.25');
        await monForm.locator('#modal_notes').fill('Input manual KPI-13 Margin Laba');
        await monForm.locator('button:has-text("Simpan Terverifikasi")').click();
        await page.waitForLoadState('domcontentloaded');

        // Verifikasi Margin Laba Bersih (Cap 120%) menampilkan "120.0%" & Skor Sementara > Skor Resmi (karena U4 #1 masih 'diajukan')
        await expect(page.locator('tr', { hasText: 'Margin Laba Bersih' }).first()).toContainText('120.0%');

        const officialScoreText = await page.locator('div.md\\:col-span-6', { hasText: 'SKOR RESMI KLINIK (TERVERIFIKASI)' }).locator('span.text-3xl').first().innerText();
        const tentativeScoreText = await page.locator('div.md\\:col-span-6', { hasText: 'SKOR SEMENTARA / PROYEKSI' }).locator('span.text-3xl').first().innerText();
        expect(parseFloat(tentativeScoreText)).toBeGreaterThan(parseFloat(officialScoreText));

        // --- KPI-14: Rekapitulasi Capaian & Peringkat (Mutual Fill + Cap 120% + Lower + ApexCharts) ---
        await visitAndAssertClean(page, '/kpi/kelola/rekap');
        await expect(page.locator('#kpi-rekap-chart svg.apexcharts-svg')).toBeVisible();

        // Hitung & bandingkan langsung nilai Unit U3 sebelum vs sesudah Mutual Fill melalui controller logic:
        // Karena U3 #1 (25/50 = 50% bobot 0.20 => 0.10) terdongkrak ke 100% (bobot 0.20 => 0.20),
        // Skor U3 naik +0.1000 (+10.0%), sementara U4 #1 tetap 120.0%!
        const rekapVerify = runPhpJson(`
            $sc = app(\\App\\Services\\Kpi\\ScoreCalculator::class);
            $mf = app(\\App\\Services\\Kpi\\MutualFillCalculator::class);
            $mfRes = $mf->calculateMutualFill(50, 25, 0.50, 81, 106, 1.20);
            echo json_encode([
                'lower_zero_over_pos' => $sc->calculateAchievement(10, 0, 'lower'),
                'lower_zero_over_zero' => $sc->calculateAchievement(0, 0, 'lower'),
                'lower_worse' => $sc->calculateAchievement(2, 4, 'lower'),
                'mf' => $mfRes,
            ]);
        `);
        expect(rekapVerify.lower_zero_over_pos).toBe(1.2);
        expect(rekapVerify.lower_zero_over_zero).toBe(1.0);
        expect(rekapVerify.lower_worse).toBe(0.5);
        expect(rekapVerify.mf.fo_is_boosted).toBe(true);
        expect(rekapVerify.mf.fo_achievement).toBe(1.0);
        expect(rekapVerify.mf.mkt_is_boosted).toBe(false);
        expect(rekapVerify.mf.mkt_achievement).toBe(1.2);

        // Pastikan Unit U3, U4, dan Rata-rata skor unit tampil di tabel Rekap
        await expect(page.locator('td', { hasText: 'RATA-RATA SKOR UNIT' })).toBeVisible();
        await expect(page.locator('tr', { hasText: 'Front Office & Kasir' })).toBeVisible();
        await expect(page.locator('tr', { hasText: 'Marketing & CS Online' })).toBeVisible();

        expect(pageErrors).toEqual([]);
    });

    test('KPI-15 & KPI-16: Reward 3 Status Pool + Zero-Leak Rounding + 2 Override Sanksi + Setting Umum + 7 Rute Cetak PDF + Mobile 360px', async ({ page }) => {
        test.setTimeout(180_000);
        const pageErrors = trackPageErrors(page);

        // Isolasikan data keuangan/realisasi agar simulasi pool Reward dimulai dari baseline bersih (target Q1 = 330 Jt, realisasi = 0)
        // Ambil 2 karyawan aktif: 1 di U2 (Perawat/Bidan) untuk ktd_infus, 1 di U1 (budi) untuk forfeit_team_bonus
        const suffix = Date.now().toString().slice(-6);
        const empSetup = runPhpJson(`
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            if ($input['revenuesCount'] === 0) {
                \\App\\Models\\Kpi\\KpiRevenueEntry::query()->delete();
            }
            if ($input['realizationsCount'] === 0) {
                \\App\\Models\\Kpi\\KpiRealization::query()->delete();
            }
            foreach ($input['params'] as $k => $v) {
                \\App\\Models\\Kpi\\KpiPeriodParameter::updateOrCreate(['period_id' => $p->id, 'key' => $k], ['value' => $v]);
            }
            app(\\App\\Services\\Kpi\\TargetResolver::class)->syncPeriodTargets($p->fresh());

            $u2 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U2')->firstOrFail();
            $pbPos = \\App\\Models\\Kpi\\KpiRewardPosition::where('period_id', $p->id)->where('qualification', 'perawat_bidan')->first();

            $pbUser = \\App\\Models\\User::create([
                'name' => 'Perawat Reward E2E', 'email' => "kpi.e2e.rw.{$input['suffix']}@example.com",
                'password' => bcrypt('password'), 'role' => 'karyawan', 'status' => 'active', 'must_change_password' => false,
            ]);
            \\App\\Models\\Kpi\\KpiEmployeeProfile::create([
                'user_id' => $pbUser->id, 'unit_id' => $u2->id, 'position' => 'Perawat Infus',
                'qualification' => 'perawat_bidan', 'reward_position_id' => $pbPos?->id, 'is_unit_head' => false, 'is_active' => true,
            ]);

            echo json_encode([
                'period_id' => $p->id,
                'pb_user_id' => $pbUser->id,
                'pb_email' => $pbUser->email,
                'u1_id' => \\App\\Models\\Kpi\\KpiUnit::where('code', 'U1')->firstOrFail()->id,
                'u2_id' => $u2->id,
                'u3_id' => \\App\\Models\\Kpi\\KpiUnit::where('code', 'U3')->firstOrFail()->id,
            ]);
        `, { suffix, params: baseline.snapshot.params, revenuesCount: baseline.snapshot.revenuesCount, realizationsCount: baseline.snapshot.realizationsCount });
        baseline.createdUserIds.push(empSetup.pb_user_id);

        await switchRole(page, 'owner@example.com');

        // --- KPI-15 A: Status 'Tidak cair' (Realisasi Pendapatan Q1 < Target Q1) ---
        await visitAndAssertClean(page, '/kpi/kelola/reward');
        await expect(page.locator('text=Tidak cair').first()).toBeVisible();

        // Update Parameter & Plafon Jabatan via Modal UI
        await page.locator('button:has-text("Parameter bonus")').click();
        const paramForm = page.locator('form[action$="/kpi/kelola/reward/parameters"]').first();
        await paramForm.locator('input[name="bonus_percent_revenue"]').fill('0.02');
        await paramForm.locator('input[name="bonus_percent_excess"]').fill('0.10');
        await paramForm.locator('input[name="min_unit_score"]').fill('1.00');
        await paramForm.locator('input[name="partial_share"]').fill('0.50');
        await paramForm.locator('button:has-text("Simpan parameter")').click();
        await page.waitForLoadState('domcontentloaded');

        await page.locator('button:has-text("Plafon & poin jabatan")').click();
        const posForm = page.locator('form[action$="/kpi/kelola/reward/positions"]').first();
        await posForm.locator('input[name="positions[0][allowance_cap_idr]"]').fill('1.500.000');
        await posForm.locator('button:has-text("Simpan plafon & poin")').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toContainText('Plafon tunjangan dan poin bonus posisi berhasil diperbarui');

        // --- KPI-15 B: Status 'Cair sebagian' (Omzet >= 330 Jt -> 350 Jt, namun U6 skor < 1.0) ---
        runPhpJson(`
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            $u1 = \\App\\Models\\Kpi\\KpiUnit::where('code', 'U1')->firstOrFail();
            \\App\\Models\\Kpi\\KpiRevenueEntry::updateOrCreate(
                ['period_id' => $p->id, 'unit_id' => $u1->id, 'source_code' => 'DOKTER', 'month' => 1],
                ['amount_idr' => 350000000, 'input_by' => 1]
            );
            echo json_encode(['ok' => true]);
        `);
        await page.goto('/kpi/kelola/reward', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('text=Cair sebagian').first()).toBeVisible();
        // Pool sebagian: ((350 * 0.02) + (20 * 0.10)) * 0.50 * 1.000.000 = (7 + 2) * 0.50 = Rp 4.500.000
        await expect(page.locator('body')).toContainText('Rp 4.500.000');

        // --- KPI-15 C: Status 'Cair penuh' (Seluruh U1..U6 >= 1.0) & Zero-Leak Rounding ---
        runPhpJson(`
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            // Penuhi realisasi = target untuk semua unit indikator agar seluruh U1..U6 skor >= 1.0
            $unitInds = \\App\\Models\\Kpi\\KpiIndicator::with('targets')
                ->where('period_id', $p->id)->where('scope', 'unit')->where('is_active', true)->get();
            foreach ($unitInds as $ind) {
                $t = (float) ($ind->targets->firstWhere('quarter', 1)?->value ?? 1.0);
                \\App\\Models\\Kpi\\KpiRealization::updateOrCreate(
                    ['indicator_id' => $ind->id, 'quarter' => 1, 'employee_user_id' => null],
                    ['value' => $t, 'status' => 'terverifikasi', 'input_by' => 1]
                );
            }
            // Penuhi juga realisasi semua indikator individu aktif untuk pb_user
            $indInds = \\App\\Models\\Kpi\\KpiIndicator::with('targets')
                ->where('period_id', $p->id)->where('scope', 'individual')->where('is_active', true)->get();
            foreach ($indInds as $ind) {
                $t = (float) ($ind->targets->firstWhere('quarter', 1)?->value ?? 1.0);
                \\App\\Models\\Kpi\\KpiRealization::updateOrCreate(
                    ['indicator_id' => $ind->id, 'quarter' => 1, 'employee_user_id' => $input['pb_id']],
                    ['value' => $t, 'status' => 'terverifikasi', 'input_by' => 1]
                );
            }
            echo json_encode(['ok' => true]);
        `, { pb_id: empSetup.pb_user_id });

        await page.goto('/kpi/kelola/reward', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('text=Cair penuh').first()).toBeVisible();
        await expect(page.locator('body')).toContainText('Rp 9.000.000');

        // Verifikasi Zero-Leak Rounding pada DTO service (SUM(bonusShareIdr) === poolBonusIdr)
        const zeroLeak = runPhpJson(`
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            $calc = app(\\App\\Services\\Kpi\\KpiRewardCalculationService::class)->calculateForPeriodAndQuarter($p, 1);
            $sumBonus = collect($calc['calculation']->employeeRewards)->sum('bonusShareIdr');
            echo json_encode([
                'pool' => $calc['calculation']->poolBonusIdr,
                'sum_allocated' => $sumBonus,
            ]);
        `);
        expect(zeroLeak.pool).toBe(9000000);
        expect(zeroLeak.sum_allocated).toBe(zeroLeak.pool);

        // --- KPI-15 D: 2 Override Sanksi Owner (ktd_infus & forfeit_team_bonus) via Modal UI ---
        // 1. KTD Infus pada Perawat Reward E2E
        await page.locator('button:has-text("Penetapan khusus")').click();
        const ovForm = page.locator('form[action$="/kpi/kelola/reward/override"]').first();
        await expect(ovForm).toBeVisible();
        await ovForm.locator('select[name="type"]').selectOption('ktd_infus');
        await ovForm.locator('select[name="employee_user_id"]').selectOption(String(empSetup.pb_user_id));
        await ovForm.locator('textarea[name="reason"]').fill('Terjadi KTD flebitis infus uji E2E');
        await ovForm.locator('button:has-text("Terapkan override")').click();
        await page.waitForLoadState('domcontentloaded');

        // 2. Forfeit Team Bonus pada Budi Santoso (id=13)
        await page.locator('button:has-text("Penetapan khusus")').click();
        await ovForm.locator('select[name="type"]').selectOption('forfeit_team_bonus');
        await ovForm.locator('select[name="employee_user_id"]').selectOption('13');
        await ovForm.locator('textarea[name="reason"]').fill('Pelanggaran SOP berat uji E2E');
        await ovForm.locator('button:has-text("Terapkan override")').click();
        await page.waitForLoadState('domcontentloaded');

        const ovCheck = runPhpJson(`
            $p = \\App\\Models\\Kpi\\KpiPeriod::firstOrFail();
            $calc = app(\\App\\Services\\Kpi\\KpiRewardCalculationService::class)->calculateForPeriodAndQuarter($p, 1);
            $pb = collect($calc['calculation']->employeeRewards)->firstWhere('userId', $input['pb_id']);
            $budi = collect($calc['calculation']->employeeRewards)->firstWhere('userId', 13);
            $ovIds = \\App\\Models\\Kpi\\KpiRewardOverride::where('period_id', $p->id)->pluck('id')->all();
            echo json_encode([
                'pb_allowance' => $pb->allowanceIdr,
                'pb_bonus' => $pb->bonusShareIdr,
                'pb_factor' => $pb->predicateFactor,
                'budi_allowance' => $budi->allowanceIdr,
                'budi_bonus' => $budi->bonusShareIdr,
                'ov_ids' => $ovIds,
            ]);
        `, { pb_id: empSetup.pb_user_id });
        baseline.createdOverrideIds.push(...ovCheck.ov_ids);

        // KTD Infus => Tunjangan 0 DAN Bonus 0
        expect(ovCheck.pb_factor).toBe(0);
        expect(ovCheck.pb_allowance).toBe(0);
        expect(ovCheck.pb_bonus).toBe(0);

        // Forfeit Team Bonus => Tunjangan TETAP CAIR, Bonus = 0
        expect(ovCheck.budi_allowance).toBeGreaterThan(0);
        expect(ovCheck.budi_bonus).toBe(0);

        // Hapus kedua override via UI tombol 'Hapus'
        const delOvBtns = page.locator('form[action*="/kpi/kelola/reward/override/"] button:has-text("Hapus")');
        while ((await delOvBtns.count()) > 0) {
            page.once('dialog', (d) => d.accept());
            await delOvBtns.first().click();
            await page.waitForLoadState('domcontentloaded');
        }

        // --- KPI-16 A: Pengaturan Umum KPI (/kpi/kelola/setting) ---
        await visitAndAssertClean(page, '/kpi/kelola/setting');
        await page.locator('input[name="city"]').fill('Batam Centre E2E');
        await page.locator('form[action$="/kpi/kelola/setting"] button[type="submit"]').click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('input[name="city"]')).toHaveValue('Batam Centre E2E');

        // --- KPI-16 B: Cetak 7 Rute PDF Resmi KPI (Owner) ---
        for (const pdfPath of [
            '/kpi/cetak/lembar-saya',
            `/kpi/cetak/unit/${empSetup.u1_id}`,
            `/kpi/cetak/individu/${empSetup.pb_user_id}`,
            '/kpi/cetak/klinik',
            '/kpi/cetak/monitoring',
            '/kpi/cetak/rekap',
            '/kpi/cetak/reward-tim',
            `/kpi/cetak/reward-personal/${empSetup.pb_user_id}`,
        ]) {
            const pdfRes = await fetchInPage(page, pdfPath);
            expect(pdfRes.status, `Owner PDF expected 200 on ${pdfPath}`).toBe(200);
            expect(pdfRes.contentType).toContain('application/pdf');
        }

        // --- KPI-16 C: Isolasi Karyawan (/kpi/reward, Cetak PDF Lintas User = 403, & Responsivitas Mobile 360x800) ---
        await switchRole(page, 'budi@example.com');
        await visitAndAssertClean(page, '/kpi/reward');
        await expect(page.locator('body')).toContainText('Budi Santoso');
        await expect(page.locator('body')).not.toContainText('Perawat Reward E2E');

        // Cek cetak milik sendiri = 200, lintas unit/karyawan/klinik = 403
        for (const okPdf of ['/kpi/cetak/lembar-saya', `/kpi/cetak/unit/${empSetup.u1_id}`, '/kpi/cetak/reward-saya']) {
            const r = await fetchInPage(page, okPdf);
            expect(r.status).toBe(200);
            expect(r.contentType).toContain('application/pdf');
        }
        for (const forbidPdf of [
            `/kpi/cetak/unit/${empSetup.u2_id}`,
            `/kpi/cetak/individu/${empSetup.pb_user_id}`,
            `/kpi/cetak/reward-personal/${empSetup.pb_user_id}`,
            '/kpi/cetak/klinik',
            '/kpi/cetak/rekap',
            '/kpi/cetak/reward-tim',
        ]) {
            const r = await fetchInPage(page, forbidPdf);
            expect(r.status, `Expected 403 IDOR block on ${forbidPdf}`).toBe(403);
        }

        // Responsivitas Mobile 360x800 halaman portal KPI (nol overflow horizontal & form card mobile aktif)
        await page.setViewportSize({ width: 360, height: 800 });
        for (const mobUrl of ['/kpi', '/kpi/lembar', '/kpi/pendapatan', '/kpi/reward']) {
            await visitAndAssertClean(page, mobUrl);
        }

        expect(pageErrors).toEqual([]);
    });
});
