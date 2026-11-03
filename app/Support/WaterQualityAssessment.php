<?php

namespace App\Support;

use App\Enums\QualityStatus;
use Carbon\CarbonInterface;

/**
 * Hasil penilaian mutu air untuk satu pembacaan sensor (WAT-13).
 *
 * Bentuk tiap elemen $parameters:
 *   key, label, unit, value (?float), status (?QualityStatus),
 *   threshold (?float), alasan (?string)
 */
final class WaterQualityAssessment
{
    public function __construct(
        public readonly ?QualityStatus $status,
        public readonly array $parameters,
        public readonly ?CarbonInterface $recordedAt,
        public readonly bool $stale,
    ) {}

    public static function empty(): self
    {
        return new self(null, [], null, false);
    }

    public function hasData(): bool
    {
        return $this->status !== null;
    }

    /** @return list<string> */
    public function alasan(): array
    {
        return array_values(array_filter(array_column($this->parameters, 'alasan')));
    }

    /** Urutan tampil: kritis, waspada, belum ada data, lalu aman. */
    public function attentionRank(): int
    {
        return match ($this->status) {
            QualityStatus::Red => 0,
            QualityStatus::Yellow => 1,
            null => 2,
            QualityStatus::Green => 3,
        };
    }
}
