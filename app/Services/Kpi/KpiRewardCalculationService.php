<?php

namespace App\Services\Kpi;

use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\Qualification;
use App\Enums\Kpi\RealizationStatus;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiRevenueEntry;
use App\Models\Kpi\KpiRewardOverride;
use App\Models\Kpi\KpiRewardParameter;
use App\Models\Kpi\KpiRewardPosition;
use App\Models\User;
use App\Services\Kpi\DTO\RewardCalculationDTO;
use Illuminate\Support\Collection;

class KpiRewardCalculationService
{
    public function __construct(
        protected KpiScoringService $scoringService,
        protected RealizationAggregator $aggregator
    ) {}

    /**
     * Compute full quarterly reward distribution and metadata.
     *
     * @return array{
     *   calculation: RewardCalculationDTO,
     *   revenueTargetQ: float,
     *   revenueRealizationQ: float,
     *   unitScores: array<string, float>,
     *   totalAllowanceIdr: int,
     *   totalBonusIdr: int,
     *   totalRewardIdr: int,
     *   totalRewardPercentageOfRevenue: float,
     *   rewardParams: KpiRewardParameter,
     *   rewardPositions: Collection<int, KpiRewardPosition>,
     *   overrides: Collection<int, KpiRewardOverride>
     * }
     */
    public function calculateForPeriodAndQuarter(KpiPeriod $period, int $quarter): array
    {
        // 1. Ambil atau inisialisasi parameter reward
        $rewardParams = KpiRewardParameter::firstOrCreate(
            ['period_id' => $period->id],
            [
                'bonus_percent_revenue' => 0.02,
                'bonus_percent_excess' => 0.10,
                'min_unit_score' => 1.00,
                'partial_share' => 0.50,
                'predicate_factors' => [
                    'Sangat Baik' => 1.0,
                    'Baik' => 0.75,
                    'Cukup' => 0.5,
                    'Kurang' => 0.0,
                ],
            ]
        );

        // 2. Ambil master posisi reward periode
        $rewardPositions = KpiRewardPosition::with('unit')
            ->where('period_id', $period->id)
            ->get();

        // 3. Ambil data overrides untuk periode & triwulan ini
        $overrides = KpiRewardOverride::with(['employee', 'unit', 'setter'])
            ->where('period_id', $period->id)
            ->where('quarter', $quarter)
            ->get();

        // 4. Hitung Target & Realisasi Pendapatan Triwulan Dinilai (Formula Bagian 2.3)
        // pendapatan_tw_target = target_kumulatif(q) - target_kumulatif(q-1)
        $clinicInd1 = KpiIndicator::with('targets')
            ->where('period_id', $period->id)
            ->where('scope', IndicatorScope::CLINIC)
            ->where('number', 1)
            ->first();

        $targetCumulativeQ = (float) ($clinicInd1?->targets->firstWhere('quarter', $quarter)?->value ?? 0.0);
        $targetCumulativePrev = ($quarter > 1)
            ? (float) ($clinicInd1?->targets->firstWhere('quarter', $quarter - 1)?->value ?? 0.0)
            : 0.0;

        $revenueTargetQ = round(max(0.0, $targetCumulativeQ - $targetCumulativePrev), 4);

        // pendapatan_tw_realisasi = realisasi_kumulatif(q) - realisasi_kumulatif(q-1)
        $revenueEntries = KpiRevenueEntry::where('period_id', $period->id)->get();
        $aggQ = $this->aggregator->aggregateRevenueToQuarter($revenueEntries->toArray(), $quarter);
        $realizationCumulativeQ = $aggQ['amount_million'];

        $realizationCumulativePrev = 0.0;
        if ($quarter > 1) {
            $aggPrev = $this->aggregator->aggregateRevenueToQuarter($revenueEntries->toArray(), $quarter - 1);
            $realizationCumulativePrev = $aggPrev['amount_million'];
        }

        $revenueRealizationQ = round(max(0.0, $realizationCumulativeQ - $realizationCumulativePrev), 4);

        // 5. Hitung Skor 6 Unit Kerja (U1..U6) menggunakan helper terpusat (termasuk U2 Beautician -> U2 & Mutual Fill U3 <-> U4)
        $unitEval = $this->scoringService->evaluateAllUnits($period, $quarter);
        $units = $unitEval['units'];
        $unitScoresMap = [];
        foreach ($unitEval['unitScores'] as $uCode => $dto) {
            $unitScoresMap[$uCode] = $dto->finalScore;
        }

        // 6. Hitung Skor Individu Beautician (U2) & Deteksi Otomatis KTD Infus (#10 > 0)
        $beauticianUnit = $units->firstWhere('code', 'U2');
        $beauticianScores = [];
        $autoKtdInfusMap = [];

        if ($beauticianUnit) {
            $indIndicators = KpiIndicator::with('targets')
                ->where('period_id', $period->id)
                ->where('scope', IndicatorScope::INDIVIDUAL)
                ->where('is_active', true)
                ->get();

            $indRealizations = KpiRealization::whereIn('indicator_id', $indIndicators->pluck('id'))
                ->where('quarter', $quarter)
                ->whereNotNull('employee_user_id')
                ->get()
                ->groupBy('employee_user_id');

            $beauticians = User::with('kpiProfile')
                ->whereHas('kpiProfile', fn ($q) => $q->where('unit_id', $beauticianUnit->id)->where('is_active', true))
                ->where('status', 'active')
                ->get();

            foreach ($beauticians as $bUser) {
                $qualEnum = $bUser->kpiProfile?->qualification;
                $qual = $qualEnum?->indicatorScope() ?? Qualification::NON_MEDIS->indicatorScope();
                $userInds = $indIndicators->filter(fn ($ind) => $ind->qualification_scope === 'all' || $ind->qualification_scope === $qual);
                $userReals = $indRealizations->get($bUser->id, collect())->keyBy('indicator_id');

                // Sesuai Excel Reward!G37:G39: Perawat/Bidan dengan realisasi #10 KTD Infus > 0 otomatis mendapat faktor 0
                if ($qualEnum?->isMedical()) {
                    $ktdInd = $userInds->firstWhere('number', 10);
                    $ktdReal = $ktdInd ? $userReals->get($ktdInd->id) : null;
                    if ($ktdReal && $ktdReal->status !== RealizationStatus::DITOLAK && $ktdReal->value !== null && (float) $ktdReal->value > 0.0) {
                        $autoKtdInfusMap[$bUser->id] = true;
                    }
                }

                $rawB = [];
                foreach ($userInds as $bInd) {
                    $t = $bInd->targets->firstWhere('quarter', $quarter)?->value;
                    $r = $userReals->get($bInd->id)?->value;

                    $rawB[] = [
                        'id' => $bInd->id,
                        'number' => $bInd->number,
                        'name' => $bInd->name,
                        'target' => $t !== null ? (float) $t : null,
                        'realization' => $r !== null ? (float) $r : null,
                        'direction' => $bInd->direction,
                        'weight' => (float) $bInd->weight,
                    ];
                }

                $indScore = $this->scoringService->scoreSheet(
                    sheetKey: "ind_{$bUser->id}",
                    sheetTitle: $bUser->name,
                    rawIndicators: $rawB
                );

                $beauticianScores[$bUser->id] = $indScore;
            }
        }

        // 7. Ambil Seluruh Akun Karyawan Aktif (Kecuali Owner)
        $employees = User::with(['kpiProfile.unit', 'kpiProfile.rewardPosition'])
            ->where('role', User::ROLE_KARYAWAN)
            ->where('status', 'active')
            ->whereHas('kpiProfile', fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        // Siapkan Array Input Karyawan untuk RewardCalculator
        $employeePayload = [];
        foreach ($employees as $emp) {
            $profile = $emp->kpiProfile;
            $unit = $profile?->unit;
            $unitCode = $unit?->code ?? 'U1';
            $qual = $profile?->qualification?->indicatorScope();

            // Tentukan Skor Lembar dan Predikat Karyawan
            if ($unitCode === 'U2' && isset($beauticianScores[$emp->id])) {
                $empScoreDto = $beauticianScores[$emp->id];
                $empScore = $empScoreDto->finalScore;
                $empPredicate = $empScoreDto->predicate;
            } else {
                $empScore = $unitScoresMap[$unitCode] ?? 0.0;
                $empPredicate = $this->scoringService->scoreCalculator->determinePredicate($empScore);
            }

            // Cari Posisi Reward & Plafon sesuai periode berjalan (walau FK profil berasal dari tahun lain)
            $pos = $this->resolvePositionForPeriod($profile, $rewardPositions, $unitCode, $qual);

            $cap = $pos ? (int) $pos->allowance_cap_idr : 1000000;
            $pts = $pos ? (float) $pos->bonus_points : 1.5;
            $posTitle = $pos ? $pos->title : ($profile?->position ?: 'Staf Pelaksana');

            // Cek Overrides & Deteksi Otomatis KTD Infus untuk Karyawan Ini
            $empOverrides = $overrides->filter(fn ($o) => $o->employee_user_id === $emp->id || ($o->unit_id === $unit?->id && $o->employee_user_id === null));
            $hasAutoKtd = ! empty($autoKtdInfusMap[$emp->id]);
            $hasKtdInfus = $empOverrides->contains('type', 'ktd_infus') || $hasAutoKtd;
            $forfeitTeamBonus = $empOverrides->contains('type', 'forfeit_team_bonus');
            $overrideNotes = $empOverrides->pluck('reason')->filter()->all();
            if ($hasAutoKtd && ! $empOverrides->contains('type', 'ktd_infus')) {
                $overrideNotes[] = 'Otomatis: realisasi KTD pada Tindakan Infus (#10) > 0';
            }
            $overrideNote = implode('; ', $overrideNotes);

            $employeePayload[] = [
                'user_id' => $emp->id,
                'name' => $emp->name,
                'unit_code' => $unitCode,
                'position_title' => $posTitle,
                'qualification' => $qual,
                'score' => $empScore,
                'predicate' => $empPredicate,
                'allowance_cap_idr' => $cap,
                'bonus_points' => $pts,
                'has_ktd_infus' => $hasKtdInfus,
                'forfeit_team_bonus' => $forfeitTeamBonus,
                'override_note' => $overrideNote ?: null,
            ];
        }

        // 8. Hitung Reward menggunakan RewardCalculator
        $calculation = $this->scoringService->rewardCalculator->calculateReward(
            quarter: $quarter,
            targetRevenueQ: $revenueTargetQ,
            realizationRevenueQ: $revenueRealizationQ,
            unitScores: $unitScoresMap,
            employees: $employeePayload,
            minUnitScore: (float) $rewardParams->min_unit_score,
            bonusPercentRevenue: (float) $rewardParams->bonus_percent_revenue,
            bonusPercentExcess: (float) $rewardParams->bonus_percent_excess,
            partialShareFactor: (float) $rewardParams->partial_share,
            predicateFactors: (array) ($rewardParams->predicate_factors ?? [
                'Sangat Baik' => 1.0,
                'Baik' => 0.75,
                'Cukup' => 0.5,
                'Kurang' => 0.0,
            ])
        );

        // Akumulasi Total
        $totalAllowanceIdr = 0;
        $totalBonusIdr = 0;
        $totalRewardIdr = 0;
        foreach ($calculation->employeeRewards as $item) {
            $totalAllowanceIdr += $item->allowanceIdr;
            $totalBonusIdr += $item->bonusShareIdr;
            $totalRewardIdr += $item->totalRewardIdr;
        }

        // Persentase Total Reward terhadap Pendapatan Triwulan
        $totalRewardPercentageOfRevenue = 0.0;
        $revenueTwIdr = $revenueRealizationQ * 1000000.0;
        if ($revenueTwIdr > 0) {
            $totalRewardPercentageOfRevenue = round(($totalRewardIdr / $revenueTwIdr) * 100, 2);
        }

        return [
            'calculation' => $calculation,
            'revenueTargetQ' => $revenueTargetQ,
            'revenueRealizationQ' => $revenueRealizationQ,
            'unitScores' => $unitScoresMap,
            'totalAllowanceIdr' => $totalAllowanceIdr,
            'totalBonusIdr' => $totalBonusIdr,
            'totalRewardIdr' => $totalRewardIdr,
            'totalRewardPercentageOfRevenue' => $totalRewardPercentageOfRevenue,
            'rewardParams' => $rewardParams,
            'rewardPositions' => $rewardPositions,
            'overrides' => $overrides,
        ];
    }

    /**
     * Resolve the period-specific reward position for an employee profile without leaking caps across years.
     *
     * @param  Collection<int, KpiRewardPosition>  $periodPositions
     */
    public function resolvePositionForPeriod(
        ?KpiEmployeeProfile $profile,
        Collection $periodPositions,
        string $unitCode,
        ?string $qualificationScope
    ): ?KpiRewardPosition {
        $assigned = $profile?->rewardPosition;

        if ($assigned) {
            $samePeriod = $periodPositions->firstWhere('id', $assigned->id);
            if ($samePeriod) {
                return $samePeriod;
            }

            if ($assigned->code) {
                $matchedByCode = $periodPositions->firstWhere('code', $assigned->code);
                if ($matchedByCode) {
                    return $matchedByCode;
                }
            }

            if ($assigned->title) {
                $matchedByTitle = $periodPositions->firstWhere('title', $assigned->title);
                if ($matchedByTitle) {
                    return $matchedByTitle;
                }
            }
        }

        return $periodPositions->first(function (KpiRewardPosition $position) use ($unitCode, $qualificationScope): bool {
            if ($unitCode === 'U2') {
                $targetQual = ($qualificationScope === Qualification::PERAWAT_BIDAN->value)
                    ? Qualification::PERAWAT_BIDAN
                    : Qualification::NON_MEDIS;

                return $position->unit?->code === 'U2' && $position->qualification === $targetQual;
            }

            return $position->unit?->code === $unitCode;
        });
    }
}
