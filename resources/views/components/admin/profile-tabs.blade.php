{{-- Dua halaman di menu Profil: data per tahun dan struktur organisasi. --}}
<nav class="admin-tabs" aria-label="Bagian profil desa">
    @foreach (['admin.profil' => 'Data Profil', 'admin.profil.struktur' => 'Struktur Organisasi'] as $route => $label)
        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
