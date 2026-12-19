<?php

namespace App\Services;

use App\Models\Device;
use App\Models\MaintenanceLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Menghitung status pemeliharaan perangkat IoT berdasarkan usia siklus inspeksi (WAT-19).
 *
 * Acuan tanggal: tanggal inspeksi terakhir jika tersedia, atau tanggal pemasangan
 * (installed_at) sebagai acuan awal. Terpisah dari status koneksi perangkat.
 */
class DeviceMaintenanceStatusService
{
    public const STATUS_NO_DATA = 'Belum Ada Data';

    public const STATUS_NOT_DUE = 'Belum Perlu Ditinjau';

    public const STATUS_REVIEW = 'Perlu Ditinjau';

    public const STATUS_INSPECT = 'Perlu Diinspeksi';

    public const REVIEW_DAYS = 60;

    public const INSPECTION_DAYS = 180;

    /**
     * @param  array{date?: CarbonInterface|string|null, result?: string|null, result_key?: string|null, needs_repair?: bool}|null  $inspection
     * @return array{
     *     status: string,
     *     age_days: int|null,
     *     reference_date: Carbon|null,
     *     reference_source: 'inspection'|'installation'|null,
     *     inspection_date: Carbon|null,
     *     inspection_result: string|null,
     *     inspection_result_key: string|null,
     *     needs_repair: bool,
     *     repair_label: string,
     *     badge_class: string,
     * }
     */
    public function evaluate(Device $device, ?CarbonInterface $now = null, ?array $inspection = null): array
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $today = ($now ? Carbon::instance($now) : Carbon::now($timezone))
            ->copy()
            ->timezone($timezone)
            ->startOfDay();

        $inspectionData = $inspection ?? $this->resolveInspection($device);
        $inspectionDate = $this->normalizeDate($inspectionData['date'] ?? null, $timezone);
        $installationDate = $this->normalizeDate($device->installed_at, $timezone);

        if ($inspectionDate !== null && $installationDate !== null && $inspectionDate->lessThan($installationDate)) {
            $inspectionDate = null;
            $inspectionData = [];
        }

        $referenceDate = $inspectionDate ?? $installationDate;
        $referenceSource = $inspectionDate !== null
            ? 'inspection'
            : ($installationDate !== null ? 'installation' : null);

        $inspectionResult = $inspectionData['result'] ?? null;
        $inspectionResultKey = $inspectionData['result_key'] ?? null;
        $needsRepair = (bool) ($inspectionData['needs_repair'] ?? $this->resultNeedsRepair($inspectionResultKey));
        $repairLabel = $this->repairLabel($inspectionResultKey, $needsRepair);

        if ($referenceDate === null) {
            return [
                'status' => self::STATUS_NO_DATA,
                'age_days' => null,
                'reference_date' => null,
                'reference_source' => null,
                'inspection_date' => $inspectionDate,
                'inspection_result' => $inspectionResult,
                'inspection_result_key' => $inspectionResultKey,
                'needs_repair' => $needsRepair,
                'repair_label' => $repairLabel,
                'badge_class' => $this->badgeClass(self::STATUS_NO_DATA),
            ];
        }

        $ageDays = max(0, (int) $referenceDate->diffInDays($today, false));
        $status = $this->statusForAge($ageDays);

        return [
            'status' => $status,
            'age_days' => $ageDays,
            'reference_date' => $referenceDate,
            'reference_source' => $referenceSource,
            'inspection_date' => $inspectionDate,
            'inspection_result' => $inspectionResult,
            'inspection_result_key' => $inspectionResultKey,
            'needs_repair' => $needsRepair,
            'repair_label' => $repairLabel,
            'badge_class' => $this->badgeClass($status),
        ];
    }

    /** @param array{status: string, needs_repair?: bool} $evaluation */
    public function canRequestRepair(array $evaluation): bool
    {
        return $evaluation['status'] === self::STATUS_REVIEW
            || (bool) ($evaluation['needs_repair'] ?? false);
    }

    public function statusForAge(int $ageDays): string
    {
        if ($ageDays >= self::INSPECTION_DAYS) {
            return self::STATUS_INSPECT;
        }

        if ($ageDays >= self::REVIEW_DAYS) {
            return self::STATUS_REVIEW;
        }

        return self::STATUS_NOT_DUE;
    }

    /**
     * Mengambil inspeksi terbaru dari relasi/log yang tersedia.
     *
     * Prioritas:
     * 1. Relasi latestInspection (jika ada di model)
     * 2. Maintenance log terbaru sebagai catatan inspeksi/pemeliharaan perangkat
     *
     * @return array{date: CarbonInterface|string|null, result: string|null, result_key: string|null, needs_repair: bool}|null
     */
    protected function resolveInspection(Device $device): ?array
    {
        if (method_exists($device, 'latestInspection')) {
            $latest = $device->relationLoaded('latestInspection')
                ? $device->getRelation('latestInspection')
                : $device->latestInspection()->first();

            if ($latest !== null) {
                $result = $latest->result ?? $latest->status ?? null;
                $resultKey = is_string($result) ? $result : null;

                return [
                    'date' => $latest->inspected_at ?? $latest->performed_at ?? $latest->created_at ?? null,
                    'result' => $resultKey !== null && method_exists($latest, 'resultLabel')
                        ? $latest->resultLabel()
                        : $resultKey,
                    'result_key' => $resultKey,
                    'needs_repair' => (bool) ($latest->needs_repair ?? $this->resultNeedsRepair($resultKey)),
                ];
            }
        }

        if (method_exists($device, 'latestMaintenanceLog')) {
            $latest = $device->relationLoaded('latestMaintenanceLog')
                ? $device->getRelation('latestMaintenanceLog')
                : ($device->exists ? $device->latestMaintenanceLog()->first() : null);

            if ($latest !== null) {
                $result = is_string($latest->result ?? null) ? $latest->result : null;
                $needsRepair = $this->resultNeedsRepair($result)
                    || (bool) ($latest->needs_repair ?? false);

                return [
                    'date' => $latest->performed_at ?? $latest->created_at ?? null,
                    'result' => method_exists($latest, 'resultLabel') ? $latest->resultLabel() : $result,
                    'result_key' => $result,
                    'needs_repair' => $needsRepair,
                ];
            }
        }

        if (method_exists($device, 'maintenanceLogs')) {
            $latest = $device->relationLoaded('maintenanceLogs')
                ? $device->maintenanceLogs->sortByDesc(fn ($log) => $log->performed_at ?? $log->created_at)->first()
                : ($device->exists ? $device->maintenanceLogs()->latest('performed_at')->latest('id')->first() : null);

            if ($latest !== null) {
                $result = is_string($latest->result ?? null) ? $latest->result : null;
                $needsRepair = $this->resultNeedsRepair($result)
                    || (bool) ($latest->needs_repair ?? false);

                return [
                    'date' => $latest->performed_at ?? $latest->created_at ?? null,
                    'result' => method_exists($latest, 'resultLabel') ? $latest->resultLabel() : $result,
                    'result_key' => $result,
                    'needs_repair' => $needsRepair,
                ];
            }
        }

        return null;
    }

    private function resultNeedsRepair(?string $resultKey): bool
    {
        return in_array($resultKey, [
            MaintenanceLog::RESULT_PARTIAL,
            MaintenanceLog::RESULT_NEEDS_FOLLOW_UP,
            'Perlu Perbaikan',
        ], true);
    }

    private function repairLabel(?string $resultKey, bool $needsRepair): string
    {
        if (in_array($resultKey, [
            MaintenanceLog::RESULT_PARTIAL,
            MaintenanceLog::RESULT_NEEDS_FOLLOW_UP,
        ], true)) {
            return 'Perlu tindak lanjut';
        }

        return $needsRepair ? 'Perlu Perbaikan' : 'Tidak Perlu Perbaikan';
    }

    private function normalizeDate(mixed $value, string $timezone): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return Carbon::instance($value)->copy()->timezone($timezone)->startOfDay();
        }

        return Carbon::parse((string) $value, $timezone)->timezone($timezone)->startOfDay();
    }

    private function badgeClass(string $status): string
    {
        return match ($status) {
            self::STATUS_NOT_DUE => 'bg-emerald-100 text-emerald-800 ring-emerald-300',
            self::STATUS_REVIEW => 'bg-sky-100 text-sky-800 ring-sky-300',
            self::STATUS_INSPECT => 'bg-amber-100 text-amber-900 ring-amber-300',
            default => 'bg-neutral-100 text-neutral-700 ring-neutral-300',
        };
    }
}
