<?php

namespace Database\Factories\Kpi;

use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiIndicatorTarget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiIndicatorTarget>
 */
class KpiIndicatorTargetFactory extends Factory
{
    protected $model = KpiIndicatorTarget::class;

    public function definition(): array
    {
        return [
            'indicator_id' => KpiIndicator::factory(),
            'quarter' => 1,
            'mode' => 'manual',
            'value' => 100.0000,
            'link_indicator_id' => null,
            'derived_key' => null,
        ];
    }
}
