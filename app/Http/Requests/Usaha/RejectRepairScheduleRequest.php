<?php

namespace App\Http\Requests\Usaha;

use App\Enums\Role;
use App\Models\Maintenance;
use Illuminate\Foundation\Http\FormRequest;

class RejectRepairScheduleRequest extends FormRequest
{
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

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ];
    }
}
