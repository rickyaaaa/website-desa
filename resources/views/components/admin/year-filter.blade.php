@props([
    'years',
    'selected' => null,
    'route',
    'addUrl' => null,
    'adding' => false,
    'copiedFrom' => null,
    'id' => 'filter-tahun',
])
{{-- Pemilih tahun data (referensi UI: dropdown tahun di atas konten). Memilih tahun langsung memuat data tahun itu. --}}
<div {{ $attributes->class('admin-year-filter') }}>
    @if ($years->isEmpty())
        <p class="admin-year-filter__status" role="status">Belum ada data. Tambahkan data tahun ini.</p>
    @else
        <form class="admin-year-filter__form" method="get" action="{{ route($route) }}" x-data>
            <label for="{{ $id }}">Tahun data</label>
            <div class="admin-year-filter__control">
                <select id="{{ $id }}" class="admin-input" name="tahun" x-on:change="$el.form.submit()">
                    @if ($adding)<option value="" selected disabled>Tahun baru</option>@endif
                    @foreach ($years as $year)
                        <option value="{{ $year }}" @selected(! $adding && $selected === $year)>{{ $year }}</option>
                    @endforeach
                </select>
                <noscript><button class="admin-button" type="submit">Tampilkan</button></noscript>
            </div>
        </form>
        <div class="admin-year-filter__status">
            @if ($adding)
                <p role="status">Menambahkan data tahun baru{{ $copiedFrom ? ', isian awal disalin dari tahun '.$copiedFrom : '' }}.</p>
                <a class="admin-complaints__link" href="{{ route($route) }}">Batal</a>
            @else
                <p role="status">Menampilkan data tahun <strong>{{ $selected }}</strong></p>
                @if ($addUrl)<a class="admin-complaints__link" href="{{ $addUrl }}">Tambah tahun</a>@endif
            @endif
        </div>
    @endif
</div>
