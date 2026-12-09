<?php

namespace App\Models;

use App\Models\Concerns\HasYearlyRecords;
use Illuminate\Database\Eloquent\Model;

class ContactSetting extends Model
{
    use HasYearlyRecords;

    protected $fillable = ['office_hours', 'email', 'phone', 'whatsapp', 'facebook_url', 'instagram_url', 'youtube_url'];

    protected function casts(): array
    {
        return ['office_hours' => 'array'];
    }

    public static function internationalNumber(?string $input): ?string
    {
        if (blank($input) || ! preg_match('/\A\+?[0-9][0-9 ()-]*\z/', $input)) {
            return null;
        }
        $digits = preg_replace('/[^0-9]/', '', $input);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return preg_match('/\A[1-9][0-9]{7,14}\z/', $digits) ? $digits : null;
    }

    /**
     * Saluran kontak untuk halaman publik; `nilai` null berarti kosong atau tidak valid.
     *
     * @return array<string, array{label: string, nilai: ?string, url: ?string, tab_baru?: bool}>
     */
    public static function channels(?self $setting): array
    {
        $email = filter_var($setting?->email, FILTER_VALIDATE_EMAIL) ?: null;
        $phone = self::internationalNumber($setting?->phone);
        $whatsapp = self::internationalNumber($setting?->whatsapp);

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

        return $channels;
    }

    /** Baris jam operasional yang punya nama hari. */
    public function scheduleRows(): array
    {
        return array_values(array_filter($this->office_hours ?? [], fn ($day) => is_array($day) && is_string($day['hari'] ?? null) && filled($day['hari'])));
    }
}
