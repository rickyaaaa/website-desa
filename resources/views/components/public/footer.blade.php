@php
    $links = ['profil' => 'Profil Desa', 'statistik' => 'Statistik Desa', 'apbdes' => 'APBDes', 'berita' => 'Berita', 'kontak' => 'Kontak', 'pengaduan' => 'Pengaduan'];
@endphp
<footer class="site-footer">
    <div class="site-footer__inner">
        <div class="site-footer__identity">
            <img src="{{ asset('images/beranda/lambang-manggarai-barat.png') }}" alt="" width="83" height="90" loading="lazy">
            <div>
                <p class="site-footer__name">{{ $villageName }}</p>
                <p>{{ config('beranda.kabupaten') }}</p>
                @if (filled($address) || filled($postalCode))
                    <address>{{ $address }}@if (filled($postalCode))<br>Kode Pos {{ $postalCode }}@endif</address>
                @endif
            </div>
        </div>

        @if ($contacts || $socials)
            <section aria-labelledby="footer-kontak">
                <h2 id="footer-kontak">Hubungi Kami</h2>
                @if ($contacts)
                    <dl class="site-footer__contacts">
                        @foreach ($contacts as $channel)
                            <div><dt>{{ $channel['label'] }}</dt><dd><a href="{{ $channel['url'] }}">{{ $channel['nilai'] }}</a></dd></div>
                        @endforeach
                    </dl>
                @endif
                @if ($socials)
                    <ul class="site-footer__socials">
                        @foreach ($socials as $channel)
                            <li><a href="{{ $channel['url'] }}" target="_blank" rel="noopener noreferrer">{{ $channel['label'] }}<span class="sr-only"> (tab baru)</span></a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        @if ($hours)
            <section aria-labelledby="footer-jam">
                <h2 id="footer-jam">Jam Pelayanan</h2>
                <dl class="site-footer__hours">
                    @foreach ($hours as $row)
                        <div><dt>{{ $row['hari'] }}</dt><dd>{{ str_replace(':', '.', $row['buka']) }} – {{ str_replace(':', '.', $row['tutup']) }} WITA</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif

        <nav aria-labelledby="footer-jelajahi">
            <h2 id="footer-jelajahi">Jelajahi</h2>
            <ul class="site-footer__links">
                @foreach ($links as $route => $label)
                    <li><a href="{{ route($route) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
    </div>
    <p class="site-footer__copyright">© {{ now('Asia/Makassar')->year }} Pemerintah {{ $villageName }}</p>
</footer>
