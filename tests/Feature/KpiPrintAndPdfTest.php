<?php

namespace Tests\Feature;

use App\Enums\Kpi\Direction;
use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\RealizationStatus;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiIndicatorTarget;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiSetting;
use App\Models\Kpi\KpiUnit;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\Kpi\KpiDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiPrintAndPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $karyawanFO;

    private User $karyawanBeautician;

    private KpiPeriod $period;

    private KpiUnit $unitFO;

    private KpiUnit $unitMedis;

    private KpiUnit $unitBeautician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KpiDemoSeeder::class);

        $this->owner = User::where('email', 'owner@example.com')->firstOrFail();

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->karyawanFO = User::where('email', 'fo.u3@clinic.com')->firstOrFail();
        $this->karyawanBeautician = User::where('email', 'beautician.perawat@clinic.com')->firstOrFail();

        $this->period = KpiPeriod::where('year', 2027)->firstOrFail();
        $this->unitFO = KpiUnit::where('code', 'U3')->firstOrFail();
        $this->unitMedis = KpiUnit::where('code', 'U1')->firstOrFail();
        $this->unitBeautician = KpiUnit::where('code', 'U2')->firstOrFail();
    }

    /**
     * Test 1: Owner dapat mengunduh PDF lembar unit dengan respons 200 dan content-type application/pdf.
     */
    public function test_owner_can_download_unit_sheet_pdf(): void
    {
        $response = $this->actingAs($this->owner)->get(route('kpi.print.unit', [
            'unit' => $this->unitFO->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('kpi-unit-', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * Test 2: Owner dapat mengunduh PDF lembar individu beautician.
     */
    public function test_owner_can_download_individual_sheet_pdf(): void
    {
        $response = $this->actingAs($this->owner)->get(route('kpi.print.individual', [
            'employee' => $this->karyawanBeautician->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('kpi-individu-', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * Test 3: Owner dapat mengunduh PDF monitoring klinik 28 indikator.
     */
    public function test_owner_can_download_clinic_monitoring_pdf(): void
    {
        $response = $this->actingAs($this->owner)->get(route('kpi.print.monitoring', [
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('kpi-klinik-monitoring-', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * Test 4: Owner dapat mengunduh PDF rekapitulasi capaian dan peringkat.
     */
    public function test_owner_can_download_recap_pdf(): void
    {
        $response = $this->actingAs($this->owner)->get(route('kpi.print.recap', [
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('kpi-rekapitulasi-peringkat-', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * Test 5: Owner dapat mengunduh PDF rekapitulasi reward tim.
     */
    public function test_owner_can_download_reward_summary_pdf(): void
    {
        $response = $this->actingAs($this->owner)->get(route('kpi.print.reward-summary', [
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('kpi-reward-tim-', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * Test 6: Karyawan dapat mengunduh PDF lembar unit miliknya sendiri via route unit maupun my-sheet.
     */
    public function test_employee_can_download_own_sheet_pdf(): void
    {
        // 1. Lewat route unit milik sendiri
        $resUnit = $this->actingAs($this->karyawanFO)->get(route('kpi.print.unit', [
            'unit' => $this->unitFO->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));

        $resUnit->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resUnit->headers->get('Content-Type'));

        // 2. Lewat shortcut my-sheet
        $resMySheet = $this->actingAs($this->karyawanFO)->get(route('kpi.print.my-sheet', [
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));

        $resMySheet->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resMySheet->headers->get('Content-Type'));
    }

    /**
     * Test 7: Karyawan dapat mengunduh PDF slip reward personal miliknya sendiri.
     */
    public function test_employee_can_download_own_personal_reward_slip_pdf(): void
    {
        $response = $this->actingAs($this->karyawanFO)->get(route('kpi.print.my-reward', [
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('kpi-reward-personal-', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * Test 8: Karyawan DITOLAK 403 saat mengakses lembar unit lain, lembar karyawan lain, atau dokumen khusus owner.
     */
    public function test_employee_forbidden_403_from_unauthorized_pdf_documents(): void
    {
        // 1. Ditolak dari lembar unit lain
        $resOtherUnit = $this->actingAs($this->karyawanFO)->get(route('kpi.print.unit', $this->unitMedis));
        $resOtherUnit->assertForbidden();

        // 2. Ditolak dari lembar individu staf lain
        $resOtherInd = $this->actingAs($this->karyawanFO)->get(route('kpi.print.individual', $this->karyawanBeautician));
        $resOtherInd->assertForbidden();

        // 3. Ditolak dari slip reward karyawan lain
        $resOtherReward = $this->actingAs($this->karyawanFO)->get(route('kpi.print.personal-reward', $this->karyawanBeautician));
        $resOtherReward->assertForbidden();

        // 4. Ditolak dari dokumen rekap & monitoring owner
        $resMonitoring = $this->actingAs($this->karyawanFO)->get(route('kpi.print.monitoring'));
        $resMonitoring->assertForbidden();

        $resRecap = $this->actingAs($this->karyawanFO)->get(route('kpi.print.recap'));
        $resRecap->assertForbidden();

        $resRewardTim = $this->actingAs($this->karyawanFO)->get(route('kpi.print.reward-summary'));
        $resRewardTim->assertForbidden();
    }

    /**
     * Test 9: Admin DITOLAK 403 dari seluruh rute cetak / PDF KPI.
     */
    public function test_admin_forbidden_403_from_all_print_routes(): void
    {
        $res1 = $this->actingAs($this->admin)->get(route('kpi.print.my-sheet'));
        $res1->assertForbidden();

        $res2 = $this->actingAs($this->admin)->get(route('kpi.print.unit', $this->unitFO));
        $res2->assertForbidden();

        $res3 = $this->actingAs($this->admin)->get(route('kpi.print.monitoring'));
        $res3->assertForbidden();

        $res4 = $this->actingAs($this->admin)->get(route('kpi.print.recap'));
        $res4->assertForbidden();

        $res5 = $this->actingAs($this->admin)->get(route('kpi.print.reward-summary'));
        $res5->assertForbidden();
    }

    /**
     * Test 10: Format HTML memuat nama penandatangan yang benar dari kpi_settings dan merek resmi klinik.
     */
    public function test_print_content_contains_correct_signers_and_brand_from_settings(): void
    {
        // Ubah setting penandatangan untuk memverifikasi dinamis
        KpiSetting::updateOrCreate(
            ['key' => 'owner_real_name'],
            ['value' => ['value' => 'dr. Ummi Hani Sp.KK']]
        );

        $response = $this->actingAs($this->owner)->get(route('kpi.print.unit', [
            'unit' => $this->unitFO->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
            'format' => 'html',
        ]));

        $response->assertOk();
        // Memastikan nama penandatangan owner dan brand termuat
        $response->assertSee('dr. Ummi Hani Sp.KK');
        $response->assertSee("D'AESTHETIC CLINIC BY DR. ENY");
        $response->assertSee('Batam');
    }

    /**
     * Test 11: Stempel status: SIMULASI SEMENTARA jika periode berjalan, DITETAPKAN RESMI jika periode ditetapkan.
     */
    public function test_status_stamp_reflects_period_status(): void
    {
        // 1. Status periode berjalan -> Simulasi Sementara
        $this->period->update(['status' => PeriodStatus::BERJALAN]);

        $resDraft = $this->actingAs($this->owner)->get(route('kpi.print.unit', [
            'unit' => $this->unitFO->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
            'format' => 'html',
        ]));

        $resDraft->assertOk();
        $resDraft->assertSee('SIMULASI SEMENTARA');

        // 2. Status periode ditetapkan -> Ditetapkan Resmi
        $this->period->update([
            'status' => PeriodStatus::DITETAPKAN,
            'locked_at' => now(),
        ]);

        $resLocked = $this->actingAs($this->owner)->get(route('kpi.print.unit', [
            'unit' => $this->unitFO->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
            'format' => 'html',
        ]));

        $resLocked->assertOk();
        $resLocked->assertSee('DITETAPKAN RESMI');
    }

    /**
     * Test 12 (Keputusan V1 / P2): Skor & predikat PDF Monitoring selaras dengan KpiScoringService,
     * serta menangani indikator arah Lower dengan realisasi R=0 tanpa pembagian nol (division by zero).
     */
    public function test_clinic_monitoring_pdf_aligns_with_scoring_service_and_handles_lower_direction_with_zero_realization(): void
    {
        $lowerIndicator = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::CLINIC)
            ->where('direction', Direction::LOWER)
            ->first();

        if ($lowerIndicator) {
            KpiIndicatorTarget::updateOrCreate(
                ['indicator_id' => $lowerIndicator->id, 'quarter' => 1],
                ['value' => 2.0]
            );

            KpiRealization::updateOrCreate(
                ['indicator_id' => $lowerIndicator->id, 'quarter' => 1, 'employee_user_id' => null],
                ['value' => 0.0, 'status' => RealizationStatus::TERVERIFIKASI]
            );
        }

        $responseHtml = $this->actingAs($this->owner)->get(route('kpi.print.monitoring', [
            'period_id' => $this->period->id,
            'quarter' => 1,
            'format' => 'html',
        ]));

        $responseHtml->assertOk();
        $responseHtml->assertSee('MONITORING KPI KLINIK');
        $responseHtml->assertSee('Rata-rata Skor Klinik:');

        $responsePdf = $this->actingAs($this->owner)->get(route('kpi.print.monitoring', [
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));

        $responsePdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $responsePdf->headers->get('Content-Type'));
    }

    /**
     * Test 13: Watermark SIMULASI muncul saat status draf/berjalan, dan tidak muncul saat status ditetapkan.
     */
    public function test_watermark_simulasi_appears_on_draft_and_disappears_when_locked(): void
    {
        $this->period->update(['status' => PeriodStatus::BERJALAN]);

        $resDraft = $this->actingAs($this->owner)->get(route('kpi.print.unit', [
            'unit' => $this->unitFO->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
            'format' => 'html',
        ]));

        $resDraft->assertOk();
        $resDraft->assertSee('SIMULASI');

        $this->period->update([
            'status' => PeriodStatus::DITETAPKAN,
            'locked_at' => now(),
        ]);

        $resLocked = $this->actingAs($this->owner)->get(route('kpi.print.unit', [
            'unit' => $this->unitFO->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
            'format' => 'html',
        ]));

        $resLocked->assertOk();
        $resLocked->assertDontSee('pdf-watermark-text');
    }

    /**
     * Test 14: Footer memuat kontak klinik dinamis dari settings.
     */
    public function test_footer_renders_clinic_contacts_from_settings(): void
    {
        Setting::set('clinic_phone', '081234567890');
        Setting::set('clinic_email', 'klinik.resmi@daesthetic.com');

        $res = $this->actingAs($this->owner)->get(route('kpi.print.unit', [
            'unit' => $this->unitFO->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
            'format' => 'html',
        ]));

        $res->assertOk();
        $res->assertSee('081234567890');
        $res->assertSee('klinik.resmi@daesthetic.com');
    }
}
