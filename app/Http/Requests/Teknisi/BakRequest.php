<?php

namespace App\Http\Requests\Teknisi;

use App\Enums\InstallationPoint;
use App\Models\Tank;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $bak = $this->route('bak');
        $businessId = $bak instanceof Tank ? $bak->business_id : $this->input('business_id');
        $uniqueType = Rule::unique('tanks', 'type')
            ->where('business_id', $businessId);

        if ($bak instanceof Tank) {
            $uniqueType->ignore($bak->id);
        }

        return [
            'business_id' => $this->isMethod('post')
                ? ['required', 'integer', 'exists:businesses,id']
                : ['prohibited'],
            'code' => ['required', 'string', 'max:30', Rule::unique('tanks', 'code')->ignore($bak?->id)],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(array_map(
                static fn (InstallationPoint $point): string => $point->value,
                InstallationPoint::cases(),
            )), $uniqueType],
            'capacity_liters' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(config('bak.statuses')))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'business_id' => 'usaha',
            'code' => 'kode bak',
            'name' => 'nama bak',
            'type' => 'jenis bak',
            'capacity_liters' => 'kapasitas',
            'location' => 'lokasi',
            'status' => 'status',
            'notes' => 'catatan',
        ];
    }
}
