<?php

namespace App\Services\Kpi;

use App\Enums\Kpi\Direction;
use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\Qualification;
use App\Enums\Kpi\RealizationStatus;
use App\Models\Kpi\KpiDistributionShare;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiSetting;
use App\Models\Kpi\KpiUnit;
use App\Services\Kpi\DTO\RewardCalculationDTO;
use App\Services\Kpi\DTO\SheetScoreDTO;
use Illuminate\Support\Collection;

class KpiScoringService
{
    public TargetResolver $targetResolver;

    public RealizationAggregator $realizationAggregator;

    public ScoreCalculator $scoreCalculator;

    public MutualFillCalculator $mutualFillCalculator;

    public RewardCalculator $rewardCalculator;

    public function __construct(
        ?TargetResolver $targetResolver = null,
        ?RealizationAggregator $realizationAggregator = null,
        ?ScoreCalculator $scoreCalculator = null,
        ?MutualFillCalculator $mutualFillCalculator = null,
        ?RewardCalculator $rewardCalculator = null,
        ?float $cap = null,
        ?float $almost = null,
        ?float $needsAttention = null,
    ) {
        $resolvedCap = $cap ?? (float) KpiSetting::get('cap_max_achievement', 1.20);
        $resolvedAlmost = $almost ?? (float) KpiSetting::get('threshold_almost_achieved', 0.85);
        $resolvedNeedsAttention = $needsAttention ?? (float) KpiSetting::get('threshold_needs_attention', 0.70);

        $this->targetResolver = $targetResolver ?? new TargetResolver;
        $this->realizationAggregator = $realizationAggregator ?? new RealizationAggregator;
        $this->scoreCalculator = $scoreCalculator ?? new ScoreCalculator($resolvedCap, $resolvedAlmost, $resolvedNeedsAttention);
        $this->mutualFillCalculator = $mutualFillCalculator ?? new MutualFillCalculator($resolvedCap);
        $this->rewardCalculator = $rewardCalculator ?? new RewardCalculator;
    }

    /**
     * Compute sheet score from a list of indicator items.
     *
     * @param array<int, array{
     *   id?: ?int,
     *   number: int,
     *   name: string,
     *   target: ?float,
     *   realization: ?float,
     *   direction: Direction|string,
     *   weight: float,
     *   is_mutual_filled?: bool,
     *   override_achievement?: ?float,
     *   original_achievement?: ?float
     * }> $rawIndicators
     */
    public function scoreSheet(string $sheetKey, ?string $sheetTitle, array $rawIndicators): SheetScoreDTO
    {
        $dtos = [];
        foreach ($rawIndicators as $ind) {
            $dtos[] = $this->scoreCalculator->scoreIndicator(
                indicatorId: $ind['id'] ?? null,
                number: (int) $ind['number'],
                name: (string) $ind['name'],
                target: isset($ind['target']) && $ind['target'] !== null ? (float) $ind['target'] : null,
                realization: isset($ind['realization']) && $ind['realization'] !== null ? (float) $ind['realization'] : null,
                direction: $ind['direction'],
                weight: (float) $ind['weight'],
                isMutualFilled: (bool) ($ind['is_mutual_filled'] ?? false),
                overrideAchievement: isset($ind['override_achievement']) && $ind['override_achievement'] !== null ? (float) $ind['override_achievement'] : null,
                originalAchievement: isset($ind['original_achievement']) && $ind['original_achievement'] !== null ? (float) $ind['original_achievement'] : null,
            );
        }

        return $this->scoreCalculator->calculateSheetScore($sheetKey, $sheetTitle, $dtos);
    }

    /**
     * Calculate reward and bonuses.
     */
    public function calculateReward(
        int $quarter,
        float $targetRevenueQ,
        float $realizationRevenueQ,
        array $unitScores,
        array $employees,
        ?float $minUnitScore = null,
        ?float $bonusPercentRevenue = null,
        ?float $bonusPercentExcess = null,
        ?float $partialShareFactor = null,
        ?array $predicateFactors = null,
    ): RewardCalculationDTO {
        $minScore = $minUnitScore ?? (float) KpiSetting::get('min_unit_score_for_bonus', 1.00);

        return $this->rewardCalculator->calculateReward(
            quarter: $quarter,
            targetRevenueQ: $targetRevenueQ,
            realizationRevenueQ: $realizationRevenueQ,
            unitScores: $unitScores,
            employees: $employees,
            minUnitScore: $minScore,
            bonusPercentRevenue: $bonusPercentRevenue ?? 0.02,
            bonusPercentExcess: $bonusPercentExcess ?? 0.10,
            partialShareFactor: $partialShareFactor ?? 0.50,
            predicateFactors: $predicateFactors ?? [
                'Sangat Baik' => 1.0,
                'Baik' => 0.75,
                'Cukup' => 0.5,
                'Kurang' => 0.0,
            ]
        );
    }

    /**
     * Resolve U2 (Beautician) unit indicator realization values across given quarters by
     * aggregating individual Beautician realizations (SUM or AVG for indicators #1..#12),
     * falling back to unit-level realizations when no individual input exists or mode is manual.
     *
     * @param  array<int, int>  $quarters
     * @return array<int, array<int, array{value: ?float, is_auto_from_individuals: bool}>> Map: [quarter => [u2_unit_indicator_id => ...]]
     */
    public function resolveUnitU2RealizationsForQuarters(
        int $periodId,
        array $quarters,
        ?Collection $u2UnitIndicators = null,
        ?Collection $existingUnitRealizationsByQuarter = null,
        bool $onlyVerified = false
    ): array {
        $u2Unit = KpiUnit::where('code', 'U2')->first();
        if (! $u2Unit) {
            return [];
        }

        if ($u2UnitIndicators === null) {
            $u2UnitIndicators = KpiIndicator::where('period_id', $periodId)
                ->where('unit_id', $u2Unit->id)
                ->where('scope', IndicatorScope::UNIT)
                ->where('is_active', true)
                ->orderBy('number')
                ->get();
        }

        if ($u2UnitIndicators->isEmpty()) {
            return [];
        }

        if ($existingUnitRealizationsByQuarter === null) {
            $existingUnitRealizationsByQuarter = KpiRealization::whereIn('indicator_id', $u2UnitIndicators->pluck('id'))
                ->whereIn('quarter', $quarters)
                ->whereNull('employee_user_id')
                ->get()
                ->groupBy('quarter');
        }

        $beauticianProfiles = KpiEmployeeProfile::with('user')
            ->where('unit_id', $u2Unit->id)
            ->where('is_active', true)
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->get();

        $indIndicatorsByScopeAndNum = [];
        $indRealizationsByQUserInd = [];

        if ($beauticianProfiles->isNotEmpty()) {
            $indIndicators = KpiIndicator::where('period_id', $periodId)
                ->where('scope', IndicatorScope::INDIVIDUAL)
                ->where('is_active', true)
                ->get();

            foreach ($indIndicators as $indInd) {
                $scopeKey = (string) ($indInd->qualification_scope ?: 'all');
                $indIndicatorsByScopeAndNum[$scopeKey][(int) $indInd->number] = $indInd;
            }

            if ($indIndicators->isNotEmpty()) {
                $indReals = KpiRealization::whereIn('indicator_id', $indIndicators->pluck('id'))
                    ->whereIn('quarter', $quarters)
                    ->whereIn('employee_user_id', $beauticianProfiles->pluck('user_id'))
                    ->get();

                foreach ($indReals as $ir) {
                    if ($onlyVerified && $ir->status !== RealizationStatus::TERVERIFIKASI) {
                        continue;
                    }
                    if (! $onlyVerified && $ir->status === RealizationStatus::DITOLAK) {
                        continue;
                    }
                    if ($ir->value !== null) {
                        $indRealizationsByQUserInd[(int) $ir->quarter][(int) $ir->employee_user_id][(int) $ir->indicator_id] = (float) $ir->value;
                    }
                }
            }
        }

        $results = [];
        foreach ($quarters as $q) {
            $qUnitReals = ($existingUnitRealizationsByQuarter->get($q) ?? collect())->keyBy('indicator_id');

            foreach ($u2UnitIndicators as $u2Ind) {
                $aggMode = strtolower((string) ($u2Ind->aggregation ?? 'manual'));
                $individualValues = [];

                if ($beauticianProfiles->isNotEmpty() && in_array($aggMode, ['sum', 'avg'], true)) {
                    foreach ($beauticianProfiles as $bp) {
                        $qualScope = $bp->qualification?->indicatorScope() ?? Qualification::NON_MEDIS->indicatorScope();
                        $matchedInd = $indIndicatorsByScopeAndNum[$qualScope][(int) $u2Ind->number]
                            ?? $indIndicatorsByScopeAndNum['all'][(int) $u2Ind->number]
                            ?? null;

                        if (! $matchedInd || (float) $matchedInd->weight <= 0.0) {
                            continue;
                        }

                        $val = $indRealizationsByQUserInd[$q][(int) $bp->user_id][(int) $matchedInd->id] ?? null;
                        if ($val !== null) {
                            $individualValues[] = $val;
                        }
                    }
                }

                if (! empty($individualValues)) {
                    $results[$q][$u2Ind->id] = [
                        'value' => $this->realizationAggregator->aggregateBeauticianToUnit($individualValues, $aggMode),
                        'is_auto_from_individuals' => true,
                    ];

                    continue;
                }

                $unitReal = $qUnitReals->get($u2Ind->id);
                $fallbackVal = null;
                if ($unitReal && $unitReal->value !== null) {
                    if ($onlyVerified) {
                        $fallbackVal = $unitReal->status === RealizationStatus::TERVERIFIKASI ? (float) $unitReal->value : null;
                    } elseif ($unitReal->status !== RealizationStatus::DITOLAK) {
                        $fallbackVal = (float) $unitReal->value;
                    }
                }

                $results[$q][$u2Ind->id] = [
                    'value' => $fallbackVal,
                    'is_auto_from_individuals' => false,
                ];
            }
        }

        return $results;
    }

    /**
     * Evaluate all 6 units (U1..U6) for a period & quarter with:
     * 1) U2 Beautician individual -> unit auto-aggregation,
     * 2) Dynamic U3 <-> U4 mutual fill based on shared `mutual_group` (preserving indicator direction).
     *
     * @return array{
     *   units: Collection<int, KpiUnit>,
     *   unitIndicators: Collection<int, KpiIndicator>,
     *   rawUnits: array<string, array<int, array<string, mixed>>>,
     *   unitScores: array<string, SheetScoreDTO>,
     *   resolvedUnitValuesById: array<int, ?float>,
     *   u2AutoIndividualIds: array<int, bool>,
     *   mutualFillPairs: array<int, array<string, mixed>>
     * }
     */
    public function evaluateAllUnits(KpiPeriod $period, int $quarter, bool $onlyVerified = false): array
    {
        $units = KpiUnit::where('is_active', true)->orderBy('sort')->get();
        $unitIndicators = KpiIndicator::with('targets')
            ->where('period_id', $period->id)
            ->where('scope', IndicatorScope::UNIT)
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        $unitRealizations = KpiRealization::whereIn('indicator_id', $unitIndicators->pluck('id'))
            ->where('quarter', $quarter)
            ->whereNull('employee_user_id')
            ->get()
            ->keyBy('indicator_id');

        $u2Unit = $units->firstWhere('code', 'U2');
        $u2Indicators = $u2Unit ? $unitIndicators->where('unit_id', $u2Unit->id) : collect();
        $u2IndicatorIdList = $u2Indicators->pluck('id')->map(fn ($id) => (int) $id)->all();
        $u2RealizationsCol = ! empty($u2IndicatorIdList)
            ? $unitRealizations->filter(fn (KpiRealization $r) => in_array((int) $r->indicator_id, $u2IndicatorIdList, true))->values()
            : collect();

        $u2ResolvedByQ = $this->resolveUnitU2RealizationsForQuarters(
            periodId: $period->id,
            quarters: [$quarter],
            u2UnitIndicators: $u2Indicators,
            existingUnitRealizationsByQuarter: collect([$quarter => $u2RealizationsCol]),
            onlyVerified: $onlyVerified,
        );
        $u2Resolved = $u2ResolvedByQ[$quarter] ?? [];

        $rawUnits = [];
        $resolvedUnitValuesById = [];
        $u2AutoIndividualIds = [];

        foreach ($units as $unit) {
            $uInds = $unitIndicators->where('unit_id', $unit->id);
            $rawU = [];

            foreach ($uInds as $uInd) {
                $target = $uInd->targets->firstWhere('quarter', $quarter)?->value;
                $targetFloat = $target !== null ? (float) $target : null;

                if ($unit->code === 'U2' && array_key_exists($uInd->id, $u2Resolved)) {
                    $realFloat = $u2Resolved[$uInd->id]['value'];
                    $u2AutoIndividualIds[$uInd->id] = $u2Resolved[$uInd->id]['is_auto_from_individuals'];
                } else {
                    $realRec = $unitRealizations->get($uInd->id);
                    $realFloat = null;
                    if ($realRec && $realRec->value !== null) {
                        if ($onlyVerified) {
                            $realFloat = $realRec->status === RealizationStatus::TERVERIFIKASI ? (float) $realRec->value : null;
                        } elseif ($realRec->status !== RealizationStatus::DITOLAK) {
                            $realFloat = (float) $realRec->value;
                        }
                    }
                }

                $resolvedUnitValuesById[$uInd->id] = $realFloat;

                $rawU[] = [
                    'id' => $uInd->id,
                    'number' => (int) $uInd->number,
                    'name' => (string) $uInd->name,
                    'target' => $targetFloat,
                    'realization' => $realFloat,
                    'direction' => $uInd->direction,
                    'weight' => (float) $uInd->weight,
                    'mutual_group' => $uInd->mutual_group,
                ];
            }

            $rawUnits[$unit->code] = $rawU;
        }

        // Dynamic Mutual Fill (U3 <-> U4) matched by identical non-empty mutual_group
        $mutualFillPairs = [];
        if (isset($rawUnits['U3'], $rawUnits['U4'])) {
            $u3ByGroup = [];
            foreach ($rawUnits['U3'] as $idx => $item) {
                if (! empty($item['mutual_group'])) {
                    $u3ByGroup[(string) $item['mutual_group']] = $idx;
                }
            }

            foreach ($rawUnits['U4'] as $mktIdx => $mktItem) {
                $group = $mktItem['mutual_group'] ?? null;
                if (! $group || ! isset($u3ByGroup[(string) $group])) {
                    continue;
                }

                $foIdx = $u3ByGroup[(string) $group];
                $foItem = $rawUnits['U3'][$foIdx];

                // Mutual fill applies strictly to Higher-is-better paired targets
                if ($foItem['direction'] !== Direction::HIGHER || $mktItem['direction'] !== Direction::HIGHER) {
                    continue;
                }

                $achFoSelf = $this->scoreCalculator->calculateAchievement(
                    $foItem['target'],
                    $foItem['realization'],
                    $foItem['direction']
                );
                $achMktSelf = $this->scoreCalculator->calculateAchievement(
                    $mktItem['target'],
                    $mktItem['realization'],
                    $mktItem['direction']
                );

                $mf = $this->mutualFillCalculator->calculateMutualFill(
                    targetFo: $foItem['target'],
                    realizationFo: $foItem['realization'],
                    achievementFoSelf: $achFoSelf,
                    targetMkt: $mktItem['target'],
                    realizationMkt: $mktItem['realization'],
                    achievementMktSelf: $achMktSelf,
                );

                if ($mf['fo_is_boosted']) {
                    $rawUnits['U3'][$foIdx]['is_mutual_filled'] = true;
                    $rawUnits['U3'][$foIdx]['override_achievement'] = $mf['fo_achievement'];
                    $rawUnits['U3'][$foIdx]['original_achievement'] = $achFoSelf;
                }

                if ($mf['mkt_is_boosted']) {
                    $rawUnits['U4'][$mktIdx]['is_mutual_filled'] = true;
                    $rawUnits['U4'][$mktIdx]['override_achievement'] = $mf['mkt_achievement'];
                    $rawUnits['U4'][$mktIdx]['original_achievement'] = $achMktSelf;
                }

                $mutualFillPairs[] = [
                    'group' => $group,
                    'fo_number' => $foItem['number'],
                    'fo_name' => $foItem['name'],
                    'mkt_number' => $mktItem['number'],
                    'mkt_name' => $mktItem['name'],
                    'fo_self' => $achFoSelf,
                    'mkt_self' => $achMktSelf,
                    'combined' => $mf['combined_achievement'],
                    'fo_final' => $mf['fo_achievement'],
                    'mkt_final' => $mf['mkt_achievement'],
                    'fo_boosted' => $mf['fo_is_boosted'],
                    'mkt_boosted' => $mf['mkt_is_boosted'],
                ];
            }
        }

        $unitScores = [];
        foreach ($units as $unit) {
            $unitScores[$unit->code] = $this->scoreSheet(
                sheetKey: $unit->code,
                sheetTitle: $unit->name,
                rawIndicators: $rawUnits[$unit->code] ?? []
            );
        }

        return [
            'units' => $units,
            'unitIndicators' => $unitIndicators,
            'rawUnits' => $rawUnits,
            'unitScores' => $unitScores,
            'resolvedUnitValuesById' => $resolvedUnitValuesById,
            'u2AutoIndividualIds' => $u2AutoIndividualIds,
            'mutualFillPairs' => $mutualFillPairs,
        ];
    }

    /**
     * Map the 5 summable clinic indicators (#1, #8, #9, #15, #28) strictly to their
     * contributing unit indicator IDs (from KpiDistributionShare, with canonical fallback).
     * Never uses non-summable `supports_clinic_numbers` links.
     *
     * @return array<int, array<int, int>> Map: [clinic_indicator_id => [unit_indicator_id, ...]]
     */
    public function resolveSummableClinicSupportingIds(
        int $periodId,
        Collection $clinicIndicators,
        ?Collection $unitIndicators = null
    ): array {
        if ($unitIndicators === null) {
            $unitIndicators = KpiIndicator::with('unit')
                ->where('period_id', $periodId)
                ->where('scope', IndicatorScope::UNIT)
                ->where('is_active', true)
                ->get();
        } else {
            $unitIndicators->loadMissing('unit');
        }

        $activeUnitIds = $unitIndicators->pluck('id')->all();
        $unitByCodeAndNumber = [];
        foreach ($unitIndicators as $uInd) {
            $code = $uInd->unit?->code;
            if ($code) {
                $unitByCodeAndNumber["{$code}#{$uInd->number}"] = $uInd->id;
            }
        }

        $sharesByClinicId = KpiDistributionShare::where('period_id', $periodId)
            ->get()
            ->groupBy('clinic_indicator_id');

        $map = [];
        foreach ($clinicIndicators as $cInd) {
            $cNumber = (int) $cInd->number;
            if (! array_key_exists($cNumber, RealizationAggregator::SUMMABLE_CLINIC_MAP)) {
                continue;
            }

            $shareIds = ($sharesByClinicId->get($cInd->id) ?? collect())
                ->pluck('unit_indicator_id')
                ->filter(fn ($id) => in_array((int) $id, $activeUnitIds, true))
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if (! empty($shareIds)) {
                $map[$cInd->id] = $shareIds;

                continue;
            }

            $fallbackIds = [];
            foreach (RealizationAggregator::SUMMABLE_CLINIC_MAP[$cNumber] as [$uCode, $uNum]) {
                $id = $unitByCodeAndNumber["{$uCode}#{$uNum}"] ?? null;
                if ($id) {
                    $fallbackIds[] = (int) $id;
                }
            }
            $map[$cInd->id] = $fallbackIds;
        }

        return $map;
    }

    /**
     * Resolve full Clinic Monitoring (28 indicators) data across Q1..Q4 and target quarter,
     * applying U2 Beautician aggregation -> exact 5-indicator clinic summation -> scoring.
     *
     * @return array{
     *   clinicIndicators: Collection<int, KpiIndicator>,
     *   clinicRows: Collection<int, object>,
     *   sheetScoreOfficial: SheetScoreDTO,
     *   sheetScoreTentative: SheetScoreDTO
     * }
     */
    public function resolveClinicMonitoringData(KpiPeriod $period, int $quarter): array
    {
        $clinicIndicators = KpiIndicator::with('targets')
            ->where('period_id', $period->id)
            ->where('scope', IndicatorScope::CLINIC)
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        $unitIndicators = KpiIndicator::with('unit')
            ->where('period_id', $period->id)
            ->where('scope', IndicatorScope::UNIT)
            ->where('is_active', true)
            ->get();

        $supportingMap = $this->resolveSummableClinicSupportingIds($period->id, $clinicIndicators, $unitIndicators);

        $allUnitIds = $unitIndicators->pluck('id')->all();
        $unitRealsByQ = ! empty($allUnitIds)
            ? KpiRealization::whereIn('indicator_id', $allUnitIds)
                ->whereIn('quarter', [1, 2, 3, 4])
                ->whereNull('employee_user_id')
                ->get()
                ->groupBy('quarter')
            : collect();

        $u2Unit = KpiUnit::where('code', 'U2')->first();
        $u2Indicators = $u2Unit ? $unitIndicators->where('unit_id', $u2Unit->id) : collect();

        $u2TentativeByQ = $this->resolveUnitU2RealizationsForQuarters(
            periodId: $period->id,
            quarters: [1, 2, 3, 4],
            u2UnitIndicators: $u2Indicators,
            existingUnitRealizationsByQuarter: $unitRealsByQ,
            onlyVerified: false,
        );
        $u2OfficialByQ = $this->resolveUnitU2RealizationsForQuarters(
            periodId: $period->id,
            quarters: [$quarter],
            u2UnitIndicators: $u2Indicators,
            existingUnitRealizationsByQuarter: $unitRealsByQ,
            onlyVerified: true,
        );

        $clinicRealsByQ = $clinicIndicators->isNotEmpty()
            ? KpiRealization::whereIn('indicator_id', $clinicIndicators->pluck('id'))
                ->whereIn('quarter', [1, 2, 3, 4])
                ->whereNull('employee_user_id')
                ->get()
                ->groupBy('quarter')
            : collect();

        $clinicRows = collect();
        $rawOfficial = [];
        $rawTentative = [];

        foreach ($clinicIndicators as $cInd) {
            $isAuto = array_key_exists((int) $cInd->number, RealizationAggregator::SUMMABLE_CLINIC_MAP);
            $supportIds = $supportingMap[$cInd->id] ?? [];

            $realPerQ = [];
            $officialValQ = null;
            $tentativeValQ = null;
            $recordQ = ($clinicRealsByQ->get($quarter) ?? collect())->firstWhere('indicator_id', $cInd->id);

            foreach ([1, 2, 3, 4] as $q) {
                if ($isAuto) {
                    $qUnitReals = ($unitRealsByQ->get($q) ?? collect())->keyBy('indicator_id');
                    $vals = [];
                    foreach ($supportIds as $uIndId) {
                        if (isset($u2TentativeByQ[$q][$uIndId])) {
                            $vals[(string) $uIndId] = $u2TentativeByQ[$q][$uIndId]['value'];
                        } else {
                            $rec = $qUnitReals->get($uIndId);
                            $vals[(string) $uIndId] = ($rec && $rec->value !== null && $rec->status !== RealizationStatus::DITOLAK)
                                ? (float) $rec->value
                                : null;
                        }
                    }
                    $aggTentative = $this->realizationAggregator->aggregateClinicFromUnits((int) $cInd->number, $vals);
                    $realPerQ[$q] = $aggTentative;

                    if ($q === $quarter) {
                        $tentativeValQ = $aggTentative;

                        $officialVals = [];
                        foreach ($supportIds as $uIndId) {
                            if (isset($u2OfficialByQ[$q][$uIndId])) {
                                $officialVals[(string) $uIndId] = $u2OfficialByQ[$q][$uIndId]['value'];
                            } else {
                                $rec = $qUnitReals->get($uIndId);
                                $officialVals[(string) $uIndId] = ($rec && $rec->value !== null && $rec->status === RealizationStatus::TERVERIFIKASI)
                                    ? (float) $rec->value
                                    : null;
                            }
                        }
                        $officialValQ = $this->realizationAggregator->aggregateClinicFromUnits((int) $cInd->number, $officialVals);
                    }
                } else {
                    $qClinicRec = ($clinicRealsByQ->get($q) ?? collect())->firstWhere('indicator_id', $cInd->id);
                    $val = ($qClinicRec && $qClinicRec->value !== null && $qClinicRec->status !== RealizationStatus::DITOLAK)
                        ? (float) $qClinicRec->value
                        : null;
                    $realPerQ[$q] = $val;

                    if ($q === $quarter) {
                        $tentativeValQ = $val;
                        $officialValQ = ($qClinicRec && $qClinicRec->value !== null && $qClinicRec->status === RealizationStatus::TERVERIFIKASI)
                            ? (float) $qClinicRec->value
                            : null;
                    }
                }
            }

            $targetQ = $cInd->targets->firstWhere('quarter', $quarter)?->value;
            $targetFloatQ = $targetQ !== null ? (float) $targetQ : null;

            $achQ = $this->scoreCalculator->calculateAchievement($targetFloatQ, $tentativeValQ, $cInd->direction);
            $scoreQ = $achQ !== null ? round($achQ * (float) $cInd->weight, 4) : null;
            $statusMutu = $this->scoreCalculator->determineStatus($achQ);

            $clinicRows->push((object) [
                'indicator' => $cInd,
                'isAutoFromUnit' => $isAuto,
                'targetQ' => $targetFloatQ,
                'realizationQ' => $tentativeValQ,
                'realizationPerQuarter' => $realPerQ,
                'achievementQ' => $achQ,
                'scoreQ' => $scoreQ,
                'statusMutu' => $statusMutu,
                'realizationRecord' => $recordQ,
            ]);

            $rawOfficial[] = [
                'id' => $cInd->id,
                'number' => $cInd->number,
                'name' => $cInd->name,
                'target' => $targetFloatQ,
                'realization' => $officialValQ,
                'direction' => $cInd->direction,
                'weight' => (float) $cInd->weight,
            ];

            $rawTentative[] = [
                'id' => $cInd->id,
                'number' => $cInd->number,
                'name' => $cInd->name,
                'target' => $targetFloatQ,
                'realization' => $tentativeValQ,
                'direction' => $cInd->direction,
                'weight' => (float) $cInd->weight,
            ];
        }

        return [
            'clinicIndicators' => $clinicIndicators,
            'clinicRows' => $clinicRows,
            'sheetScoreOfficial' => $this->scoreSheet('clinic', 'Monitoring KPI Klinik', $rawOfficial),
            'sheetScoreTentative' => $this->scoreSheet('clinic', 'Monitoring KPI Klinik', $rawTentative),
        ];
    }
}
