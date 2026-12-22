<?php

namespace App\Http\Requests\Concerns;

use App\Models\Maintenance;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * Aturan validasi tanggal & jam perbaikan yang digunakan bersama oleh WAT-32 dan WAT-22.
 */
trait RepairScheduleRules
{
    protected function repairScheduleWindowRules(): array
    {
        return [
            'repair_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:2037-12-31'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    protected function repairScheduleWindowMessages(): array
    {
        return [
            'repair_date.required' => 'Tanggal perbaikan wajib diisi.',
            'repair_date.date' => 'Format tanggal perbaikan tidak valid.',
            'repair_date.date_format' => 'Format tanggal perbaikan harus YYYY-MM-DD.',
            'repair_date.after_or_equal' => 'Tanggal perbaikan tidak boleh sebelum hari ini.',
            'repair_date.before_or_equal' => 'Tanggal perbaikan melebihi batas tanggal yang didukung.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM.',
            'end_time.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
        ];
    }

    protected function normalizeRepairScheduleLineEndings(): void
    {
        foreach (['notes', 'proposal_notes'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([
                    $field => str_replace(["\r\n", "\r"], "\n", $value),
                ]);
            }
        }
    }

    protected function validateStartTimeNotPast(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['repair_date', 'start_time'])) {
            return;
        }

        $timezone = config('app.timezone', 'Asia/Jakarta');
        $scheduledAt = Maintenance::combineDateAndTime(
            $this->string('repair_date')->toString(),
            $this->string('start_time')->toString(),
            $timezone,
        );

        if ($scheduledAt->lt(Carbon::now($timezone)->startOfMinute())) {
            $validator->errors()->add('start_time', 'Jam mulai tidak boleh sudah terlewat.');
        }
    }
}
