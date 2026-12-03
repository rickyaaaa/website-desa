<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\NewsMedia;
use App\Support\NewsGallery;
use Database\Seeders\NewsCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Validation\ValidationException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class NewsGalleryTest extends TestCase
{
    use RefreshDatabase;

    private function articleData(): array
    {
        $this->seed(NewsCategorySeeder::class);

        return [
            'title' => 'Kegiatan desa', 'body' => 'Dokumentasi kegiatan desa.',
            'published_at' => '2026-11-19', 'news_category_id' => NewsCategory::firstOrFail()->id,
        ];
    }

    private function video(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('kegiatan.webm', hex2bin('1a45dfa39f4286810142f7810142f2810442f381084282847765626d4287810242858102'));
    }

    public function test_gallery_can_be_created_reordered_captioned_deleted_and_opened_publicly(): void
    {
        $disk = Storage::fake('public');
        $this->signInAdmin();
        $data = $this->articleData();
        $this->post('/admin/berita', $data + [
            'image' => UploadedFile::fake()->image('sampul.jpg'),
            'gallery' => [
                ['file' => UploadedFile::fake()->image('satu.png'), 'caption' => 'Foto satu'],
                ['file' => $this->video(), 'caption' => 'Video kegiatan'],
                ['file' => UploadedFile::fake()->image('dua.webp'), 'caption' => 'Foto dua'],
            ],
        ])->assertRedirect('/admin/berita')->assertSessionHasNoErrors();

        $article = NewsArticle::with('media')->sole();
        $this->assertSame(['image', 'video', 'image'], $article->media->pluck('type')->all());
        $this->assertSame([0, 1, 2], $article->media->pluck('position')->all());
        foreach ($article->media as $media) $disk->assertExists($media->path);
        $this->withoutVite()->get('/berita/'.$article->slug)->assertOk()->assertSeeText('Galeri')
            ->assertSeeText('Video kegiatan')->assertSee($article->image_path)->assertSee('video/webm');
        $this->get('/admin/berita/'.$article->id.'/edit')->assertOk()->assertSeeText('Galeri Foto dan Video');

        [$first, $video, $second] = $article->media->all();
        $this->put('/admin/berita/'.$article->id, $data + [
            'gallery' => [
                ['id' => $second->id, 'caption' => 'Foto kedua di urutan pertama'],
                ['file' => UploadedFile::fake()->image('baru.jpg'), 'caption' => 'Tambahan'],
                ['id' => $video->id, 'caption' => 'Video terbaru'],
            ],
            'removed_media' => [$first->id],
        ])->assertRedirect('/admin/berita')->assertSessionHasNoErrors();

        $gallery = $article->fresh()->media;
        $this->assertSame(['Foto kedua di urutan pertama', 'Tambahan', 'Video terbaru'], $gallery->pluck('caption')->all());
        $this->assertSame([0, 1, 2], $gallery->pluck('position')->all());
        $disk->assertMissing($first->path);
        $disk->assertExists($article->image_path);
        $this->put('/admin/berita/'.$article->id, $data)->assertSessionHasNoErrors();
        $this->assertSame($gallery->pluck('id')->all(), $article->fresh()->media->pluck('id')->all());

        $this->delete('/admin/berita', ['ids' => [$article->id]])->assertRedirect('/admin/berita');
        foreach ($gallery as $media) $disk->assertMissing($media->path);
        $disk->assertMissing($article->image_path);
        $this->assertDatabaseCount('news_media', 0);
    }

    public function test_gallery_rejects_invalid_files_foreign_media_and_unauthenticated_changes(): void
    {
        $disk = Storage::fake('public');
        $data = $this->articleData();
        $this->post('/admin/berita', $data)->assertRedirect('/admin/login');
        $this->signInAdmin();
        $this->post('/admin/berita', $data + ['gallery' => [['file' => UploadedFile::fake()->image('besar.jpg')->size(2049)]]])
            ->assertSessionHasErrors('gallery.0.file');
        $this->post('/admin/berita', $data + ['gallery' => [['file' => UploadedFile::fake()->create('besar.webm', 20481, 'video/webm')]]])
            ->assertSessionHasErrors('gallery.0.file');
        $this->post('/admin/berita', $data + ['gallery' => [['file' => UploadedFile::fake()->createWithContent('palsu.mp4', '<?php echo 1;')]]])
            ->assertSessionHasErrors('gallery.0.file');
        $this->post('/admin/berita', $data + ['gallery' => [['caption' => 'Tanpa file']]])
            ->assertSessionHasErrors('gallery.0.file');
        $this->assertDatabaseCount('news', 0);
        $this->assertSame([], $disk->allFiles());

        $this->post('/admin/berita', $data + ['gallery' => [['file' => UploadedFile::fake()->image('asli.png')]]])->assertSessionHasNoErrors();
        $first = NewsArticle::sole();
        $media = $first->media->sole();
        $this->post('/admin/berita', array_replace($data, ['title' => 'Berita lain']))->assertSessionHasNoErrors();
        $other = NewsArticle::latest('id')->first();
        $this->put('/admin/berita/'.$other->id, $data + ['gallery' => [['id' => $media->id]]])
            ->assertSessionHasErrors('gallery.0.id');
        $this->put('/admin/berita/'.$other->id, $data + ['removed_media' => [$media->id]])
            ->assertSessionHasErrors('removed_media.0');
        $disk->assertExists($media->path);
    }

    public function test_failed_database_write_rolls_back_article_and_removes_staged_files(): void
    {
        $disk = Storage::fake('public');
        $this->signInAdmin();
        $data = $this->articleData();
        Event::listen('eloquent.creating: '.NewsMedia::class, function () {
            throw new RuntimeException('Simulasi kegagalan penyimpanan media.');
        });
        try {
            $this->post('/admin/berita', $data + [
                'image' => UploadedFile::fake()->image('sampul.png'),
                'gallery' => [['file' => UploadedFile::fake()->image('foto.png')]],
            ])->assertStatus(500);
        } finally {
            Event::forget('eloquent.creating: '.NewsMedia::class);
        }
        $this->assertDatabaseCount('news', 0);
        $this->assertDatabaseCount('news_media', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_failure_on_second_upload_removes_the_first_staged_file(): void
    {
        $disk = Storage::fake('public');
        $adapter = Mockery::mock(FilesystemAdapter::class);
        $count = 0;
        $adapter->shouldReceive('putFileAs')->andReturnUsing(function ($directory, $file, $name) use ($disk, &$count) {
            return ++$count === 1 ? $disk->putFileAs($directory, $file, $name) : false;
        });
        $adapter->shouldReceive('delete')->andReturnUsing(fn ($path) => $disk->delete($path));
        Storage::shouldReceive('disk')->with('public')->andReturn($adapter);

        try {
            (new NewsGallery)->stage([
                ['file' => UploadedFile::fake()->image('satu.png')],
                ['file' => UploadedFile::fake()->image('dua.png')],
            ]);
            $this->fail('Unggahan kedua seharusnya gagal.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('gallery', $exception->errors());
        }
        $this->assertSame([], $disk->allFiles());
    }

    public function test_failed_edit_keeps_the_previous_article_gallery_and_files(): void
    {
        $disk = Storage::fake('public');
        $this->signInAdmin();
        $data = $this->articleData();
        $this->post('/admin/berita', $data + [
            'gallery' => [
                ['file' => UploadedFile::fake()->image('lama.png'), 'caption' => 'Semula'],
                ['file' => UploadedFile::fake()->image('hapus.png'), 'caption' => 'Masih ada'],
            ],
        ])->assertSessionHasNoErrors();
        $article = NewsArticle::sole();
        [$first, $second] = $article->media->all();
        Event::listen('eloquent.creating: '.NewsMedia::class, function () {
            throw new RuntimeException('Simulasi galeri gagal ditambah.');
        });
        try {
            $this->put('/admin/berita/'.$article->id, array_replace($data, [
                'title' => 'Perubahan gagal', 'removed_media' => [$second->id],
                'gallery' => [
                    ['id' => $first->id, 'caption' => 'Perubahan gagal'],
                    ['file' => UploadedFile::fake()->image('baru.png')],
                ],
            ]))->assertStatus(500);
        } finally {
            Event::forget('eloquent.creating: '.NewsMedia::class);
        }
        $this->assertSame($data['title'], $article->fresh()->title);
        $this->assertSame(['Semula', 'Masih ada'], $article->fresh()->media->pluck('caption')->all());
        $this->assertEqualsCanonicalizing([$first->path, $second->path], $disk->allFiles());
    }
}
