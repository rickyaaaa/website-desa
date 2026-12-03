@props(['story'])
@php
    $photos = $story->media->where('type', 'image')->values()->map(fn ($media) => [
        'url' => asset('storage/'.$media->path), 'caption' => $media->caption ?? '',
    ])->all();
    $photoIndex = 0;
@endphp
<section class="news-gallery" aria-labelledby="news-gallery-title" x-data="newsGalleryViewer" data-photos="{{ json_encode($photos, JSON_THROW_ON_ERROR) }}">
    <h2 id="news-gallery-title">Galeri</h2>
    <div class="news-gallery__grid">
        @foreach ($story->media as $media)
            <figure>
                @if ($media->type === 'image')
                    <a class="news-gallery__photo" href="{{ asset('storage/'.$media->path) }}"
                       x-on:click.prevent="openPhoto({{ $photoIndex }}, $event.currentTarget)" aria-label="Buka foto {{ ++$photoIndex }}{{ $media->caption ? ', '.$media->caption : '' }}">
                        <img src="{{ asset('storage/'.$media->path) }}" alt="{{ $media->caption ?: 'Foto dokumentasi '.$story->title }}"
                             width="640" height="400" loading="lazy">
                    </a>
                @else
                    <video controls playsinline preload="metadata" aria-label="{{ $media->caption ?: 'Video dokumentasi '.$story->title }}">
                        <source src="{{ asset('storage/'.$media->path) }}" type="{{ $media->mime_type }}">
                        Browser Anda belum mendukung video ini. <a href="{{ asset('storage/'.$media->path) }}">Unduh video</a>
                    </video>
                @endif
                @if (filled($media->caption))<figcaption>{{ $media->caption }}</figcaption>@endif
            </figure>
        @endforeach
    </div>
    @if ($photos)
        <dialog class="news-gallery-viewer" x-ref="viewer" aria-labelledby="gallery-viewer-title"
                x-on:close="restoreFocus()" x-on:click="if ($event.target === $el) $refs.viewer.close()"
                x-on:keydown.right.prevent="step(1)" x-on:keydown.left.prevent="step(-1)">
            <header>
                <h2 id="gallery-viewer-title">Galeri Foto</h2>
                <button type="button" x-on:click="$refs.viewer.close()" autofocus>Tutup</button>
            </header>
            <img :src="photos[active]?.url" :alt="photos[active]?.caption || 'Foto dokumentasi berita'">
            <p class="news-gallery-viewer__caption" x-text="photos[active]?.caption"></p>
            <nav aria-label="Navigasi galeri foto">
                <button type="button" :disabled="photos.length < 2" x-on:click="step(-1)">Sebelumnya</button>
                <span role="status" aria-live="polite" x-text="(active + 1) + ' / ' + photos.length"></span>
                <button type="button" :disabled="photos.length < 2" x-on:click="step(1)">Berikutnya</button>
            </nav>
        </dialog>
    @endif
</section>
