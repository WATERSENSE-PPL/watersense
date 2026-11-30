<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Periode laporan: satu bulan kalender pada zona waktu aplikasi (WAT-28). */
final class ReportPeriod
{
    public readonly CarbonImmutable $start;

    private function __construct(CarbonImmutable $date)
    {
        $this->start = $date->startOfMonth();
    }

    /** Hanya menerima format YYYY-MM; masukan lain menghasilkan null. */
    public static function parse(?string $ym): ?self
    {
        if ($ym === null || ! preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/D', $ym, $bagian)) {
            return null;
        }

        // Tanggal diisi 1 secara eksplisit agar tidak meluap ke bulan lain saat hari ini tanggal 31.
        return new self(CarbonImmutable::create((int) $bagian[1], (int) $bagian[2], 1, 0, 0, 0, config('app.timezone')));
    }

    public static function fromDate(CarbonInterface $d): self
    {
        return new self(CarbonImmutable::instance($d)->setTimezone(config('app.timezone')));
    }

    /** Bulan terakhir yang sudah berakhir. */
    public static function lastClosed(): self
    {
        return new self(CarbonImmutable::now(config('app.timezone'))->startOfMonth()->subMonth());
    }

    public function end(): CarbonImmutable
    {
        return $this->start->endOfMonth();
    }

    public function isClosed(): bool
    {
        return $this->end()->lt(CarbonImmutable::now());
    }

    /** Contoh: 2026-10. */
    public function key(): string
    {
        return $this->start->format('Y-m');
    }

    /** Contoh: Oktober 2026. */
    public function label(): string
    {
        return $this->start->locale('id')->translatedFormat('F Y');
    }

    /** Contoh: 1–31 Oktober 2026. */
    public function rangeLabel(): string
    {
        return sprintf('1–%d %s', $this->end()->day, $this->label());
    }

    /** Hari pertama periode ini bisa disurati, contoh: 1 November 2026. */
    public function opensOn(): string
    {
        return $this->start->addMonth()->locale('id')->translatedFormat('j F Y');
    }
}
