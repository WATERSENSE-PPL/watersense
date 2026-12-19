<?php

namespace App\Http\Requests\Teknisi;

use App\Enums\Role;
use App\Http\Requests\Concerns\RepairScheduleRules;
use App\Models\Device;
use App\Models\Maintenance;
use App\Services\DeviceMaintenanceStatusService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreRepairScheduleRequest extends FormRequest
{
    use RepairScheduleRules;

    public function authorize(): bool
    {
        return $this->user()?->role === Role::TeknisiOperasional;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRepairScheduleLineEndings();
    }

    public function rules(): array
    {
        return [
            ...$this->repairScheduleWindowRules(),
            'notes' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->repairScheduleWindowMessages(),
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

                if (Maintenance::blockingRepairForDevice($device->id)->exists()) {
                    $validator->errors()->add(
                        'device',
                        'Perangkat ini sudah memiliki pengajuan/perbaikan aktif yang belum selesai.',
                    );

                    return;
                }

                $this->validateStartTimeNotPast($validator);
            },
        ];
    }
}
