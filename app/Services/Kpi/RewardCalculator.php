<?php

namespace App\Services\Kpi;

use App\Services\Kpi\DTO\EmployeeRewardDTO;
use App\Services\Kpi\DTO\RewardCalculationDTO;

class RewardCalculator
{
    /**
     * Compute team bonus and individual rewards for a quarter.
     *
     * @param  float  $targetRevenueQ  Target revenue of this quarter (juta Rp)
     * @param  float  $realizationRevenueQ  Realization revenue of this quarter (juta Rp)
     * @param  array<string, float>  $unitScores  Map of unit code (U1..U6) -> sheet score
     * @param array<int, array{
     *   user_id: int,
     *   name: string,
     *   unit_code: string,
     *   position_title: string,
     *   qualification: ?string,
     *   score: float,
     *   predicate: string,
     *   allowance_cap_idr: int,
     *   bonus_points: float,
     *   has_ktd_infus?: bool,
     *   forfeit_team_bonus?: bool,
     *   override_note?: ?string
     * }> $employees
     * @param  float  $minUnitScore  default 1.0
     * @param  float  $bonusPercentRevenue  default 0.02 (2%)
     * @param  float  $bonusPercentExcess  default 0.10 (10%)
     * @param  float  $partialShareFactor  default 0.50 (50%)
     * @param  array<string, float>  $predicateFactors  default [Sangat Baik => 1.0, Baik => 0.75, Cukup => 0.5, Kurang => 0.0]
     */
    public function calculateReward(
        int $quarter,
        float $targetRevenueQ,
        float $realizationRevenueQ,
        array $unitScores,
        array $employees,
        float $minUnitScore = 1.00,
        float $bonusPercentRevenue = 0.02,
        float $bonusPercentExcess = 0.10,
        float $partialShareFactor = 0.50,
        array $predicateFactors = [
            'Sangat Baik' => 1.0,
            'Baik' => 0.75,
            'Cukup' => 0.5,
            'Kurang' => 0.0,
        ]
    ): RewardCalculationDTO {
        // 1. Target Revenue vs Realization
        $isAchieved = $realizationRevenueQ >= $targetRevenueQ;

        // 2. All 6 units meet minimum score
        // Only evaluate standard 6 units if available
        $allUnitsMin = true;
        foreach (['U1', 'U2', 'U3', 'U4', 'U5', 'U6'] as $uCode) {
            $score = $unitScores[$uCode] ?? 0.0;
            if ($score < $minUnitScore) {
                $allUnitsMin = false;
                break;
            }
        }

        // 3. Bonus Status
        if (! $isAchieved) {
            $bonusStatus = 'Tidak cair';
        } elseif ($allUnitsMin) {
            $bonusStatus = 'Cair penuh';
        } else {
            $bonusStatus = 'Cair sebagian';
        }

        // 4. Team Bonus Pool (Rp)
        // pool_bonus_Rp = (realisasi * %bonus_pendapatan + max(0, realisasi - target) * %bonus_kelebihan) * 1.000.000 * multiplier
        $poolBonusIdr = 0;
        if ($bonusStatus !== 'Tidak cair') {
            $multiplier = ($bonusStatus === 'Cair penuh') ? 1.0 : $partialShareFactor;
            $excess = max(0.0, $realizationRevenueQ - $targetRevenueQ);
            $poolMillion = ($realizationRevenueQ * $bonusPercentRevenue + $excess * $bonusPercentExcess) * $multiplier;
            $poolBonusIdr = (int) round($poolMillion * 1000000.0);
        }

        // 5. Individual Employee Calculations
        $empCalculations = [];
        $totalWeightedPoints = 0.0;

        foreach ($employees as $emp) {
            $score = (float) ($emp['score'] ?? 0.0);
            $predicateRaw = $emp['predicate'] ?? 'Kurang';
            $predicateClean = trim(str_replace('(sementara)', '', $predicateRaw));

            $factor = $predicateFactors[$predicateClean] ?? 0.0;

            // Rule 5: Perawat/Bidan experiencing KTD on Infus -> factor automatically 0
            if (! empty($emp['has_ktd_infus'])) {
                $factor = 0.0;
            }

            $cap = (int) ($emp['allowance_cap_idr'] ?? 0);
            $allowanceIdr = (int) round($cap * $factor);

            $baseBonusPts = (float) ($emp['bonus_points'] ?? 0.0);

            // Rule 6: Owner override for forfeit team bonus
            if (! empty($emp['forfeit_team_bonus'])) {
                $baseBonusPts = 0.0;
            }

            $weightedPts = round($baseBonusPts * $factor, 4);
            $totalWeightedPoints += $weightedPts;

            $empCalculations[] = [
                'user_id' => (int) $emp['user_id'],
                'name' => (string) $emp['name'],
                'unit_code' => (string) $emp['unit_code'],
                'position_title' => (string) $emp['position_title'],
                'qualification' => $emp['qualification'] ?? null,
                'score' => $score,
                'predicate' => $predicateClean,
                'predicate_factor' => $factor,
                'allowance_cap_idr' => $cap,
                'allowance_idr' => $allowanceIdr,
                'base_bonus_points' => $baseBonusPts,
                'weighted_bonus_points' => $weightedPts,
                'override_note' => $emp['override_note'] ?? null,
            ];
        }

        // 6. Bonus Pool Allocation (with zero-leak rounding reconciliation)
        $employeeRewardDTOs = [];
        $allocatedBonusSum = 0;

        foreach ($empCalculations as $idx => $item) {
            $wPts = $item['weighted_bonus_points'];
            $bonusShare = 0;

            if ($poolBonusIdr > 0 && $totalWeightedPoints > 0.0 && $wPts > 0.0) {
                $bonusShare = (int) floor($poolBonusIdr * ($wPts / $totalWeightedPoints));
            }

            $allocatedBonusSum += $bonusShare;
            $empCalculations[$idx]['bonus_share_idr'] = $bonusShare;
        }

        // Allocate remaining rounding difference to the highest weighted points recipient
        $roundingDiff = $poolBonusIdr - $allocatedBonusSum;
        if ($roundingDiff > 0 && ! empty($empCalculations)) {
            // Find employee with largest positive weighted bonus points
            $maxKey = null;
            $maxPts = -1.0;
            foreach ($empCalculations as $k => $item) {
                if ($item['weighted_bonus_points'] > $maxPts) {
                    $maxPts = $item['weighted_bonus_points'];
                    $maxKey = $k;
                }
            }

            if ($maxKey !== null && $maxPts > 0.0) {
                $empCalculations[$maxKey]['bonus_share_idr'] += $roundingDiff;
            }
        }

        foreach ($empCalculations as $item) {
            $totalReward = $item['allowance_idr'] + $item['bonus_share_idr'];

            $employeeRewardDTOs[] = new EmployeeRewardDTO(
                userId: $item['user_id'],
                name: $item['name'],
                unitCode: $item['unit_code'],
                positionTitle: $item['position_title'],
                qualification: $item['qualification'],
                score: $item['score'],
                predicate: $item['predicate'],
                predicateFactor: $item['predicate_factor'],
                allowanceCapIdr: $item['allowance_cap_idr'],
                allowanceIdr: $item['allowance_idr'],
                baseBonusPoints: $item['base_bonus_points'],
                weightedBonusPoints: $item['weighted_bonus_points'],
                bonusShareIdr: $item['bonus_share_idr'],
                totalRewardIdr: $totalReward,
                overrideNote: $item['override_note'],
            );
        }

        return new RewardCalculationDTO(
            quarter: $quarter,
            targetRevenueMillion: $targetRevenueQ,
            realizationRevenueMillion: $realizationRevenueQ,
            isRevenueAchieved: $isAchieved,
            allUnitsMetMinScore: $allUnitsMin,
            minUnitScore: $minUnitScore,
            unitScores: $unitScores,
            bonusStatus: $bonusStatus,
            bonusPercentRevenue: $bonusPercentRevenue,
            bonusPercentExcess: $bonusPercentExcess,
            partialShareFactor: $partialShareFactor,
            poolBonusIdr: $poolBonusIdr,
            totalWeightedPoints: round($totalWeightedPoints, 4),
            employeeRewards: $employeeRewardDTOs,
        );
    }
}
