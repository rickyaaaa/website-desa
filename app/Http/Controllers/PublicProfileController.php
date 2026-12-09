<?php

namespace App\Http\Controllers;

use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use Illuminate\Contracts\View\View;
use PDOException;

class PublicProfileController extends Controller
{
    public function __invoke(): View
    {
        // Auto-deploy tidak menjalankan migration, jadi halaman tetap tampil sebelum tabel perangkat dibuat.
        try {
            $officials = VillageOfficial::ordered()->get()->groupBy(fn (VillageOfficial $official) => $official->unit->value);
        } catch (PDOException $exception) {
            report($exception);
            $officials = collect();
        }

        return view('public.profil', ['profile' => VillageProfile::latestRecord(), 'officials' => $officials]);
    }
}
