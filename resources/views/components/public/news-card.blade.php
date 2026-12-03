@props(['story', 'eager' => false])

<article {{ $attributes->class('news-story') }}>
    <div class="news-story__category">
        @if (in_array($story->category->slug, ['infrastruktur', 'pendidikan'], true))
            <img src="{{ asset('images/berita/'.$story->category->slug.'.png') }}" alt="" width="68" height="64">
        @endif
        {{ $story->category->name }}
    </div>
    <h2><a href="{{ route('berita.show', $story->slug) }}">{{ $story->title }}</a></h2>
    @if ($story->image_path)
        <img class="news-story__photo" src="{{ asset('storage/'.$story->image_path) }}" alt="{{ $story->image_alt }}" width="314" height="236"
             @if ($eager) fetchpriority="high" @else loading="lazy" @endif>
    @else
        <span class="news-story__photo news-story__photo--empty">Gambar belum tersedia</span>
    @endif
    <p>{{ $story->summary }}</p>
    <time datetime="{{ $story->published_at->toDateString() }}">{{ $story->published_at->locale('id')->isoFormat('D MMMM YYYY') }}</time>
</article>
