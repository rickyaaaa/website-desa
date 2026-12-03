<?php

namespace Database\Seeders;

use App\Models\VillageProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class VillageProfileSeeder extends Seeder
{
    public function run(): void
    {
        if (VillageProfile::query()->exists()) {
            return;
        }

        $photos = ['profil/contoh/foto-desa.webp' => 'images/profil/foto-desa.webp', 'profil/contoh/foto-kepala.webp' => 'images/beranda/potret-contoh.webp'];
        foreach ($photos as $path => $fixture) {
            if (! Storage::disk('public')->put($path, File::get(public_path($fixture)))) {
                throw new RuntimeException('Foto profil contoh tidak dapat disimpan.');
            }
        }

        VillageProfile::create([
            'name' => 'Desa Sepang', 'head_name' => 'Nama Kepala Desa', 'postal_code' => '86754',
            'address' => 'Desa Sepang, Kecamatan Boleng, Kabupaten Manggarai Barat, NTT',
            'welcome_message' => 'Selamat datang di website resmi Desa Sepang. Melalui situs ini, warga dapat mengikuti kegiatan desa dan melihat informasi pembangunan.',
            'vision_mission' => 'Mewujudkan tata kelola desa yang bersih, jujur, transparan, inovatif, dan akuntabel serta masyarakat yang sejahtera, mandiri, dan bermartabat.',
            'history' => "Desa Sepang berdiri pada tahun 1992 menurut referensi profil. Desa ini terletak di bagian selatan ibu kota Kecamatan Boleng, Kabupaten Manggarai Barat.\n\nWilayah Desa Sepang terdiri dari lembah dan perbukitan. Bahan sejarah dan foto ini digunakan sebagai contoh; perangkat desa dapat melengkapinya lewat halaman admin.",
            'photo_path' => 'profil/contoh/foto-desa.webp', 'head_photo_path' => 'profil/contoh/foto-kepala.webp',
        ]);
    }
}
