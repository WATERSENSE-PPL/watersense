<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Http\Requests\Concerns\BusinessScopedRules;
use App\Models\LabDataSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLabDataScheduleRequest extends FormRequest
{
    use BusinessScopedRules;

    public function authorize(): bool
    {
        return $this->user()?->role === Role::TeknisiOperasional;
    }

    public function rules(): array
    {
        return [
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            ...$this->labSampleRules(),
            'scheduled_at' => ['required', 'date', 'after_or_equal:today'],
            'frequency' => ['required', Rule::in([
                LabDataSchedule::FREQUENCY_ONCE,
                LabDataSchedule::FREQUENCY_MONTHLY,
            ])],
        ];
    }
}
