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
            'reactor_id' => ['nullable', 'integer', 'exists:businesses,id'],
            'stage' => ['nullable', Rule::in(['inlet', 'equalization', 'treatment', 'outlet'])],
            'parameter' => ['nullable', Rule::in(array_keys(SensorHistoryService::PARAMETERS))],
        ];
    }
}
