<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class StoreSensorDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::TeknisiOperasional;
    }

    public function rules(): array
    {
        return [
            'device_id' => ['required', 'exists:devices,id'],
            'ph' => ['nullable', 'required_without_all:turbidity,tds,temperature', 'numeric', 'between:0,14'],
            'turbidity' => ['nullable', 'required_without_all:ph,tds,temperature', 'numeric', 'min:0'],
            'tds' => ['nullable', 'required_without_all:ph,turbidity,temperature', 'numeric', 'min:0'],
            'temperature' => ['nullable', 'required_without_all:ph,turbidity,tds', 'numeric', 'between:-10,100'],
        ];
    }
}
