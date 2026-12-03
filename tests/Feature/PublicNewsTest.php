<?php

namespace Tests\Feature;

use App\Models\NewsCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_archive_and_filter_have_contextual_messages(): void
    {
        NewsCategory::create(['slug' => 'pendidikan', 'name' => 'Pendidikan']);
        $this->withoutVite()->get('/berita')->assertOk()->assertSeeText('Belum ada berita desa.');
        $this->get('/berita?kategori=pendidikan')->assertOk()
            ->assertSeeText('Belum ada berita dalam kategori Pendidikan.')
            ->assertSeeText('Lihat semua berita');
    }

    public function test_missing_article_retains_a_404_and_links_back_to_the_archive(): void
    {
        $this->withoutVite()->get('/berita/contoh-tidak-terdaftar')->assertNotFound()
            ->assertSeeText('Berita tidak ditemukan')
            ->assertSeeText('Kembali ke Berita Desa');
    }

    public function test_detail_resolves_database_slug_and_escapes_the_stored_body(): void
    {
        $category = NewsCategory::create(['slug' => 'kegiatan', 'name' => 'Kegiatan Desa']);
        $category->articles()->create([
            'slug' => 'berita-dari-database', 'title' => 'Berita dari database', 'summary' => 'Ringkasan baru',
            'body' => "Paragraf pertama.\n\n<script>alert(1)</script>", 'published_at' => '2025-04-23',
        ]);

        $this->withoutVite()->get('/berita/berita-dari-database')->assertOk()
            ->assertSeeTextInOrder(['Kegiatan Desa', '23 April 2025', 'Berita dari database', 'Ringkasan baru', 'Paragraf pertama.'])
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_archive_places_newer_stories_first_regardless_of_fixture_order(): void
    {
        $category = NewsCategory::create(['slug' => 'infrastruktur', 'name' => 'Infrastruktur']);
        foreach ([['lama', 'Berita lama', '2025-04-13'], ['terbaru', 'Berita terbaru', '2025-05-04'], ['tengah', 'Berita berikutnya', '2025-04-30']] as [$slug, $title, $date]) {
            $category->articles()->create(['slug' => $slug, 'title' => $title, 'published_at' => $date, 'summary' => 'Ringkasan', 'body' => 'Isi']);
        }

        $this->withoutVite()->get('/berita?kategori=infrastruktur')
            ->assertOk()
            ->assertSeeTextInOrder(['Berita terbaru', 'Berita berikutnya', 'Berita lama']);
    }

    public function test_archive_filters_and_keeps_the_category_when_paging(): void
    {
        $category = NewsCategory::create(['slug' => 'pendidikan', 'name' => 'Pendidikan']);
        for ($i = 1; $i <= 11; $i++) {
            $category->articles()->create(['slug' => "berita-$i", 'title' => "Judul $i", 'published_at' => '2025-04-15', 'summary' => 'Ringkasan', 'body' => 'Isi']);
        }

        $this->withoutVite()->get('/berita?kategori=pendidikan')->assertOk()
            ->assertSeeText('Halaman 1 dari 2')->assertSee('kategori=pendidikan&amp;page=2', false);
        $this->get('/berita?kategori=pendidikan&page=2')->assertOk()->assertSeeText('Judul 1')->assertDontSeeText('Judul 11');
    }
}
