<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use App\Models\NewsCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicNewsController extends Controller
{
    public function index(Request $request): View
    {
        $kategori = NewsCategory::query()->orderBy('name')->pluck('name', 'slug');
        $pilihan = $request->query('kategori');
        $aktif = is_string($pilihan) && isset($kategori[$pilihan]) ? $pilihan : null;

        $query = NewsArticle::query()->with('category')->latest('published_at')->latest('id');
        if ($aktif !== null) {
            $query->whereRelation('category', 'slug', $aktif);
        }

        return view('public.berita', [
            'artikel' => $query->paginate(10)->appends(['kategori' => $aktif]),
            'kategori' => $kategori,
            'aktif' => $aktif,
        ]);
    }

    public function show(string $slug): View|Response
    {
        $story = NewsArticle::query()->with(['category', 'media'])->where('slug', $slug)->first();
        if ($story === null) {
            return response()->view('public.berita-tidak-ditemukan', [], 404);
        }

        return view('public.berita-detail', ['story' => $story]);
    }
}
