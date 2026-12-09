<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Struktur organisasi desa, diisi dari bagan resmi. Tidak per tahun: admin mengubahnya saat pejabat berganti. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_officials', function (Blueprint $table): void {
            $table->id();
            $table->string('unit', 20);
            $table->string('position', 120);
            $table->string('name', 160)->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['unit', 'sort_order']);
        });

        $now = now();
        $rows = [];
        foreach ([
            'mitra' => [['Badan Permusyawaratan Desa', null], ['LK/Tokoh Adat', null]],
            'sekretariat' => [
                ['Sekretaris Desa', 'Leksianus Jebarut'], ['Kaur Tata Usaha', 'Daniel Danhit'],
                ['Kaur Keuangan', 'Reginaldus Anputra'], ['Kaur Perencanaan', 'Franciskus Nani'],
            ],
            'teknis' => [['Kasi Pelayanan', 'Theresia V. Dahul'], ['Kasi Kesra', 'Kanisius Jemedo'], ['Kasi Pemerintahan', 'Nikolauss Paus']],
            'kewilayahan' => [['Kepala Dusun Lekaturi', 'Elteus Madi'], ['Kepala Dusun Golo Lada', 'Fransales Guang']],
        ] as $unit => $officials) {
            foreach ($officials as $index => [$position, $name]) {
                $rows[] = ['unit' => $unit, 'position' => $position, 'name' => $name, 'sort_order' => $index + 1, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        DB::table('village_officials')->insert($rows);

        // Hanya mengganti teks contoh bawaan; isian admin tidak disentuh.
        DB::table('village_profiles')->where('head_name', 'Nama Kepala Desa')->update(['head_name' => 'Titus Tarting, S.T.']);
        DB::table('village_profiles')->where('address', 'Desa Sepang, Kecamatan Boleng, Kabupaten Manggarai Barat, NTT')
            ->update(['address' => 'Jln. Lekaturi, Terang, Kec. Boleng, Kabupaten Manggarai Barat']);
    }

    public function down(): void
    {
        Schema::dropIfExists('village_officials');
    }
};
