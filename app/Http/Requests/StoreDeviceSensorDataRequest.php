<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeviceSensorDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            ...StoreSensorDataRequest::parameterRules(),
            'recorded_at' => ['nullable', 'date', 'before_or_equal:+5 minutes'],
        ];
    }
}
