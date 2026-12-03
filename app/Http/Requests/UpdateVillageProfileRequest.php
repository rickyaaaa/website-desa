<?php

namespace App\Http\Requests;

use App\Models\VillageProfile;
use App\Support\VillageUpload;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVillageProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return VillageProfile::yearRules($this->input('record_id')) + [
            'name' => ['required', 'string', 'max:160'],
            'head_name' => ['required', 'string', 'max:160'],
            'postal_code' => ['required', 'digits:5'],
            'address' => ['required', 'string', 'max:255'],
            'vision_mission' => ['required', 'string', 'max:3000'],
            'history' => ['required', 'string', 'max:12000'],
            'welcome_message' => ['nullable', 'string', 'max:3000'],
            'boundaries' => ['sometimes', 'array:'.implode(',', array_keys(VillageProfile::BOUNDARY_LABELS))],
            'boundaries.*' => ['nullable', 'string', 'max:160'],
            'photo' => VillageUpload::imageRules(),
            'head_photo' => VillageUpload::imageRules(),
        ];
    }

    public function messages(): array
    {
        return VillageProfile::yearMessages() + [
            'postal_code.digits' => 'Kode pos harus terdiri dari 5 angka.',
            '*.image' => 'Gunakan foto JPG atau PNG.',
            '*.mimes' => 'Gunakan foto JPG atau PNG.',
            '*.extensions' => 'Gunakan nama file dengan ekstensi JPG atau PNG.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'head_photo.max' => 'Ukuran foto maksimal 2 MB.',
            '*.required' => 'Kolom ini wajib diisi.',
            '*.max' => 'Gunakan paling banyak :max karakter.',
            'boundaries.array' => 'Isi batas wilayah untuk arah utara, selatan, timur, atau barat.',
            'boundaries.*.string' => 'Masukkan batas wilayah sebagai teks.',
        ];
    }
}
