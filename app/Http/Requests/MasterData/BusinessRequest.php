<?php

namespace App\Http\Requests\MasterData;

use App\Enums\Role;
use App\Models\Business;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::TeknisiOperasional;
    }

    public function rules(): array
    {
        $business = $this->route('business');

        return [
            'area_id' => ['required', 'integer', 'exists:areas,id'],
            'owner_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', Role::PelakuUsaha->value),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('businesses', 'name')
                    ->where('area_id', $this->input('area_id'))
                    ->ignore($business instanceof Business ? $business->id : null),
            ],
            'address' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
