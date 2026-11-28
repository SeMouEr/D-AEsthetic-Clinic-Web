<?php

namespace Database\Factories\Kpi;

use App\Enums\Kpi\PeriodStatus;
use App\Models\Kpi\KpiPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiPeriod>
 */
class KpiPeriodFactory extends Factory
{
    protected $model = KpiPeriod::class;

    public function definition(): array
    {
        return [
            'year' => 2027,
            'label' => 'Periode Evaluasi 2027',
            'active_quarter' => 1,
            'status' => PeriodStatus::BERJALAN,
            'locked_at' => null,
            'set_by' => null,
            'set_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => PeriodStatus::DRAFT,
        ]);
    }

    public function locked(): static
    {
        return $this->state(fn () => [
            'status' => PeriodStatus::DITETAPKAN,
            'locked_at' => now(),
            'set_at' => now(),
        ]);
    }
}
