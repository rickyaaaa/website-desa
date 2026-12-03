<x-public.layout title="Pengaduan terkirim">
    <div class="complaints-page complaints-page--success">
        <section class="complaints-panel complaints-success" aria-labelledby="pengaduan-sukses">
            <span class="complaints-success__check" aria-hidden="true">✓</span>
            <header class="public-page-heading">
                <h1 id="pengaduan-sukses">Pengaduan berhasil dikirim</h1>
            </header>
            <p>Laporan <strong>{{ $reference }}</strong> telah tercatat dengan status Menunggu.</p>
            <div class="complaints-success__actions">
                @if ($whatsappUrl)
                    <a class="complaints-button complaints-button--submit" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">
                        Konfirmasi via WhatsApp<span class="sr-only"> (tab baru)</span>
                    </a>
                @else
                    <p class="complaints-success__whatsapp-unavailable">Nomor WhatsApp desa belum tersedia. Silakan gunakan halaman Kontak Desa.</p>
                @endif
                <a class="complaints-button complaints-button--submit" href="{{ route('pengaduan') }}">Isi pengaduan baru</a>
                <a class="complaints-success__home" href="{{ route('home') }}">Kembali ke Beranda</a>
            </div>
        </section>
    </div>
</x-public.layout>
