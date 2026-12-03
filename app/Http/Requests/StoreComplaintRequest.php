<?php

namespace App\Http\Requests;

use App\Enums\ComplaintCategory;
use App\Support\VillageUpload;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'telepon' => ['bail', 'required', 'string', 'max:24', 'regex:/\A\+?[0-9][0-9 ()-]*\z/',
                function (string $attribute, string $value, Closure $fail): void {
                    $digits = strlen(preg_replace('/[^0-9]/', '', $value));
                    if ($digits < 8 || $digits > 15) {
                        $fail('Masukkan nomor telepon berisi 8 sampai 15 angka.');
                    }
                },
            ],
            'kategori' => ['required', Rule::in(array_column(ComplaintCategory::cases(), 'value'))],
            'keluhan' => ['required', 'string', 'max:2000'],
            'foto' => VillageUpload::imageRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Isi nama Anda.',
            'email.required' => 'Isi alamat email Anda.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'telepon.required' => 'Isi nomor telepon Anda.',
            'telepon.regex' => 'Masukkan nomor telepon berisi 8 sampai 15 angka.',
            'kategori.required' => 'Pilih kategori pengaduan.',
            'kategori.in' => 'Pilih kategori pengaduan yang tersedia.',
            'keluhan.required' => 'Tulis keluhan yang ingin Anda sampaikan.',
            'foto.file' => 'Foto tidak dapat dibaca.',
            'foto.image' => 'Gunakan foto berformat JPG atau PNG.',
            'foto.mimes' => 'Gunakan foto berformat JPG atau PNG.',
            'foto.extensions' => 'Nama foto harus berakhiran .jpg, .jpeg, atau .png.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Periksa ukuran foto dan coba lagi.',
            '*.string' => 'Gunakan teks untuk mengisi kolom ini.',
            '*.max' => 'Gunakan paling banyak :max karakter.',
        ];
    }
}
