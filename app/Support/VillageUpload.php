<?php

namespace App\Support;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class VillageUpload
{
    public static function imageRules(): array
    {
        return ['bail', 'nullable', 'file', 'max:2048', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png'];
    }

    public static function pdfRules(): array
    {
        return ['bail', 'required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:5120',
            function (string $attribute, UploadedFile $file, Closure $fail): void {
                if (file_get_contents($file->getPathname(), false, null, 0, 5) !== '%PDF-') {
                    $fail('Dokumen harus berupa PDF.');
                }
            },
        ];
    }

    public static function storeImage(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        $extension = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            default => throw new RuntimeException('Jenis foto tidak didukung.'),
        };

        return self::store($file, $directory, $disk, $extension);
    }

    public static function storePdf(UploadedFile $file, string $directory): string
    {
        return self::store($file, $directory, 'public', 'pdf');
    }

    private static function store(UploadedFile $file, string $directory, string $disk, string $extension): string
    {
        $path = Storage::disk($disk)->putFileAs($directory, $file, Str::uuid().'.'.$extension);
        if ($path === false) {
            throw new RuntimeException('File tidak dapat disimpan.');
        }

        return $path;
    }
}
