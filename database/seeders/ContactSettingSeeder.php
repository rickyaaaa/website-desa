<?php

namespace Database\Seeders;

use App\Models\ContactSetting;
use Illuminate\Database\Seeder;

class ContactSettingSeeder extends Seeder
{
    public function run(): void
    {
        if (ContactSetting::query()->exists()) {
            return;
        }

        ContactSetting::create([
            'office_hours' => [
                ['hari' => 'Senin - Kamis', 'buka' => '08:00', 'tutup' => '15:00'],
                ['hari' => 'Jumat', 'buka' => '08:00', 'tutup' => '11:30'],
            ],
            'email' => 'desasepang@example.test',
            'phone' => '+62 000 0000 0000',
            'whatsapp' => '+62 000 0000 0001',
        ]);
    }
}
