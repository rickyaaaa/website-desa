<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use App\Models\NewsCategory;
use Database\Seeders\NewsCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_search_edit_and_delete_news_with_an_image(): void
    {
        Storage::fake('public');
        $this->seed(NewsCategorySeeder::class);
        $this->signInAdmin();
        $this->withoutVite();
        $category = NewsCategory::where('slug', 'infrastruktur')->firstOrFail();
        $data = [
            'published_at' => '2026-11-18', 'news_category_id' => $category->id,
            'title' => 'Jembatan & jalan desa', 'body' => 'Warga ikut memperbaiki jalan menuju jembatan.',
        ];

        $this->get('/admin/berita/create')->assertOk()->assertSeeText('Kategori Berita');
        $this->post('/admin/berita', $data + ['image' => UploadedFile::fake()->image('jembatan.png')])
            ->assertRedirect('/admin/berita')->assertSessionHasNoErrors();
        $this->post('/admin/berita', $data)->assertRedirect('/admin/berita')->assertSessionHasNoErrors();
        $article = NewsArticle::where('slug', 'jembatan-jalan-desa')->firstOrFail();
        $oldPath = $article->image_path;
        Storage::disk('public')->assertExists($oldPath);
        $this->assertCount(2, NewsArticle::all()->pluck('slug')->unique());
        $this->get('/berita/'.$article->slug)->assertOk()->assertSeeText($data['title']);
        $this->get('/admin/berita?q=INFRASTRUKTUR')->assertOk()->assertSeeText($data['title']);
        $this->get('/admin/berita?q=2026-11-18')->assertOk()->assertSeeText($data['title']);
        $this->get('/admin/berita?q=%25')->assertOk()->assertSeeText('Tidak ada berita yang cocok.');

        $this->get('/admin/berita/'.$article->id.'/edit')->assertOk()->assertSeeText('Edit Berita');
        $this->put('/admin/berita/'.$article->id, array_replace($data, [
            'title' => 'Jembatan desa siap digunakan', 'image' => UploadedFile::fake()->image('selesai.jpg'),
        ]))->assertRedirect('/admin/berita')->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($oldPath);
        $newPath = $article->fresh()->image_path;
        Storage::disk('public')->assertExists($newPath);
        $this->get('/berita/'.$article->slug)->assertOk()->assertSeeText('Jembatan desa siap digunakan');

        $this->delete('/admin/berita', ['ids' => [$article->id]])->assertRedirect('/admin/berita');
        $this->get('/berita/'.$article->slug)->assertNotFound();
        Storage::disk('public')->assertMissing($newPath);
        $this->assertDatabaseCount('news', 1);
    }

    public function test_news_write_routes_require_login_and_validate_edits(): void
    {
        $this->post('/admin/berita')->assertRedirect('/admin/login');
        $this->delete('/admin/berita', ['ids' => [1]])->assertRedirect('/admin/login');
        $this->signInAdmin();
        $this->from('/admin/berita/create')->post('/admin/berita', [
            'published_at' => '2026-02-30', 'news_category_id' => 9999,
            'title' => '  ', 'body' => 'Isi berita', 'image' => UploadedFile::fake()->create('dokumen.pdf'),
        ])->assertRedirect('/admin/berita/create')->assertSessionHasErrors(['published_at', 'news_category_id', 'title', 'image']);
        $this->assertDatabaseCount('news', 0);
    }
}
