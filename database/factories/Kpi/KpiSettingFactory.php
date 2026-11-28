<?php

namespace Database\Factories\Kpi;

use App\Models\Kpi\KpiSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiSetting>
 */
class KpiSettingFactory extends Factory
{
    protected $model = KpiSetting::class;

    public function definition(): array
    {
        return [
            'key' => 'setting_' . fake()->unique()->lexify('???'),
            'value' => [
                'description' => 'Test setting',
                'enabled' => true,
            ],
        ];
    }
}
