<?php

namespace App\Services\Kpi;

class RealizationAggregator
{
    /**
     * Canonical Excel mapping (Monitoring Klinik) of the 5 summable clinic indicators
     * to their exact contributing [unit_code, unit_indicator_number] pairs.
     *
     * @var array<int, array<int, array{0: string, 1: int}>>
     */
    public const SUMMABLE_CLINIC_MAP = [
        1 => [['U1', 1], ['U2', 1], ['U2', 2], ['U3', 1], ['U4', 1]],
        8 => [['U1', 2], ['U2', 5]],
        9 => [['U3', 5], ['U4', 3]],
        15 => [['U3', 8], ['U4', 8]],
        28 => [['U1', 9], ['U2', 13]],
    ];

    /**
     * Aggregate individual Beautician realizations to Unit level.
     * SUM for cumulative amounts (Juta Rp, Kunjungan, Kasus).
     * AVERAGE for ratios (%), score, tindakan/hari.
     *
     * @param  array<int|string, ?float>  $values
     * @param  string  $aggregationMode  'sum' | 'avg' | 'manual'
     */
    public function aggregateBeauticianToUnit(array $values, string $aggregationMode = 'sum'): ?float
    {
        $nonNull = array_filter($values, fn ($v) => $v !== null && is_numeric($v));
        if (empty($nonNull)) {
            return null;
        }

        if (strtolower($aggregationMode) === 'avg') {
            return round(array_sum($nonNull) / count($nonNull), 4);
        }

        return round(array_sum($nonNull), 4);
    }

    /**
     * Aggregate clinic summable indicators from supporting units.
     * Indicators:
     * - #1 : U1 + U2_treatment + U2_infus + U3 + U4
     * - #8 : U1 + U2
     * - #9 : U3 + U4
     * - #15: U3 + U4
     * - #28: U1 + U2
     *
     * @param  array<string, ?float>  $unitValues  Map of keys e.g. ['U1' => 83, 'U2' => 83, ...]
     */
    public function aggregateClinicFromUnits(int $clinicIndicatorNumber, array $unitValues): ?float
    {
        $nonNull = array_filter($unitValues, fn ($v) => $v !== null && is_numeric($v));
        if (empty($nonNull)) {
            return null;
        }

        return round(array_sum($nonNull), 4);
    }

    /**
     * Compute cumulative quarterly revenue from monthly entries.
     * Month 1..3 for Q1, 1..6 for Q2, 1..9 for Q3, 1..12 for Q4.
     *
     * @param  array<int, array{month: int, amount_idr: int|float}>  $entries
     * @param  int  $quarter  1..4
     * @return array{amount_idr: int, amount_million: float}
     */
    public function aggregateRevenueToQuarter(array $entries, int $quarter): array
    {
        $maxMonth = min(12, max(1, $quarter * 3));
        $totalIdr = 0;

        foreach ($entries as $e) {
            $m = (int) ($e['month'] ?? 0);
            if ($m >= 1 && $m <= $maxMonth) {
                $totalIdr += (int) ($e['amount_idr'] ?? 0);
            }
        }

        return [
            'amount_idr' => $totalIdr,
            'amount_million' => round($totalIdr / 1000000.0, 4),
        ];
    }
}
