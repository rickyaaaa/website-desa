@props(['route', 'year', 'archived' => false, 'correcting' => false])
{{-- Penanda data arsip. Mode koreksi dibuka lewat ?koreksi=1 setelah konfirmasi. --}}
@if ($archived)
    <div {{ $attributes->class(['admin-archive', 'admin-archive--correcting' => $correcting]) }}>
        @if ($correcting)
            <p><strong>Mode koreksi data tahun {{ $year }}.</strong> Ubah hanya bila ada data yang salah.</p>
            <a class="admin-complaints__link" href="{{ route($route, ['tahun' => $year]) }}">Selesai koreksi</a>
        @else
            <p>Data tahun {{ $year }} sudah menjadi arsip dan hanya bisa dilihat.</p>
            <a class="admin-complaints__link" href="{{ route($route, ['tahun' => $year, 'koreksi' => 1]) }}" x-data
               x-on:click="confirm('Buka data arsip tahun {{ $year }} untuk dikoreksi?') || $event.preventDefault()">Koreksi data arsip</a>
        @endif
    </div>
@endif
@error('arsip')<p class="admin-form-error" role="alert">{{ $message }}</p>@enderror
