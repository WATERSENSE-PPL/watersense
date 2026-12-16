<?php

namespace App\Http\Requests\Teknisi;

use App\Enums\Role;
use App\Models\Device;
use App\Models\Maintenance;
use App\Services\DeviceMaintenanceStatusService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StoreRepairScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::TeknisiOperasional;
    }

    public function rules(): array
    {
        return [
            'repair_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'notes' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'repair_date.required' => 'Tanggal perbaikan wajib diisi.',
            'repair_date.date' => 'Format tanggal perbaikan tidak valid.',
            'repair_date.after_or_equal' => 'Tanggal perbaikan tidak boleh sebelum hari ini.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM.',
            'end_time.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'notes.required' => 'Catatan teknisi wajib diisi.',
            'notes.min' => 'Catatan teknisi minimal 5 karakter.',
            'notes.max' => 'Catatan teknisi maksimal 2000 karakter.',
        ];
    }

    public function after(DeviceMaintenanceStatusService $statusService): array
    {
        return [
            function (Validator $validator) use ($statusService): void {
                /** @var Device|null $device */
                $device = $this->route('device');

                if (! $device instanceof Device) {
                    return;
                }

                $device->loadMissing(['business.owner', 'tank']);

                if ($statusService->evaluate($device)['status'] !== DeviceMaintenanceStatusService::STATUS_REVIEW) {
                    $validator->errors()->add(
                        'device',
                        'Pengajuan jadwal perbaikan hanya dapat dilakukan untuk perangkat berstatus Perlu Ditinjau.',
                    );

                    return;
                }

                if (! $device->business || ! $device->business->owner) {
                    $validator->errors()->add(
                        'device',
                        'Perangkat belum memiliki relasi usaha dan pelaku usaha yang lengkap.',
                    );

                    return;
                }

                if (Maintenance::pendingRepairForDevice($device->id)->exists()) {
                    $validator->errors()->add(
                        'device',
                        'Perangkat ini sudah memiliki pengajuan perbaikan yang menunggu persetujuan pelaku usaha.',
                    );

                    return;
                }

                if ($validator->errors()->hasAny(['repair_date', 'start_time'])) {
                    return;
                }

                $timezone = config('app.timezone', 'Asia/Jakarta');
                $scheduledAt = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    $this->string('repair_date')->toString().' '.$this->string('start_time')->toString(),
                    $timezone,
                );

                if ($scheduledAt->lt(Carbon::now($timezone)->startOfMinute())) {
                    $validator->errors()->add('start_time', 'Jam mulai tidak boleh sudah terlewat.');
                }
            },
        ];
    }
}
