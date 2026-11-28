<?php

namespace App\Http\Requests\Kpi\Owner;

use App\Support\KpiFormatHelper;
use Illuminate\Foundation\Http\FormRequest;

class GeneralSettingRequest extends FormRequest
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
        foreach ([
            'cap_max_achievement',
            'threshold_almost_achieved',
            'threshold_needs_attention',
            'min_unit_score_for_bonus',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = KpiFormatHelper::toInternalIndicatorValue($data[$field], '%');
            }
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'brand_name' => ['required', 'string', 'max:150'],
            'owner_real_name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'cap_max_achievement' => ['required', 'numeric', 'min:1.0', 'max:2.0'],
            'threshold_almost_achieved' => ['required', 'numeric', 'min:0.5', 'max:1.0'],
            'threshold_needs_attention' => ['required', 'numeric', 'min:0.1', 'max:0.9'],
            'min_unit_score_for_bonus' => ['required', 'numeric', 'min:0.5', 'max:1.5'],
        ];
    }
}
