<?php

namespace App\Http\Controllers;

use App\Models\ContactSetting;
use Illuminate\Contracts\View\View;

class PublicContactController extends Controller
{
    public function __invoke(): View
    {
        $setting = ContactSetting::latestRecord();
        $email = filter_var($setting?->email, FILTER_VALIDATE_EMAIL) ?: null;
        $phone = ContactSetting::internationalNumber($setting?->phone);
        $whatsapp = ContactSetting::internationalNumber($setting?->whatsapp);

        $channels = [
            'email' => ['label' => 'Email', 'nilai' => $email, 'url' => $email ? 'mailto:'.str_replace('%40', '@', rawurlencode($email)) : null],
            'telepon' => ['label' => 'Telepon', 'nilai' => $phone ? $setting->phone : null, 'url' => $phone ? 'tel:+'.$phone : null],
            'whatsapp' => ['label' => 'WhatsApp', 'nilai' => $whatsapp ? $setting->whatsapp : null, 'url' => $whatsapp ? 'https://wa.me/'.$whatsapp : null],
        ];
        foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $key => $label) {
            $url = $setting?->{$key.'_url'};
            $validUrl = $url && str_starts_with(strtolower($url), 'https://') && filter_var($url, FILTER_VALIDATE_URL);
            $channels[$key] = [
                'label' => $label, 'nilai' => $validUrl ? 'Buka '.$label : null,
                'url' => $validUrl ? $url : null, 'tab_baru' => true,
            ];
        }

        $hours = array_filter($setting?->office_hours ?? [], fn ($day) => is_array($day) && is_string($day['hari'] ?? null) && filled($day['hari']));

        return view('public.kontak', ['hours' => $hours, 'channels' => $channels]);
    }

}
