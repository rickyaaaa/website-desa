<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VillageBudget extends Model
{
    protected $fillable = ['year', 'revenue', 'expenditure', 'development'];

    protected function casts(): array
    {
        return ['year' => 'integer', 'revenue' => 'integer', 'expenditure' => 'integer', 'development' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(BudgetItem::class)->orderBy('position')->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BudgetDocument::class);
    }
}
