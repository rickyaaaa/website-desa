<x-public.layout title="Beranda" :overlay-header="true">
    <section class="home-hero" aria-labelledby="judul-beranda">
        <img class="home-hero__image" src="{{ asset('images/beranda/sepang-satelit.webp') }}"
             alt="" width="1440" height="674" fetchpriority="high">
        <div class="home-hero__content">
            <p class="home-hero__welcome ruled-heading">Selamat Datang</p>
            <h1 id="judul-beranda">Website Resmi<br>{{ $villageName }} {{ config('beranda.kabupaten') }}</h1>
            <p class="home-hero__intro">Sumber Informasi tentang Pemerintahan {{ $villageName }}</p>
            <a class="home-hero__scroll" href="#sambutan">
                <svg width="20" height="46" viewBox="0 0 20 46" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M10 1v42m-7-7 7 7 7-7" />
                </svg>
                <span>Geser<br>ke bawah</span>
            </a>
        </div>
    </section>

    <section @class(['home-welcome', 'home-welcome--without-portrait' => !$profile?->head_photo_path]) id="sambutan" aria-labelledby="judul-sambutan">
        @if ($profile?->head_photo_path)
            <img class="home-welcome__portrait" src="{{ asset('storage/'.$profile->head_photo_path) }}"
                 alt="" width="300" height="300" loading="lazy">
        @endif
        <div class="home-welcome__text">
            <h2 class="home-heading ruled-heading" id="judul-sambutan">Sambutan Kepala Desa</h2>
            @if (filled($profile?->head_name))
                <p class="home-welcome__byline">{{ $profile->head_name }}<br><span>Kepala Desa</span></p>
            @endif
            @if (filled($profile?->welcome_message))
                <blockquote>“{{ $profile->welcome_message }}”</blockquote>
            @else
                <p>Sambutan kepala desa belum tersedia.</p>
            @endif
        </div>
    </section>

    <section class="home-map" aria-labelledby="judul-peta">
        <div class="home-map__heading">
            <h2 class="home-heading ruled-heading" id="judul-peta">Peta Desa</h2>
            <p>Menampilkan peta dan titik lokasi di sekitar Desa Sepang</p>
        </div>
        <figure class="home-map__figure">
            {{-- Titik "Desa Sepang" (G39C+QHW). Ditulis di sini, bukan di config, karena cache config server tidak diperbarui saat deploy. --}}
            <iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d6000!2d120.0714902!3d-8.4805124!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2db4790131151929%3A0xcbcae599df3a09b7!2sDesa%20Sepang!5e0!3m2!1sid!2sid" title="Peta lokasi {{ $villageName }} di Google Maps"
                    loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
            <figcaption>
                <a href="https://maps.app.goo.gl/gyWFPbpYSPTeeShw8" target="_blank" rel="noopener">Buka di Google Maps</a>
            </figcaption>
        </figure>
        <div class="home-map__boundaries">
            <h3>Detail Batasan Wilayah Secara Geografis:</h3>
            <dl>
                @forelse ($boundaries as $direction => $location)
                    <div><dt>{{ $direction }}</dt><dd>{{ $location }}</dd></div>
                @empty
                    <div><dt>Batas wilayah</dt><dd>Data belum tersedia.</dd></div>
                @endforelse
            </dl>
        </div>
    </section>
</x-public.layout>
