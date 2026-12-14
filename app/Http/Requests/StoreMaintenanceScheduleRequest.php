<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Http\Requests\Concerns\BusinessScopedRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceScheduleRequest extends FormRequest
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
            'tank_id' => $this->activeTankOfBusinessRules(),
            'scheduled_at' => ['required', 'date', 'after_or_equal:now'],
            'cycle_days' => ['required', 'integer', 'between:1,65535'],
        ];
    }

    public function messages(): array
    {
        return [
            'business_id.required' => 'Pilih perusahaan terlebih dahulu.',
            'tank_id.required' => 'Pilih bak pembersihan.',
            'tank_id.exists' => 'Bak tidak aktif atau bukan milik perusahaan yang dipilih.',
        ];
    }
}
