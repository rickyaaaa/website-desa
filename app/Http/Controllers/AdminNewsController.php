<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveNewsArticleRequest;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Support\VillageUpload;
use App\Support\NewsGallery;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AdminNewsController extends Controller
{
    public function index(Request $request): View
    {
        return $this->listing($request);
    }

    public function create(Request $request): View
    {
        return $this->listing($request, new NewsArticle);
    }

    public function edit(Request $request, NewsArticle $article): View
    {
        return $this->listing($request, $article);
    }

    public function store(SaveNewsArticleRequest $request): RedirectResponse
    {
        $this->save($request);

        return to_route('admin.berita')->with('news_status', 'Berita berhasil ditambahkan.');
    }

    public function update(SaveNewsArticleRequest $request, NewsArticle $article): RedirectResponse
    {
        $this->save($request, $article);

        return to_route('admin.berita')->with('news_status', 'Berita berhasil diperbarui.');
    }

    public function destroy(Request $request, NewsGallery $gallery): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:15'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ], ['ids.required' => 'Pilih berita yang ingin dihapus.']);

        $deleted = DB::transaction(function () use ($data) {
            $articles = NewsArticle::with('media')->whereKey($data['ids'])->orderBy('id')->lockForUpdate()->get();
            foreach ($articles as $article) {
                $article->delete();
            }

            return $articles;
        });
        foreach ($deleted as $article) {
            $this->deleteUpload($article->image_path);
            $gallery->deleteFiles($article->media->pluck('path')->all());
        }

        return to_route('admin.berita')->with('news_status', $deleted->isEmpty()
            ? 'Berita pilihan sudah tidak tersedia.'
            : $deleted->count().' berita berhasil dihapus.');
    }

    private function listing(Request $request, ?NewsArticle $article = null): View
    {
        $input = $request->query('q');
        $search = is_string($input) ? mb_substr(trim($input), 0, 100) : '';
        $query = NewsArticle::with('category')->latest('published_at')->latest('id');
        if ($search !== '') {
            $pattern = '%'.strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function ($matches) use ($pattern, $search) {
                $matches->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('category', fn ($category) => $category->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]));
                if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $search)) {
                    $matches->orWhereDate('published_at', $search);
                }
            });
        }

        return view('admin.berita', [
            'articles' => $query->paginate(15)->appends(['q' => $search === '' ? null : $search]),
            'categories' => NewsCategory::orderBy('name')->get(),
            'editing' => $article?->load('media'),
            'search' => $search,
        ]);
    }

    private function save(SaveNewsArticleRequest $request, ?NewsArticle $article = null): void
    {
        $data = $request->safe()->except(['image', 'gallery', 'removed_media']);
        $data['summary'] = Str::limit(Str::squish($data['body']), 180);
        $gallery = new NewsGallery;
        $items = $request->validated('gallery', []);
        $removed = $request->validated('removed_media', []);
        $uploads = $gallery->stage($items);
        $path = null;
        if ($request->hasFile('image')) {
            try {
                $path = VillageUpload::storeImage($request->file('image'), 'berita/unggahan');
            } catch (Throwable $exception) {
                $gallery->deleteFiles(array_column($uploads, 'path'));
                report($exception);
                throw ValidationException::withMessages(['image' => 'Gambar gagal disimpan. Coba unggah lagi.']);
            }
            $data['image_path'] = $path;
            $data['image_alt'] = $data['title'];
        }

        try {
            [$previous, $removedPaths] = DB::transaction(function () use ($article, $data, $gallery, $items, $removed, $uploads) {
                if ($article === null) {
                    $current = $this->createArticle($data);
                    return [null, $gallery->sync($current, $items, $removed, $uploads)];
                }
                $current = NewsArticle::lockForUpdate()->findOrFail($article->id);
                $previous = $current->image_path;
                if ($current->body === $data['body']) {
                    unset($data['summary']);
                }
                $current->update($data);

                return [$previous, $gallery->sync($current, $items, $removed, $uploads)];
            });
        } catch (Throwable $exception) {
            $this->deleteUpload($path);
            $gallery->deleteFiles(array_column($uploads, 'path'));
            throw $exception;
        }

        if ($path !== null) {
            $this->deleteUpload($previous);
        }
        $gallery->deleteFiles($removedPaths);
    }

    private function createArticle(array $data): NewsArticle
    {
        $slug = Str::limit(Str::slug($data['title']), 200, '') ?: 'berita';
        try {
            return NewsArticle::create($data + ['slug' => $slug]);
        } catch (UniqueConstraintViolationException) {
            return NewsArticle::create($data + ['slug' => $slug.'-'.Str::lower(Str::random(10))]);
        }
    }

    private function deleteUpload(?string $path): void
    {
        if ($path !== null && preg_match('~\Aberita/unggahan/[a-f0-9-]+\.(?:jpg|png)\z~', $path)) {
            try {
                if (! Storage::disk('public')->delete($path)) {
                    report(new RuntimeException('Gambar berita gagal dihapus: '.$path));
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
