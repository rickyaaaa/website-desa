<?php

namespace App\Http\Controllers;

use App\Models\ContactSetting;
use App\Support\ArchiveLock;
use App\Support\YearFilter;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminContactController extends Controller
{
    public function edit(Request $request): View
    {
        $state = YearFilter::forEdit($request, ContactSetting::class);
        $setting = $state['record'];
        $schedule = collect($setting->office_hours ?? [])->filter(fn ($row) => is_array($row) && isset($row['hari'], $row['buka'], $row['tutup']))
            ->map(fn ($row) => "{$row['hari']}: {$row['buka']} - {$row['tutup']}")->implode("\n");

        return view('admin.kontak', $state + ['setting' => $setting, 'hasSetting' => $setting->exists, 'schedule' => $schedule]);
    }

    public function update(Request $request): RedirectResponse
    {
        $number = function (string $attribute, string $value, Closure $fail): void {
            if (ContactSetting::internationalNumber($value) === null) {
                $fail('Masukkan nomor yang valid dengan 8 sampai 15 angka, misalnya +62 812 3456 7890.');
            }
        };
        $data = $request->validate(ContactSetting::yearRules($request->input('record_id')) + [
            'office_hours' => ['nullable', 'string', 'max:1600'],
            'email' => ['nullable', 'string', 'max:254', 'email:rfc'],
            'phone' => ['bail', 'nullable', 'string', 'max:24', $number],
            'whatsapp' => ['bail', 'nullable', 'string', 'max:24', $number],
            'facebook_url' => ['nullable', 'string', 'max:2048', 'url:https'],
            'instagram_url' => ['nullable', 'string', 'max:2048', 'url:https'],
            'youtube_url' => ['nullable', 'string', 'max:2048', 'url:https'],
        ], ContactSetting::yearMessages() + [
            'email.email' => 'Masukkan alamat email yang valid.',
            '*.url' => 'Gunakan tautan lengkap yang diawali https://.',
            '*.max' => 'Gunakan paling banyak :max karakter.',
            '*.string' => 'Gunakan teks untuk mengisi kolom ini.',
        ]);

        if (array_key_exists('office_hours', $data)) {
            $data['office_hours'] = $this->parseSchedule($data['office_hours'] ?? '');
        }
        $setting = isset($data['record_id']) ? ContactSetting::findOrFail($data['record_id']) : new ContactSetting;
        ArchiveLock::ensureEditable($request, $setting->year, ContactSetting::years());
        unset($data['record_id']);
        try {
            $setting->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['year' => ContactSetting::yearMessages()['year.unique']]);
        }

        return to_route('admin.kontak', ['tahun' => $setting->year])->with('contact_status', 'Kontak desa tahun '.$setting->year.' berhasil disimpan.');
    }

    private function parseSchedule(string $schedule): array
    {
        $rows = [];
        $time = '(?:[01][0-9]|2[0-3])[:.][0-5][0-9]';
        foreach (preg_split('/\R/u', $schedule) as $index => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $lineNumber = $index + 1;
            if (! preg_match("/\A([^:]{1,48}):\s*($time)\s*[-–]\s*($time)\z/u", $line, $matches)) {
                throw ValidationException::withMessages(['office_hours' => "Baris {$lineNumber}: gunakan format Jumat: 08:00 - 11:30."]);
            }
            [, $day, $open, $close] = $matches;
            $open = str_replace('.', ':', $open);
            $close = str_replace('.', ':', $close);
            if ($open >= $close) {
                throw ValidationException::withMessages(['office_hours' => "Baris {$lineNumber}: jam tutup harus setelah jam buka."]);
            }
            $rows[] = ['hari' => trim($day), 'buka' => $open, 'tutup' => $close];
        }

        return $rows;
    }
}
