<?php

namespace App\Enums;

/**
 * Status mutu air (WAT-13). Nilai enum sengaja sama dengan enum kolom
 * sensor_data.quality_status ('green', 'yellow', 'red') supaya kelak bisa
 * disimpan ke kolom tersebut tanpa konversi.
 */
enum QualityStatus: string
{
    case Green = 'green';
    case Yellow = 'yellow';
    case Red = 'red';

    public function label(): string
    {
        return match ($this) {
            self::Green => 'Aman',
            self::Yellow => 'Waspada',
            self::Red => 'Kritis',
        };
    }

    /** Warna palet aplikasi. Tampilan Blade memakai kelas Tailwind yang setara. */
    public function hex(): string
    {
        return match ($this) {
            self::Green => '#10B981',
            self::Yellow => '#F59E0B',
            self::Red => '#EF4444',
        };
    }

    public function weight(): int
    {
        return match ($this) {
            self::Green => 1,
            self::Yellow => 2,
            self::Red => 3,
        };
    }

    /** Severity milik incidents (WAT-14): warning -> kuning, critical -> merah. */
    public static function fromSeverity(?string $severity): self
    {
        return match ($severity) {
            'critical' => self::Red,
            'warning' => self::Yellow,
            default => self::Green,
        };
    }

    /** Status terburuk dari beberapa status; null jika tidak ada satu pun. */
    public static function worst(self ...$statuses): ?self
    {
        $worst = null;

        foreach ($statuses as $status) {
            if ($worst === null || $status->weight() > $worst->weight()) {
                $worst = $status;
            }
        }

        return $worst;
    }
}
