<x-public.layout title="Profil Desa">
    <div class="village-profile">
        <header class="public-page-heading"><h1>Profil Desa</h1></header>
        @if ($profile)
            <dl class="village-profile__identity">
                <div><dt class="ruled-heading">Nama Desa</dt><dd>{{ $profile->name }}</dd></div>
                <div><dt class="ruled-heading">Alamat Desa</dt><dd>{{ $profile->address ?: 'Belum tersedia' }}</dd></div>
                <div><dt class="ruled-heading">Kode Pos</dt><dd>{{ $profile->postal_code ?: 'Belum tersedia' }}</dd></div>
            </dl>
            <section class="village-profile__section" aria-labelledby="struktur-desa">
                <h2 id="struktur-desa">Struktur Organisasi Pemerintah Desa</h2>
                <x-public.org-chart :profile="$profile" :officials="$officials" />
            </section>
            <section class="village-profile__section" aria-labelledby="visi-misi-desa">
                <h2 id="visi-misi-desa">Visi dan Misi Desa</h2>
                <p class="village-profile__vision">{{ $profile->vision_mission ?: 'Belum tersedia' }}</p>
            </section>
            <section class="village-profile__section" aria-labelledby="sejarah-desa">
                <h2 id="sejarah-desa">Sejarah Desa</h2>
                @if ($profile->photo_path)
                    <img class="village-profile__photo" src="{{ asset('storage/'.$profile->photo_path) }}"
                         alt="Permukiman di Desa Sepang" width="1200" height="568" loading="lazy">
                @endif
                <p class="village-profile__history">{{ $profile->history ?: 'Belum tersedia' }}</p>
            </section>
        @else
            <p class="village-profile__empty">Profil desa belum tersedia.</p>
        @endif
    </div>
</x-public.layout>
