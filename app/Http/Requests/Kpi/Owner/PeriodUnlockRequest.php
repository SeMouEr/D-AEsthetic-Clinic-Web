<?php

namespace App\Http\Requests\Kpi\Owner;

use Illuminate\Foundation\Http\FormRequest;

class PeriodUnlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan pembukaan kembali periode wajib diisi.',
            'reason.min' => 'Alasan pembukaan kembali minimal 5 karakter.',
        ];
    }
}
