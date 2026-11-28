<?php

namespace Tests\Unit;

use App\Enums\Kpi\Direction;
use App\Services\Kpi\KpiScoringService;
use App\Services\Kpi\MutualFillCalculator;
use App\Services\Kpi\RealizationAggregator;
use App\Services\Kpi\RewardCalculator;
use App\Services\Kpi\ScoreCalculator;
use App\Services\Kpi\TargetResolver;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class KpiScoringEngineTest extends TestCase
{
    protected ScoreCalculator $calculator;
    protected TargetResolver $resolver;
    protected MutualFillCalculator $mutualFill;
    protected RealizationAggregator $aggregator;
    protected RewardCalculator $rewardCalc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new ScoreCalculator(cap: 1.20, thresholdAlmost: 0.85, thresholdNeedsAttention: 0.70);
        $this->resolver = new TargetResolver();
        $this->mutualFill = new MutualFillCalculator(cap: 1.20);
        $this->aggregator = new RealizationAggregator();
        $this->rewardCalc = new RewardCalculator();
    }

    public function test_truth_table_achievement_higher_and_lower_directions(): void
    {
        // -------------------------------------------------------------
        // Higher Direction (Semakin tinggi semakin baik)
        // -------------------------------------------------------------
        // R is empty -> null ("Belum diisi")
        $this->assertNull($this->calculator->calculateAchievement(100.0, null, Direction::HIGHER));
        $this->assertSame('Belum diisi', $this->calculator->determineStatus(null));

        // T = 0 -> 1.0
        $this->assertEquals(1.0, $this->calculator->calculateAchievement(0.0, 0.0, Direction::HIGHER));
        $this->assertEquals(1.0, $this->calculator->calculateAchievement(0.0, 50.0, Direction::HIGHER));

        // Normal scaling
        $this->assertEquals(0.0, $this->calculator->calculateAchievement(100.0, 0.0, Direction::HIGHER));
        $this->assertSame('Perlu perhatian', $this->calculator->determineStatus(0.0));

        $this->assertEquals(0.50, $this->calculator->calculateAchievement(100.0, 50.0, Direction::HIGHER));
        $this->assertSame('Perlu perhatian', $this->calculator->determineStatus(0.50));

        $this->assertEquals(0.85, $this->calculator->calculateAchievement(100.0, 85.0, Direction::HIGHER));
        $this->assertSame('Hampir tercapai', $this->calculator->determineStatus(0.85));

        $this->assertEquals(1.00, $this->calculator->calculateAchievement(100.0, 100.0, Direction::HIGHER));
        $this->assertSame('Tercapai', $this->calculator->determineStatus(1.00));

        $this->assertEquals(1.20, $this->calculator->calculateAchievement(100.0, 120.0, Direction::HIGHER));
        $this->assertSame('Tercapai', $this->calculator->determineStatus(1.20));

        // Capped at 1.20
        $this->assertEquals(1.20, $this->calculator->calculateAchievement(100.0, 180.0, Direction::HIGHER));

        // -------------------------------------------------------------
        // Lower Direction (Semakin rendah semakin baik)
        // -------------------------------------------------------------
        // R is empty -> null
        $this->assertNull($this->calculator->calculateAchievement(10.0, null, Direction::LOWER));

        // T = 0, R = 0 -> 1.0
        $this->assertEquals(1.0, $this->calculator->calculateAchievement(0.0, 0.0, Direction::LOWER));

        // R <= T:
        // R = 0, T > 0 -> cap (1.20)
        $this->assertEquals(1.20, $this->calculator->calculateAchievement(10.0, 0.0, Direction::LOWER));

        // R = 5, T = 10 -> min(10/5, 1.2) = 1.20 (capped)
        $this->assertEquals(1.20, $this->calculator->calculateAchievement(10.0, 5.0, Direction::LOWER));

        // R = 9, T = 10 -> min(10/9, 1.2) = 1.1111
        $this->assertEquals(1.1111, $this->calculator->calculateAchievement(10.0, 9.0, Direction::LOWER));

        // R = 10, T = 10 -> 1.00
        $this->assertEquals(1.00, $this->calculator->calculateAchievement(10.0, 10.0, Direction::LOWER));

        // R > T:
        // R = 15, T = 10 -> 10/15 = 0.6667
        $this->assertEquals(0.6667, $this->calculator->calculateAchievement(10.0, 15.0, Direction::LOWER));
        $this->assertSame('Perlu perhatian', $this->calculator->determineStatus(0.6667));

        // R = 20, T = 10 -> 10/20 = 0.5000
        $this->assertEquals(0.5000, $this->calculator->calculateAchievement(10.0, 20.0, Direction::LOWER));
    }

    public function test_reference_benchmarks_section_2_4(): void
    {
        $params = [
            'revenue_last_year_million' => 1300.0,
            'target_revenue_q1_million' => 330.0,
            'target_revenue_growth_per_quarter' => 0.10,
            'visits_last_year' => 6000,
            'target_visits_growth' => 0.15,
            'new_patients_last_year' => 1500,
            'target_new_patients_growth' => 0.20,
            'cumulative_share_q1' => 0.23,
            'cumulative_share_q2' => 0.48,
            'cumulative_share_q3' => 0.73,
            'cumulative_share_q4' => 1.00,
        ];

        $derived = $this->resolver->calculateDerivedTargets($params);

        // 1. Revenue Cumulative: 330 · 693 · 1.092,3 · 1.531,53
        $this->assertEquals(330.0, $derived['revenue_cumulative'][1]);
        $this->assertEquals(693.0, $derived['revenue_cumulative'][2]);
        $this->assertEquals(1092.3, $derived['revenue_cumulative'][3]);
        $this->assertEquals(1531.53, $derived['revenue_cumulative'][4]);

        // 2. YoY Revenue Growth Target (KPI #2): 17.81%
        $this->assertEquals(0.1781, $derived['yoy_growth']);

        // 3. Visits: Total 6.900 -> 1.587 · 3.312 · 5.037 · 6.900
        $this->assertEquals(6900.0, $derived['total_visits_target']);
        $this->assertEquals(1587.0, $derived['visits_cumulative'][1]);
        $this->assertEquals(3312.0, $derived['visits_cumulative'][2]);
        $this->assertEquals(5037.0, $derived['visits_cumulative'][3]);
        $this->assertEquals(6900.0, $derived['visits_cumulative'][4]);

        // 4. Patients: Total 1.800 -> 414 · 864 · 1.314 · 1.800
        $this->assertEquals(1800.0, $derived['total_new_patients_target']);
        $this->assertEquals(414.0, $derived['new_patients_cumulative'][1]);
        $this->assertEquals(864.0, $derived['new_patients_cumulative'][2]);
        $this->assertEquals(1314.0, $derived['new_patients_cumulative'][3]);
        $this->assertEquals(1800.0, $derived['new_patients_cumulative'][4]);

        // 5. Distribution TW I: U1 83 · U2 83 · Infus 33 · FO 50 · Marketing 81 = 330
        $shares = [
            'U1' => ['share_percent' => 0.25, 'is_remainder' => false],
            'U2_treatment' => ['share_percent' => 0.25, 'is_remainder' => false],
            'U2_infus' => ['share_percent' => 0.10, 'is_remainder' => false],
            'U3_fo' => ['share_percent' => 0.15, 'is_remainder' => false],
            'U4_mkt' => ['share_percent' => null, 'is_remainder' => true],
        ];

        $distributed = $this->resolver->resolveDistribution(330.0, $shares, roundIntegers: true);
        $this->assertEquals(83.0, $distributed['U1']);
        $this->assertEquals(83.0, $distributed['U2_treatment']);
        $this->assertEquals(33.0, $distributed['U2_infus']);
        $this->assertEquals(50.0, $distributed['U3_fo']);
        $this->assertEquals(81.0, $distributed['U4_mkt']);
        $this->assertEquals(330.0, array_sum($distributed));
    }

    public function test_mutual_fill_fo_and_marketing_both_directions(): void
    {
        // Case 1: FO weak (target 50, real 30 -> 0.60), Marketing strong (target 81, real 110 -> 1.20 capped)
        // Combined target = 131, combined real = 140 -> 140/131 = 1.0687
        // FO boosted to 1.0687, Marketing remains 1.20
        $res1 = $this->mutualFill->calculateMutualFill(
            targetFo: 50.0,
            realizationFo: 30.0,
            achievementFoSelf: 0.60,
            targetMkt: 81.0,
            realizationMkt: 110.0,
            achievementMktSelf: 1.20,
        );

        $this->assertEquals(131.0, $res1['combined_target']);
        $this->assertEquals(140.0, $res1['combined_realization']);
        $this->assertEquals(1.0687, $res1['combined_achievement']);
        $this->assertEquals(1.0687, $res1['fo_achievement']);
        $this->assertTrue($res1['fo_is_boosted']);
        $this->assertEquals(1.20, $res1['mkt_achievement']);
        $this->assertFalse($res1['mkt_is_boosted']);

        // Case 2: Marketing weak (target 81, real 50 -> 0.6173), FO strong (target 50, real 65 -> 1.20 capped)
        // Combined target = 131, combined real = 115 -> 115/131 = 0.8779
        // Marketing boosted to 0.8779, FO remains 1.20
        $res2 = $this->mutualFill->calculateMutualFill(
            targetFo: 50.0,
            realizationFo: 65.0,
            achievementFoSelf: 1.20,
            targetMkt: 81.0,
            realizationMkt: 50.0,
            achievementMktSelf: 0.6173,
        );

        $this->assertEquals(0.8779, $res2['combined_achievement']);
        $this->assertEquals(0.8779, $res2['mkt_achievement']);
        $this->assertTrue($res2['mkt_is_boosted']);
        $this->assertEquals(1.20, $res2['fo_achievement']);
        $this->assertFalse($res2['fo_is_boosted']);
    }

    public function test_beautician_aggregation_and_individual_target_allocation(): void
    {
        // 1. Aggregation mode SUM vs AVG
        $values = ['emp1' => 30.0, 'emp2' => 25.0, 'emp3' => 20.0];
        $this->assertEquals(75.0, $this->aggregator->aggregateBeauticianToUnit($values, 'sum'));
        $this->assertEquals(25.0, $this->aggregator->aggregateBeauticianToUnit($values, 'avg'));

        // Handle nulls gracefully in aggregation
        $valuesWithNull = ['emp1' => 30.0, 'emp2' => null, 'emp3' => 20.0];
        $this->assertEquals(50.0, $this->aggregator->aggregateBeauticianToUnit($valuesWithNull, 'sum'));
        $this->assertEquals(25.0, $this->aggregator->aggregateBeauticianToUnit($valuesWithNull, 'avg'));

        // 2. Individual target allocation: 1 Nurse (PB), 1 Midwife (PB), 1 Non-medis (NM)
        $staff = [
            ['id' => 'nurse1', 'qualification' => 'perawat'],
            ['id' => 'midwife1', 'qualification' => 'bidan'],
            ['id' => 'nonmedis1', 'qualification' => 'non_medis'],
        ];

        // Target treatment = 84.
        // Factors: PB = 0.9, PB = 0.9, NM = 1.0 -> Sum = 2.8.
        // Nurse = 84 * (0.9 / 2.8) = 27.0
        // Midwife = 84 * (0.9 / 2.8) = 27.0
        // Non-medis = 84 * (1.0 / 2.8) = 30.0
        $treatmentTargets = $this->resolver->resolveBeauticianIndividualTargets(
            unitTarget: 84.0,
            staffProfiles: $staff,
            isInfus: false,
        );

        $this->assertEquals(27.0, $treatmentTargets['nurse1']);
        $this->assertEquals(27.0, $treatmentTargets['midwife1']);
        $this->assertEquals(30.0, $treatmentTargets['nonmedis1']);
        $this->assertEquals(84.0, array_sum($treatmentTargets));

        // Target infus = 33.
        // Weights: PB = 1.0, PB = 1.0, NM = 0.0 -> Sum = 2.0.
        // Nurse = 33 * (1.0 / 2.0) = 16.5
        // Midwife = 33 * (1.0 / 2.0) = 16.5
        // Non-medis = 0.0
        $infusTargets = $this->resolver->resolveBeauticianIndividualTargets(
            unitTarget: 33.0,
            staffProfiles: $staff,
            isInfus: true,
        );

        $this->assertEquals(16.5, $infusTargets['nurse1']);
        $this->assertEquals(16.5, $infusTargets['midwife1']);
        $this->assertEquals(0.0, $infusTargets['nonmedis1']);
        $this->assertEquals(33.0, array_sum($infusTargets));

        // 3. Error if no Perawat/Bidan for Infus
        $nonMedisOnly = [
            ['id' => 'nm1', 'qualification' => 'non_medis'],
            ['id' => 'nm2', 'qualification' => 'non_medis'],
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tidak sama — pastikan ada minimal 1 Perawat/Bidan');
        $this->resolver->resolveBeauticianIndividualTargets(
            unitTarget: 33.0,
            staffProfiles: $nonMedisOnly,
            isInfus: true,
        );
    }

    public function test_reward_three_bonus_statuses_and_predicate_penalties(): void
    {
        $unitScoresNormal = [
            'U1' => 1.05,
            'U2' => 1.10,
            'U3' => 1.00,
            'U4' => 1.02,
            'U5' => 1.00,
            'U6' => 1.08,
        ];

        $unitScoresWeak = [
            'U1' => 1.05,
            'U2' => 1.10,
            'U3' => 0.85, // < 1.00
            'U4' => 1.02,
            'U5' => 1.00,
            'U6' => 1.08,
        ];

        $employees = [
            [
                'user_id' => 1,
                'name' => 'Dokter Pelaksana',
                'unit_code' => 'U1',
                'position_title' => 'Dokter',
                'qualification' => null,
                'score' => 1.05,
                'predicate' => 'Sangat Baik',
                'allowance_cap_idr' => 3000000,
                'bonus_points' => 3.0,
            ],
            [
                'user_id' => 2,
                'name' => 'Beautician Nurse',
                'unit_code' => 'U2',
                'position_title' => 'Beautician PB',
                'qualification' => 'perawat',
                'score' => 0.92,
                'predicate' => 'Baik',
                'allowance_cap_idr' => 2250000,
                'bonus_points' => 2.5,
            ],
            [
                'user_id' => 3,
                'name' => 'Beautician Non Medis',
                'unit_code' => 'U2',
                'position_title' => 'Beautician NM',
                'qualification' => 'non_medis',
                'score' => 0.72,
                'predicate' => 'Cukup',
                'allowance_cap_idr' => 1500000,
                'bonus_points' => 2.0,
            ],
            [
                'user_id' => 4,
                'name' => 'Staff FO (Kurang)',
                'unit_code' => 'U3',
                'position_title' => 'FO',
                'qualification' => null,
                'score' => 0.60,
                'predicate' => 'Kurang',
                'allowance_cap_idr' => 1000000,
                'bonus_points' => 1.5,
            ],
        ];

        // -------------------------------------------------------------
        // Status 1: Tidak Cair (Target 330, Realisasi 310 -> Not achieved)
        // -------------------------------------------------------------
        $resNotAchieved = $this->rewardCalc->calculateReward(
            quarter: 1,
            targetRevenueQ: 330.0,
            realizationRevenueQ: 310.0,
            unitScores: $unitScoresNormal,
            employees: $employees,
        );

        $this->assertSame('Tidak cair', $resNotAchieved->bonusStatus);
        $this->assertSame(0, $resNotAchieved->poolBonusIdr);
        // Tunjangan tetap cair walau target klinik belum tercapai!
        $this->assertEquals(3000000, $resNotAchieved->employeeRewards[0]->allowanceIdr);
        $this->assertEquals(0, $resNotAchieved->employeeRewards[0]->bonusShareIdr);

        // -------------------------------------------------------------
        // Status 2: Cair Sebagian (Target 330, Realisasi 350, tapi ada unit < 1.0)
        // Multiplier: 50%
        // Excess = 350 - 330 = 20
        // Pool million = (350 * 0.02 + 20 * 0.10) * 0.50 = (7.0 + 2.0) * 0.50 = 4.5 Juta Rp = 4.500.000 Rp
        // -------------------------------------------------------------
        $resPartial = $this->rewardCalc->calculateReward(
            quarter: 1,
            targetRevenueQ: 330.0,
            realizationRevenueQ: 350.0,
            unitScores: $unitScoresWeak,
            employees: $employees,
            partialShareFactor: 0.50,
        );

        $this->assertSame('Cair sebagian', $resPartial->bonusStatus);
        $this->assertEquals(4500000, $resPartial->poolBonusIdr);

        // -------------------------------------------------------------
        // Status 3: Cair Penuh (Target 330, Realisasi 350, semua 6 unit >= 1.0)
        // Multiplier: 100%
        // Pool million = (350 * 0.02 + 20 * 0.10) * 1.00 = 9.0 Juta Rp = 9.000.000 Rp
        // -------------------------------------------------------------
        $resFull = $this->rewardCalc->calculateReward(
            quarter: 1,
            targetRevenueQ: 330.0,
            realizationRevenueQ: 350.0,
            unitScores: $unitScoresNormal,
            employees: $employees,
        );

        $this->assertSame('Cair penuh', $resFull->bonusStatus);
        $this->assertEquals(9000000, $resFull->poolBonusIdr);

        // Individual factors & penalties in Cair Penuh:
        // Employee 0 (Sangat Baik): factor 1.0 -> Tunjangan = 3.000.000
        $this->assertEquals(3000000, $resFull->employeeRewards[0]->allowanceIdr);
        $this->assertEquals(1.0, $resFull->employeeRewards[0]->predicateFactor);

        // Employee 1 (Baik): factor 0.75 -> Tunjangan = 2.250.000 * 0.75 = 1.687.500
        $this->assertEquals(1687500, $resFull->employeeRewards[1]->allowanceIdr);
        $this->assertEquals(0.75, $resFull->employeeRewards[1]->predicateFactor);

        // Employee 2 (Cukup): factor 0.50 -> Tunjangan = 1.500.000 * 0.50 = 750.000
        $this->assertEquals(750000, $resFull->employeeRewards[2]->allowanceIdr);
        $this->assertEquals(0.50, $resFull->employeeRewards[2]->predicateFactor);

        // Employee 3 (Kurang): factor 0.00 -> Tunjangan = 0, Bagian bonus = 0
        $this->assertEquals(0, $resFull->employeeRewards[3]->allowanceIdr);
        $this->assertEquals(0, $resFull->employeeRewards[3]->bonusShareIdr);
        $this->assertEquals(0, $resFull->employeeRewards[3]->totalRewardIdr);

        // Zero-leak check: sum of individual bonus shares == pool bonus
        $totalBonusShares = array_sum(array_map(fn ($e) => $e->bonusShareIdr, $resFull->employeeRewards));
        $this->assertSame($resFull->poolBonusIdr, $totalBonusShares);

        // -------------------------------------------------------------
        // Rule 5: KTD Infus on nurse -> factor automatically 0
        // -------------------------------------------------------------
        $employeesWithKtd = $employees;
        $employeesWithKtd[1]['has_ktd_infus'] = true;

        $resKtd = $this->rewardCalc->calculateReward(
            quarter: 1,
            targetRevenueQ: 330.0,
            realizationRevenueQ: 350.0,
            unitScores: $unitScoresNormal,
            employees: $employeesWithKtd,
        );

        $this->assertEquals(0.0, $resKtd->employeeRewards[1]->predicateFactor);
        $this->assertEquals(0, $resKtd->employeeRewards[1]->allowanceIdr);
        $this->assertEquals(0, $resKtd->employeeRewards[1]->bonusShareIdr);

        // -------------------------------------------------------------
        // Rule 6: Owner override forfeit_team_bonus
        // -------------------------------------------------------------
        $employeesWithForfeit = $employees;
        $employeesWithForfeit[0]['forfeit_team_bonus'] = true; // Dokter Pelaksana tetap dapat tunjangan tapi bonus hangus

        $resForfeit = $this->rewardCalc->calculateReward(
            quarter: 1,
            targetRevenueQ: 330.0,
            realizationRevenueQ: 350.0,
            unitScores: $unitScoresNormal,
            employees: $employeesWithForfeit,
        );

        $this->assertEquals(3000000, $resForfeit->employeeRewards[0]->allowanceIdr); // Tunjangan tetap dapat
        $this->assertEquals(0, $resForfeit->employeeRewards[0]->bonusShareIdr); // Bonus hangus
    }

    public function test_sheet_score_predicate_and_temporary_status(): void
    {
        // 3 indicators with weights 0.40, 0.30, 0.30 (Total weight = 1.00)
        $indicatorsComplete = [
            ['number' => 1, 'name' => 'Indikator 1', 'target' => 100.0, 'realization' => 100.0, 'direction' => Direction::HIGHER, 'weight' => 0.40],
            ['number' => 2, 'name' => 'Indikator 2', 'target' => 100.0, 'realization' => 90.0, 'direction' => Direction::HIGHER, 'weight' => 0.30],
            ['number' => 3, 'name' => 'Indikator 3', 'target' => 100.0, 'realization' => 80.0, 'direction' => Direction::HIGHER, 'weight' => 0.30],
        ];

        $service = new KpiScoringService(
            targetResolver: $this->resolver,
            realizationAggregator: $this->aggregator,
            scoreCalculator: $this->calculator,
            mutualFillCalculator: $this->mutualFill,
            rewardCalculator: $this->rewardCalc,
        );

        $sheet = $service->scoreSheet('U1', 'Unit 1 Layanan Medis', $indicatorsComplete);

        // Indikator 1: 1.0 * 0.40 = 0.40
        // Indikator 2: 0.9 * 0.30 = 0.27
        // Indikator 3: 0.8 * 0.30 = 0.24
        // Total score = 0.40 + 0.27 + 0.24 = 0.91
        // Final score = 0.91 / 1.00 = 0.91
        $this->assertEquals(0.91, $sheet->finalScore);
        $this->assertSame('Baik', $sheet->predicate);
        $this->assertFalse($sheet->isTemporary);
        $this->assertSame(3, $sheet->filledCount);

        // Incomplete sheet -> adds (sementara)
        $indicatorsIncomplete = $indicatorsComplete;
        $indicatorsIncomplete[2]['realization'] = null; // Unfilled

        $sheetIncomplete = $service->scoreSheet('U1', 'Unit 1 Layanan Medis', $indicatorsIncomplete);
        // Indikator 1: 0.40
        // Indikator 2: 0.27
        // Indikator 3: unfulfilled (0.0 score, but weight 0.30 still counts in denominator)
        // Final score = (0.40 + 0.27) / 1.00 = 0.67
        $this->assertEquals(0.67, $sheetIncomplete->finalScore);
        $this->assertSame('Kurang (sementara)', $sheetIncomplete->predicate);
        $this->assertTrue($sheetIncomplete->isTemporary);
        $this->assertSame(2, $sheetIncomplete->filledCount);
    }
}
