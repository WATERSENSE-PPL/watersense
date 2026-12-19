<?php

namespace App\Http\Requests\Usaha;

use App\Enums\Role;
use App\Http\Requests\Concerns\RepairScheduleRules;
use App\Models\Maintenance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProposeRepairScheduleRequest extends FormRequest
{
    use RepairScheduleRules;

    public function authorize(): bool
    {
        /** @var Maintenance|null $maintenance */
        $maintenance = $this->route('maintenance');

        return $this->user()?->role === Role::PelakuUsaha
            && $maintenance instanceof Maintenance
            && $maintenance->type === Maintenance::TYPE_REPAIR;
    }

    protected function failedAuthorization(): void
    {
        abort(404);
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRepairScheduleLineEndings();
    }

    public function rules(): array
    {
        return [
            ...$this->repairScheduleWindowRules(),
            'proposal_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->repairScheduleWindowMessages(),
            'proposal_notes.max' => 'Catatan usulan jadwal maksimal 1000 karakter.',
        ];
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateStartTimeNotPast($validator),
        ];
    }
}
