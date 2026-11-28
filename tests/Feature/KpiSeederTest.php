<?php

namespace Tests\Feature;

use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\Qualification;
use App\Enums\Kpi\RealizationStatus;
use App\Models\Kpi\KpiBeauticianFactor;
use App\Models\Kpi\KpiDistributionShare;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiIndicatorTarget;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiRevenueEntry;
use App\Models\Kpi\KpiRewardParameter;
use App\Models\Kpi\KpiRewardPosition;
use App\Models\Kpi\KpiSetting;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use Database\Seeders\Kpi\KpiDemoSeeder;
use Database\Seeders\Kpi\KpiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_kpi_seeder_populates_master_data_correctly(): void
    {
        $this->seed(KpiSeeder::class);

        // 1. Settings Check
        $this->assertSame("D'Aesthetic Clinic by dr. Eny", KpiSetting::get('brand_name'));
        $this->assertSame('dr. Ummi Hani', KpiSetting::get('owner_real_name'));
        $this->assertSame('Batam', KpiSetting::get('city'));
        $this->assertEquals(1.2, KpiSetting::get('cap_max_achievement'));
        $this->assertEquals(0.85, KpiSetting::get('threshold_almost_achieved'));
        $this->assertEquals(0.7, KpiSetting::get('threshold_needs_attention'));
        $this->assertEquals(1.0, KpiSetting::get('min_unit_score_for_bonus'));

        // 2. Period & Parameters Check
        $period = KpiPeriod::where('year', 2027)->first();
        $this->assertNotNull($period);
        $this->assertSame(PeriodStatus::BERJALAN, $period->status);
        $this->assertSame(1, $period->active_quarter);

        $params = $period->parameters->pluck('value', 'key');
        $this->assertEquals(1300.0, $params['revenue_last_year_million']);
        $this->assertEquals(330.0, $params['target_revenue_q1_million']);
        $this->assertEquals(0.1, $params['target_revenue_growth_per_quarter']);
        $this->assertEquals(6000, $params['visits_last_year']);
        $this->assertEquals(0.15, $params['target_visits_growth']);
        $this->assertEquals(1500, $params['new_patients_last_year']);
        $this->assertEquals(0.2, $params['target_new_patients_growth']);

        // 3. Units Check (U1 s.d. U6)
        $this->assertCount(6, KpiUnit::all());
        $unitCodes = KpiUnit::orderBy('sort')->pluck('code')->all();
        $this->assertSame(['U1', 'U2', 'U3', 'U4', 'U5', 'U6'], $unitCodes);

        $u2 = KpiUnit::where('code', 'U2')->first();
        $this->assertTrue($u2->has_individuals);
        $this->assertNotEmpty($u2->duties);

        // 4. Indicator Counts per Sheet (28 / 9 / 13 / 12 / 12 / 13 / 9 / 6 / 8)
        $units = KpiUnit::all()->keyBy('code');

        $counts = [
            'clinic' => KpiIndicator::where('period_id', $period->id)->where('scope', IndicatorScope::CLINIC)->count(),
            'U1' => KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U1']->id)->where('scope', IndicatorScope::UNIT)->count(),
            'U2_unit' => KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U2']->id)->where('scope', IndicatorScope::UNIT)->count(),
            'U2_nm' => KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U2']->id)->where('scope', IndicatorScope::INDIVIDUAL)->where('qualification_scope', 'non_medis')->count(),
            'U2_pb' => KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U2']->id)->where('scope', IndicatorScope::INDIVIDUAL)->where('qualification_scope', 'perawat_bidan')->count(),
            'U3' => KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U3']->id)->where('scope', IndicatorScope::UNIT)->count(),
            'U4' => KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U4']->id)->where('scope', IndicatorScope::UNIT)->count(),
            'U5' => KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U5']->id)->where('scope', IndicatorScope::UNIT)->count(),
            'U6' => KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U6']->id)->where('scope', IndicatorScope::UNIT)->count(),
        ];

        $this->assertSame(28, $counts['clinic'], 'Clinic indicators must be 28');
        $this->assertSame(9, $counts['U1'], 'U1 indicators must be 9');
        $this->assertSame(13, $counts['U2_unit'], 'U2 unit indicators must be 13');
        $this->assertSame(12, $counts['U2_nm'], 'U2 non_medis individual indicators must be 12');
        $this->assertSame(12, $counts['U2_pb'], 'U2 perawat_bidan individual indicators must be 12');
        $this->assertSame(13, $counts['U3'], 'U3 indicators must be 13');
        $this->assertSame(9, $counts['U4'], 'U4 indicators must be 9');
        $this->assertSame(6, $counts['U5'], 'U5 indicators must be 6');
        $this->assertSame(8, $counts['U6'], 'U6 indicators must be 8');

        // Total indicators across all sheets
        $this->assertSame(110, KpiIndicator::where('period_id', $period->id)->count());

        // 5. Total Weights per Sheet (All must be 1.0000)
        $weights = [
            'clinic' => (float) KpiIndicator::where('period_id', $period->id)->where('scope', IndicatorScope::CLINIC)->sum('weight'),
            'U1' => (float) KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U1']->id)->where('scope', IndicatorScope::UNIT)->sum('weight'),
            'U2_unit' => (float) KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U2']->id)->where('scope', IndicatorScope::UNIT)->sum('weight'),
            'U2_nm' => (float) KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U2']->id)->where('scope', IndicatorScope::INDIVIDUAL)->where('qualification_scope', 'non_medis')->sum('weight'),
            'U2_pb' => (float) KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U2']->id)->where('scope', IndicatorScope::INDIVIDUAL)->where('qualification_scope', 'perawat_bidan')->sum('weight'),
            'U3' => (float) KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U3']->id)->where('scope', IndicatorScope::UNIT)->sum('weight'),
            'U4' => (float) KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U4']->id)->where('scope', IndicatorScope::UNIT)->sum('weight'),
            'U5' => (float) KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U5']->id)->where('scope', IndicatorScope::UNIT)->sum('weight'),
            'U6' => (float) KpiIndicator::where('period_id', $period->id)->where('unit_id', $units['U6']->id)->where('scope', IndicatorScope::UNIT)->sum('weight'),
        ];

        foreach ($weights as $sheet => $totalWeight) {
            $this->assertEqualsWithDelta(1.0000, $totalWeight, 0.0001, "Sheet {$sheet} total weight must equal 1.0000");
        }

        // 6. Subtotal Perspectives of Clinic (0.32 / 0.35 / 0.24 / 0.09)
        $perspectives = KpiIndicator::where('period_id', $period->id)
            ->where('scope', IndicatorScope::CLINIC)
            ->get()
            ->groupBy('perspective')
            ->map(fn ($group) => round($group->sum('weight'), 2));

        $this->assertEquals(0.32, $perspectives['Finansial'], 'Finansial subtotal must be 0.32');
        $this->assertEquals(0.35, $perspectives['Pelanggan & Pemasaran'], 'Pelanggan & Pemasaran subtotal must be 0.35');
        $this->assertEquals(0.24, $perspectives['Mutu, Keselamatan & Proses'], 'Mutu subtotal must be 0.24');
        $this->assertEquals(0.09, $perspectives['SDM & Pengembangan'], 'SDM subtotal must be 0.09');

        // 7. Reference Benchmarks Bagian 2.4 (5 Derived Targets)
        // KPI #1: Pendapatan Kumulatif (330, 693, 1092.3, 1531.53)
        $kpi1 = KpiIndicator::where('period_id', $period->id)->where('scope', IndicatorScope::CLINIC)->where('number', 1)->first();
        $kpi1Targets = $kpi1->targets()->orderBy('quarter')->pluck('value')->all();
        $this->assertEquals([330.0, 693.0, 1092.3, 1531.53], $kpi1Targets);

        // KPI #2: Pertumbuhan Target YoY (17.81% / 0.1781)
        $kpi2 = KpiIndicator::where('period_id', $period->id)->where('scope', IndicatorScope::CLINIC)->where('number', 2)->first();
        $kpi2Targets = $kpi2->targets()->orderBy('quarter')->pluck('value')->all();
        $this->assertEquals([0.1781, 0.1781, 0.1781, 0.1781], $kpi2Targets);

        // KPI #8: Jumlah Kunjungan (1587, 3312, 5037, 6900)
        $kpi8 = KpiIndicator::where('period_id', $period->id)->where('scope', IndicatorScope::CLINIC)->where('number', 8)->first();
        $kpi8Targets = $kpi8->targets()->orderBy('quarter')->pluck('value')->all();
        $this->assertEquals([1587.0, 3312.0, 5037.0, 6900.0], $kpi8Targets);

        // KPI #9: Jumlah Pasien Baru (414, 864, 1314, 1800)
        $kpi9 = KpiIndicator::where('period_id', $period->id)->where('scope', IndicatorScope::CLINIC)->where('number', 9)->first();
        $kpi9Targets = $kpi9->targets()->orderBy('quarter')->pluck('value')->all();
        $this->assertEquals([414.0, 864.0, 1314.0, 1800.0], $kpi9Targets);

        // Distribution Shares for KPI #1 (U1: 25%, U2 Treatment: 25%, U2 Infus: 10%, U3: 15%, U4: remainder)
        $shares = KpiDistributionShare::where('period_id', $period->id)
            ->where('clinic_indicator_id', $kpi1->id)
            ->get();
        $this->assertCount(5, $shares);
        $this->assertTrue($shares->contains('is_remainder', true));

        // 8. Beautician Factors
        $factors = KpiBeauticianFactor::where('period_id', $period->id)->get();
        $this->assertCount(2, $factors);
        $pbFactor = $factors->firstWhere('qualification', Qualification::PERAWAT_BIDAN);
        $this->assertEquals(0.9000, $pbFactor->treatment_factor);
        $this->assertEquals(1.0000, $pbFactor->infus_weight);

        // 9. Reward Parameters & Positions
        $rewardParam = KpiRewardParameter::where('period_id', $period->id)->first();
        $this->assertNotNull($rewardParam);
        $this->assertEquals(0.02, $rewardParam->bonus_percent_revenue);
        $this->assertEquals(0.10, $rewardParam->bonus_percent_excess);
        $this->assertEquals(1.00, $rewardParam->min_unit_score);
        $this->assertEquals(0.50, $rewardParam->partial_share);

        $positions = KpiRewardPosition::where('period_id', $period->id)->get();
        $this->assertCount(7, $positions);
        $this->assertNotNull($positions->firstWhere('code', 'DOKTER'));
        $this->assertNotNull($positions->firstWhere('code', 'BEAUTICIAN_PB'));
        $this->assertNotNull($positions->firstWhere('code', 'BEAUTICIAN_NM'));
    }

    public function test_kpi_seeder_is_idempotent_when_run_multiple_times(): void
    {
        // First run
        $this->seed(KpiSeeder::class);
        $initialIndicatorCount = KpiIndicator::count();
        $initialTargetCount = KpiIndicatorTarget::count();
        $initialUnitCount = KpiUnit::count();
        $initialShareCount = KpiDistributionShare::count();
        $initialPositionCount = KpiRewardPosition::count();

        // Second run
        $this->seed(KpiSeeder::class);

        $this->assertSame($initialIndicatorCount, KpiIndicator::count(), 'Indicator count must remain identical');
        $this->assertSame($initialTargetCount, KpiIndicatorTarget::count(), 'Target count must remain identical');
        $this->assertSame($initialUnitCount, KpiUnit::count(), 'Unit count must remain identical');
        $this->assertSame($initialShareCount, KpiDistributionShare::count(), 'Distribution share count must remain identical');
        $this->assertSame($initialPositionCount, KpiRewardPosition::count(), 'Position count must remain identical');
    }

    public function test_kpi_demo_seeder_creates_demo_employees_and_sample_realizations(): void
    {
        $this->seed(KpiDemoSeeder::class);

        // 8 demo staff accounts
        $karyawanUsers = User::where('role', User::ROLE_KARYAWAN)->get();
        $this->assertCount(8, $karyawanUsers);

        // 3 beauticians in U2
        $u2Profiles = KpiEmployeeProfile::whereHas('unit', fn ($q) => $q->where('code', 'U2'))->get();
        $this->assertCount(3, $u2Profiles);
        $qualifications = $u2Profiles->pluck('qualification')->all();
        $this->assertContains(Qualification::PERAWAT, $qualifications);
        $this->assertContains(Qualification::BIDAN, $qualifications);
        $this->assertContains(Qualification::NON_MEDIS, $qualifications);

        // Sample revenue entries exist
        $this->assertGreaterThan(0, KpiRevenueEntry::count());

        // Sample realizations exist
        $this->assertGreaterThan(0, KpiRealization::where('status', RealizationStatus::TERVERIFIKASI)->count());
    }
}
