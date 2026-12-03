<x-public.layout title="APBDes">
    <div class="budget-page">
        <header class="budget-page__heading">
            <h1>APBDesa</h1>
        </header>
        @if ($years->isNotEmpty())
            <form class="budget-year" method="get" action="{{ route('apbdes') }}">
                <label for="tahun-anggaran">Tahun Anggaran</label>
                <select id="tahun-anggaran" name="tahun" required>
                    @if ($unavailable)<option value="" selected>Pilih tahun</option>@endif
                    @foreach ($years as $availableYear)
                        <option value="{{ $availableYear }}" @selected($year === $availableYear)>{{ $availableYear }}</option>
                    @endforeach
                </select>
                <button type="submit">Tampilkan</button>
            </form>
        @endif
        @if ($unavailable)<p class="budget-empty">Tahun anggaran yang dipilih belum tersedia.</p>@endif

        <section class="budget-summary" aria-label="Ringkasan anggaran">
            @forelse ($ringkasan as $pos)
                <article class="budget-card">
                    <h2 class="budget-card__heading">{{ $pos['label'] }}</h2>
                    <div class="budget-card__amount">
                        <img src="{{ asset('images/apbdes/'.$pos['ikon'].'.webp') }}" alt="" width="100" height="82">
                        <p><x-public.rupiah :amount="$pos['jumlah'] ?? null" /></p>
                    </div>
                </article>
            @empty
                <p class="budget-empty">Ringkasan anggaran belum tersedia.</p>
            @endforelse
        </section>

        <div class="budget-page__details">
            <figure class="budget-chart" aria-labelledby="komposisi-anggaran">
                <figcaption class="sr-only" id="komposisi-anggaran">Komposisi pendapatan desa</figcaption>
                @if (array_sum(array_column($komposisi, 'persen')) > 0)
                    <div class="budget-chart__pie" data-budget-chart="{{ json_encode($komposisi, JSON_THROW_ON_ERROR) }}">
                        <canvas aria-hidden="true"></canvas>
                        <p role="status" data-chart-status>Grafik sedang dimuat.</p>
                        <noscript><p>Komposisi tersedia pada daftar di bawah grafik.</p></noscript>
                    </div>
                    <ul class="budget-chart__legend">
                        @foreach ($komposisi as $pos)
                            <li><span style="--warna: {{ $pos['warna'] }}" aria-hidden="true"></span>{{ $pos['label'] }} <strong>{{ $pos['persen'] }}%</strong></li>
                        @endforeach
                    </ul>
                @else
                    <p class="budget-empty">Komposisi anggaran belum tersedia.</p>
                @endif
            </figure>

            <section class="budget-card budget-documents" aria-labelledby="dokumen-desa">
                <h2 class="budget-card__heading" id="dokumen-desa">Dokumen Desa</h2>
                @if ($dokumen && $ringkasan)
                    <ol>
                        @foreach ($ringkasan as $key => $pos)
                            <li>
                                <span class="budget-documents__number" aria-hidden="true">{{ $loop->iteration }}</span>
                                <strong>{{ $pos['label'] }}</strong>
                                @if (isset($dokumen[$key]))
                                    <a class="budget-documents__download" href="{{ $dokumen[$key] }}" download>
                                        Unduh PDF<span class="sr-only"> {{ $pos['label'] }}</span>
                                    </a>
                                @else
                                    <span class="budget-documents__status">Belum tersedia</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="budget-empty">Dokumen PDF belum tersedia.</p>
                @endif
            </section>
        </div>
        @if ($ringkasan)
            <x-public.budget-breakdown :summary="$ringkasan" :items="$rincian" />
        @else
            <p class="budget-empty budget-breakdown">Rincian pos anggaran belum tersedia.</p>
        @endif
    </div>
</x-public.layout>
