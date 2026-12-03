<?php

namespace App\Models;

use App\Models\Concerns\HasYearlyRecords;
use Illuminate\Database\Eloquent\Model;

class VillageStatistic extends Model
{
    use HasYearlyRecords;

    public const FORM_COLUMNS = [
        'penduduk' => 'population', 'luas' => 'area_hectares', 'keluarga' => 'households', 'dusun' => 'hamlets',
        'rt' => 'rt', 'rw' => 'rw', 'laki_laki' => 'male', 'perempuan' => 'female',
    ];
    public const AGE_FIELDS = ['anak', 'remaja', 'dewasa', 'lansia'];
    public const JOB_FIELDS = ['petani', 'kesehatan', 'pengajar', 'karyawan', 'lainnya'];

    protected $table = 'village_statistics';

    protected $fillable = ['population', 'area_hectares', 'households', 'hamlets', 'rt', 'rw', 'male', 'female', 'age_breakdown', 'occupation_breakdown'];

    protected function casts(): array
    {
        return [
            'population' => 'integer', 'area_hectares' => 'decimal:2', 'households' => 'integer', 'hamlets' => 'integer',
            'rt' => 'integer', 'rw' => 'integer', 'male' => 'integer', 'female' => 'integer',
            'age_breakdown' => 'array', 'occupation_breakdown' => 'array',
        ];
    }

    public function formValues(): array
    {
        $values = [];
        foreach (self::FORM_COLUMNS as $key => $column) {
            $values[$key] = $this->{$column};
        }

        return $values + ($this->age_breakdown ?? []) + ($this->occupation_breakdown ?? [])
            + array_fill_keys([...self::AGE_FIELDS, ...self::JOB_FIELDS], null);
    }

    public static function attributesFromForm(array $fields): array
    {
        $attributes = [];
        foreach (self::FORM_COLUMNS as $key => $column) {
            $attributes[$column] = $fields[$key];
        }
        $attributes['age_breakdown'] = array_map('intval', array_intersect_key($fields, array_flip(self::AGE_FIELDS)));
        $attributes['occupation_breakdown'] = array_map('intval', array_intersect_key($fields, array_flip(self::JOB_FIELDS)));

        return $attributes;
    }
}
