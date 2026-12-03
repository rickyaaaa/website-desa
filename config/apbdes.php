<?php

return [
    'tahun' => 2025,
    'ringkasan' => [
        'pendapatan' => ['label' => 'Pendapatan Desa', 'jumlah' => 5_000_000_000, 'ikon' => 'pendapatan'],
        'belanja' => ['label' => 'Belanja Desa', 'jumlah' => 1_750_000_000, 'ikon' => 'belanja'],
        'pembangunan' => ['label' => 'Pembangunan', 'jumlah' => 3_250_000_000, 'ikon' => 'pembangunan'],
    ],
    'komposisi' => [
        ['label' => 'Dana Desa (APBN)', 'persen' => 60, 'warna' => '#1d73a9'],
        ['label' => 'Alokasi Dana Desa (ADD)', 'persen' => 20, 'warna' => '#ff7e0d'],
        ['label' => 'Bagi Hasil Pajak & Retribusi', 'persen' => 10, 'warna' => '#2da12a'],
        ['label' => 'Pendapatan Asli Desa (PADes)', 'persen' => 5, 'warna' => '#d72225'],
        ['label' => 'Bantuan & Hibah', 'persen' => 5, 'warna' => '#9362b7'],
    ],
    'rincian' => [
        'belanja' => [
            ['label' => 'Penyelenggaraan pemerintahan desa', 'jumlah' => 950_000_000],
            ['label' => 'Pembinaan kemasyarakatan', 'jumlah' => 450_000_000],
            ['label' => 'Pemberdayaan masyarakat', 'jumlah' => 350_000_000],
        ],
        'pembangunan' => [
            ['label' => 'Jalan dan drainase desa', 'jumlah' => 1_750_000_000],
            ['label' => 'Sarana air bersih', 'jumlah' => 900_000_000],
            ['label' => 'Fasilitas umum', 'jumlah' => 600_000_000],
        ],
    ],
    'dokumen' => [
        'pendapatan' => 'contoh-pendapatan-desa.pdf',
        'belanja' => 'contoh-belanja-desa.pdf',
        'pembangunan' => 'contoh-pembangunan-desa.pdf',
    ],
];
