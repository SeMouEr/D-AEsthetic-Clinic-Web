<?php

namespace Tests\Feature;

use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\Qualification;
use App\Enums\Kpi\RealizationStatus;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiRevenueEntry;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use App\Services\Kpi\KpiRewardCalculationService;
use App\Services\Kpi\KpiScoringService;
use App\Services\Kpi\TargetResolver;
use App\Support\KpiFormatHelper;
use Database\Seeders\Kpi\KpiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiExcelAlignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private KpiPeriod $period;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KpiSeeder::class);

        $this->owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->period = KpiPeriod::where('year', 2027)->firstOrFail();
    }

    public function test_target_resolver_keeps_manual_kpi_28_and_exact_juta_rp_remainders(): void
    {
        app(TargetResolver::class)->syncPeriodTargets($this->period);

        $u1 = KpiUnit::where('code', 'U1')->firstOrFail();
        $u2 = KpiUnit::where('code', 'U2')->firstOrFail();
        $u4 = KpiUnit::where('code', 'U4')->firstOrFail();

        $u1Ind9 = KpiIndicator::with('targets')->where('period_id', $this->period->id)->where('unit_id', $u1->id)->where('scope', IndicatorScope::UNIT)->where('number', 9)->firstOrFail();
        $u2Ind13 = KpiIndicator::with('targets')->where('period_id', $this->period->id)->where('unit_id', $u2->id)->where('scope', IndicatorScope::UNIT)->where('number', 13)->firstOrFail();
        $u4Ind1 = KpiIndicator::with('targets')->where('period_id', $this->period->id)->where('unit_id', $u4->id)->where('scope', IndicatorScope::UNIT)->where('number', 1)->firstOrFail();

        // U1 #9 = [0, 1, 1, 1] and U2 #13 = [0, 0, 0, 1] must not be wiped by share sync
        $this->assertEquals([0.0, 1.0, 1.0, 1.0], $u1Ind9->targets->sortBy('quarter')->pluck('value')->map(fn ($v) => (float) $v)->values()->all());
        $this->assertEquals([0.0, 0.0, 0.0, 1.0], $u2Ind13->targets->sortBy('quarter')->pluck('value')->map(fn ($v) => (float) $v)->values()->all());

        // U4 #1 remainder targets keep exact decimals matching Excel (=Target - SUM(shares))
        $u4Targets = $u4Ind1->targets->sortBy('quarter')->pluck('value')->map(fn ($v) => (float) $v)->values()->all();
        $this->assertEquals([81.0, 174.0, 273.3, 382.53], $u4Targets);
    }

    public function test_mutual_fill_only_pairs_revenue_and_new_patients_and_preserves_lower_direction(): void
    {
        $u3 = KpiUnit::where('code', 'U3')->firstOrFail();
        $u4 = KpiUnit::where('code', 'U4')->firstOrFail();

        // Seed U3 & U4 realizations for Q1
        // 1) Revenue mutual pair (U3 #1 vs U4 #1): FO low (25/50=0.5), MKT high (120/81 -> combined 145/131=1.1069)
        $u3Revenue = KpiIndicator::where('period_id', $this->period->id)->where('unit_id', $u3->id)->where('number', 1)->firstOrFail();
        $u4Revenue = KpiIndicator::where('period_id', $this->period->id)->where('unit_id', $u4->id)->where('number', 1)->firstOrFail();
        KpiRealization::create(['indicator_id' => $u3Revenue->id, 'quarter' => 1, 'value' => 25.0, 'status' => RealizationStatus::TERVERIFIKASI]);
        KpiRealization::create(['indicator_id' => $u4Revenue->id, 'quarter' => 1, 'value' => 120.0, 'status' => RealizationStatus::TERVERIFIKASI]);

        // 2) Google Reviews (U3 #8 vs U4 #8): MUST NOT trigger mutual fill!
        $u3Reviews = KpiIndicator::where('period_id', $this->period->id)->where('unit_id', $u3->id)->where('number', 8)->firstOrFail();
        $u4Reviews = KpiIndicator::where('period_id', $this->period->id)->where('unit_id', $u4->id)->where('number', 8)->firstOrFail();
        $this->assertNull($u3Reviews->mutual_group);
        $this->assertNull($u4Reviews->mutual_group);
        KpiRealization::create(['indicator_id' => $u3Reviews->id, 'quarter' => 1, 'value' => 3.0, 'status' => RealizationStatus::TERVERIFIKASI]); // 3/15 = 0.20
        KpiRealization::create(['indicator_id' => $u4Reviews->id, 'quarter' => 1, 'value' => 30.0, 'status' => RealizationStatus::TERVERIFIKASI]); // 30/15 = 1.20 (combined = 33/30=1.10)

        // 3) Lower-direction indicator U4 #5 Waktu Respons Pertama Chat (target 10, real 5 -> Lower gives 1.20, Higher would give 0.50!)
        $u4Chat = KpiIndicator::where('period_id', $this->period->id)->where('unit_id', $u4->id)->where('number', 5)->firstOrFail();
        KpiRealization::create(['indicator_id' => $u4Chat->id, 'quarter' => 1, 'value' => 5.0, 'status' => RealizationStatus::TERVERIFIKASI]);

        $eval = app(KpiScoringService::class)->evaluateAllUnits($this->period, 1);

        $u3Items = collect($eval['unitScores']['U3']->indicators)->keyBy('number');
        $u4Items = collect($eval['unitScores']['U4']->indicators)->keyBy('number');

        // Revenue FO boosted from 0.5 to 1.1069
        $this->assertTrue($u3Items->get(1)->isMutualFilled);
        $this->assertEqualsWithDelta(1.1069, $u3Items->get(1)->achievement, 0.001);

        // Google Reviews U3 #8 stays at own 0.20 (NOT boosted to 1.10)
        $this->assertFalse($u3Items->get(8)->isMutualFilled);
        $this->assertEqualsWithDelta(0.20, $u3Items->get(8)->achievement, 0.001);

        // U4 #5 preserves Lower direction (5 <= 10 -> 1.20)
        $this->assertEqualsWithDelta(1.20, $u4Items->get(5)->achievement, 0.001);

        // Mutual Fill score propagates into KpiRewardCalculationService unitScores
        $rewardData = app(KpiRewardCalculationService::class)->calculateForPeriodAndQuarter($this->period, 1);
        $this->assertEqualsWithDelta($eval['unitScores']['U3']->finalScore, $rewardData['unitScores']['U3'], 0.0001);
        $this->assertEqualsWithDelta($eval['unitScores']['U4']->finalScore, $rewardData['unitScores']['U4'], 0.0001);
    }

    public function test_clinic_summable_aggregation_excludes_non_summable_supporting_indicators(): void
    {
        $u1 = KpiUnit::where('code', 'U1')->firstOrFail();
        $u2 = KpiUnit::where('code', 'U2')->firstOrFail();
        $u4 = KpiUnit::where('code', 'U4')->firstOrFail();

        // Seed true summable contributors for Clinic #8 (U1 #2 = 600, U2 #5 = 900 -> 1500)
        $u1Visits = KpiIndicator::where('period_id', $this->period->id)->where('unit_id', $u1->id)->where('number', 2)->firstOrFail();
        $u2Visits = KpiIndicator::where('period_id', $this->period->id)->where('unit_id', $u2->id)->where('number', 5)->firstOrFail();
        // U4 #9 "Total Kunjungan Pasien Klinik" has supports_clinic_kpi = [8], MUST NOT be summed into Clinic #8!
        $u4ClinicVisits = KpiIndicator::where('period_id', $this->period->id)->where('unit_id', $u4->id)->where('number', 9)->firstOrFail();
        // U2 #3 "%" has supports_clinic_kpi = [1, 10], MUST NOT be summed into Clinic #1!
        $u2Conv = KpiIndicator::where('period_id', $this->period->id)->where('unit_id', $u2->id)->where('number', 3)->firstOrFail();
        $u1Rev = KpiIndicator::where('period_id', $this->period->id)->where('unit_id', $u1->id)->where('number', 1)->firstOrFail();

        KpiRealization::create(['indicator_id' => $u1Visits->id, 'quarter' => 1, 'value' => 600.0, 'status' => RealizationStatus::TERVERIFIKASI]);
        KpiRealization::create(['indicator_id' => $u2Visits->id, 'quarter' => 1, 'value' => 900.0, 'status' => RealizationStatus::TERVERIFIKASI]);
        KpiRealization::create(['indicator_id' => $u4ClinicVisits->id, 'quarter' => 1, 'value' => 1500.0, 'status' => RealizationStatus::TERVERIFIKASI]);
        KpiRealization::create(['indicator_id' => $u1Rev->id, 'quarter' => 1, 'value' => 83.0, 'status' => RealizationStatus::TERVERIFIKASI]);
        KpiRealization::create(['indicator_id' => $u2Conv->id, 'quarter' => 1, 'value' => 0.35, 'status' => RealizationStatus::TERVERIFIKASI]);

        $monitoring = app(KpiScoringService::class)->resolveClinicMonitoringData($this->period, 1);
        $rowsByNum = $monitoring['clinicRows']->keyBy('indicator.number');

        $this->assertEqualsWithDelta(1500.0, $rowsByNum->get(8)->realizationQ, 0.001);
        $this->assertEqualsWithDelta(83.0, $rowsByNum->get(1)->realizationQ, 0.001);
    }

    public function test_beautician_individuals_aggregate_to_u2_unit_and_auto_trigger_ktd_infus_and_qualification_normalization(): void
    {
        $u2 = KpiUnit::where('code', 'U2')->firstOrFail();

        $perawat = User::factory()->create(['role' => User::ROLE_KARYAWAN, 'status' => 'active', 'must_change_password' => false, 'name' => 'Perawat A']);
        $bidan = User::factory()->create(['role' => User::ROLE_KARYAWAN, 'status' => 'active', 'must_change_password' => false, 'name' => 'Bidan B']);
        $nonMedis = User::factory()->create(['role' => User::ROLE_KARYAWAN, 'status' => 'active', 'must_change_password' => false, 'name' => 'Terapis C']);

        KpiEmployeeProfile::create(['user_id' => $perawat->id, 'unit_id' => $u2->id, 'qualification' => Qualification::PERAWAT, 'position' => 'Beautician Perawat', 'is_active' => true]);
        KpiEmployeeProfile::create(['user_id' => $bidan->id, 'unit_id' => $u2->id, 'qualification' => Qualification::BIDAN, 'position' => 'Beautician Bidan', 'is_active' => true]);
        KpiEmployeeProfile::create(['user_id' => $nonMedis->id, 'unit_id' => $u2->id, 'qualification' => Qualification::NON_MEDIS, 'position' => 'Beautician Non-medis', 'is_active' => true]);

        // Individual indicators for #1 (SUM revenue), #7 (AVG satisfaction), #10 (SUM KTD Infus)
        $pbInd1 = KpiIndicator::where('period_id', $this->period->id)->where('scope', IndicatorScope::INDIVIDUAL)->where('qualification_scope', 'perawat_bidan')->where('number', 1)->firstOrFail();
        $nmInd1 = KpiIndicator::where('period_id', $this->period->id)->where('scope', IndicatorScope::INDIVIDUAL)->where('qualification_scope', 'non_medis')->where('number', 1)->firstOrFail();
        $pbInd7 = KpiIndicator::where('period_id', $this->period->id)->where('scope', IndicatorScope::INDIVIDUAL)->where('qualification_scope', 'perawat_bidan')->where('number', 7)->firstOrFail();
        $nmInd7 = KpiIndicator::where('period_id', $this->period->id)->where('scope', IndicatorScope::INDIVIDUAL)->where('qualification_scope', 'non_medis')->where('number', 7)->firstOrFail();
        $pbInd10 = KpiIndicator::where('period_id', $this->period->id)->where('scope', IndicatorScope::INDIVIDUAL)->where('qualification_scope', 'perawat_bidan')->where('number', 10)->firstOrFail();

        // Give revenue so team bonus unlocks (clinic target Q1 = 330)
        KpiRevenueEntry::create(['period_id' => $this->period->id, 'unit_id' => $u2->id, 'source_code' => 'BEAUTICIAN', 'month' => 1, 'amount_idr' => 350000000, 'input_by' => $this->owner->id]);

        // #1 SUM = 30 + 25 + 28 = 83 Juta Rp
        KpiRealization::create(['indicator_id' => $pbInd1->id, 'employee_user_id' => $perawat->id, 'quarter' => 1, 'value' => 30.0, 'status' => RealizationStatus::TERVERIFIKASI]);
        KpiRealization::create(['indicator_id' => $pbInd1->id, 'employee_user_id' => $bidan->id, 'quarter' => 1, 'value' => 25.0, 'status' => RealizationStatus::TERVERIFIKASI]);
        KpiRealization::create(['indicator_id' => $nmInd1->id, 'employee_user_id' => $nonMedis->id, 'quarter' => 1, 'value' => 28.0, 'status' => RealizationStatus::TERVERIFIKASI]);

        // #7 AVG = (0.95 + 0.90 + 0.85) / 3 = 0.90
        KpiRealization::create(['indicator_id' => $pbInd7->id, 'employee_user_id' => $perawat->id, 'quarter' => 1, 'value' => 0.95, 'status' => RealizationStatus::TERVERIFIKASI]);
        KpiRealization::create(['indicator_id' => $pbInd7->id, 'employee_user_id' => $bidan->id, 'quarter' => 1, 'value' => 0.90, 'status' => RealizationStatus::TERVERIFIKASI]);
        KpiRealization::create(['indicator_id' => $nmInd7->id, 'employee_user_id' => $nonMedis->id, 'quarter' => 1, 'value' => 0.85, 'status' => RealizationStatus::TERVERIFIKASI]);

        // Perawat has KTD Infus (#10) = 1 (> 0) -> automatic 0 factor! Bidan = 0 -> retains reward!
        KpiRealization::create(['indicator_id' => $pbInd10->id, 'employee_user_id' => $perawat->id, 'quarter' => 1, 'value' => 1.0, 'status' => RealizationStatus::TERVERIFIKASI]);
        KpiRealization::create(['indicator_id' => $pbInd10->id, 'employee_user_id' => $bidan->id, 'quarter' => 1, 'value' => 0.0, 'status' => RealizationStatus::TERVERIFIKASI]);

        $u2Ind13 = KpiIndicator::where('period_id', $this->period->id)->where('unit_id', $u2->id)->where('scope', IndicatorScope::UNIT)->where('number', 13)->firstOrFail();
        KpiRealization::create(['indicator_id' => $u2Ind13->id, 'quarter' => 1, 'value' => 1.0, 'status' => RealizationStatus::TERVERIFIKASI]);

        // Check U2 aggregated unit values (plus U2 #13 manual unit realization preserved!)
        $eval = app(KpiScoringService::class)->evaluateAllUnits($this->period, 1);
        $u2Items = collect($eval['unitScores']['U2']->indicators)->keyBy('number');

        $this->assertEqualsWithDelta(83.0, $u2Items->get(1)->realization, 0.001);
        $this->assertEqualsWithDelta(0.90, $u2Items->get(7)->realization, 0.001);
        $this->assertEqualsWithDelta(1.0, $u2Items->get(10)->realization, 0.001);
        $this->assertEqualsWithDelta(1.0, $u2Items->get(13)->realization, 0.001);

        // Check Perawat/Bidan qualification normalization on Dashboard, Print, Distribusi, & Karyawan modal options
        $this->actingAs($perawat)->get(route('kpi.dashboard'))->assertOk()->assertViewHas('indicators', fn ($inds) => $inds->count() === 12);
        $this->actingAs($this->owner)->get(route('kpi.print.individual', ['employee' => $perawat->id, 'period_id' => $this->period->id, 'quarter' => 1, 'format' => 'html']))->assertOk();
        $this->actingAs($this->owner)->get(route('kpi.kelola.distribusi', ['period_id' => $this->period->id]))->assertOk()->assertViewHas('hasPerawatBidan', true);
        $this->actingAs($this->owner)->get(route('kpi.kelola.karyawan'))->assertOk()
            ->assertSee('<option value="perawat">', false)
            ->assertSee('<option value="bidan">', false);

        // Check automatic ktd_infus penalty on Perawat (factor = 0, allowance = 0, bonus = 0) while Bidan has allowance > 0
        $rewardData = app(KpiRewardCalculationService::class)->calculateForPeriodAndQuarter($this->period, 1);
        $rewards = collect($rewardData['calculation']->employeeRewards)->keyBy('userId');

        $this->assertEquals(0.0, $rewards->get($perawat->id)->predicateFactor);
        $this->assertEquals(0, $rewards->get($perawat->id)->allowanceIdr);
        $this->assertEquals(0, $rewards->get($perawat->id)->bonusShareIdr);

        $this->assertGreaterThan(0, $rewards->get($bidan->id)->allowanceCapIdr);
        $this->assertEquals('perawat_bidan', $perawat->kpiProfile->qualification->indicatorScope());
    }

    public function test_kpi_formatting_and_distribusi_ui_match_excel(): void
    {
        $this->assertSame('17,81%', KpiFormatHelper::formatIndicatorValue(0.1781, '%'));
        $this->assertSame('30%', KpiFormatHelper::formatIndicatorValue(0.30, '%'));
        $this->assertSame('1%', KpiFormatHelper::formatIndicatorValue(0.01, '%'));
        $this->assertSame('273,3', KpiFormatHelper::formatIndicatorValue(273.3, 'Juta Rp'));
        $this->assertSame('382,53', KpiFormatHelper::formatIndicatorValue(382.53, 'Juta Rp'));
        $this->assertSame('1.587', KpiFormatHelper::formatIndicatorValue(1587, 'Kunjungan'));

        $this->actingAs($this->owner)
            ->get(route('kpi.kelola.indikator', ['period_id' => $this->period->id]))
            ->assertOk()
            ->assertSee('17,81%');

        $this->actingAs($this->owner)
            ->get(route('kpi.kelola.distribusi', ['period_id' => $this->period->id]))
            ->assertOk()
            ->assertSee('FO #5 &amp; MKT #3', false)
            ->assertDontSee('FO #6 &amp; MKT #7', false);
    }
}
