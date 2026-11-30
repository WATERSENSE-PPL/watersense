<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLabDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::TeknisiOperasional;
    }

    public function rules(): array
    {
        return [
            'business_id' => ['required', 'exists:businesses,id'],
            'device_id' => [
                'nullable',
                'integer',
                Rule::exists('devices', 'id')->where('business_id', $this->input('business_id')),
            ],
            'lab_data_schedule_id' => [
                'nullable',
                'integer',
                Rule::exists('lab_data_schedules', 'id')
                    ->where('business_id', $this->input('business_id'))
                    ->where('status', 'scheduled'),
            ],
            'waste_type' => ['required', 'in:raw,treated'],
            'process_stage' => ['nullable', 'in:pembentukan,destabilisasi,agregasi,pemisahan'],
            'sampled_at' => ['required', 'date', 'before_or_equal:today'],
            'lab_name' => ['nullable', 'string', 'max:150'],
            'ph' => ['nullable', 'numeric', 'between:0,14'],
            'bod' => ['nullable', 'numeric', 'min:0'],
            'cod' => ['nullable', 'numeric', 'min:0'],
            'tss' => ['nullable', 'numeric', 'min:0'],
            'oil_grease' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
