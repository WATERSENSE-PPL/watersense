<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\LabDataSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLabDataScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::TeknisiOperasional;
    }

    public function rules(): array
    {
        return [
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'device_id' => [
                'nullable',
                'integer',
                Rule::exists('devices', 'id')->where('business_id', $this->input('business_id')),
            ],
            'waste_type' => ['required', 'in:raw,treated'],
            'process_stage' => ['nullable', 'in:pembentukan,destabilisasi,agregasi,pemisahan'],
            'scheduled_at' => ['required', 'date', 'after_or_equal:today'],
            'frequency' => ['required', Rule::in([
                LabDataSchedule::FREQUENCY_ONCE,
                LabDataSchedule::FREQUENCY_MONTHLY,
            ])],
        ];
    }
}
