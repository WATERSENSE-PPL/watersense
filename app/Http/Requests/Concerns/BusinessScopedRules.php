<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

/**
 * Validation rules for forms where the tank or device must belong to the business
 * chosen in the same form (the business_id input).
 */
trait BusinessScopedRules
{
    /** tank_id: required, an active tank of the chosen business. */
    protected function activeTankOfBusinessRules(): array
    {
        return [
            'required',
            'integer',
            Rule::exists('tanks', 'id')
                ->where('business_id', $this->input('business_id'))
                ->where('status', 'active'),
        ];
    }

    /** device_id, waste_type and process_stage shared by lab data and lab data schedules. */
    protected function labSampleRules(): array
    {
        return [
            'device_id' => [
                'nullable',
                'integer',
                Rule::exists('devices', 'id')->where('business_id', $this->input('business_id')),
            ],
            'waste_type' => ['required', 'in:raw,treated'],
            'process_stage' => ['nullable', 'in:pembentukan,destabilisasi,agregasi,pemisahan'],
        ];
    }
}
