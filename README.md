# Sistem Informasi Desa Sepang

Proyek Laravel 12, Blade, Tailwind CSS, dan Alpine.js. Beranda membaca identitas desa, sambutan, foto kepala desa, dan batas wilayah dari profil yang disimpan di database.

## Jalankan secara lokal

Dengan PHP 8.2+, Composer, dan Node.js:

```powershell
composer install
Copy-Item .env.example .env # jalankan jika .env belum ada
php artisan key:generate # sekali setelah membuat .env
npm ci
npm run build
php artisan migrate
php artisan db:seed # opsional, untuk data contoh
php artisan storage:link # sekali, agar foto publik tampil
php artisan serve
```

Buka `http://127.0.0.1:8000`. Jalankan `npm run dev` di terminal terpisah bila ingin perubahan CSS dan JavaScript dimuat otomatis.

Konfigurasi bawaan memakai database MySQL `desa_sepang`. Buat database tersebut sebelum menjalankan migrasi. Jika MySQL belum tersedia, jalankan perintah berikut di terminal yang sama sebelum migrasi dan server lokal:

```powershell
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite | Out-Null }
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = (Resolve-Path database/database.sqlite).Path
```

Halaman admin memerlukan akun dan sesi login, termasuk saat dijalankan secara lokal. Foto pengaduan berada di penyimpanan privat dan ditampilkan melalui route admin. Pengaturan kontak awal berisi nomor dan email contoh. Isi URL akun resmi dari halaman admin Kontak saat tersedia.

Jalankan pengujian dengan `php artisan test`. Kelas dasar pengujian memaksa koneksi SQLite di memori, sesi array, dan cache array agar tes terisolasi dari database pratinjau meskipun terminal memakai konfigurasi database lokal.

## Galeri Berita

Di menu Berita admin, buka Tambah atau Edit, lalu gunakan bagian Galeri Foto dan Video. Pilih beberapa file, isi keterangan bila diperlukan, dan gunakan Naik atau Turun untuk mengatur urutan. Penghapusan media tersimpan meminta konfirmasi. Seluruh perubahan diterapkan ketika berita disimpan. Jika validasi gagal, pilih ulang unggahan baru.

Foto galeri mendukung JPG, PNG, dan WebP maksimal 2 MB. Video mendukung MP4 dan WebM maksimal 20 MB. Sekali simpan dapat memuat 20 file galeri baru dengan total unggahan maksimal 120 MB termasuk sampul, serta mengatur 100 media. Media yang telah tersimpan dan tidak dikirim ulang dipertahankan.

Untuk server pengembangan dengan unggahan beberapa video, gunakan perintah berikut setelah mengatur database di terminal yang sama. Jalankan dari folder proyek dan hentikan server lama yang memakai port 8001 terlebih dahulu.

```powershell
Set-Location public
php -d upload_max_filesize=20M -d post_max_size=128M -d max_file_uploads=21 -S 127.0.0.1:8001 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

Pada hosting, atur batas PHP yang sama dan batas body server web minimal 128 MB. Pemutaran video menggunakan file asli melalui kontrol browser. Gunakan MP4 dengan codec H.264/AAC atau WebM dengan codec yang didukung browser tujuan.

## Referensi Beranda

`ui ux/WEB HOME.png` adalah acuan tata letak hero, sambutan, dan peta. Sambutan dan batas wilayah dapat diisi lewat menu Profil di admin. Peta masih berupa gambar dari desain.

Sorotan jumlah penduduk, berita terbaru, dan layanan pada PUB-HOME-04 belum ditampilkan di Beranda. Pengunjung dapat membuka ketiga jenis informasi melalui menu utama.
