<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class YearFilter
{
    /**
     * Membaca ?tahun=YYYY. Tahun yang tidak valid atau belum punya data
     * jatuh ke tahun terbaru (atau null bila belum ada data sama sekali).
     */
    public static function resolve(Request $request, Collection $years): ?int
    {
        $requested = $request->query('tahun');

        return is_string($requested) && preg_match('/^[1-9][0-9]{3}$/D', $requested) && $years->contains((int) $requested)
            ? (int) $requested : $years->first();
    }

    /**
     * Data untuk halaman edit admin per tahun.
     * Mode tambah (?tambah=1 atau belum ada data) menyiapkan record baru. Dengan $copyLatest
     * isinya disalin dari tahun terbaru; tanpa itu formulir dimulai kosong (permintaan admin
     * untuk Profil dan Statistik, yang datanya berubah tiap tahun).
     *
     * @param  class-string<Model>  $model  model yang memakai HasYearlyRecords
     * @return array{years: Collection, selectedYear: ?int, record: Model, isNew: bool, copiedFrom: ?int, newYear: int, archived: bool, correcting: bool, locked: bool}
     */
    public static function forEdit(Request $request, string $model, bool $copyLatest = true): array
    {
        $years = $model::years();
        $isNew = $request->boolean('tambah') || $years->isEmpty();
        $selectedYear = $isNew ? null : self::resolve($request, $years);
        $newYear = $model::suggestedNewYear($years);

        if ($isNew) {
            $source = $copyLatest ? $model::latestRecord() : null;
            $record = $source ? $source->replicate()->forceFill(['year' => $newYear]) : new $model(['year' => $newYear]);
        } else {
            $record = $model::forYear($selectedYear)->firstOrFail();
        }

        return [
            'years' => $years,
            'selectedYear' => $selectedYear,
            'record' => $record,
            'isNew' => $isNew,
            'copiedFrom' => $isNew && $copyLatest ? $years->first() : null,
            'newYear' => $newYear,
        ] + ArchiveLock::state($request, $selectedYear, $years);
    }
}
