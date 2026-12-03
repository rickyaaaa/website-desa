<?php

namespace App\Models;

use App\Models\Concerns\HasYearlyRecords;
use Illuminate\Database\Eloquent\Model;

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
}
