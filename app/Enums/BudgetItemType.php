<?php

namespace App\Enums;

enum BudgetItemType: string
{
    case Revenue = 'revenue';
    case Expenditure = 'expenditure';
    case Development = 'development';
}
