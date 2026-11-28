<?php

namespace Database\Factories\Kpi;

use App\Enums\Kpi\RealizationStatus;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiRealization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiRealization>
 */
class KpiRealizationFactory extends Factory
{
    protected $model = KpiRealization::class;

    public function definition(): array
    {
        return [
            'indicator_id' => KpiIndicator::factory(),
            'employee_user_id' => null,
            'quarter' => 1,
            'value' => 95.0000,
            'status' => RealizationStatus::DRAFT,
            'input_by' => null,
            'submitted_at' => null,
            'verified_by' => null,
            'verified_at' => null,
            'reject_reason' => null,
            'notes' => 'Catatan draf realisasi',
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn () => [
            'status' => RealizationStatus::DIAJUKAN,
            'submitted_at' => now(),
            'input_by' => User::factory()->create(['role' => User::ROLE_KARYAWAN])->id,
        ]);
    }

    public function verified(): static
    {
        return $this->state(fn () => [
            'status' => RealizationStatus::TERVERIFIKASI,
            'submitted_at' => now()->subDay(),
            'verified_at' => now(),
            'verified_by' => User::factory()->create(['role' => User::ROLE_OWNER])->id,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => RealizationStatus::DITOLAK,
            'submitted_at' => now()->subDay(),
            'verified_at' => now(),
            'verified_by' => User::factory()->create(['role' => User::ROLE_OWNER])->id,
            'reject_reason' => 'Bukti pendukung tidak lengkap.',
        ]);
    }
}
