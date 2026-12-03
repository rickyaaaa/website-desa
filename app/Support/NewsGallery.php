<?php

namespace App\Support;

use App\Models\NewsArticle;
use App\Rules\NewsGalleryFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class NewsGallery
{
    public function stage(array $items): array
    {
        $uploads = [];
        try {
            foreach ($items as $index => $item) {
                if (! isset($item['file'])) {
                    continue;
                }
                $file = $item['file'];
                $mime = $file->getMimeType();
                $extension = NewsGalleryFile::TYPES[$mime][0];
                $path = Storage::disk('public')->putFileAs('berita/galeri', $file, Str::uuid().'.'.$extension);
                if ($path === false) {
                    throw new RuntimeException('Media gagal disimpan.');
                }
                $uploads[$index] = [
                    'path' => $path,
                    'type' => str_starts_with($mime, 'image/') ? 'image' : 'video',
                    'mime_type' => $mime,
                    'original_name' => Str::limit(basename($file->getClientOriginalName()), 250, ''),
                ];
            }
        } catch (Throwable $exception) {
            $this->deleteFiles(array_column($uploads, 'path'));
            report($exception);
            throw ValidationException::withMessages(['gallery' => 'Media gagal diunggah. Pilih ulang file dan coba simpan lagi.']);
        }

        return $uploads;
    }

    public function sync(NewsArticle $article, array $items, array $removed, array $uploads): array
    {
        $existing = $article->media()->lockForUpdate()->get()->keyBy('id');
        $referenced = array_merge(array_filter(array_column($items, 'id')), $removed);
        foreach ($referenced as $id) {
            if (! $existing->has($id)) {
                throw ValidationException::withMessages(['gallery' => 'Galeri telah berubah. Muat ulang halaman dan coba lagi.']);
            }
        }

        $paths = [];
        foreach ($removed as $id) {
            $media = $existing->pull($id);
            $paths[] = $media->path;
            $media->delete();
        }

        $position = 0;
        foreach ($items as $index => $item) {
            $attributes = ['caption' => $item['caption'] ?? null, 'position' => $position++];
            if (isset($item['id'])) {
                $existing->pull($item['id'])->update($attributes);
            } else {
                $article->media()->create($attributes + $uploads[$index]);
            }
        }
        foreach ($existing as $media) {
            $media->update(['position' => $position++]);
        }

        return $paths;
    }

    public function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (! is_string($path) || ! preg_match('~\Aberita/galeri/[a-f0-9-]{36}\.(?:jpg|png|webp|mp4|webm)\z~', $path)) {
                continue;
            }
            try {
                if (! Storage::disk('public')->delete($path)) {
                    report(new RuntimeException('File galeri gagal dihapus: '.$path));
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
