@props(['title', 'overlayHeader' => false])
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Informasi Pemerintah Desa Sepang, Kecamatan Boleng, Kabupaten Manggarai Barat.">
    <title>{{ $title }} | Desa Sepang</title>
    <link rel="icon" href="{{ asset('images/beranda/lambang-manggarai-barat.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#konten">Langsung ke konten</a>
    <x-public.navbar :overlay="$overlayHeader" />
    <main id="konten" tabindex="-1">{{ $slot }}</main>
    <footer class="site-footer" aria-label="Desa Sepang"></footer>
</body>
</html>
