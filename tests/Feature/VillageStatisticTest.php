<?php

namespace Tests\Feature;

use App\Models\VillageStatistic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillageStatisticTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_statistics_are_published_and_used_by_dashboard(): void
    {
        $this->withoutVite()->get('/statistik')->assertOk()->assertSeeText('belum tersedia');
        $this->signInAdmin();
        $values = config('statistik.admin_preview');
        $values['luas'] = '1265.25';
        $values['petani'] = 654;
        $values['year'] = 2026;

        $this->put('/admin/statistik', $values)->assertRedirect('/admin/statistik?tahun=2026')->assertSessionHasNoErrors();

        $this->assertSame(654, VillageStatistic::sole()->occupation_breakdown['petani']);
        $this->get('/admin/statistik?tahun=2026')->assertOk()->assertSeeText('Statistik desa tahun 2026 berhasil disimpan.');
        $this->get('/statistik')->assertOk()->assertSeeText('1.265,25')->assertSeeText('654');
        $this->get('/admin/dashboard')->assertOk()->assertSeeText('1.899');
    }

    public function test_admin_cannot_save_inconsistent_or_negative_statistics(): void
    {
        $this->signInAdmin();
        $values = config('statistik.admin_preview') + ['year' => 2026];
        $this->put('/admin/statistik', $values)->assertSessionHasNoErrors();
        $values['record_id'] = VillageStatistic::sole()->id;

        $this->from('/admin/statistik')->put('/admin/statistik', array_replace($values, [
            'laki_laki' => 1, 'anak' => 2, 'petani' => 4000,
        ]))->assertRedirect('/admin/statistik')->assertSessionHasErrors(['perempuan', 'lansia', 'lainnya']);

        $this->put('/admin/statistik', array_replace($values, ['luas' => '1.234', 'dusun' => -1]))
            ->assertSessionHasErrors(['luas', 'dusun']);
        $this->assertSame(948, VillageStatistic::sole()->male);
    }
}
