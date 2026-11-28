<?php

namespace App\Http\Requests\Kpi\Owner;

use App\Support\KpiFormatHelper;
use Illuminate\Foundation\Http\FormRequest;

class PeriodSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $data = $this->all();

        if ($this->boolean('_human_scale')) {
            foreach (['revenue_last_year_million', 'target_revenue_q1_million'] as $idrField) {
                if (array_key_exists($idrField, $data)) {
                    $data[$idrField] = KpiFormatHelper::toInternalIndicatorValue($data[$idrField], 'Juta Rp');
                }
            }

            foreach (['visits_last_year', 'new_patients_last_year'] as $countField) {
                if (array_key_exists($countField, $data)) {
                    $data[$countField] = KpiFormatHelper::parseHumanNumber($data[$countField], 'Kunjungan');
                }
            }

            foreach ([
                'target_revenue_growth_per_quarter',
                'target_visits_growth',
                'target_new_patients_growth',
                'cumulative_share_q1',
                'cumulative_share_q2',
                'cumulative_share_q3',
                'cumulative_share_q4',
            ] as $pctField) {
                if (array_key_exists($pctField, $data)) {
                    $data[$pctField] = KpiFormatHelper::toInternalIndicatorValue($data[$pctField], '%');
                }
            }

            $this->merge($data);

            return;
        }

        // 1. Thousand dot normalization (e.g. "6.000" -> 6000, "1.500" -> 1500, "1.300" -> 1300)
        foreach (['revenue_last_year_million', 'target_revenue_q1_million', 'visits_last_year', 'new_patients_last_year'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $cleaned = str_replace([' ', '.'], '', $data[$field]);
                $cleaned = str_replace(',', '.', $cleaned);
                $data[$field] = $cleaned !== '' ? (float) $cleaned : null;
            }
        }

        // 2. Decimal comma normalization (e.g. "0,15" -> 0.15)
        foreach ([
            'target_revenue_growth_per_quarter',
            'target_visits_growth',
            'target_new_patients_growth',
            'cumulative_share_q1',
            'cumulative_share_q2',
            'cumulative_share_q3',
            'cumulative_share_q4',
        ] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = str_replace(',', '.', trim($data[$field]));
            }
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'revenue_last_year_million' => ['required', 'numeric', 'min:0', 'max:50000'],
            'target_revenue_q1_million' => ['required', 'numeric', 'min:0', 'max:20000'],
            'target_revenue_growth_per_quarter' => ['required', 'numeric', 'min:-1', 'max:10'],
            'visits_last_year' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'target_visits_growth' => ['required', 'numeric', 'min:-1', 'max:10'],
            'new_patients_last_year' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'target_new_patients_growth' => ['required', 'numeric', 'min:-1', 'max:10'],
            'cumulative_share_q1' => ['required', 'numeric', 'min:0', 'max:1'],
            'cumulative_share_q2' => ['required', 'numeric', 'min:0', 'max:1'],
            'cumulative_share_q3' => ['required', 'numeric', 'min:0', 'max:1'],
            'cumulative_share_q4' => ['required', 'numeric', 'min:0', 'max:1'],
            'active_quarter' => ['sometimes', 'integer', 'min:1', 'max:4'],
        ];
    }

    public function messages(): array
    {
        return [
            'revenue_last_year_million.max' => 'Nilai pendapatan tahun lalu maksimal 50.000 (setara Rp 50 Miliar). Harap masukkan dalam satuan Juta (contoh: ketik 1300 untuk Rp 1,3 Miliar).',
            'target_revenue_q1_million.max' => 'Target pendapatan TW I maksimal 20.000 (setara Rp 20 Miliar). Harap masukkan dalam satuan Juta (contoh: ketik 330 untuk Rp 330 Juta).',
        ];
    }
}
