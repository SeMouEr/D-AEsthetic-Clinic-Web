<?php

namespace Database\Factories\Kpi;

use App\Enums\Kpi\Qualification;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiEmployeeProfile>
 */
class KpiEmployeeProfileFactory extends Factory
{
    protected $model = KpiEmployeeProfile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->create(['role' => User::ROLE_KARYAWAN])->id,
            'unit_id' => KpiUnit::factory(),
            'position' => 'Staf Pelaksana',
            'qualification' => null,
            'is_unit_head' => false,
            'reward_position_id' => null,
            'is_active' => true,
        ];
    }

    public function head(): static
    {
        return $this->state(fn () => [
            'is_unit_head' => true,
            'position' => 'Kepala Unit',
        ]);
    }

    public function beauticianNurse(): static
    {
        return $this->state(fn () => [
            'qualification' => Qualification::PERAWAT,
            'position' => 'Beautician (Perawat)',
        ]);
    }

    public function beauticianNonMedis(): static
    {
        return $this->state(fn () => [
            'qualification' => Qualification::NON_MEDIS,
            'position' => 'Beautician (Non-medis)',
        ]);
    }
}
