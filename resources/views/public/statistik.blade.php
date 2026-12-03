<x-public.layout title="Statistik Desa">
    <div class="public-statistics" @if ($values) data-statistics="{{ json_encode($values, JSON_THROW_ON_ERROR) }}" @endif>
        <header class="public-page-heading"><h1>Statistik Desa</h1></header>
        @if ($values)
            @php
                $format = static fn ($value) => $value === null ? '—' : number_format($value, 0, ',', '.');
                $area = $values['luas'] === null ? '—' : rtrim(rtrim(number_format($values['luas'], 2, ',', '.'), '0'), ',');
                $gender = $groups['Jenis Kelamin'];
                $ages = $groups['Kategori Usia'];
            @endphp
            <p class="admin-form-error" role="status" data-statistics-status></p>
            <div class="public-statistics__overview">
                <section class="public-statistics__panel" aria-labelledby="wilayah">
                    <h2 id="wilayah">Wilayah Desa</h2>
                    <dl class="public-statistics__figures">
                        <div><dt>Luas Wilayah</dt><dd>{{ $area }} <span>ha</span></dd></div>
                        <div><dt>Jumlah Dusun</dt><dd>{{ $format($values['dusun']) }}</dd></div>
                        <div><dt>Rukun Tetangga (RT)</dt><dd>{{ $format($values['rt']) }}</dd></div>
                        <div><dt>Rukun Warga (RW)</dt><dd>{{ $format($values['rw']) }}</dd></div>
                    </dl>
                </section>
                <section class="public-statistics__panel" aria-labelledby="jenis-kelamin">
                    <h2 id="jenis-kelamin">Penduduk Berdasarkan Jenis Kelamin</h2>
                    <div class="public-statistics__canvas">
                        <canvas aria-hidden="true" data-fields="{{ json_encode($gender, JSON_THROW_ON_ERROR) }}" data-chart-type="pie"></canvas>
                    </div>
                    <dl class="public-statistics__figures">
                        @foreach ($gender as $key => $label)
                            <div><dt>{{ $label }}</dt><dd>{{ $format($values[$key]) }}</dd></div>
                        @endforeach
                    </dl>
                </section>
            </div>
            <section class="public-statistics__panel" aria-labelledby="penduduk">
                <h2 id="penduduk">Jumlah Penduduk Desa</h2>
                <dl class="public-statistics__figures">
                    <div><dt>Jumlah Penduduk</dt><dd>{{ $format($values['penduduk']) }} <span>jiwa</span></dd></div>
                    <div><dt>Kepala Keluarga</dt><dd>{{ $format($values['keluarga']) }} <span>KK</span></dd></div>
                </dl>
            </section>
            <section class="public-statistics__panel" aria-labelledby="kategori-usia">
                <h2 id="kategori-usia">Penduduk Berdasarkan Kategori Usia</h2>
                <div class="public-statistics__canvas public-statistics__canvas--wide">
                    <canvas aria-hidden="true" data-fields="{{ json_encode($ages, JSON_THROW_ON_ERROR) }}" data-chart-axis="x"></canvas>
                </div>
                <dl class="public-statistics__figures">
                    @foreach ($ages as $key => $label)
                        <div><dt>{{ $label }}</dt><dd>{{ $format($values[$key]) }}</dd></div>
                    @endforeach
                </dl>
            </section>
            <section class="public-statistics__panel" aria-labelledby="pekerjaan">
                <h2 id="pekerjaan">Penduduk Berdasarkan Pekerjaan</h2>
                <dl class="public-statistics__figures">
                    @foreach ($groups['Kategori Pekerjaan'] as $key => $label)
                        <div><dt>{{ $label }}</dt><dd>{{ $format($values[$key]) }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @else
            <p>Statistik Desa Sepang belum tersedia.</p>
        @endif
    </div>
</x-public.layout>
