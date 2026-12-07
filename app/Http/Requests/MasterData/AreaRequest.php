<?php

namespace App\Http\Requests\MasterData;

use App\Enums\Role;
use App\Models\Area;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::TeknisiOperasional;
    }

    public function rules(): array
    {
        $area = $this->route('area');

        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('areas', 'name')->ignore($area instanceof Area ? $area->id : null)],
            'supervisor_ids' => ['nullable', 'array'],
            'supervisor_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where('role', Role::PengawasKawasan->value),
            ],
        ];
    }
}
