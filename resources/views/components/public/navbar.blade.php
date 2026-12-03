@props(['overlay' => false])
@php
    $pages = ['home' => 'Home', 'profil' => 'Profil Desa', 'statistik' => 'Statistik Desa', 'apbdes' => 'APBDes', 'berita' => 'Berita', 'kontak' => 'Kontak', 'pengaduan' => 'Pengaduan'];
@endphp
<header @class(['site-header', 'site-header--overlay' => $overlay]) x-data="publicMenu" x-on:keydown.escape.window="close()">
    <div class="site-header__inner">
        <a class="village-brand" href="{{ route('home') }}" aria-label="Beranda Desa Sepang">
            <img src="{{ asset('images/beranda/lambang-manggarai-barat.png') }}" alt="" width="83" height="90">
            <span>
                <strong>{{ config('beranda.desa') }}</strong>
                <small>{{ config('beranda.kabupaten') }}</small>
            </span>
        </a>
        <button class="menu-toggle" type="button" x-ref="toggle" x-on:click="open = !open"
                aria-controls="navigasi-utama" aria-expanded="false" x-bind:aria-expanded="open.toString()">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M3 6h18M3 12h18M3 18h18" />
            </svg>
            Menu
        </button>
        <nav class="main-nav" id="navigasi-utama" aria-label="Navigasi utama" x-bind:class="{ 'is-open': open }">
            <ul>
                @foreach ($pages as $routeName => $label)
                    <li>
                        @if (Route::has($routeName))
                            <a href="{{ route($routeName) }}" @if (request()->routeIs($routeName)) aria-current="page" @elseif (request()->routeIs($routeName.'.*')) aria-current="location" @endif>{{ $label }}</a>
                        @else
                            <span title="Halaman belum tersedia">{{ $label }}<span class="sr-only"> (belum tersedia)</span></span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>
</header>
