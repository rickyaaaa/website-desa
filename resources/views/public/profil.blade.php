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
                <h2 id="struktur-desa">Struktur Perangkat Desa</h2>
                @if ($profile->head_photo_path)
                    <img class="village-profile__portrait" src="{{ asset('storage/'.$profile->head_photo_path) }}"
                         alt="Gambar pada profil kepala desa" width="300" height="300" loading="lazy">
                @endif
                <p class="village-profile__head"><strong>{{ $profile->head_name ?: 'Belum tersedia' }}</strong><br>Kepala Desa</p>
                <ul class="village-profile__roles" aria-label="Bagan jabatan desa">
                    <li>Badan Permusyawaratan Desa</li>
                    <li>Sekretaris Desa</li>
                    <li>Kaur Tata Usaha dan Umum</li>
                    <li>Kaur Keuangan</li>
                    <li>Kaur Perencanaan</li>
                    <li>Kasi Pemerintahan</li>
                    <li>Kasi Kesejahteraan</li>
                    <li>Kasi Pelayanan</li>
                    <li>Kepala Dusun</li>
                </ul>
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
