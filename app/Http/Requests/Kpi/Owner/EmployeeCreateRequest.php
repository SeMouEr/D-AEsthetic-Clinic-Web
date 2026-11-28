<?php

namespace App\Http\Requests\Kpi\Owner;

use App\Enums\Kpi\Qualification;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EmployeeCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'unit_id' => ['required', 'exists:kpi_units,id'],
            'position' => ['required', 'string', 'max:150'],
            'qualification' => ['nullable', Rule::enum(Qualification::class)],
            'is_unit_head' => ['sometimes', 'boolean'],
            'reward_position_id' => ['nullable', 'exists:kpi_reward_positions,id'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $unitId = $this->input('unit_id');
                if (! $unitId) {
                    return;
                }

                $unit = KpiUnit::find($unitId);
                if (! $unit) {
                    return;
                }

                $isBeautician = ($unit->code === 'U2');
                $qualification = $this->input('qualification');

                if ($isBeautician && empty($qualification)) {
                    $validator->errors()->add('qualification', 'Kualifikasi wajib dipilih untuk unit Beautician (Non-medis atau Perawat/Bidan).');
                }

                if (! $isBeautician && ! empty($qualification)) {
                    $validator->errors()->add('qualification', 'Kualifikasi hanya berlaku untuk unit Beautician.');
                }

                $isUnitHead = filter_var($this->input('is_unit_head', false), FILTER_VALIDATE_BOOLEAN);
                if ($isUnitHead) {
                    $existingHead = KpiEmployeeProfile::with('user')
                        ->where('unit_id', $unitId)
                        ->where('is_unit_head', true)
                        ->where('is_active', true)
                        ->first();

                    if ($existingHead) {
                        $headName = $existingHead->user?->name ?? 'karyawan lain';
                        $validator->errors()->add('is_unit_head', "Unit {$unit->code} ({$unit->name}) sudah memiliki Kepala Unit aktif ({$headName}). Hanya 1 Kepala Unit aktif yang diperbolehkan per unit.");
                    }
                }
            },
        ];
    }
}
