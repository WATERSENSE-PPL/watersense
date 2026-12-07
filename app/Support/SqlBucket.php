<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SqlBucket
{
    private const FORMATS = [
        'minute' => [
            'sqlite' => '%Y-%m-%d %H:%M',
            'mysql' => '%Y-%m-%d %H:%i',
            'pgsql' => 'YYYY-MM-DD HH24:MI',
        ],
        'hour' => [
            'sqlite' => '%Y-%m-%d %H:00',
            'mysql' => '%Y-%m-%d %H:00',
            'pgsql' => 'YYYY-MM-DD HH24:00',
        ],
        'day' => [
            'sqlite' => '%Y-%m-%d',
            'mysql' => '%Y-%m-%d',
            'pgsql' => 'YYYY-MM-DD',
        ],
    ];

    public static function expr(string $column, string $interval): string
    {
        if ($column !== 'sd.recorded_at') {
            throw new InvalidArgumentException('Kolom waktu tidak didukung untuk pengelompokan.');
        }

        $driver = DB::connection()->getDriverName();
        if (! isset(self::FORMATS[$interval][$driver])) {
            throw new InvalidArgumentException("Interval atau driver database tidak didukung: {$interval}/{$driver}.");
        }

        $wrappedColumn = DB::connection()->getQueryGrammar()->wrap($column);
        $format = self::FORMATS[$interval][$driver];

        return match ($driver) {
            'sqlite' => "strftime('{$format}', {$wrappedColumn})",
            'mysql' => "DATE_FORMAT({$wrappedColumn}, '{$format}')",
            'pgsql' => "to_char({$wrappedColumn}, '{$format}')",
        };
    }
}
