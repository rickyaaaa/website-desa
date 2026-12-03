<?php

namespace App\Enums;

enum ComplaintCategory: string
{
    case Infrastructure = 'infrastruktur';
    case Services = 'layanan';
    case Environment = 'lingkungan';
    case Other = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Infrastructure => 'Infrastruktur',
            self::Services => 'Pelayanan desa',
            self::Environment => 'Lingkungan',
            self::Other => 'Lainnya',
        };
    }
}
