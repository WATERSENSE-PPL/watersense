<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDeviceRequest extends FormRequest
{
    /**
     * Kode perangkat disimpan dalam huruf besar agar "dev-01" dan "DEV-01"
     * dianggap kode yang sama.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->device_code)) {
            $this->merge(['device_code' => strtoupper(trim($this->device_code))]);
        }
    }

    public function rules(): array
    {
        return [
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'device_code' => ['required', 'string', 'alpha_dash', 'max:50', 'unique:devices,device_code'],
            'name' => ['required', 'string', 'max:100'],
            'tank_id' => [
                'required',
                'integer',
                Rule::exists('tanks', 'id')
                    ->where('business_id', $this->input('business_id'))
                    ->where('status', 'active'),
            ],
            'installed_at' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'device_code.required' => 'Kode perangkat wajib diisi.',
            'business_id.required' => 'Pilih usaha tempat perangkat dipasang.',
            'business_id.exists' => 'Usaha yang dipilih tidak tersedia.',
            'device_code.alpha_dash' => 'Kode perangkat hanya boleh berisi huruf, angka, tanda hubung (-), dan garis bawah (_).',
            'device_code.max' => 'Kode perangkat maksimal 50 karakter.',
            'device_code.unique' => 'Kode perangkat sudah terdaftar.',
            'name.required' => 'Nama perangkat wajib diisi.',
            'name.max' => 'Nama perangkat maksimal 100 karakter.',
            'tank_id.required' => 'Pilih bak pemasangan.',
            'tank_id.exists' => 'Bak tidak tersedia untuk perusahaan ini.',
            'installed_at.required' => 'Tanggal pemasangan wajib diisi.',
            'installed_at.date' => 'Tanggal pemasangan tidak valid.',
            'installed_at.before_or_equal' => 'Tanggal pemasangan tidak boleh setelah hari ini.',
        ];
    }
}
