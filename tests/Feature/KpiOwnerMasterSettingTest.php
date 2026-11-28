<?php

namespace Tests\Feature;

use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\RealizationStatus;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiBeauticianFactor;
use App\Models\Kpi\KpiDistributionShare;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiIndicatorTarget;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiSetting;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use Database\Seeders\Kpi\KpiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiOwnerMasterSettingTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $karyawan;

    protected User $admin;

    protected KpiPeriod $period;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed master KPI data
        $this->seed(KpiSeeder::class);

        $this->owner = User::factory()->create([
            'role' => 'owner',
            'must_change_password' => false,
        ]);

        $this->karyawan = User::factory()->create([
            'role' => 'karyawan',
            'must_change_password' => false,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'must_change_password' => false,
        ]);

        $this->period = KpiPeriod::where('status', PeriodStatus::BERJALAN)->firstOrFail();
    }

    /**
     * Test 1: Otorisasi ketat - Hanya owner yang dapat mengakses modul kelola.*
     */
    public function test_only_owner_can_access_kpi_management_master_pages(): void
    {
        $routes = [
            route('kpi.kelola.periode'),
            route('kpi.kelola.unit'),
            route('kpi.kelola.indikator'),
            route('kpi.kelola.distribusi'),
            route('kpi.kelola.setting'),
        ];

        foreach ($routes as $url) {
            // Unauthenticated -> redirect login
            $this->flushSession();
            auth()->logout();
            $this->get($url)->assertRedirect(route('login'));

            // Admin -> 403 Forbidden
            $this->actingAs($this->admin)->get($url)->assertForbidden();

            // Karyawan -> 403 Forbidden
            $this->actingAs($this->karyawan)->get($url)->assertForbidden();

            // Owner -> 200 OK
            $this->actingAs($this->owner)->get($url)->assertOk();
        }
    }

    /**
     * Test 2: Owner dapat memperbarui parameter asumsi dan tercatat di log
     */
    public function test_owner_can_update_period_parameters_and_logged(): void
    {
        $payload = [
            'revenue_last_year_million' => 1450.0,
            'target_revenue_q1_million' => 360.0,
            'target_revenue_growth_per_quarter' => 0.12,
            'visits_last_year' => 6500,
            'target_visits_growth' => 0.18,
            'new_patients_last_year' => 1600,
            'target_new_patients_growth' => 0.22,
            'cumulative_share_q1' => 0.23,
            'cumulative_share_q2' => 0.48,
            'cumulative_share_q3' => 0.73,
            'cumulative_share_q4' => 1.00,
        ];

        $response = $this->actingAs($this->owner)
            ->put(route('kpi.kelola.periode.update', $this->period), $payload);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('kpi_period_parameters', [
            'period_id' => $this->period->id,
            'key' => 'revenue_last_year_million',
            'value' => 1450.0,
        ]);

        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'update_period_parameters',
            'subject_type' => KpiPeriod::class,
            'subject_id' => $this->period->id,
        ]);
    }

    /**
     * Test 3: Penetapan periode DITOLAK jika ada lembar indikator yang total bobotnya != 100%
     */
    public function test_locking_period_rejected_if_any_sheet_weight_is_not_100_percent(): void
    {
        // Ubah satu indikator agar total bobot lembar klinik menjadi 95% (bukan 100%)
        $indicator = KpiIndicator::where('period_id', $this->period->id)->firstOrFail();
        $indicator->update(['weight' => max(0.01, (float) $indicator->weight - 0.05)]);

        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.lock', $this->period));

        $response->assertSessionHas('error');
        $this->period->refresh();
        $this->assertFalse($this->period->isLocked());
        $this->assertSame(PeriodStatus::BERJALAN, $this->period->status);
    }

    /**
     * Test 4: Penetapan periode BERHASIL jika semua lembar tepat 100%, status terkunci & tercatat di log
     */
    public function test_locking_period_succeeds_when_all_sheets_are_100_percent(): void
    {
        // Kondisi seeder master sudah 100% untuk seluruh 9 lembar
        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.lock', $this->period));

        $response->assertSessionHas('success');
        $this->period->refresh();

        $this->assertTrue($this->period->isLocked());
        $this->assertSame(PeriodStatus::DITETAPKAN, $this->period->status);
        $this->assertNotNull($this->period->locked_at);
        $this->assertSame($this->owner->id, $this->period->set_by);

        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'lock_period',
            'subject_type' => KpiPeriod::class,
            'subject_id' => $this->period->id,
        ]);
    }

    /**
     * Test 5: Periode yang terkunci TIDAK BISA diubah (asumsi, indikator, distribusi)
     */
    public function test_locked_period_cannot_be_modified(): void
    {
        $this->period->update([
            'status' => PeriodStatus::DITETAPKAN,
            'locked_at' => now(),
            'set_by' => $this->owner->id,
        ]);

        // 1. Coba update parameter asumsi
        $this->actingAs($this->owner)
            ->put(route('kpi.kelola.periode.update', $this->period), [
                'revenue_last_year_million' => 9999.0,
                'target_revenue_q1_million' => 500.0,
                'target_revenue_growth_per_quarter' => 0.1,
                'visits_last_year' => 7000,
                'target_visits_growth' => 0.15,
                'new_patients_last_year' => 2000,
                'target_new_patients_growth' => 0.2,
                'cumulative_share_q1' => 0.25,
                'cumulative_share_q2' => 0.50,
                'cumulative_share_q3' => 0.75,
                'cumulative_share_q4' => 1.00,
            ])
            ->assertSessionHas('error');

        // 2. Coba tambah indikator baru pada periode terkunci
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.indikator.store'), [
                'period_id' => $this->period->id,
                'scope' => 'clinic',
                'qualification_scope' => 'all',
                'number' => 99,
                'name' => 'Indikator Terlarang',
                'uom' => '%',
                'nature' => 'cumulative',
                'direction' => 'higher',
                'weight' => 0.05,
            ])
            ->assertSessionHas('error');

        // 3. Coba update distribusi
        $this->actingAs($this->owner)
            ->put(route('kpi.kelola.distribusi.shares', $this->period), [
                'shares' => [],
            ])
            ->assertSessionHas('error');
    }

    /**
     * Test 6: Membuka kembali periode terkunci wajib alasan & tercatat di log
     */
    public function test_unlocking_period_requires_reason_and_logged(): void
    {
        $this->period->update([
            'status' => PeriodStatus::DITETAPKAN,
            'locked_at' => now(),
            'set_by' => $this->owner->id,
        ]);

        // Alasan kosong / kurang dari 5 karakter -> validation error
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.unlock', $this->period), ['reason' => 'abc'])
            ->assertSessionHasErrors('reason');

        // Alasan valid -> sukses dibuka kembali
        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.unlock', $this->period), [
                'reason' => 'Koreksi penambahan unit baru oleh owner dr. Ummi Hani',
            ]);

        $response->assertSessionHas('success');
        $this->period->refresh();

        $this->assertFalse($this->period->isLocked());
        $this->assertSame(PeriodStatus::BERJALAN, $this->period->status);
        $this->assertNull($this->period->locked_at);

        $log = KpiActivityLog::where('action', 'unlock_period')
            ->where('subject_id', $this->period->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertStringContainsString('Koreksi penambahan unit baru', $log->after['reason'] ?? '');
    }

    /**
     * Test 7: Owner dapat memperbarui tugas dan tanggung jawab unit
     */
    public function test_owner_can_update_unit_duties(): void
    {
        $unit = KpiUnit::where('code', 'U3')->firstOrFail();

        $response = $this->actingAs($this->owner)
            ->put(route('kpi.kelola.unit.update', $unit), [
                'name' => 'Front Office & Kasir',
                'head_title' => 'Koordinator Front Office & Layanan',
                'duties' => [
                    'Menyambut pasien dengan standar 3S (Senyum, Sapa, Salam)',
                    'Memastikan target ulasan Google bintang 5 tercapai',
                    '', // Elemen kosong harus difilter otomatis
                ],
            ]);

        $response->assertSessionHas('success');
        $unit->refresh();

        $this->assertSame('Front Office & Kasir', $unit->name);
        $this->assertSame('Koordinator Front Office & Layanan', $unit->head_title);
        $this->assertCount(2, $unit->duties);

        $this->assertDatabaseHas('kpi_activity_logs', [
            'action' => 'update_unit',
            'subject_type' => KpiUnit::class,
            'subject_id' => $unit->id,
        ]);
    }

    /**
     * Test 8: CRUD Indikator oleh owner
     */
    public function test_owner_can_crud_indicators(): void
    {
        // 1. Buat indikator
        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.indikator.store'), [
                'period_id' => $this->period->id,
                'scope' => 'clinic',
                'qualification_scope' => 'all',
                'number' => 88,
                'name' => 'Tingkat Retensi Pasien',
                'source' => 'POS',
                'uom' => '%',
                'nature' => 'cumulative',
                'direction' => 'higher',
                'weight' => 0.05,
                'explanation' => 'Persentase pasien kembali dalam 60 hari',
                'targets' => [1 => 70, 2 => 75, 3 => 80, 4 => 85],
                'target_modes' => [1 => 'manual', 2 => 'manual', 3 => 'manual', 4 => 'manual'],
            ]);

        $response->assertSessionHas('success');

        $indicator = KpiIndicator::where('period_id', $this->period->id)
            ->where('number', 88)
            ->firstOrFail();

        $this->assertSame('Tingkat Retensi Pasien', $indicator->name);
        $this->assertCount(4, $indicator->targets);

        // 2. Toggle Status
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.indikator.toggle', $indicator))
            ->assertSessionHas('success');

        $indicator->refresh();
        $this->assertFalse($indicator->is_active);

        // 3. Hapus Indikator
        $this->actingAs($this->owner)
            ->delete(route('kpi.kelola.indikator.destroy', $indicator))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kpi_indicators', ['id' => $indicator->id]);
    }

    /**
     * Test 9: Pengaturan umum KPI (kelola.setting) tersimpan dan dibaca dengan benar
     */
    public function test_owner_can_update_general_settings(): void
    {
        $payload = [
            'brand_name' => "D'Aesthetic Clinic by dr. Eny",
            'owner_real_name' => 'dr. Ummi Hani',
            'city' => 'Batam',
            'cap_max_achievement' => 1.25,
            'threshold_almost_achieved' => 0.88,
            'threshold_needs_attention' => 0.65,
            'min_unit_score_for_bonus' => 1.05,
        ];

        $response = $this->actingAs($this->owner)
            ->put(route('kpi.kelola.setting.update'), $payload);

        $response->assertSessionHas('success');

        $this->assertSame(1.25, (float) KpiSetting::get('cap_max_achievement'));
        $this->assertSame(0.88, (float) KpiSetting::get('threshold_almost_achieved'));
        $this->assertSame('Batam', KpiSetting::get('city'));
        $this->assertSame('dr. Ummi Hani', KpiSetting::get('owner_real_name'));
    }

    /**
     * Test 10: Salin indikator dari periode lain
     */
    public function test_owner_can_copy_indicators_from_previous_period(): void
    {
        // Buat periode baru tahun 2028
        $newPeriod = KpiPeriod::create([
            'year' => 2028,
            'label' => 'Periode Tahun 2028',
            'active_quarter' => 1,
            'status' => PeriodStatus::BERJALAN,
        ]);

        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.copy', $newPeriod), [
                'from_period_id' => $this->period->id,
            ]);

        $response->assertSessionHas('success');

        $this->assertGreaterThan(0, $newPeriod->indicators()->count());
        $this->assertSame(
            $this->period->indicators()->count(),
            $newPeriod->indicators()->count()
        );
    }

    /**
     * Test 11: Simpan Parameter Asumsi, Distribusi Unit, dan Faktor Beautician otomatis memperbarui target terkait
     */
    public function test_saving_assumptions_distribution_or_beautician_factors_automatically_syncs_kpi_targets(): void
    {
        // 1. Update Parameter Asumsi: ubah target_revenue_q1_million dari 330 -> 400
        $this->actingAs($this->owner)
            ->put(route('kpi.kelola.periode.update', $this->period), [
                'revenue_last_year_million' => 1300.0,
                'target_revenue_q1_million' => 400.0,
                'target_revenue_growth_per_quarter' => 0.10,
                'visits_last_year' => 6000,
                'target_visits_growth' => 0.15,
                'new_patients_last_year' => 1500,
                'target_new_patients_growth' => 0.20,
                'cumulative_share_q1' => 0.23,
                'cumulative_share_q2' => 0.48,
                'cumulative_share_q3' => 0.73,
                'cumulative_share_q4' => 1.00,
            ])
            ->assertSessionHas('success');

        // Target Klinik #1 TW 1 otomatis berubah menjadi 400.0
        $clinicRev = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::CLINIC)
            ->where('number', 1)
            ->firstOrFail();
        $clinicQ1Target = KpiIndicatorTarget::where('indicator_id', $clinicRev->id)->where('quarter', 1)->value('value');
        $this->assertEquals(400.0, (float) $clinicQ1Target);

        // Target Unit U1 #1 (share 25%) otomatis terdistribusi dari 400 -> 100.0
        $u1 = KpiUnit::where('code', 'U1')->firstOrFail();
        $u1Rev = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::UNIT)
            ->where('unit_id', $u1->id)
            ->where('number', 1)
            ->firstOrFail();
        $this->assertEquals(100.0, (float) KpiIndicatorTarget::where('indicator_id', $u1Rev->id)->where('quarter', 1)->value('value'));

        // Target Unit U2 #1 (share 25% -> 100.0) & target individu Perawat/Bidan #1 otomatis mengikuti (100 * 0.9 / 2.8 = 32.1429)
        $u2 = KpiUnit::where('code', 'U2')->firstOrFail();
        $u2Rev = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::UNIT)
            ->where('unit_id', $u2->id)
            ->where('number', 1)
            ->firstOrFail();
        $this->assertEquals(100.0, (float) KpiIndicatorTarget::where('indicator_id', $u2Rev->id)->where('quarter', 1)->value('value'));

        $pbRev = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::INDIVIDUAL)
            ->where('qualification_scope', 'perawat_bidan')
            ->where('number', 1)
            ->firstOrFail();
        $this->assertEqualsWithDelta(32.1429, (float) KpiIndicatorTarget::where('indicator_id', $pbRev->id)->where('quarter', 1)->value('value'), 0.0002);

        // 2. Ubah Distribusi Saham Klinik #1 agar U1 naik ke 30% dan U4 sisa tetap menyesuaikan
        $clinic1Shares = KpiDistributionShare::where('period_id', $this->period->id)
            ->where('clinic_indicator_id', $clinicRev->id)
            ->get();

        $sharePayload = [];
        foreach ($clinic1Shares as $share) {
            $pct = (float) ($share->share_percent ?? 0);
            if ($share->unit_indicator_id === $u1Rev->id) {
                $pct = 0.30;
            }
            $sharePayload[] = [
                'id' => $share->id,
                'share_percent' => $pct,
                'is_remainder' => (bool) $share->is_remainder,
            ];
        }

        $this->actingAs($this->owner)
            ->put(route('kpi.kelola.distribusi.shares', $this->period), ['shares' => $sharePayload])
            ->assertSessionHas('success');

        // U1 #1 TW 1 (30% dari 400) otomatis menjadi 120.0
        $this->assertEquals(120.0, (float) KpiIndicatorTarget::where('indicator_id', $u1Rev->id)->where('quarter', 1)->value('value'));

        // 3. Ubah Faktor Beautician agar non_medis treatment_factor menjadi 1.20 (sum weights = 2*0.9 + 1*1.2 = 3.0)
        $factors = KpiBeauticianFactor::where('period_id', $this->period->id)->get();
        $factorPayload = [];
        foreach ($factors as $fac) {
            $tf = $fac->qualification->value === 'non_medis' ? 1.20 : 0.90;
            $factorPayload[] = [
                'id' => $fac->id,
                'treatment_factor' => $tf,
                'infus_weight' => (float) $fac->infus_weight,
            ];
        }

        $this->actingAs($this->owner)
            ->put(route('kpi.kelola.distribusi.beautician', $this->period), ['factors' => $factorPayload])
            ->assertSessionHas('success');

        // Perawat/Bidan #1 TW 1 = 100 * (0.9 / 3.0) = 30.0
        $this->assertEqualsWithDelta(30.0, (float) KpiIndicatorTarget::where('indicator_id', $pbRev->id)->where('quarter', 1)->value('value'), 0.0002);
    }

    /**
     * Test 12: Owner dapat membuat periode tahun baru dari UI dan menyalin penuh struktur + reward dari periode sumber
     */
    public function test_owner_can_create_new_period_cloning_from_previous_year(): void
    {
        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.store'), [
                'year' => 2028,
                'label' => 'KPI Klinik Tahun 2028',
                'status' => 'berjalan',
                'source_period_id' => $this->period->id,
            ]);

        $newPeriod = KpiPeriod::where('year', 2028)->firstOrFail();
        $response->assertRedirect(route('kpi.kelola.periode', ['period_id' => $newPeriod->id]));
        $response->assertSessionHas('success');

        $this->assertSame('KPI Klinik Tahun 2028', $newPeriod->label);
        $this->assertSame(PeriodStatus::BERJALAN, $newPeriod->status);
        $this->assertSame($this->period->indicators()->count(), $newPeriod->indicators()->count());
        $this->assertSame($this->period->distributionShares()->count(), $newPeriod->distributionShares()->count());
        $this->assertSame($this->period->beauticianFactors()->count(), $newPeriod->beauticianFactors()->count());
        $this->assertSame($this->period->rewardPositions()->count(), $newPeriod->rewardPositions()->count());
        $this->assertNotNull($newPeriod->rewardParameters);
        $this->assertGreaterThan(0, $newPeriod->parameters()->count());

        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'create_period',
            'subject_type' => KpiPeriod::class,
            'subject_id' => $newPeriod->id,
        ]);

        // Tahun duplikat ditolak validasi
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.store'), [
                'year' => 2028,
                'source_period_id' => $this->period->id,
            ])
            ->assertSessionHasErrors('year');
    }

    /**
     * Test 13: Owner dapat membuat periode kosong (draf) lalu mengaktifkannya
     */
    public function test_owner_can_create_blank_draft_period_and_activate_it(): void
    {
        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.store'), [
                'year' => 2029,
                'status' => 'draft',
                'source_period_id' => '',
            ]);

        $draftPeriod = KpiPeriod::where('year', 2029)->firstOrFail();
        $response->assertRedirect(route('kpi.kelola.periode', ['period_id' => $draftPeriod->id]));
        $this->assertSame(PeriodStatus::DRAFT, $draftPeriod->status);
        $this->assertSame('Periode Tahun 2029', $draftPeriod->label);
        $this->assertGreaterThan(0, $draftPeriod->parameters()->count());
        $this->assertSame(2, $draftPeriod->beauticianFactors()->count());
        $this->assertSame(7, $draftPeriod->rewardPositions()->count());
        $this->assertNotNull($draftPeriod->rewardParameters);

        // Aktifkan periode draf
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.activate', $draftPeriod))
            ->assertSessionHas('success');

        $draftPeriod->refresh();
        $this->assertSame(PeriodStatus::BERJALAN, $draftPeriod->status);
        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'activate_period',
            'subject_id' => $draftPeriod->id,
        ]);
    }

    /**
     * Test 14: Salin indikator mencegah duplikasi ganda & melindungi realisasi yang sudah terisi
     */
    public function test_copy_previous_prevents_accidental_duplication_and_protects_realizations(): void
    {
        $newPeriod = KpiPeriod::create([
            'year' => 2028,
            'label' => 'Periode Tahun 2028',
            'active_quarter' => 1,
            'status' => PeriodStatus::BERJALAN,
        ]);

        // Salinan pertama sukses sekaligus menyalin asumsi & posisi reward
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.copy', $newPeriod), [
                'from_period_id' => $this->period->id,
            ])
            ->assertSessionHas('success');

        $initialCount = $this->period->indicators()->count();
        $this->assertSame($initialCount, $newPeriod->indicators()->count());
        $this->assertSame($this->period->rewardPositions()->count(), $newPeriod->rewardPositions()->count());
        $this->assertGreaterThan(0, $newPeriod->parameters()->count());

        // Salinan kedua tanpa replace_existing ditolak & tidak menduplikasi indikator
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.copy', $newPeriod), [
                'from_period_id' => $this->period->id,
            ])
            ->assertSessionHas('error');
        $this->assertSame($initialCount, $newPeriod->indicators()->count());

        // Tambah 1 realisasi di periode baru -> replace_existing wajib ditolak agar histori aman
        $ind = $newPeriod->indicators()->firstOrFail();
        KpiRealization::create([
            'indicator_id' => $ind->id,
            'quarter' => 1,
            'value' => 10,
            'status' => RealizationStatus::DRAFT,
            'input_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.copy', $newPeriod), [
                'from_period_id' => $this->period->id,
                'replace_existing' => true,
            ])
            ->assertSessionHas('error');
        $this->assertSame($initialCount, $newPeriod->indicators()->count());
    }

    /**
     * Test 15: Multi-tahun — beranda KPI memilih tahun aktif terbaru & dropdown posisi karyawan tidak duplikat lintas tahun
     */
    public function test_dashboard_picks_latest_active_year_and_karyawan_scopes_positions_to_active_period(): void
    {
        $this->actingAs($this->owner)
            ->post(route('kpi.kelola.periode.store'), [
                'year' => 2028,
                'status' => 'berjalan',
                'source_period_id' => $this->period->id,
            ])
            ->assertRedirect();

        $period2028 = KpiPeriod::where('year', 2028)->firstOrFail();

        // Beranda KPI tanpa query parameter otomatis tampilkan tahun aktif terbaru (2028)
        $dashRes = $this->actingAs($this->owner)->get(route('kpi.dashboard'));
        $dashRes->assertOk();
        $this->assertSame($period2028->id, $dashRes->viewData('period')->id);

        // Dengan query parameter ?period_id= tetap bisa meninjau tahun 2027
        $dash2027 = $this->actingAs($this->owner)->get(route('kpi.dashboard', ['period_id' => $this->period->id]));
        $dash2027->assertOk();
        $this->assertSame($this->period->id, $dash2027->viewData('period')->id);

        // Halaman kelola karyawan hanya memuat posisi reward milik periode aktif (7 baris, bukan 14)
        $empPage = $this->actingAs($this->owner)->get(route('kpi.kelola.karyawan'));
        $empPage->assertOk();
        $positions = $empPage->viewData('rewardPositions');
        $this->assertCount($period2028->rewardPositions()->count(), $positions);
        $this->assertTrue($positions->every(fn ($p) => $p->period_id === $period2028->id));
    }
}
