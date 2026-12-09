<?php

namespace App\View\Composers;

use App\Models\ContactSetting;
use App\Models\VillageProfile;
use Illuminate\View\View;
use InvalidArgumentException;
use PDOException;

class PublicFooterComposer
{
    public function compose(View $view): void
    {
        // Footer ada di semua halaman publik, jadi gangguan database tidak boleh membuat halaman gagal.
        try {
            $profile = VillageProfile::latestRecord();
            $contact = ContactSetting::latestRecord();
        } catch (PDOException|InvalidArgumentException $exception) {
            report($exception);
            $profile = $contact = null;
        }

        $channels = array_filter(ContactSetting::channels($contact), fn (array $channel) => filled($channel['url']));
        $time = '/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/';

        $view->with([
            'villageName' => $profile?->name ?? config('beranda.desa'),
            'address' => $profile?->address,
            'postalCode' => $profile?->postal_code,
            'contacts' => array_diff_key($channels, array_flip(['facebook', 'instagram', 'youtube'])),
            'socials' => array_intersect_key($channels, array_flip(['facebook', 'instagram', 'youtube'])),
            'hours' => array_filter($contact?->scheduleRows() ?? [], fn (array $row) => is_string($row['buka'] ?? null) && is_string($row['tutup'] ?? null)
                && preg_match($time, $row['buka']) && preg_match($time, $row['tutup'])),
        ]);
    }
}
