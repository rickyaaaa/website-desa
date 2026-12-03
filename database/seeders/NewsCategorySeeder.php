<?php

namespace Database\Seeders;

use App\Models\NewsCategory;
use Illuminate\Database\Seeder;

class NewsCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('berita.kategori') as $slug => $name) {
            NewsCategory::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}
