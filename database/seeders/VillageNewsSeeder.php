<?php

namespace Database\Seeders;

use App\Models\NewsArticle;
use App\Models\NewsCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class VillageNewsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(NewsCategorySeeder::class);
        $categories = NewsCategory::all()->keyBy('slug');

        foreach (array_reverse(config('berita.artikel'), true) as $slug => $story) {
            if (NewsArticle::where('slug', $slug)->exists()) {
                continue;
            }

            $path = 'berita/contoh/'.$story['gambar'];
            $disk = Storage::disk('public');
            if (! $disk->put($path, File::get(public_path('images/berita/'.$story['gambar'])))) {
                throw new RuntimeException('Gambar berita contoh tidak dapat disimpan.');
            }

            $categories[$story['kategori']]->articles()->create([
                'slug' => $slug,
                'title' => $story['judul'],
                'summary' => $story['ringkasan'],
                'body' => implode("\n\n", $story['isi']),
                'image_path' => $path,
                'image_alt' => $story['alt'],
                'published_at' => $story['tanggal'],
            ]);
        }
    }
}
