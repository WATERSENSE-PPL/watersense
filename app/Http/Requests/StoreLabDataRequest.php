<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'device_id' => [
                'nullable',
                Rule::exists('devices', 'id')->where('business_id', $this->input('business_id')),
            ],
            'waste_type' => ['required', 'in:raw,treated'],
            'process_stage' => ['nullable', 'in:pembentukan,destabilisasi,agregasi,pemisahan'],
            'sampled_at' => ['required', 'date', 'before_or_equal:today'],
            'lab_name' => ['nullable', 'string', 'max:150'],
            'ph' => ['nullable', 'required_without_all:bod,cod,tss,oil_grease', 'numeric', 'between:0,14'],
            'bod' => ['nullable', 'required_without_all:ph,cod,tss,oil_grease', 'numeric', 'min:0'],
            'cod' => ['nullable', 'required_without_all:ph,bod,tss,oil_grease', 'numeric', 'min:0'],
            'tss' => ['nullable', 'required_without_all:ph,bod,cod,oil_grease', 'numeric', 'min:0'],
            'oil_grease' => ['nullable', 'required_without_all:ph,bod,cod,tss', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
