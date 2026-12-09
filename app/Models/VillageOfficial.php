<?php

namespace App\Models;

use App\Enums\OfficialUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Perangkat desa selain Kepala Desa; data Kepala Desa tersimpan di VillageProfile. */
class VillageOfficial extends Model
{
    protected $fillable = ['unit', 'position', 'name', 'photo_path', 'sort_order'];

    protected function casts(): array
    {
        return ['unit' => OfficialUnit::class, 'sort_order' => 'integer'];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public static function nextOrder(OfficialUnit $unit): int
    {
        return (int) static::where('unit', $unit->value)->max('sort_order') + 1;
    }

    public static function deletePhoto(?string $path): void
    {
        if (is_string($path) && preg_match('~\Aperangkat/[a-f0-9-]{36}\.(jpg|png)\z~', $path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
