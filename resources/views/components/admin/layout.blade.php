@props(['title'])
@php
    $pages = ['dashboard' => 'Dashboard', 'beranda' => 'Beranda', 'profil' => 'Profil', 'statistik' => 'Statistik', 'apbdes' => 'APBDES', 'berita' => 'Berita', 'kontak' => 'Kontak', 'pengaduan' => 'Pengaduan'];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | Admin Desa Sepang</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#konten">Langsung ke konten</a>
    <div class="admin-shell" x-data="adminMenu" x-bind:class="{ 'admin-shell--menu-open': open }" x-on:keydown.escape.window="close()">
        <header class="admin-topbar">
            <button class="admin-topbar__toggle" type="button" x-ref="toggle" x-on:click="open = !open"
                    aria-controls="navigasi-admin" aria-expanded="false" x-bind:aria-expanded="open.toString()">
                <span aria-hidden="true">☰</span><span class="sr-only">Menu admin</span>
            </button>
            <div class="admin-topbar__account">
                <a class="admin-topbar__name" href="{{ route('admin.akun') }}" title="Pengaturan akun" @if (request()->routeIs('admin.akun')) aria-current="page" @endif>{{ auth()->user()?->name ?? 'Admin Desa Sepang' }}</a>
                <span class="admin-topbar__avatar" aria-hidden="true"></span>
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="admin-topbar__logout" type="submit">Keluar</button>
                </form>
            </div>
        </header>
        <aside class="admin-sidebar" id="navigasi-admin">
            <div class="admin-sidebar__brand">
                <img src="{{ asset('images/admin/lambang-manggarai-barat.webp') }}" width="138" height="156" alt="">
                <p>Kabupaten Manggarai Barat<br>Kecamatan Boleng<br>Desa Sepang</p>
            </div>
            <nav aria-label="Navigasi admin">
                <ul>
                    @foreach ($pages as $name => $label)
                        @php($route = 'admin.'.$name)
                        <li>
                            @if (Route::has($route))
                                <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @elseif (request()->routeIs($route.'.*')) aria-current="location" @endif>
                                    <img src="{{ asset('images/admin/'.$name.'.png') }}" width="44" height="44" alt="">{{ $label }}
                                </a>
                            @else
                                <span><img src="{{ asset('images/admin/'.$name.'.png') }}" width="44" height="44" alt="">{{ $label }}<span class="sr-only"> (belum tersedia)</span></span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
        </aside>
        <main class="admin-main" id="konten" tabindex="-1">{{ $slot }}</main>
    </div>
</body>
</html>
