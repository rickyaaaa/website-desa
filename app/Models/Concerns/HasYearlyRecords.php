<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Model yang menyimpan satu baris data per tahun (kolom `year`, unik).
 * Halaman publik memakai tahun terbaru; panel admin bisa memilih tahun.
 */
trait HasYearlyRecords
{
    public const MIN_YEAR = 2000;

    public const MAX_YEAR = 2100;

    public static function bootHasYearlyRecords(): void
    {
        static::creating(function ($model): void {
            $model->year ??= (int) now()->year;
        });
    }

    public function initializeHasYearlyRecords(): void
    {
        $this->mergeCasts(['year' => 'integer']);
        $this->mergeFillable(['year']);
    }

    public function scopeForYear(Builder $query, int $year): Builder
    {
        return $query->where('year', $year);
    }

    /** Data tahun terbaru, dipakai oleh halaman publik. */
    public static function latestRecord(): ?static
    {
        return static::query()->orderByDesc('year')->first();
    }

    /** Tahun yang sudah punya data, urut dari yang terbaru. */
    public static function years(): Collection
    {
        return static::query()->orderByDesc('year')->pluck('year')->map(fn ($year) => (int) $year);
    }

    /** Aturan validasi untuk `record_id` (data yang diubah) dan `year`. */
    public static function yearRules(mixed $recordId): array
    {
        $table = (new static)->getTable();

        return [
            'record_id' => ['nullable', 'integer', Rule::exists($table, 'id')],
            'year' => ['required', 'integer', 'between:'.self::MIN_YEAR.','.self::MAX_YEAR,
                Rule::unique($table, 'year')->ignore(is_numeric($recordId) ? (int) $recordId : null)],
        ];
    }

    /** Pesan validasi tahun; letakkan sebelum pesan wildcard seperti '*.required'. */
    public static function yearMessages(): array
    {
        return [
            'record_id.integer' => 'Data tahun tersebut tidak ditemukan. Muat ulang halaman.',
            'record_id.exists' => 'Data tahun tersebut tidak ditemukan. Muat ulang halaman.',
            'year.required' => 'Tahun data wajib diisi.',
            'year.integer' => 'Tahun data harus berupa angka.',
            'year.between' => 'Tahun data harus antara '.self::MIN_YEAR.' dan '.self::MAX_YEAR.'.',
            'year.unique' => 'Data untuk tahun ini sudah ada. Pilih tahun tersebut dari daftar untuk mengubahnya.',
        ];
    }

    /** Tahun bawaan untuk data baru: tahun berjalan, atau tahun setelah data terbaru bila sudah terpakai. */
    public static function suggestedNewYear(Collection $years): int
    {
        $current = (int) now()->year;

        return $years->contains($current) ? min(self::MAX_YEAR, (int) $years->max() + 1) : $current;
    }
}
