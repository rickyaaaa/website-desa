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
}
