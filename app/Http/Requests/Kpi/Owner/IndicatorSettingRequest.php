<?php

namespace App\Http\Requests\Kpi\Owner;

use App\Enums\Kpi\Direction;
use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\Nature;
use App\Support\KpiFormatHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndicatorSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->boolean('_human_scale')) {
            return;
        }

        $data = $this->all();
        $uom = isset($data['uom']) ? (string) $data['uom'] : null;

        if (array_key_exists('weight', $data)) {
            $data['weight'] = KpiFormatHelper::toInternalIndicatorValue($data['weight'], '%');
        }

        if (isset($data['targets']) && is_array($data['targets'])) {
            foreach ($data['targets'] as $q => $val) {
                $data['targets'][$q] = KpiFormatHelper::toInternalIndicatorValue($val, $uom);
            }
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'period_id' => ['required', 'exists:kpi_periods,id'],
            'scope' => ['required', Rule::enum(IndicatorScope::class)],
            'unit_id' => ['nullable', 'exists:kpi_units,id'],
            'qualification_scope' => ['required', 'string', 'in:all,non_medis,perawat_bidan'],
            'perspective' => ['nullable', 'string', 'max:100'],
            'number' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'max:150'],
            'uom' => ['required', 'string', 'max:50'],
            'nature' => ['required', Rule::enum(Nature::class)],
            'direction' => ['required', Rule::enum(Direction::class)],
            'weight' => ['required', 'numeric', 'min:0', 'max:1'],
            'explanation' => ['nullable', 'string'],
            'targets' => ['nullable', 'array'],
            'targets.*' => ['nullable', 'numeric'],
            'target_modes' => ['nullable', 'array'],
            'target_modes.*' => ['nullable', 'string', 'in:manual,derived,share,link,link_unit'],
        ];
    }
}
