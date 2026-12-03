<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([VillageBudgetSeeder::class, VillageNewsSeeder::class, ComplaintDemoSeeder::class, ContactSettingSeeder::class, VillageProfileSeeder::class, VillageStatisticSeeder::class]);
    }
}
