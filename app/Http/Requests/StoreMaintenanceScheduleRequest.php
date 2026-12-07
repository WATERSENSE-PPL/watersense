<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaintenanceScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::TeknisiOperasional;
    }

    public function rules(): array
    {
        return [
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'tank_id' => [
                'required',
                'integer',
                Rule::exists('tanks', 'id')
                    ->where('business_id', $this->input('business_id'))
                    ->where('status', 'active'),
            ],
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
