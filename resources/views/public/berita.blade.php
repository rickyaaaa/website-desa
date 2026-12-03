<x-public.layout title="Berita Desa">
    <div class="news-page">
        <header class="public-page-heading">
            <h1>Berita Desa</h1>
        </header>
        <nav class="news-filters" aria-label="Kategori berita">
            <a href="{{ route('berita') }}" @if ($aktif === null) aria-current="page" @endif>Semua</a>
            @foreach ($kategori as $key => $label)
                <a href="{{ route('berita', ['kategori' => $key]) }}" @if ($aktif === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="news-list">
            @forelse ($artikel as $item)
                <x-public.news-card :story="$item" :eager="$loop->first" />
            @empty
                <div class="news-list__empty">
                    <p>{{ $aktif === null ? 'Belum ada berita desa.' : 'Belum ada berita dalam kategori '.$kategori[$aktif].'.' }}</p>
                    @if ($aktif !== null)
                        <a class="news-detail__back" href="{{ route('berita') }}">Lihat semua berita</a>
                    @endif
                </div>
            @endforelse
        </div>
        {{ $artikel->links('components.pagination') }}
    </div>
</x-public.layout>
