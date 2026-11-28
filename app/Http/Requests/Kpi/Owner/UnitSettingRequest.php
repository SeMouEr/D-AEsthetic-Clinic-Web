<?php

namespace App\Http\Requests\Kpi\Owner;

use Illuminate\Foundation\Http\FormRequest;

class UnitSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'head_title' => ['required', 'string', 'max:150'],
            'duties' => ['nullable', 'array'],
            'duties.*' => ['nullable', 'string', 'max:500'],
        ];
    }
}
