<?php

namespace App\Models;

use App\Models\Concerns\HasYearlyRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class VillageProfile extends Model
{
    use HasYearlyRecords;

    public const BOUNDARY_LABELS = [
        'north' => 'Sebelah Utara',
        'south' => 'Sebelah Selatan',
        'east' => 'Sebelah Timur',
        'west' => 'Sebelah Barat',
    ];

    protected $fillable = [
        'name', 'head_name', 'postal_code', 'address', 'vision_mission', 'history',
        'photo_path', 'head_photo_path', 'welcome_message', 'boundaries',
    ];

    protected function casts(): array
    {
        return ['boundaries' => 'array'];
    }

    /** File foto hanya dihapus bila tidak dipakai lagi oleh data tahun lain. */
    public static function deleteUnusedPhotos(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_string($path) && preg_match('~\Aprofil/[a-f0-9-]{36}\.(jpg|png)\z~', $path)
                && ! static::where('photo_path', $path)->orWhere('head_photo_path', $path)->exists()) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
