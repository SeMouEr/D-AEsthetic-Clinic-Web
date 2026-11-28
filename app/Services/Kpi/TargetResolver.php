<?php

namespace App\Services\Kpi;

use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\Qualification;
use App\Models\Kpi\KpiBeauticianFactor;
use App\Models\Kpi\KpiDistributionShare;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiIndicatorTarget;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiPeriodParameter;
use App\Models\Kpi\KpiUnit;
use InvalidArgumentException;

class TargetResolver
{
    /**
     * Compute the 5 derived targets from Asumsi parameters.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function calculateDerivedTargets(array $params): array
    {
        $revLastYear = (float) ($params['revenue_last_year_million'] ?? 1300.0);
        $revQ1 = (float) ($params['target_revenue_q1_million'] ?? 330.0);
        $revGrowth = (float) ($params['target_revenue_growth_per_quarter'] ?? 0.10);

        // 1. Revenue Cumulative TW I - IV
        // Formula: TW1 = Q1, TW2 = TW1 + Q1*(1+g), TW3 = TW2 + Q1*(1+g)^2, TW4 = TW3 + Q1*(1+g)^3
        $revCumulative = [];
        $revCumulative[1] = round($revQ1, 4);
        $revCumulative[2] = round($revCumulative[1] + ($revQ1 * (1 + $revGrowth)), 4);
        $revCumulative[3] = round($revCumulative[2] + ($revQ1 * pow(1 + $revGrowth, 2)), 4);
        $revCumulative[4] = round($revCumulative[3] + ($revQ1 * pow(1 + $revGrowth, 3)), 4);

        // 2. YoY Revenue Growth Target (KPI #2)
        // Formula: (Target TW IV / Revenue Last Year) - 1
        $yoyGrowth = $revLastYear > 0
            ? round(($revCumulative[4] / $revLastYear) - 1.0, 4)
            : 0.0;

        // 3. Visits Cumulative
        $visitsLastYear = (float) ($params['visits_last_year'] ?? 6000.0);
        $visitsGrowth = (float) ($params['target_visits_growth'] ?? 0.15);
        $totalVisitsTarget = round($visitsLastYear * (1 + $visitsGrowth));

        $shareQ1 = (float) ($params['cumulative_share_q1'] ?? 0.23);
        $shareQ2 = (float) ($params['cumulative_share_q2'] ?? 0.48);
        $shareQ3 = (float) ($params['cumulative_share_q3'] ?? 0.73);
        $shareQ4 = (float) ($params['cumulative_share_q4'] ?? 1.00);

        $visitsCumulative = [
            1 => (float) round($totalVisitsTarget * $shareQ1),
            2 => (float) round($totalVisitsTarget * $shareQ2),
            3 => (float) round($totalVisitsTarget * $shareQ3),
            4 => (float) round($totalVisitsTarget * $shareQ4),
        ];

        // 4. New Patients Cumulative
        $patientsLastYear = (float) ($params['new_patients_last_year'] ?? 1500.0);
        $patientsGrowth = (float) ($params['target_new_patients_growth'] ?? 0.20);
        $totalPatientsTarget = round($patientsLastYear * (1 + $patientsGrowth));

        $patientsCumulative = [
            1 => (float) round($totalPatientsTarget * $shareQ1),
            2 => (float) round($totalPatientsTarget * $shareQ2),
            3 => (float) round($totalPatientsTarget * $shareQ3),
            4 => (float) round($totalPatientsTarget * $shareQ4),
        ];

        return [
            'revenue_cumulative' => $revCumulative,
            'yoy_growth' => $yoyGrowth,
            'total_visits_target' => $totalVisitsTarget,
            'visits_cumulative' => $visitsCumulative,
            'total_new_patients_target' => $totalPatientsTarget,
            'new_patients_cumulative' => $patientsCumulative,
        ];
    }

    /**
     * Resolve distribution shares for clinic target -> units with remainder allocation.
     *
     * @param  array<int|string, array{share_percent: ?float, is_remainder: bool, key?: string}>  $shares
     * @param  bool  $roundIntegers  Whether to round distributed target to whole numbers
     * @return array<int|string, float>
     */
    public function resolveDistribution(float $clinicTarget, array $shares, bool $roundIntegers = true): array
    {
        $allocated = [];
        $sumAllocated = 0.0;
        $remainderKey = null;

        foreach ($shares as $key => $s) {
            $isRemainder = (bool) ($s['is_remainder'] ?? false);
            if ($isRemainder) {
                $remainderKey = $key;

                continue;
            }

            $pct = (float) ($s['share_percent'] ?? 0.0);
            $rawVal = $clinicTarget * $pct;
            $val = $roundIntegers ? (float) round($rawVal) : round($rawVal, 4);

            $allocated[$key] = $val;
            $sumAllocated += $val;
        }

        if ($remainderKey !== null) {
            $remainderVal = $clinicTarget - $sumAllocated;
            // Remainder absorbs any residual difference so total distributed target matches Excel (=Target - SUM(...))
            $allocated[$remainderKey] = round($remainderVal, 4);
        }

        return $allocated;
    }

    /**
     * Resolve individual Beautician targets based on qualification factors.
     *
     * @param  array<int, array{id: int|string, qualification: ?string}>  $staffProfiles
     * @return array<int|string, float> Map of staff id -> individual target
     */
    public function resolveBeauticianIndividualTargets(
        float $unitTarget,
        array $staffProfiles,
        bool $isInfus = false,
        float $perawatTreatmentFactor = 0.90,
        float $nonMedisTreatmentFactor = 1.00
    ): array {
        if (empty($staffProfiles)) {
            return [];
        }

        $weights = [];
        foreach ($staffProfiles as $staff) {
            $id = $staff['id'];
            $qual = strtolower(trim((string) ($staff['qualification'] ?? 'non_medis')));
            $isMedical = in_array($qual, ['perawat', 'bidan', 'perawat_bidan'], true);

            if ($isInfus) {
                $weights[$id] = $isMedical ? 1.0 : 0.0;
            } else {
                $weights[$id] = $isMedical ? $perawatTreatmentFactor : $nonMedisTreatmentFactor;
            }
        }

        $sumWeights = array_sum($weights);

        if ($isInfus && $sumWeights <= 0.0) {
            throw new InvalidArgumentException('Tidak sama — pastikan ada minimal 1 Perawat/Bidan');
        }

        $results = [];
        foreach ($weights as $id => $weight) {
            if ($sumWeights <= 0.0) {
                $results[$id] = 0.0;
            } else {
                $results[$id] = round($unitTarget * ($weight / $sumWeights), 4);
            }
        }

        return $results;
    }

    /**
     * Synchronize all automatic targets (derived, share, link, link_unit) within a KPI period.
     */
    public function syncPeriodTargets(KpiPeriod $period): void
    {
        // 1. Target Klinik mode "derived" dari parameter asumsi periode
        $rawParams = KpiPeriodParameter::where('period_id', $period->id)
            ->pluck('value', 'key')
            ->toArray();
        $derived = $this->calculateDerivedTargets($rawParams);

        $derivedMap = [
            1 => $derived['revenue_cumulative'],
            2 => [
                1 => $derived['yoy_growth'],
                2 => $derived['yoy_growth'],
                3 => $derived['yoy_growth'],
                4 => $derived['yoy_growth'],
            ],
            8 => $derived['visits_cumulative'],
            9 => $derived['new_patients_cumulative'],
        ];

        $clinicIndicators = KpiIndicator::with('targets')
            ->where('period_id', $period->id)
            ->where('scope', IndicatorScope::CLINIC)
            ->get();

        foreach ($clinicIndicators as $clinicInd) {
            $number = (int) $clinicInd->number;
            if (! isset($derivedMap[$number])) {
                continue;
            }

            foreach ($clinicInd->targets as $target) {
                if ($target->mode !== 'derived') {
                    continue;
                }

                $q = (int) $target->quarter;
                if (array_key_exists($q, $derivedMap[$number])) {
                    $target->update(['value' => $derivedMap[$number][$q]]);
                }
            }
        }

        // 2. Target Unit mode "share" dari distribusi indikator klinik
        $shareGroups = KpiDistributionShare::with(['clinicIndicator', 'unitIndicator'])
            ->where('period_id', $period->id)
            ->get()
            ->groupBy('clinic_indicator_id');

        foreach ($shareGroups as $groupShares) {
            $clinicInd = $groupShares->first()?->clinicIndicator;
            if (! $clinicInd) {
                continue;
            }

            // Skip groups with manual unit targets only (e.g. KPI #28 where shares have neither % nor remainder).
            $hasPercentageAllocation = $groupShares->contains(
                fn (KpiDistributionShare $s) => $s->share_percent !== null || (bool) $s->is_remainder
            );
            if (! $hasPercentageAllocation) {
                continue;
            }

            $clinicTargetsByQ = KpiIndicatorTarget::where('indicator_id', $clinicInd->id)
                ->get()
                ->keyBy('quarter');

            $roundIntegers = ! str_contains(strtolower((string) $clinicInd->uom), '%');
            $shareArray = [];
            foreach ($groupShares as $s) {
                $shareArray[$s->id] = [
                    'share_percent' => (float) ($s->share_percent ?? 0.0),
                    'is_remainder' => (bool) $s->is_remainder,
                ];
            }

            for ($q = 1; $q <= 4; $q++) {
                $clinicTarget = $clinicTargetsByQ->get($q);
                if (! $clinicTarget || $clinicTarget->value === null) {
                    continue;
                }

                $allocated = $this->resolveDistribution((float) $clinicTarget->value, $shareArray, $roundIntegers);

                foreach ($groupShares as $s) {
                    if (! $s->unit_indicator_id || ! array_key_exists($s->id, $allocated)) {
                        continue;
                    }

                    KpiIndicatorTarget::where('indicator_id', $s->unit_indicator_id)
                        ->where('quarter', $q)
                        ->where('mode', 'share')
                        ->update(['value' => $allocated[$s->id]]);
                }
            }
        }

        // 3. Target Unit mode "link" dari indikator klinik terkait
        $freshClinicIndicators = KpiIndicator::with('targets')
            ->where('period_id', $period->id)
            ->where('scope', IndicatorScope::CLINIC)
            ->get();
        $clinicById = $freshClinicIndicators->keyBy('id');
        $clinicByNumber = $freshClinicIndicators->keyBy('number');

        $unitIndicators = KpiIndicator::with(['targets', 'unit'])
            ->where('period_id', $period->id)
            ->where('scope', IndicatorScope::UNIT)
            ->get();

        foreach ($unitIndicators as $unitInd) {
            foreach ($unitInd->targets as $target) {
                if ($target->mode !== 'link') {
                    continue;
                }

                $sourceClinic = $target->link_indicator_id
                    ? $clinicById->get($target->link_indicator_id)
                    : null;

                if (! $sourceClinic && is_array($unitInd->supports_clinic_numbers) && ! empty($unitInd->supports_clinic_numbers)) {
                    $sourceClinic = $clinicByNumber->get((int) $unitInd->supports_clinic_numbers[0]);
                }

                if (! $sourceClinic) {
                    continue;
                }

                $sourceTarget = $sourceClinic->targets->firstWhere('quarter', $target->quarter);
                if ($sourceTarget && $sourceTarget->value !== null) {
                    $target->update(['value' => (float) $sourceTarget->value]);
                }
            }
        }

        // 4. Target Individu Beautician (U2) dari Faktor Pembagian & Indikator Unit U2
        $u2Unit = KpiUnit::where('code', 'U2')->first();
        if (! $u2Unit) {
            return;
        }

        $factors = KpiBeauticianFactor::where('period_id', $period->id)
            ->get()
            ->keyBy(fn (KpiBeauticianFactor $factor) => $factor->qualification->value);

        $pbFactor = $factors->get(Qualification::PERAWAT_BIDAN->value);
        $nmFactor = $factors->get(Qualification::NON_MEDIS->value);

        $perawatTreatmentFactor = (float) ($pbFactor?->treatment_factor ?? 0.90);
        $nonMedisTreatmentFactor = (float) ($nmFactor?->treatment_factor ?? 1.00);
        $perawatInfusWeight = (float) ($pbFactor?->infus_weight ?? 1.00);
        $nonMedisInfusWeight = (float) ($nmFactor?->infus_weight ?? 0.00);

        $activeU2Profiles = KpiEmployeeProfile::where('unit_id', $u2Unit->id)
            ->where('is_active', true)
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->get();

        $pbCount = $activeU2Profiles->filter(fn (KpiEmployeeProfile $p) => $p->qualification?->isMedical() ?? false)->count();
        $nmCount = $activeU2Profiles->filter(fn (KpiEmployeeProfile $p) => $p->qualification === Qualification::NON_MEDIS)->count();

        if ($pbCount === 0 || $nmCount === 0) {
            $pbCount = 2;
            $nmCount = 1;
        }

        $sumTreatmentWeights = ($pbCount * $perawatTreatmentFactor) + ($nmCount * $nonMedisTreatmentFactor);
        $sumInfusWeights = ($pbCount * $perawatInfusWeight) + ($nmCount * $nonMedisInfusWeight);

        $u2UnitByNumber = $unitIndicators
            ->where('unit_id', $u2Unit->id)
            ->keyBy('number');

        $individualIndicators = KpiIndicator::with('targets')
            ->where('period_id', $period->id)
            ->where('scope', IndicatorScope::INDIVIDUAL)
            ->get();

        foreach ($individualIndicators as $ind) {
            $u2UnitInd = $u2UnitByNumber->get((int) $ind->number);
            if (! $u2UnitInd) {
                continue;
            }

            $qualScope = $ind->qualification_scope;
            $isMedicalScope = $qualScope === Qualification::PERAWAT_BIDAN->value;
            $number = (int) $ind->number;

            foreach ($ind->targets as $target) {
                $unitTarget = $u2UnitInd->targets->firstWhere('quarter', $target->quarter);
                if (! $unitTarget || $unitTarget->value === null) {
                    continue;
                }

                $unitVal = (float) $unitTarget->value;

                if (in_array($target->mode, ['link_unit', 'link'], true)) {
                    $target->update(['value' => $unitVal]);

                    continue;
                }

                if ($target->mode !== 'share') {
                    continue;
                }

                if (in_array($number, [1, 5], true)) {
                    $factor = $isMedicalScope ? $perawatTreatmentFactor : $nonMedisTreatmentFactor;
                    $resolved = $sumTreatmentWeights > 0.0
                        ? round($unitVal * ($factor / $sumTreatmentWeights), 4)
                        : 0.0;
                    $target->update(['value' => $resolved]);
                } elseif ($number === 2) {
                    $weight = $isMedicalScope ? $perawatInfusWeight : $nonMedisInfusWeight;
                    if ($weight <= 0.0 || $sumInfusWeights <= 0.0) {
                        $target->update(['value' => null]);
                    } else {
                        $target->update(['value' => round($unitVal * ($weight / $sumInfusWeights), 4)]);
                    }
                } else {
                    // Indikator mutu infus (#10 KTD & #11 Kepatuhan SOP): non-medis bernilai null bila bobot infus = 0
                    $weight = $isMedicalScope ? $perawatInfusWeight : $nonMedisInfusWeight;
                    $target->update(['value' => $weight <= 0.0 ? null : $unitVal]);
                }
            }
        }
    }
}
