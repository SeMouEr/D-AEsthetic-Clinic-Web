<?php

namespace Database\Factories\Kpi;

use App\Models\Kpi\KpiUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiUnit>
 */
class KpiUnitFactory extends Factory
{
    protected $model = KpiUnit::class;

    public function definition(): array
    {
        static $sequence = 1;
        $num = $sequence++;

        return [
            'code' => 'U' . $num,
            'name' => 'Unit Pelayanan ' . $num,
            'head_title' => 'Koordinator Unit ' . $num,
            'sort' => $num,
            'is_active' => true,
            'has_individuals' => false,
            'duties' => ['Melaksanakan SOP pelayanan klinik', 'Menjaga kepuasan pasien'],
        ];
    }

    public function withIndividuals(): static
    {
        return $this->state(fn () => [
            'has_individuals' => true,
        ]);
    }
}
