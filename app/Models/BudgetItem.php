<?php

namespace App\Models;

use App\Enums\BudgetItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetItem extends Model
{
    protected $fillable = ['type', 'label', 'amount', 'position'];

    protected function casts(): array
    {
        return ['type' => BudgetItemType::class, 'amount' => 'integer', 'position' => 'integer'];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(VillageBudget::class, 'village_budget_id');
    }
}
