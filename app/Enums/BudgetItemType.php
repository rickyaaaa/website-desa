<?php

namespace App\Enums;

enum BudgetItemType: string
{
    case Revenue = 'revenue';
    case Expenditure = 'expenditure';
    case Development = 'development';

    public function label(): string
    {
        return match ($this) {
            self::Revenue => 'Pendapatan Desa',
            self::Expenditure => 'Belanja Desa',
            self::Development => 'Pembangunan',
        };
    }
}
