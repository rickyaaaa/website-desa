<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Pending = 'menunggu';
    case Processing = 'proses';
    case Resolved = 'selesai';
    case Rejected = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Processing => 'Dalam Proses',
            self::Resolved => 'Selesai',
            self::Rejected => 'Ditolak',
        };
    }
}
