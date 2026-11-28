<?php

namespace App\Services\Kpi;

use App\Enums\Kpi\IndicatorScope;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiUnit;

class KpiSheetWeightService
{
    /**
     * Check weights for all sheets in a period.
     *
     * @return array<string, array{
     *     key: string,
     *     name: string,
     *     scope: string,
     *     unit_id: ?int,
     *     total_weight: float,
     *     is_valid: bool,
     *     count: int
     * }>
     */
    public function getSheetsWeightSummary(KpiPeriod $period): array
    {
        $units = KpiUnit::orderBy('sort')->get();
        $indicators = KpiIndicator::where('period_id', $period->id)
            ->where('is_active', true)
            ->get();

        $sheets = [];

        // 1. Clinic Sheet
        $clinicIndicators = $indicators->where('scope', IndicatorScope::CLINIC);
        $clinicWeight = (float) $clinicIndicators->sum('weight');
        $sheets['clinic'] = [
            'key' => 'clinic',
            'name' => 'KPI Klinik',
            'scope' => 'clinic',
            'unit_id' => null,
            'total_weight' => round($clinicWeight, 4),
            'is_valid' => abs($clinicWeight - 1.0) < 0.0001,
            'count' => $clinicIndicators->count(),
        ];

        // 2. Each Unit Sheet (U1 - U6)
        foreach ($units as $unit) {
            $unitIndicators = $indicators->where('scope', IndicatorScope::UNIT)
                ->where('unit_id', $unit->id);
            $weight = (float) $unitIndicators->sum('weight');
            $sheets["unit_{$unit->id}"] = [
                'key' => "unit_{$unit->id}",
                'name' => "Unit: {$unit->name} ({$unit->code})",
                'scope' => 'unit',
                'unit_id' => $unit->id,
                'total_weight' => round($weight, 4),
                'is_valid' => abs($weight - 1.0) < 0.0001,
                'count' => $unitIndicators->count(),
            ];
        }

        // 3. Individual Non-Medis Sheet
        $nonMedisIndicators = $indicators->where('scope', IndicatorScope::INDIVIDUAL)
            ->filter(fn ($i) => in_array($i->qualification_scope, ['all', 'non_medis'], true));
        $nonMedisWeight = (float) $nonMedisIndicators->sum('weight');
        $sheets['individual_non_medis'] = [
            'key' => 'individual_non_medis',
            'name' => 'Individu: Non-Medis (Beautician)',
            'scope' => 'individual',
            'unit_id' => null,
            'total_weight' => round($nonMedisWeight, 4),
            'is_valid' => abs($nonMedisWeight - 1.0) < 0.0001,
            'count' => $nonMedisIndicators->count(),
        ];

        // 4. Individual Perawat & Bidan Sheet
        $perawatBidanIndicators = $indicators->where('scope', IndicatorScope::INDIVIDUAL)
            ->filter(fn ($i) => in_array($i->qualification_scope, ['all', 'perawat_bidan'], true));
        $perawatBidanWeight = (float) $perawatBidanIndicators->sum('weight');
        $sheets['individual_perawat_bidan'] = [
            'key' => 'individual_perawat_bidan',
            'name' => 'Individu: Perawat & Bidan (Beautician)',
            'scope' => 'individual',
            'unit_id' => null,
            'total_weight' => round($perawatBidanWeight, 4),
            'is_valid' => abs($perawatBidanWeight - 1.0) < 0.0001,
            'count' => $perawatBidanIndicators->count(),
        ];

        return $sheets;
    }

    /**
     * Check if all sheets in the period have exactly 100% total weight.
     */
    public function areAllSheetsValid(KpiPeriod $period): bool
    {
        $summary = $this->getSheetsWeightSummary($period);
        foreach ($summary as $sheet) {
            if (! $sheet['is_valid']) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get list of invalid sheets with their current weight.
     *
     * @return array<string, array{name: string, total_weight: float}>
     */
    public function getInvalidSheets(KpiPeriod $period): array
    {
        $summary = $this->getSheetsWeightSummary($period);
        $invalid = [];
        foreach ($summary as $key => $sheet) {
            if (! $sheet['is_valid']) {
                $invalid[$key] = [
                    'name' => $sheet['name'],
                    'total_weight' => $sheet['total_weight'],
                ];
            }
        }

        return $invalid;
    }
}
