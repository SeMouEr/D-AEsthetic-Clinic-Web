<?php

namespace Database\Factories\Kpi;

use App\Enums\Kpi\SourceCode;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRevenueEntry;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiRevenueEntry>
 */
class KpiRevenueEntryFactory extends Factory
{
    protected $model = KpiRevenueEntry::class;

    public function definition(): array
    {
        return [
            'period_id' => KpiPeriod::factory(),
            'month' => 1,
            'source_code' => SourceCode::DOKTER,
            'amount_idr' => 25000000,
            'unit_id' => KpiUnit::factory(),
            'input_by' => User::factory()->create(['role' => User::ROLE_KARYAWAN])->id,
            'notes' => 'Pencatatan pendapatan bulanan dokter',
        ];
    }
}
