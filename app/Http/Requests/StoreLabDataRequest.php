<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class StoreLabDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, [Role::Teknisi, Role::TeknisiOperasional], true);
    }

    public function rules(): array
    {
        return [
            'business_id' => ['required', 'exists:businesses,id'],
            'device_id' => ['nullable', 'exists:devices,id'],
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
