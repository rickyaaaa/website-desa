<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class NewsGalleryFile implements ValidationRule
{
    public const TYPES = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'video/mp4' => ['mp4'],
        'video/webm' => ['webm'],
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Unggahan gagal. Pilih ulang file galeri.');
            return;
        }

        $mime = $value->getMimeType();
        $extensions = self::TYPES[$mime] ?? [];
        if (! in_array(strtolower($value->getClientOriginalExtension()), $extensions, true)) {
            $fail('Galeri mendukung foto JPG, PNG, WebP serta video MP4 dan WebM.');
            return;
        }

        if (str_starts_with($mime, 'image/')) {
            if ($value->getSize() > 2 * 1024 * 1024) {
                $fail('Ukuran foto galeri maksimal 2 MB.');
            } elseif (@getimagesize($value->getPathname()) === false) {
                $fail('Foto galeri tidak dapat dibaca. Pilih foto yang valid.');
            }
        } elseif ($value->getSize() > 20 * 1024 * 1024) {
            $fail('Ukuran video galeri maksimal 20 MB.');
        }
    }
}
