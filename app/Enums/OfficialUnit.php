<?php

namespace App\Enums;

enum OfficialUnit: string
{
    case Partner = 'mitra';
    case Secretariat = 'sekretariat';
    case Technical = 'teknis';
    case Territorial = 'kewilayahan';

    public function label(): string
    {
        return match ($this) {
            self::Partner => 'Mitra Kepala Desa',
            self::Secretariat => 'Sekretariat Desa',
            self::Technical => 'Pelaksana Teknis',
            self::Territorial => 'Pelaksana Kewilayahan',
        };
    }
}
