<?php

namespace Database\Factories\Kpi;

use App\Enums\Kpi\Direction;
use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\Nature;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiIndicator>
 */
class KpiIndicatorFactory extends Factory
{
    protected $model = KpiIndicator::class;

    public function definition(): array
    {
        static $number = 1;

        return [
            'period_id' => KpiPeriod::factory(),
            'scope' => IndicatorScope::UNIT,
            'unit_id' => KpiUnit::factory(),
            'qualification_scope' => 'all',
            'perspective' => 'Proses Internal',
            'number' => $number++,
            'name' => 'Indikator Kinerja ' . fake()->words(3, true),
            'source' => 'Log Harian Unit',
            'uom' => '%',
            'nature' => Nature::PER_PERIOD,
            'direction' => Direction::HIGHER,
            'weight' => 0.1000,
            'explanation' => 'Penjelasan indikator operasional.',
            'supports_clinic_numbers' => [1, 2],
            'mutual_group' => null,
            'aggregation' => 'manual',
            'is_summable_to_clinic' => false,
            'sort' => 1,
            'is_active' => true,
            'is_example' => false,
        ];
    }

    public function clinic(): static
    {
        return $this->state(fn () => [
            'scope' => IndicatorScope::CLINIC,
            'unit_id' => null,
        ]);
    }

    public function individual(): static
    {
        return $this->state(fn () => [
            'scope' => IndicatorScope::INDIVIDUAL,
        ]);
    }
}
