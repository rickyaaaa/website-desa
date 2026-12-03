<?php

namespace Tests\Feature;

use App\Models\NewsCategory;
use App\Models\NewsArticle;
use Database\Seeders\VillageNewsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewsModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_slug_is_unique_across_categories(): void
    {
        $first = NewsCategory::create(['slug' => 'berita-pertama', 'name' => 'Kategori Pertama']);
        $second = NewsCategory::create(['slug' => 'berita-kedua', 'name' => 'Kategori Kedua']);
        $attributes = ['slug' => 'kegiatan-desa', 'title' => 'Kegiatan Desa', 'summary' => 'Ringkasan', 'body' => 'Isi', 'published_at' => '2025-04-23'];
        $first->articles()->create($attributes);

        $this->expectException(QueryException::class);
        $second->articles()->create($attributes);
    }

    public function test_demo_news_seed_preserves_edits_and_images_when_repeated(): void
    {
        $disk = Storage::fake('public');
        $this->seed(VillageNewsSeeder::class);
        $article = NewsArticle::where('slug', 'aspal-berlubang-di-jalur-penghubung-desa')->sole();
        $article->update(['title' => 'Judul yang sudah diedit']);
        $this->seed(VillageNewsSeeder::class);

        $this->assertDatabaseCount('news', 2);
        $this->assertDatabaseCount('news_categories', 2);
        $this->assertSame('Judul yang sudah diedit', $article->fresh()->title);
        $disk->assertExists($article->image_path);
    }

    public function test_article_preserves_publication_date_and_category_in_use_cannot_be_deleted(): void
    {
        $category = NewsCategory::create(['slug' => 'infrastruktur', 'name' => 'Infrastruktur']);
        $article = $category->articles()->create([
            'slug' => 'jalan-desa', 'title' => 'Jalan Desa', 'summary' => 'Ringkasan berita',
            'body' => 'Isi berita', 'published_at' => '2025-04-23',
        ]);

        $this->assertSame('2025-04-23', $article->fresh()->published_at->toDateString());
        $this->assertTrue($article->category->is($category));

        $this->expectException(QueryException::class);
        $category->delete();
    }
}
