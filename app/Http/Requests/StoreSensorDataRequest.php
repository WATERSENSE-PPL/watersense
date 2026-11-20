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
            ...self::parameterRules(),
        ];
    }

    /** Aturan parameter kualitas air yang dipakai bersama form teknisi dan API perangkat. */
    public static function parameterRules(): array
    {
        return [
            'ph' => ['nullable', 'required_without_all:turbidity,tds,temperature', 'numeric', 'between:0,14'],
            'turbidity' => ['nullable', 'required_without_all:ph,tds,temperature', 'numeric', 'min:0', 'max:99999999.99'],
            'tds' => ['nullable', 'required_without_all:ph,turbidity,temperature', 'numeric', 'min:0', 'max:99999999.99'],
            'temperature' => ['nullable', 'required_without_all:ph,turbidity,tds', 'numeric', 'between:-10,100'],
            'ec' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }
}
