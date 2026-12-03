<?php

namespace App\Http\Controllers;

use App\Models\VillageProfile;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use PDOException;

class PublicHomeController extends Controller
{
    public function __invoke(): View
    {
        try {
            $profile = VillageProfile::latestRecord();
        } catch (PDOException|InvalidArgumentException $exception) {
            report($exception);
            $profile = null;
        }
        $boundaries = [];
        foreach (VillageProfile::BOUNDARY_LABELS as $key => $label) {
            $location = $profile?->boundaries[$key] ?? null;
            if (filled($location)) {
                $boundaries[$label] = $location;
            }
        }

        return view('public.home', [
            'profile' => $profile,
            'villageName' => $profile?->name ?? config('beranda.desa'),
            'boundaries' => $boundaries,
        ]);
    }
}
