<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\VillageStatistic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_reads_village_totals_and_recent_complaints(): void
    {
        $this->signInAdmin();
        VillageStatistic::create(['population' => 5678, 'households' => 901, 'hamlets' => 4]);
        for ($index = 1; $index <= 6; $index++) {
            Complaint::create([
                'name' => 'Warga Contoh', 'email' => 'warga@example.test', 'phone' => '081234567890',
                'category' => 'infrastruktur', 'body' => 'Laporan nomor '.$index,
            ]);
        }

        $this->withoutVite()->get('/admin/dashboard')->assertOk()
            ->assertSeeTextInOrder(['5.678', '6 laporan menunggu', 'Laporan nomor 6', 'Laporan nomor 2'])
            ->assertDontSeeText('Laporan nomor 1');
    }
}
