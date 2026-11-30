<?php

namespace App\Http\Requests\Teknisi;

use App\Services\SensorHistoryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SensorHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in(['today', 'week', 'month', 'custom'])],
            'start_at' => ['nullable', 'required_if:period,custom', 'date'],
            'end_at' => ['nullable', 'required_if:period,custom', 'date', 'after_or_equal:start_at'],
            'business_id' => ['nullable', 'integer', 'exists:businesses,id', 'required_with:tank_id'],
            'tank_id' => [
                'nullable',
                'integer',
                Rule::exists('tanks', 'id')->where('business_id', $this->input('business_id')),
            ],
            'stage' => ['nullable', Rule::in(array_keys(config('bak.stages', [])))],
            'parameter' => ['nullable', Rule::in(array_keys(SensorHistoryService::PARAMETERS))],
        ];
    }

    public function messages(): array
    {
        return [
            'business_id.required_with' => 'Pilih perusahaan sebelum memilih bak.',
            'tank_id.exists' => 'Bak tidak sesuai dengan perusahaan yang dipilih.',
        ];
    }
}
