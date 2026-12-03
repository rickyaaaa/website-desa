<?php

namespace App\Http\Controllers;

use App\Models\VillageProfile;
use Illuminate\Contracts\View\View;

class PublicProfileController extends Controller
{
    public function __invoke(): View
    {
        return view('public.profil', ['profile' => VillageProfile::latestRecord()]);
    }
}
