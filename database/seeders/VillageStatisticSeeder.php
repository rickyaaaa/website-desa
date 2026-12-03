<?php

namespace Database\Seeders;

use App\Models\VillageStatistic;
use Illuminate\Database\Seeder;

class VillageStatisticSeeder extends Seeder
{
    public function run(): void
    {
        if (! VillageStatistic::query()->exists()) {
            VillageStatistic::create(VillageStatistic::attributesFromForm(config('statistik.admin_preview')));
        }
    }
}
