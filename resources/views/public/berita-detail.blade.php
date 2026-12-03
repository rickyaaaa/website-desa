<x-public.layout :title="$story->title">
    <article class="news-detail">
        <a class="news-detail__back" href="{{ route('berita') }}">‹ Kembali ke Berita Desa</a>
        <header>
            <p class="news-detail__meta">
                <strong>{{ $story->category->name }}</strong>
                <time datetime="{{ $story->published_at->toDateString() }}">{{ $story->published_at->locale('id')->isoFormat('D MMMM YYYY') }}</time>
            </p>
            <h1>{{ $story->title }}</h1>
        </header>
        @if ($story->image_path)
            <img src="{{ asset('storage/'.$story->image_path) }}" alt="{{ $story->image_alt }}" width="314" height="236" fetchpriority="high">
        @endif
        <div class="news-detail__body">
            @if ($story->summary !== \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($story->body), 180))
                <p>{{ $story->summary }}</p>
            @endif
            @foreach (preg_split('/\R\s*\R/u', trim($story->body), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $paragraph)
                <p class="news-detail__paragraph">{{ $paragraph }}</p>
            @endforeach
        </div>
        @if ($story->media->isNotEmpty())
            <x-public.news-gallery :story="$story" />
        @endif
    </article>
</x-public.layout>
