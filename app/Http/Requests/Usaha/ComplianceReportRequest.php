<?php

namespace App\Http\Requests\Usaha;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ComplianceReportRequest extends FormRequest
{
    public const PERIODS = [7, 30, 90];

    public function authorize(): bool
    {
        return $this->user()?->role === Role::PelakuUsaha;
    }

    public function rules(): array
    {
        return [
            'periode' => ['nullable', 'integer', Rule::in(self::PERIODS)],
            // Hanya usaha milik pengguna sendiri yang boleh dipilih.
            'usaha' => ['nullable', 'integer', Rule::exists('businesses', 'id')->where('owner_id', $this->user()->id)],
        ];
    }

    public function messages(): array
    {
        return [
            'periode.in' => 'Periode harus 7, 30, atau 90 hari.',
            'usaha.exists' => 'Usaha yang dipilih tidak ditemukan.',
        ];
    }

    public function days(): int
    {
        return (int) ($this->validated('periode') ?? 30);
    }
}
