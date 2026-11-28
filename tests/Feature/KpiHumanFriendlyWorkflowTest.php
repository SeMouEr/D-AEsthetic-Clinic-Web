<?php

namespace Tests\Feature;

use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\Qualification;
use App\Enums\Kpi\RealizationStatus;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiPeriodParameter;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiRewardParameter;
use App\Models\Kpi\KpiSetting;
use App\Models\Kpi\KpiUnit;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Kpi\KpiClinicDataSuggestionService;
use Carbon\Carbon;
use Database\Seeders\Kpi\KpiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiHumanFriendlyWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $beautician;

    protected KpiPeriod $period;

    protected KpiUnit $unitBeautician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KpiSeeder::class);

        $this->period = KpiPeriod::where('status', PeriodStatus::BERJALAN)->firstOrFail();
        $this->unitBeautician = KpiUnit::where('code', 'U2')->firstOrFail();

        $this->owner = User::factory()->create([
            'role' => 'owner',
            'must_change_password' => false,
        ]);

        $this->beautician = User::factory()->create([
            'role' => 'karyawan',
            'must_change_password' => false,
        ]);

        KpiEmployeeProfile::create([
            'user_id' => $this->beautician->id,
            'unit_id' => $this->unitBeautician->id,
            'position' => 'Terapis Beautician',
            'qualification' => Qualification::NON_MEDIS,
            'is_unit_head' => false,
            'is_active' => true,
        ]);
    }

    public function test_employee_can_save_and_submit_human_scale_inputs_in_single_action(): void
    {
        $millionInd = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::INDIVIDUAL)
            ->where('uom', 'Juta Rp')
            ->where('qualification_scope', '!=', 'perawat_bidan')
            ->firstOrFail();

        $percentInd = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::INDIVIDUAL)
            ->where('uom', '%')
            ->firstOrFail();

        $response = $this->actingAs($this->beautician)->post(route('kpi.sheet.draft'), [
            '_human_scale' => '1',
            'submit_mode' => 'submit',
            'period_id' => $this->period->id,
            'quarter' => 1,
            'realizations' => [
                $millionInd->id => '28.500.000',
                $percentInd->id => '92,5',
            ],
            'notes' => [
                $millionInd->id => 'Rekap kasir Januari-Maret',
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $savedMillion = KpiRealization::where('indicator_id', $millionInd->id)
            ->where('employee_user_id', $this->beautician->id)
            ->where('quarter', 1)
            ->firstOrFail();

        $savedPercent = KpiRealization::where('indicator_id', $percentInd->id)
            ->where('employee_user_id', $this->beautician->id)
            ->where('quarter', 1)
            ->firstOrFail();

        $this->assertEqualsWithDelta(28.5, (float) $savedMillion->value, 0.0001);
        $this->assertSame(RealizationStatus::DIAJUKAN, $savedMillion->status);
        $this->assertSame('Rekap kasir Januari-Maret', $savedMillion->notes);

        $this->assertEqualsWithDelta(0.925, (float) $savedPercent->value, 0.0001);
        $this->assertSame(RealizationStatus::DIAJUKAN, $savedPercent->status);
    }

    public function test_owner_can_batch_input_clinic_indicators_with_human_scale(): void
    {
        $thousandInd = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::CLINIC)
            ->where('is_summable_to_clinic', false)
            ->where('uom', 'Ribu Rp')
            ->firstOrFail();

        $percentInd = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::CLINIC)
            ->where('is_summable_to_clinic', false)
            ->where('uom', '%')
            ->firstOrFail();

        $response = $this->actingAs($this->owner)->post(route('kpi.kelola.monitoring.batch-input'), [
            '_human_scale' => '1',
            'period_id' => $this->period->id,
            'quarter' => 1,
            'values' => [
                $thousandInd->id => '425.000',
                $percentInd->id => '62,5',
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $realThousand = KpiRealization::where('indicator_id', $thousandInd->id)
            ->where('quarter', 1)
            ->whereNull('employee_user_id')
            ->firstOrFail();

        $realPercent = KpiRealization::where('indicator_id', $percentInd->id)
            ->where('quarter', 1)
            ->whereNull('employee_user_id')
            ->firstOrFail();

        $this->assertEqualsWithDelta(425.0, (float) $realThousand->value, 0.0001);
        $this->assertSame(RealizationStatus::TERVERIFIKASI, $realThousand->status);

        $this->assertEqualsWithDelta(0.625, (float) $realPercent->value, 0.0001);
        $this->assertSame(RealizationStatus::TERVERIFIKASI, $realPercent->status);
    }

    public function test_owner_setup_forms_convert_human_scale_percentages_and_rupiah(): void
    {
        // 1. Period assumptions form (full Rupiah & 0-100%)
        $periodResp = $this->actingAs($this->owner)->put(route('kpi.kelola.periode.update', $this->period), [
            '_human_scale' => '1',
            'revenue_last_year_million' => '1.450.000.000',
            'target_revenue_q1_million' => '350.000.000',
            'target_revenue_growth_per_quarter' => '12',
            'visits_last_year' => '6.200',
            'target_visits_growth' => '15',
            'new_patients_last_year' => '1.600',
            'target_new_patients_growth' => '20',
            'cumulative_share_q1' => '23',
            'cumulative_share_q2' => '48',
            'cumulative_share_q3' => '73',
            'cumulative_share_q4' => '100',
        ]);
        $periodResp->assertRedirect();
        $periodResp->assertSessionHasNoErrors();

        $revLastParam = KpiPeriodParameter::where('period_id', $this->period->id)
            ->where('key', 'revenue_last_year_million')
            ->value('value');
        $growthParam = KpiPeriodParameter::where('period_id', $this->period->id)
            ->where('key', 'target_revenue_growth_per_quarter')
            ->value('value');

        $this->assertEqualsWithDelta(1450.0, (float) $revLastParam, 0.001);
        $this->assertEqualsWithDelta(0.12, (float) $growthParam, 0.0001);

        // 2. General settings form (0-200%)
        $settingResp = $this->actingAs($this->owner)->put(route('kpi.kelola.setting.update'), [
            '_human_scale' => '1',
            'brand_name' => "D'Aesthetic Clinic by dr. Eny",
            'owner_real_name' => 'dr. Ummi Hani',
            'city' => 'Batam',
            'cap_max_achievement' => '120',
            'threshold_almost_achieved' => '85',
            'threshold_needs_attention' => '70',
            'min_unit_score_for_bonus' => '100',
        ]);
        $settingResp->assertRedirect();
        $settingResp->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(1.20, (float) KpiSetting::get('cap_max_achievement'), 0.001);
        $this->assertEqualsWithDelta(0.85, (float) KpiSetting::get('threshold_almost_achieved'), 0.001);

        // 3. Reward parameters form (0-100%)
        $rewardResp = $this->actingAs($this->owner)->put(route('kpi.kelola.reward.parameters'), [
            '_human_scale' => '1',
            'period_id' => $this->period->id,
            'bonus_percent_revenue' => '2,5',
            'bonus_percent_excess' => '10',
            'min_unit_score' => '100',
            'partial_share' => '50',
        ]);
        $rewardResp->assertRedirect();
        $rewardResp->assertSessionHasNoErrors();

        $rewardParam = KpiRewardParameter::where('period_id', $this->period->id)->firstOrFail();
        $this->assertEqualsWithDelta(0.025, (float) $rewardParam->bonus_percent_revenue, 0.0001);
        $this->assertEqualsWithDelta(0.50, (float) $rewardParam->partial_share, 0.0001);
    }

    public function test_owner_control_center_and_employee_dashboard_render_cleanly(): void
    {
        $ownerDash = $this->actingAs($this->owner)->get(route('kpi.dashboard'));
        $ownerDash->assertOk();
        $ownerDash->assertSee('Pusat Kendali KPI Klinik');
        $ownerDash->assertSee('Owner Klinik (dr. Ummi Hani)');
        $ownerDash->assertSee('Omzet Klinik Triwulan');
        $ownerDash->assertSee('Terapis Beautician');
        $ownerDash->assertSee('Isi KPI Dokter (U1)');
        $ownerDash->assertSee('Isi KPI Dokter Sekarang');
        $ownerDash->assertSee('Akun Karyawan KPI');
        $ownerDash->assertSee(route('kpi.kelola.karyawan'));
        $ownerDash->assertSee(route('kpi.panduan'));
        $ownerDash->assertSee(route('kpi.kelola.verifikasi'));

        $karyawanPage = $this->actingAs($this->owner)->get(route('kpi.kelola.karyawan'));
        $karyawanPage->assertOk();
        $karyawanPage->assertSee('Plafon &amp; Poin Jabatan', false);

        $rewardPage = $this->actingAs($this->owner)->get(route('kpi.kelola.reward'));
        $rewardPage->assertOk();
        $rewardPage->assertSee('≥ 100%');
        $rewardPage->assertSee(route('kpi.kelola.periode'));

        $staffDash = $this->actingAs($this->beautician)->get(route('kpi.dashboard'));
        $staffDash->assertOk();
        $staffDash->assertSee('Karyawan Unit');
        $staffDash->assertSee('Isi Capaian KPI Sekarang');
        $staffDash->assertSee(route('kpi.panduan'));
        $staffDash->assertDontSee('Omzet Bulanan Unit');

        $staffSheet = $this->actingAs($this->beautician)->get(route('kpi.sheet'));
        $staffSheet->assertOk();
        $staffSheet->assertSee('Selesai (');
    }

    public function test_owner_and_employee_can_access_dedicated_kpi_guide_page(): void
    {
        $ownerGuide = $this->actingAs($this->owner)->get(route('kpi.panduan'));
        $ownerGuide->assertOk();
        $ownerGuide->assertSee('Panduan Lengkap Penggunaan KPI');
        $ownerGuide->assertSee('1. Panduan Owner');
        $ownerGuide->assertSee('2. Panduan Karyawan');
        $ownerGuide->assertSee('3. Latihan Praktik Interaktif');

        $staffGuide = $this->actingAs($this->beautician)->get(route('kpi.panduan'));
        $staffGuide->assertOk();
        $staffGuide->assertSee('Panduan Lengkap Penggunaan KPI');
        $staffGuide->assertSee('1. Panduan Karyawan');
        $staffGuide->assertSee('2. Latihan Praktik Interaktif');
        $staffGuide->assertDontSee('Peta Kerja Pimpinan Klinik');

        $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
        $customer = User::factory()->create(['role' => 'customer', 'must_change_password' => false]);

        $this->actingAs($admin)->get(route('kpi.panduan'))->assertForbidden();
        $this->actingAs($customer)->get(route('kpi.panduan'))->assertForbidden();
    }

    public function test_owner_can_fill_and_verify_doctor_u1_kpi_sheet_directly(): void
    {
        $u1 = KpiUnit::where('code', 'U1')->firstOrFail();

        $doctorSheetPage = $this->actingAs($this->owner)->get(route('kpi.sheet', ['unit_id' => $u1->id]));
        $doctorSheetPage->assertOk();
        $doctorSheetPage->assertSee('LEMBAR KPI DOKTER (UNIT U1)');
        $doctorSheetPage->assertSee('Isi KPI Dokter:');
        $doctorSheetPage->assertSee('Ganti Unit / Terapis Lain');
        $doctorSheetPage->assertDontSee('Alur Evaluasi Triwulan');

        $percentInd = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::UNIT)
            ->where('unit_id', $u1->id)
            ->where('uom', '%')
            ->firstOrFail();

        $submitResponse = $this->actingAs($this->owner)->post(route('kpi.sheet.draft'), [
            '_human_scale' => '1',
            'submit_mode' => 'submit',
            'period_id' => $this->period->id,
            'quarter' => 1,
            'realizations' => [
                $percentInd->id => '90',
            ],
        ]);

        $submitResponse->assertRedirect();
        $submitResponse->assertSessionHas('success');

        $saved = KpiRealization::where('indicator_id', $percentInd->id)
            ->where('quarter', 1)
            ->whereNull('employee_user_id')
            ->firstOrFail();

        $this->assertEqualsWithDelta(0.90, (float) $saved->value, 0.0001);
        $this->assertSame(RealizationStatus::TERVERIFIKASI, $saved->status);
    }

    public function test_employee_and_doctor_can_attach_optional_evidence_links_and_owner_sees_them_in_verification(): void
    {
        $millionInd = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::INDIVIDUAL)
            ->where('uom', 'Juta Rp')
            ->where('qualification_scope', '!=', 'perawat_bidan')
            ->firstOrFail();

        $percentInd = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::INDIVIDUAL)
            ->where('uom', '%')
            ->firstOrFail();

        // 1. Unsafe scheme rejected
        $unsafeResp = $this->actingAs($this->beautician)->post(route('kpi.sheet.draft'), [
            '_human_scale' => '1',
            'submit_mode' => 'draft',
            'period_id' => $this->period->id,
            'quarter' => 1,
            'realizations' => [
                $millionInd->id => '20.000.000',
            ],
            'evidence_urls' => [
                $millionInd->id => 'javascript:alert(1)',
            ],
        ]);
        $unsafeResp->assertSessionHasErrors(["evidence_urls.{$millionInd->id}"]);

        // 2. Employee submits with URL missing https:// on 1st indicator & blank optional link on 2nd
        $submitResp = $this->actingAs($this->beautician)->post(route('kpi.sheet.draft'), [
            '_human_scale' => '1',
            'submit_mode' => 'submit',
            'period_id' => $this->period->id,
            'quarter' => 1,
            'realizations' => [
                $millionInd->id => '25.000.000',
                $percentInd->id => '90',
            ],
            'evidence_urls' => [
                $millionInd->id => 'drive.google.com/file/d/abc123/view',
                $percentInd->id => '',
            ],
        ]);
        $submitResp->assertRedirect();
        $submitResp->assertSessionHasNoErrors();

        $savedWithLink = KpiRealization::where('indicator_id', $millionInd->id)
            ->where('employee_user_id', $this->beautician->id)
            ->where('quarter', 1)
            ->firstOrFail();

        $savedWithoutLink = KpiRealization::where('indicator_id', $percentInd->id)
            ->where('employee_user_id', $this->beautician->id)
            ->where('quarter', 1)
            ->firstOrFail();

        $this->assertSame('https://drive.google.com/file/d/abc123/view', $savedWithLink->evidence_url);
        $this->assertNull($savedWithoutLink->evidence_url);

        // 3. Owner sees clickable Lihat Bukti link in verification queue
        $verifPage = $this->actingAs($this->owner)->get(route('kpi.kelola.verifikasi'));
        $verifPage->assertOk();
        $verifPage->assertSee('Lihat Bukti');
        $verifPage->assertSee('https://drive.google.com/file/d/abc123/view');

        // 4. Owner correcting value preserves employee's evidence_url
        $correctResp = $this->actingAs($this->owner)->post(route('kpi.kelola.verifikasi.correct', $savedWithLink), [
            '_human_scale' => '1',
            'value' => '26.000.000',
            'notes' => 'Disesuaikan rekap kasir',
        ]);
        $correctResp->assertRedirect();
        $correctResp->assertSessionHasNoErrors();

        $savedWithLink->refresh();
        $this->assertSame('Disesuaikan rekap kasir', $savedWithLink->notes);
        $this->assertSame('https://drive.google.com/file/d/abc123/view', $savedWithLink->evidence_url);

        // 5. Doctor (U1) optional evidence link also saves cleanly
        $u1 = KpiUnit::where('code', 'U1')->firstOrFail();
        $u1Ind = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::UNIT)
            ->where('unit_id', $u1->id)
            ->where('uom', '%')
            ->firstOrFail();

        $u1Resp = $this->actingAs($this->owner)->post(route('kpi.sheet.draft'), [
            '_human_scale' => '1',
            'submit_mode' => 'submit',
            'period_id' => $this->period->id,
            'quarter' => 1,
            'realizations' => [
                $u1Ind->id => '95',
            ],
            'evidence_urls' => [
                $u1Ind->id => 'https://docs.google.com/spreadsheets/d/dokter-u1',
            ],
        ]);
        $u1Resp->assertRedirect();
        $u1Resp->assertSessionHasNoErrors();

        $u1Saved = KpiRealization::where('indicator_id', $u1Ind->id)
            ->where('quarter', 1)
            ->whereNull('employee_user_id')
            ->firstOrFail();
        $this->assertSame('https://docs.google.com/spreadsheets/d/dokter-u1', $u1Saved->evidence_url);
        $this->assertSame(RealizationStatus::TERVERIFIKASI, $u1Saved->status);
    }

    public function test_clinic_data_suggestion_service_maps_paid_pos_orders(): void
    {
        $paidDate = Carbon::create((int) $this->period->year, 2, 15, 10, 0, 0);

        $order = Order::create([
            'order_code' => 'INV-KPI-001',
            'customer_type' => 'guest',
            'customer_name' => 'Pasien Uji',
            'source' => 'pos',
            'subtotal' => 500000,
            'discount_amount' => 0,
            'total_amount' => 500000,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'paid_at' => $paidDate,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'item_type' => 'product',
            'item_name_snapshot' => 'Cream Malam',
            'quantity' => 1,
            'unit_price' => 200000,
            'discount_amount' => 0,
            'subtotal' => 200000,
        ]);

        $clinicIndicators = KpiIndicator::where('period_id', $this->period->id)
            ->where('scope', IndicatorScope::CLINIC)
            ->get();

        $service = app(KpiClinicDataSuggestionService::class);
        $suggestions = $service->forIndicators($this->period, 1, $clinicIndicators);

        $this->assertNotEmpty($suggestions);
    }
}
