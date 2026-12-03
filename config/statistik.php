<?php

return [
    'admin_preview' => [
        'penduduk' => 1899, 'luas' => 1264, 'laki_laki' => 948, 'perempuan' => 951,
        'dusun' => 2, 'rt' => 11, 'rw' => 4, 'keluarga' => 486,
        'anak' => 486, 'remaja' => 382, 'dewasa' => 863, 'lansia' => 168,
        'petani' => 660, 'kesehatan' => 28, 'pengajar' => 84, 'karyawan' => 195, 'lainnya' => 276,
    ],
    'groups' => [
        'Penduduk dan Wilayah' => ['penduduk' => 'Jumlah Penduduk', 'luas' => 'Luas Wilayah (ha)', 'dusun' => 'Jumlah Dusun', 'rt' => 'RT', 'rw' => 'RW', 'keluarga' => 'Jumlah KK'],
        'Jenis Kelamin' => ['laki_laki' => 'Laki-laki', 'perempuan' => 'Perempuan'],
        'Kategori Usia' => ['anak' => 'Anak-anak', 'remaja' => 'Remaja', 'dewasa' => 'Dewasa', 'lansia' => 'Lansia'],
        'Kategori Pekerjaan' => ['petani' => 'Petani', 'kesehatan' => 'Kesehatan', 'pengajar' => 'Pengajar', 'karyawan' => 'Karyawan', 'lainnya' => 'Lainnya'],
    ],
];
