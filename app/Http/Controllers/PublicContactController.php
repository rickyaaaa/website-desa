<?php

namespace App\Http\Controllers;

use App\Models\ContactSetting;
use Illuminate\Contracts\View\View;

class PublicContactController extends Controller
{
    public function __invoke(): View
    {
        $setting = ContactSetting::latestRecord();

        return view('public.kontak', [
            'hours' => $setting?->scheduleRows() ?? [],
            'channels' => ContactSetting::channels($setting),
        ]);
    }
}
