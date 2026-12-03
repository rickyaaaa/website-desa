<?php

namespace App\Models;

use App\Enums\BudgetItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetDocument extends Model
{
    protected $fillable = ['type', 'path', 'original_name', 'size_bytes'];

    protected function casts(): array
    {
        return ['type' => BudgetItemType::class, 'size_bytes' => 'integer'];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(VillageBudget::class, 'village_budget_id');
    }

    public static function allowsPath(string $path): bool
    {
        return preg_match('~\Aapbdes/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.pdf\z~', $path) === 1;
    }
}
