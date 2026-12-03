<x-public.layout title="Kontak Desa">
    <div class="contact-page">
        <header class="public-page-heading">
            <h1>Kontak Desa</h1>
        </header>
        <div class="contact-page__columns">
            <section class="contact-panel contact-hours" aria-labelledby="jam-operasional">
                <h2 id="jam-operasional">Jam Operasional</h2>
                <dl>
                    @forelse ($hours as $jam)
                        <div>
                            <dt>{{ $jam['hari'] }}</dt>
                            @if (is_string($jam['buka'] ?? null) && is_string($jam['tutup'] ?? null)
                                && preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $jam['buka'])
                                && preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $jam['tutup']))
                                <dd>
                                    <time datetime="{{ $jam['buka'] }}">{{ str_replace(':', '.', $jam['buka']) }}</time>
                                    <span aria-hidden="true"> – </span><span class="sr-only"> sampai </span>
                                    <time datetime="{{ $jam['tutup'] }}">{{ str_replace(':', '.', $jam['tutup']) }}</time>
                                    <small>WITA</small>
                                </dd>
                            @else
                                <dd class="contact-unavailable">Belum tersedia</dd>
                            @endif
                        </div>
                    @empty
                        <div><dt>Jadwal kantor desa</dt><dd class="contact-unavailable">Belum tersedia</dd></div>
                    @endforelse
                </dl>
            </section>
            <section class="contact-panel contact-channels" aria-labelledby="detail-kontak">
                <h2 id="detail-kontak">Detail Kontak</h2>
                <ul>
                    @foreach ($channels as $key => $kanal)
                        <li>
                            <img src="{{ asset('images/kontak/'.$key.'.webp') }}" alt="" width="48" height="48">
                            @if (blank($kanal['nilai'] ?? null))
                                <span>{{ $kanal['label'] }} <small class="contact-unavailable">Belum tersedia</small></span>
                            @elseif (filled($kanal['url'] ?? null))
                                <a href="{{ $kanal['url'] }}" @if ($kanal['tab_baru'] ?? false) target="_blank" rel="noopener noreferrer" @endif>
                                    @if ($kanal['tab_baru'] ?? false)
                                        {{ $kanal['nilai'] }}<span class="sr-only"> (tab baru)</span>
                                    @else
                                        <span class="sr-only">{{ $kanal['label'] }}: </span>{{ $kanal['nilai'] }}
                                    @endif
                                </a>
                            @else
                                <span><span class="sr-only">{{ $kanal['label'] }}: </span>{{ $kanal['nilai'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
</x-public.layout>
