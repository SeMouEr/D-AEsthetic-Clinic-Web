<?php

namespace Database\Seeders\Kpi;

use App\Enums\Kpi\Direction;
use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\Nature;
use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\Qualification;
use App\Models\Kpi\KpiBeauticianFactor;
use App\Models\Kpi\KpiDistributionShare;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiIndicatorTarget;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiPeriodParameter;
use App\Models\Kpi\KpiRewardParameter;
use App\Models\Kpi\KpiRewardPosition;
use App\Models\Kpi\KpiSetting;
use App\Models\Kpi\KpiUnit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class KpiSeeder extends Seeder
{
    /**
     * Run the KPI master database seeds from kpi_seed.json.
     * Idempotent: can be executed multiple times without duplication.
     */
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/kpi_seed.json');
        if (! File::exists($jsonPath)) {
            throw new \RuntimeException("KPI seed data not found at: {$jsonPath}");
        }

        $data = json_decode(File::get($jsonPath), true);
        if (! is_array($data)) {
            throw new \RuntimeException("Invalid JSON data in: {$jsonPath}");
        }

        // 1. Settings
        $this->seedSettings($data['settings'] ?? []);

        // 2. Period & Parameters
        $period = $this->seedPeriodAndParameters($data['period'] ?? []);

        // 3. Units Master
        $unitMap = $this->seedUnits($data['units'] ?? []);

        // 4. Indicators & Targets
        $this->seedIndicatorsAndTargets($period, $unitMap, $data);

        // 5. Distribution Shares
        $this->seedDistributionShares($period, $unitMap, $data['distribution_shares'] ?? []);

        // 6. Beautician Factors
        $this->seedBeauticianFactors($period, $data['beautician_distribution'] ?? []);

        // 7. Reward Parameters & Positions
        $this->seedReward($period, $unitMap, $data['reward'] ?? []);
    }

    protected function seedSettings(array $settings): void
    {
        foreach ($settings as $key => $val) {
            KpiSetting::updateOrCreate(
                ['key' => $key],
                ['value' => ['value' => $val]]
            );
        }
    }

    protected function seedPeriodAndParameters(array $periodData): KpiPeriod
    {
        $year = (int) ($periodData['year'] ?? 2027);
        $activeQuarter = (int) ($periodData['active_quarter'] ?? 1);
        $statusStr = $periodData['status'] ?? 'berjalan';

        $period = KpiPeriod::updateOrCreate(
            ['year' => $year],
            [
                'label' => "Periode Tahun {$year}",
                'active_quarter' => $activeQuarter,
                'status' => PeriodStatus::tryFrom($statusStr) ?? PeriodStatus::BERJALAN,
            ]
        );

        $params = $periodData['parameters'] ?? [];
        $isExample = (bool) ($params['is_example'] ?? false);
        $note = $params['note'] ?? null;

        foreach ($params as $key => $val) {
            if (in_array($key, ['is_example', 'note'], true)) {
                continue;
            }

            KpiPeriodParameter::updateOrCreate(
                [
                    'period_id' => $period->id,
                    'key' => $key,
                ],
                [
                    'value' => is_numeric($val) ? (float) $val : 0.0,
                    'note' => $note,
                    'is_example' => $isExample,
                ]
            );
        }

        return $period;
    }

    /**
     * @return array<string, KpiUnit> Map of code -> KpiUnit
     */
    protected function seedUnits(array $unitsData): array
    {
        $map = [];
        foreach ($unitsData as $u) {
            $code = $u['code'];
            $unit = KpiUnit::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $u['name'],
                    'head_title' => $u['head_title'],
                    'has_individuals' => (bool) ($u['has_individuals'] ?? false),
                    'sort' => (int) ($u['sort_order'] ?? 0),
                    'is_active' => true,
                    'duties' => $u['duties'] ?? [],
                ]
            );
            $map[$code] = $unit;
        }

        return $map;
    }

    protected function seedIndicatorsAndTargets(KpiPeriod $period, array $unitMap, array $data): void
    {
        // 4.1 Clinic Indicators (28)
        foreach ($data['clinic_indicators'] ?? [] as $ind) {
            $indicator = KpiIndicator::updateOrCreate(
                [
                    'period_id' => $period->id,
                    'scope' => IndicatorScope::CLINIC->value,
                    'unit_id' => null,
                    'qualification_scope' => 'all',
                    'number' => (int) $ind['number'],
                ],
                [
                    'perspective' => $ind['perspective'] ?? null,
                    'name' => $ind['name'],
                    'source' => $ind['source'] ?? null,
                    'uom' => $ind['uom'],
                    'nature' => $this->parseNature($ind['nature']),
                    'direction' => $this->parseDirection($ind['direction']),
                    'weight' => (float) $ind['weight'],
                    'explanation' => $ind['explanation'] ?? null,
                    'supports_clinic_numbers' => null,
                    'mutual_group' => null,
                    'aggregation' => 'manual',
                    'is_summable_to_clinic' => (bool) ($ind['is_summable_from_units'] ?? false),
                    'sort' => (int) $ind['number'],
                    'is_active' => true,
                    'is_example' => (bool) ($ind['is_example'] ?? false),
                ]
            );

            $this->seedTargets($indicator, $ind['targets'] ?? [], $ind['target_modes'] ?? []);
        }

        // 4.2 Unit Indicators (U1..U6)
        foreach ($data['unit_indicators'] ?? [] as $ind) {
            $unitCode = $ind['unit_code'];
            $unit = $unitMap[$unitCode] ?? null;
            if (! $unit) {
                continue;
            }

            $indicator = KpiIndicator::updateOrCreate(
                [
                    'period_id' => $period->id,
                    'scope' => IndicatorScope::UNIT->value,
                    'unit_id' => $unit->id,
                    'qualification_scope' => 'all',
                    'number' => (int) $ind['number'],
                ],
                [
                    'perspective' => $ind['perspective'] ?? null,
                    'name' => $ind['name'],
                    'source' => $ind['source'] ?? null,
                    'uom' => $ind['uom'],
                    'nature' => $this->parseNature($ind['nature']),
                    'direction' => $this->parseDirection($ind['direction']),
                    'weight' => (float) $ind['weight'],
                    'explanation' => $ind['explanation'] ?? null,
                    'supports_clinic_numbers' => $ind['supports_clinic_kpi'] ?? [],
                    'mutual_group' => $ind['mutual_group'] ?? null,
                    'aggregation' => $ind['aggregation'] ?? 'manual',
                    'is_summable_to_clinic' => false,
                    'sort' => (int) $ind['number'],
                    'is_active' => true,
                    'is_example' => (bool) ($ind['is_example'] ?? false),
                ]
            );

            $this->seedTargets($indicator, $ind['targets'] ?? [], $ind['target_modes'] ?? []);
        }

        // 4.3 Individual Indicators (U2 Beautician)
        $u2Unit = $unitMap['U2'] ?? null;
        if ($u2Unit) {
            $indiv = $data['individual_indicators'] ?? [];

            // Non-medis
            foreach ($indiv['non_medis'] ?? [] as $ind) {
                $indicator = KpiIndicator::updateOrCreate(
                    [
                        'period_id' => $period->id,
                        'scope' => IndicatorScope::INDIVIDUAL->value,
                        'unit_id' => $u2Unit->id,
                        'qualification_scope' => 'non_medis',
                        'number' => (int) $ind['number'],
                    ],
                    [
                        'perspective' => $ind['perspective'] ?? null,
                        'name' => $ind['name'],
                        'source' => $ind['source'] ?? null,
                        'uom' => $ind['uom'],
                        'nature' => $this->parseNature($ind['nature']),
                        'direction' => $this->parseDirection($ind['direction']),
                        'weight' => (float) $ind['weight'],
                        'explanation' => $ind['explanation'] ?? null,
                        'supports_clinic_numbers' => $ind['supports_clinic_kpi'] ?? [],
                        'mutual_group' => null,
                        'aggregation' => 'manual',
                        'is_summable_to_clinic' => false,
                        'sort' => (int) $ind['number'],
                        'is_active' => true,
                        'is_example' => (bool) ($ind['is_example'] ?? false),
                    ]
                );

                $this->seedTargets($indicator, $ind['targets'] ?? [], $ind['target_modes'] ?? []);
            }

            // Perawat/Bidan
            foreach ($indiv['perawat_bidan'] ?? [] as $ind) {
                $indicator = KpiIndicator::updateOrCreate(
                    [
                        'period_id' => $period->id,
                        'scope' => IndicatorScope::INDIVIDUAL->value,
                        'unit_id' => $u2Unit->id,
                        'qualification_scope' => 'perawat_bidan',
                        'number' => (int) $ind['number'],
                    ],
                    [
                        'perspective' => $ind['perspective'] ?? null,
                        'name' => $ind['name'],
                        'source' => $ind['source'] ?? null,
                        'uom' => $ind['uom'],
                        'nature' => $this->parseNature($ind['nature']),
                        'direction' => $this->parseDirection($ind['direction']),
                        'weight' => (float) $ind['weight'],
                        'explanation' => $ind['explanation'] ?? null,
                        'supports_clinic_numbers' => $ind['supports_clinic_kpi'] ?? [],
                        'mutual_group' => null,
                        'aggregation' => 'manual',
                        'is_summable_to_clinic' => false,
                        'sort' => (int) $ind['number'],
                        'is_active' => true,
                        'is_example' => (bool) ($ind['is_example'] ?? false),
                    ]
                );

                $this->seedTargets($indicator, $ind['targets'] ?? [], $ind['target_modes'] ?? []);
            }
        }
    }

    protected function seedTargets(KpiIndicator $indicator, array $targets, array $modes): void
    {
        for ($q = 1; $q <= 4; $q++) {
            $idx = $q - 1;
            $val = $targets[$idx] ?? null;
            $mode = $modes[$idx] ?? 'manual';

            KpiIndicatorTarget::updateOrCreate(
                [
                    'indicator_id' => $indicator->id,
                    'quarter' => $q,
                ],
                [
                    'mode' => $mode,
                    'value' => $val !== null ? (float) $val : null,
                    'link_indicator_id' => null,
                    'derived_key' => $mode === 'derived' ? 'asumsi' : null,
                ]
            );
        }
    }

    protected function seedDistributionShares(KpiPeriod $period, array $unitMap, array $distData): void
    {
        foreach ($distData as $group) {
            $clinicNumber = (int) $group['clinic_kpi_number'];
            $clinicInd = KpiIndicator::where('period_id', $period->id)
                ->where('scope', IndicatorScope::CLINIC->value)
                ->where('number', $clinicNumber)
                ->first();

            if (! $clinicInd) {
                continue;
            }

            foreach ($group['shares'] ?? [] as $s) {
                $unitCode = $s['unit_code'];
                $unit = $unitMap[$unitCode] ?? null;
                if (! $unit) {
                    continue;
                }

                $unitIndNumber = (int) $s['unit_indicator_number'];
                $unitInd = KpiIndicator::where('period_id', $period->id)
                    ->where('unit_id', $unit->id)
                    ->where('scope', IndicatorScope::UNIT->value)
                    ->where('number', $unitIndNumber)
                    ->first();

                if (! $unitInd) {
                    continue;
                }

                $sharePercent = isset($s['share_percent']) && $s['share_percent'] !== null
                    ? (float) $s['share_percent']
                    : null;
                $isRemainder = (bool) ($s['is_remainder'] ?? false);

                KpiDistributionShare::updateOrCreate(
                    [
                        'period_id' => $period->id,
                        'clinic_indicator_id' => $clinicInd->id,
                        'unit_indicator_id' => $unitInd->id,
                    ],
                    [
                        'share_percent' => $sharePercent,
                        'is_remainder' => $isRemainder,
                    ]
                );
            }
        }
    }

    protected function seedBeauticianFactors(KpiPeriod $period, array $factors): void
    {
        $factorPb = (float) ($factors['treatment_target_factor_perawat_bidan'] ?? 0.90);
        $factorNm = (float) ($factors['treatment_target_factor_non_medis'] ?? 1.00);
        $infusPb = (float) ($factors['infus_target_weight_perawat_bidan'] ?? 1.00);
        $infusNm = (float) ($factors['infus_target_weight_non_medis'] ?? 0.00);

        KpiBeauticianFactor::updateOrCreate(
            [
                'period_id' => $period->id,
                'qualification' => Qualification::PERAWAT_BIDAN->value,
            ],
            [
                'treatment_factor' => $factorPb,
                'infus_weight' => $infusPb,
            ]
        );

        KpiBeauticianFactor::updateOrCreate(
            [
                'period_id' => $period->id,
                'qualification' => Qualification::NON_MEDIS->value,
            ],
            [
                'treatment_factor' => $factorNm,
                'infus_weight' => $infusNm,
            ]
        );
    }

    protected function seedReward(KpiPeriod $period, array $unitMap, array $rewardData): void
    {
        $params = $rewardData['parameters'] ?? [];
        KpiRewardParameter::updateOrCreate(
            ['period_id' => $period->id],
            [
                'bonus_percent_revenue' => (float) ($params['bonus_percent_revenue'] ?? 0.02),
                'bonus_percent_excess' => (float) ($params['bonus_percent_excess'] ?? 0.10),
                'min_unit_score' => (float) ($params['min_unit_score'] ?? 1.00),
                'partial_share' => (float) ($params['partial_share_factor'] ?? 0.50),
                'predicate_factors' => $params['predicate_factors'] ?? [
                    'Sangat Baik' => 1.0,
                    'Baik' => 0.75,
                    'Cukup' => 0.5,
                    'Kurang' => 0.0,
                ],
            ]
        );

        foreach ($rewardData['positions'] ?? [] as $pos) {
            $unitCode = $pos['unit_code'] ?? null;
            $unit = $unitCode && isset($unitMap[$unitCode]) ? $unitMap[$unitCode] : null;

            KpiRewardPosition::updateOrCreate(
                [
                    'period_id' => $period->id,
                    'code' => $pos['code'],
                ],
                [
                    'title' => $pos['title'],
                    'unit_id' => $unit?->id,
                    'qualification' => $pos['qualification'] ?? null,
                    'allowance_cap_idr' => (int) ($pos['allowance_cap_idr'] ?? 0),
                    'bonus_points' => (float) ($pos['bonus_points'] ?? 0.0),
                ]
            );
        }
    }

    protected function parseNature(?string $val): string
    {
        if ($val && stripos($val, 'kumu') !== false) {
            return Nature::CUMULATIVE->value;
        }

        return Nature::PER_PERIOD->value;
    }

    protected function parseDirection(?string $val): string
    {
        if ($val && stripos($val, 'low') !== false) {
            return Direction::LOWER->value;
        }

        return Direction::HIGHER->value;
    }
}
