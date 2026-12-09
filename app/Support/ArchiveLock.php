<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Data tahun lama adalah arsip: hanya bisa dilihat, kecuali admin membuka mode koreksi (?koreksi=1).
 */
class ArchiveLock
{
    /**
     * Arsip = sebelum tahun berjalan DAN sebelum tahun data terbaru. Dengan begitu data tahun
     * berjalan tetap terbuka walau tahun depan sudah dibuat, dan data terbaru tidak terkunci
     * begitu kalender berganti sebelum data tahun baru ada.
     */
    public static function isArchived(?int $year, Collection $years): bool
    {
        return $year !== null && $years->isNotEmpty() && $year < min((int) now()->year, (int) $years->max());
    }

    /** @return array{archived: bool, correcting: bool, locked: bool} */
    public static function state(Request $request, ?int $year, Collection $years): array
    {
        $archived = self::isArchived($year, $years);
        $correcting = $archived && $request->boolean('koreksi');

        return ['archived' => $archived, 'correcting' => $correcting, 'locked' => $archived && ! $correcting];
    }

    /** Tolak perubahan arsip tanpa mode koreksi. $year harus tahun yang tersimpan, bukan dari input. */
    public static function ensureEditable(Request $request, ?int $year, Collection $years): void
    {
        if (self::state($request, $year, $years)['locked']) {
            throw ValidationException::withMessages([
                'arsip' => "Data tahun {$year} sudah menjadi arsip dan hanya bisa dilihat. Perubahan tidak disimpan.",
            ]);
        }
    }
}
