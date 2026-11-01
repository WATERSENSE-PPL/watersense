<?php

namespace App\Enums;

enum InstallationPoint: string
{
    case Inlet = 'inlet';
    case Equalization = 'equalization';
    case Treatment = 'treatment';
    case Outlet = 'outlet';

    public function label(): string
    {
        return match ($this) {
            self::Inlet => 'Inlet',
            self::Equalization => 'Bak Ekualisasi',
            self::Treatment => 'Bak Pengolahan',
            self::Outlet => 'Outlet',
        };
    }
}
