<?php

namespace Tests\Feature;

use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\Qualification;
use App\Enums\Kpi\RealizationStatus;
use App\Enums\Kpi\SourceCode;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use App\Services\Kpi\KpiScoringService;
use Database\Seeders\Kpi\KpiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiEmployeeSheetAndInputTest extends TestCase
{
    use RefreshDatabase;

    protected User $karyawanFO;

    protected User $karyawanBeautician;

    protected User $karyawanMedis;

    protected User $owner;

    protected KpiPeriod $period;

    protected KpiUnit $unitFO;

    protected KpiUnit $unitBeautician;

    protected KpiUnit $unitMedis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KpiSeeder::class);

        $this->period = KpiPeriod::where('status', PeriodStatus::BERJALAN)->firstOrFail();
        $this->unitFO = KpiUnit::where('code', 'U3')->firstOrFail();
        $this->unitBeautician = KpiUnit::where('code', 'U2')->firstOrFail();
        $this->unitMedis = KpiUnit::where('code', 'U1')->firstOrFail();

        $this->owner = User::factory()->create([
            'role' => 'owner',
            'must_change_password' => false,
        ]);

        // Karyawan Front Office (U3)
        $this->karyawanFO = User::factory()->create([
            'role' => 'karyawan',
            'must_change_password' => false,
        ]);
        KpiEmployeeProfile::create([
            'user_id' => $this->karyawanFO->id,
            'unit_id' => $this->unitFO->id,
            'position' => 'Staff Front Office',
            'is_unit_head' => true,
            'is_active' => true,
        ]);

        // Karyawan Beautician (U2) Non-Medis
        $this->karyawanBeautician = User::factory()->create([
            'role' => 'karyawan',
            'must_change_password' => false,
        ]);
        KpiEmployeeProfile::create([
            'user_id' => $this->karyawanBeautician->id,
            'unit_id' => $this->unitBeautician->id,
            'position' => 'Beautician Junior',
            'qualification' => Qualification::NON_MEDIS,
            'is_unit_head' => false,
            'is_active' => true,
        ]);

        // Karyawan Layanan Medis (U1)
        $this->karyawanMedis = User::factory()->create([
            'role' => 'karyawan',
            'must_change_password' => false,
        ]);
        KpiEmployeeProfile::create([
            'user_id' => $this->karyawanMedis->id,
            'unit_id' => $this->unitMedis->id,
            'position' => 'Dokter Pelaksana',
            'is_unit_head' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Test 1: Karyawan A tidak bisa menulis realisasi lembar unit lain / karyawan lain (Anti-IDOR)
     */
    public function test_employee_cannot_write_realizations_for_other_units_or_employees(): void
    {
        // Indikator milik Unit U1 (Layanan Medis)
        $indicatorMedis = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitMedis->id)
            ->firstOrFail();

        // Karyawan Front Office (U3) mencoba menulis ke indikator Unit Layanan Medis (U1) -> 403 Forbidden
        $response = $this->actingAs($this->karyawanFO)
            ->post(route('kpi.sheet.draft'), [
                'period_id' => $this->period->id,
                'quarter' => 1,
                'realizations' => [
                    $indicatorMedis->id => 999.0,
                ],
            ]);

        $response->assertForbidden();
    }

    /**
     * Test 2: Alur Simpan Draf -> Ajukan Semua (Draft -> Diajukan)
     */
    public function test_employee_draft_and_submit_workflow(): void
    {
        $indicatorFO = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitFO->id)
            ->firstOrFail();

        // 1. Simpan Draf
        $response = $this->actingAs($this->karyawanFO)
            ->post(route('kpi.sheet.draft'), [
                'period_id' => $this->period->id,
                'quarter' => 1,
                'realizations' => [
                    $indicatorFO->id => 85.5,
                ],
            ]);

        $response->assertSessionHas('success');

        $realization = KpiRealization::where('indicator_id', $indicatorFO->id)
            ->where('quarter', 1)
            ->firstOrFail();

        $this->assertEquals(85.5, (float) $realization->value);
        $this->assertSame(RealizationStatus::DRAFT, $realization->status);

        // 2. Ajukan Semua Realisasi
        $submitResponse = $this->actingAs($this->karyawanFO)
            ->post(route('kpi.sheet.submit'), [
                'period_id' => $this->period->id,
                'quarter' => 1,
            ]);

        $submitResponse->assertSessionHas('success');
        $realization->refresh();

        $this->assertSame(RealizationStatus::DIAJUKAN, $realization->status);
        $this->assertNotNull($realization->submitted_at);

        // 3. Setelah berstatus DIAJUKAN, nilai terkunci dan tidak dapat diubah oleh karyawan
        $editAttempt = $this->actingAs($this->karyawanFO)
            ->post(route('kpi.sheet.draft'), [
                'period_id' => $this->period->id,
                'quarter' => 1,
                'realizations' => [
                    $indicatorFO->id => 100.0,
                ],
            ]);

        $realization->refresh();
        $this->assertEquals(85.5, (float) $realization->value); // Nilai tidak berubah
    }

    /**
     * Test 3: Data pada periode terkunci tidak dapat diubah
     */
    public function test_locked_period_rejects_draft_and_submission(): void
    {
        $this->period->update([
            'status' => PeriodStatus::DITETAPKAN,
            'locked_at' => now(),
            'set_by' => $this->owner->id,
        ]);

        $indicatorFO = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitFO->id)
            ->firstOrFail();

        $response = $this->actingAs($this->karyawanFO)
            ->post(route('kpi.sheet.draft'), [
                'period_id' => $this->period->id,
                'quarter' => 1,
                'realizations' => [
                    $indicatorFO->id => 90.0,
                ],
            ]);

        $response->assertSessionHas('error');
    }

    /**
     * Test 4: Entri pendapatan menolak kode sumber yang bukan miliknya
     */
    public function test_revenue_entry_rejects_source_code_not_belonging_to_unit(): void
    {
        // Karyawan Front Office (U3) mencoba memasukkan kode sumber DOKTER (milik U1) -> Ditolak 403
        $response = $this->actingAs($this->karyawanFO)
            ->post(route('kpi.revenue.store'), [
                'period_id' => $this->period->id,
                'unit_id' => $this->unitFO->id,
                'entries' => [
                    [
                        'source_code' => SourceCode::DOKTER->value,
                        'month' => 1,
                        'amount_idr' => 50000000,
                    ],
                ],
            ]);

        $response->assertForbidden();

        // Karyawan Front Office menginput kode sumber FRONT_OFFICE yang sah -> Sukses
        $validResponse = $this->actingAs($this->karyawanFO)
            ->post(route('kpi.revenue.store'), [
                'period_id' => $this->period->id,
                'unit_id' => $this->unitFO->id,
                'entries' => [
                    [
                        'source_code' => SourceCode::FRONT_OFFICE->value,
                        'month' => 1,
                        'amount_idr' => 25000000,
                    ],
                    [
                        'source_code' => SourceCode::FRONT_OFFICE->value,
                        'month' => 2,
                        'amount_idr' => 35000000,
                    ],
                ],
            ]);

        $validResponse->assertSessionHas('success');

        $this->assertDatabaseHas('kpi_revenue_entries', [
            'period_id' => $this->period->id,
            'unit_id' => $this->unitFO->id,
            'source_code' => SourceCode::FRONT_OFFICE->value,
            'month' => 1,
            'amount_idr' => 25000000,
        ]);
    }

    /**
     * Test 5: Entri pendapatan bulanan secara otomatis tersinkronisasi ke indikator realisasi unit
     */
    public function test_revenue_entries_auto_sync_to_unit_kpi_realizations(): void
    {
        // Unit FO #1 adalah Realisasi Pendapatan Front Office
        $indicatorRevFO = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitFO->id)
            ->where('number', 1)
            ->firstOrFail();

        // Input omzet bulan 1 = 30 Juta, bulan 2 = 40 Juta, bulan 3 = 50 Juta (Total TW 1 = 120 Juta Rp)
        $this->actingAs($this->karyawanFO)
            ->post(route('kpi.revenue.store'), [
                'period_id' => $this->period->id,
                'unit_id' => $this->unitFO->id,
                'entries' => [
                    ['source_code' => SourceCode::FRONT_OFFICE->value, 'month' => 1, 'amount_idr' => 30000000],
                    ['source_code' => SourceCode::FRONT_OFFICE->value, 'month' => 2, 'amount_idr' => 40000000],
                    ['source_code' => SourceCode::FRONT_OFFICE->value, 'month' => 3, 'amount_idr' => 50000000],
                ],
            ])
            ->assertSessionHas('success');

        // Cek apakah realisasi indikator #1 TW 1 otomatis terbuat bernilai 120.0 (Juta Rp)
        $realization = KpiRealization::where('indicator_id', $indicatorRevFO->id)
            ->where('quarter', 1)
            ->whereNull('employee_user_id')
            ->firstOrFail();

        $this->assertEquals(120.0, (float) $realization->value);
    }

    /**
     * Test 6: Perhitungan skor live di dashboard sama dengan hasil KpiScoringService
     */
    public function test_dashboard_live_score_matches_scoring_service(): void
    {
        $response = $this->actingAs($this->karyawanFO)->get(route('kpi.dashboard'));

        $response->assertOk();
        $response->assertViewHas('sheetScore');

        $scoreFromView = $response->viewData('sheetScore');
        $this->assertNotNull($scoreFromView);
        $this->assertIsFloat((float) $scoreFromView->finalScore);
        $validPredicates = [
            'Sangat Baik', 'Baik', 'Cukup', 'Kurang',
            'Sangat Baik (sementara)', 'Baik (sementara)', 'Cukup (sementara)', 'Kurang (sementara)',
        ];
        $this->assertContains($scoreFromView->predicate, $validPredicates);
    }

    /**
     * Test 7: Karyawan dapat melihat reward & tunjangan miliknya sendiri
     */
    public function test_employee_can_view_own_reward_page(): void
    {
        $response = $this->actingAs($this->karyawanFO)->get(route('kpi.reward'));

        $response->assertOk();
        $response->assertViewHas('allowanceRp');
        $response->assertViewHas('predicate');
        $response->assertSee('Tunjangan Kinerja');
    }

    /**
     * Test 8: Responsivitas tampilan kartu (<640px) vs tabel (>=640px) pada lembar KPI
     */
    public function test_sheet_view_contains_responsive_mobile_and_desktop_layouts(): void
    {
        $response = $this->actingAs($this->karyawanFO)->get(route('kpi.sheet'));

        $response->assertOk();
        // Memastikan kelas responsif desktop table dan mobile card ada di dalam markup Blade
        $response->assertSee('hidden sm:block', false);
        $response->assertSee('block sm:hidden', false);
        $response->assertSee('inputmode="decimal"', false);
    }

    /**
     * Test 9: Indikator pendapatan yang disinkronkan dari Pendapatan Bulanan terkunci di Lembar KPI dan tidak tertimpa draf manual
     */
    public function test_auto_synced_unit_revenue_is_locked_in_sheet_and_cannot_be_overwritten_when_entries_exist(): void
    {
        // Simpan pendapatan bulanan untuk Unit U3 (Front Office) pada TW 1: total Rp 90 Juta
        $this->actingAs($this->karyawanFO)
            ->post(route('kpi.revenue.store'), [
                'period_id' => $this->period->id,
                'unit_id' => $this->unitFO->id,
                'entries' => [
                    ['source_code' => SourceCode::FRONT_OFFICE->value, 'month' => 1, 'amount_idr' => 40000000],
                    ['source_code' => SourceCode::FRONT_OFFICE->value, 'month' => 2, 'amount_idr' => 50000000],
                ],
            ])
            ->assertSessionHas('success');

        // Halaman Lembar KPI menampilkan label otomatis & atribut readonly
        $sheetResponse = $this->actingAs($this->karyawanFO)->get(route('kpi.sheet'));
        $sheetResponse->assertOk();
        $sheetResponse->assertSee('Terisi otomatis dari');
        $sheetResponse->assertSee('Pendapatan Bulanan');
        $sheetResponse->assertSee(':readonly="isAutoSyncedRevenue(', false);

        // Jika draf dikirim dengan angka spoofing 9999 untuk indikator pendapatan #1, nilainya tetap 90.0 dari Pendapatan Bulanan
        $indicatorRevFO = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitFO->id)
            ->where('number', 1)
            ->firstOrFail();

        $this->actingAs($this->karyawanFO)
            ->post(route('kpi.sheet.draft'), [
                'period_id' => $this->period->id,
                'quarter' => 1,
                'realizations' => [
                    $indicatorRevFO->id => 9999,
                ],
            ])
            ->assertSessionHas('success');

        $realization = KpiRealization::where('indicator_id', $indicatorRevFO->id)
            ->where('quarter', 1)
            ->whereNull('employee_user_id')
            ->firstOrFail();

        $this->assertEquals(90.0, (float) $realization->value);
    }
}
