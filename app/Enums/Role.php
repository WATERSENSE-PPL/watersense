<?php

namespace App\Enums;

enum Role: string
{
    case PelakuUsaha = 'pelaku_usaha';
    case Teknisi = 'teknisi';
    case TeknisiOperasional = 'teknisi_operasional';
    case PengawasKawasan = 'pengawas_kawasan';

    public function homeRoute(): string
    {
        return match ($this) {
            self::PelakuUsaha => 'usaha.dashboard',
            self::Teknisi, self::TeknisiOperasional => 'teknisi.dashboard',
            self::PengawasKawasan => 'pengawas.dashboard',
        };
    }
}
