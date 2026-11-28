<?php

namespace Database\Factories\Kpi;

use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRewardPosition;
use App\Models\Kpi\KpiUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiRewardPosition>
 */
class KpiRewardPositionFactory extends Factory
{
    protected $model = KpiRewardPosition::class;

    public function definition(): array
    {
        return [
            'period_id' => KpiPeriod::factory(),
            'code' => 'JABATAN_' . fake()->unique()->lexify('???'),
            'title' => fake()->jobTitle(),
            'unit_id' => KpiUnit::factory(),
            'qualification' => null,
            'allowance_cap_idr' => 1500000,
            'bonus_points' => 2.0,
        ];
    }
}
