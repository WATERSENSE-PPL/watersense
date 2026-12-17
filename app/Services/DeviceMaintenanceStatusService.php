<?php

namespace App\Services;

use App\Models\Device;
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
     * @param  array{date?: CarbonInterface|string|null, result?: string|null, needs_repair?: bool}|null  $inspection
     * @return array{
     *     status: string,
     *     age_days: int|null,
     *     reference_date: Carbon|null,
     *     reference_source: 'inspection'|'installation'|null,
     *     inspection_date: Carbon|null,
     *     inspection_result: string|null,
     *     needs_repair: bool,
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

        $referenceDate = $inspectionDate ?? $installationDate;
        $referenceSource = $inspectionDate !== null
            ? 'inspection'
            : ($installationDate !== null ? 'installation' : null);

        $inspectionResult = $inspectionData['result'] ?? null;
        $needsRepair = (bool) ($inspectionData['needs_repair'] ?? false);

        if ($referenceDate === null) {
            return [
                'status' => self::STATUS_NO_DATA,
                'age_days' => null,
                'reference_date' => null,
                'reference_source' => null,
                'inspection_date' => $inspectionDate,
                'inspection_result' => $inspectionResult,
                'needs_repair' => $needsRepair,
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
            'needs_repair' => $needsRepair,
            'badge_class' => $this->badgeClass($status),
        ];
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
     * Mengambil acuan inspeksi/pemeliharaan terbaru dari relasi latestInspection.
     * Fallback ke tanggal pemasangan ditangani oleh evaluate().
     *
     * @return array{date: CarbonInterface|string|null, result: string|null, needs_repair: bool}|null
     */
    protected function resolveInspection(Device $device): ?array
    {
        if ($device->relationLoaded('latestInspection')) {
            $latest = $device->getRelation('latestInspection');
        } elseif ($device->exists && method_exists($device, 'latestInspection')) {
            $latest = $device->latestInspection()->first();
        } else {
            $latest = null;
        }

        if ($latest === null) {
            return null;
        }

        $result = $latest->result ?? $latest->status ?? null;
        $resultLabel = is_string($result)
            ? (method_exists($latest, 'resultLabel') ? $latest->resultLabel() : $result)
            : null;

        return [
            'date' => $latest->inspected_at ?? $latest->performed_at ?? $latest->created_at ?? null,
            'result' => $resultLabel,
            'needs_repair' => (bool) ($latest->needs_repair ?? ($result === 'Perlu Perbaikan' || $result === 'needs_follow_up')),
        ];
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
