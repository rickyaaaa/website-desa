<?php

namespace Tests\Feature;

use App\Models\ContactSetting;
use App\Models\VillageProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicFooterTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_shows_the_latest_contact_data_on_public_pages_only(): void
    {
        $this->travelTo('2026-12-10');
        VillageProfile::create(['year' => 2025, 'name' => 'Desa Lama', 'address' => 'Alamat Lama']);
        VillageProfile::create(['year' => 2026, 'name' => 'Desa Contoh', 'address' => 'Jalan Contoh 1', 'postal_code' => '01234']);
        ContactSetting::create([
            'year' => 2026, 'email' => 'desa@example.test', 'phone' => '0812 3456 7890', 'youtube_url' => 'https://www.youtube.com/',
            'office_hours' => [['hari' => 'Jumat', 'buka' => '08:00', 'tutup' => '11:30'], ['hari' => 'Sabtu', 'buka' => 'rusak', 'tutup' => '11:30']],
        ]);

        foreach (['/', '/statistik', '/apbdes', '/berita', '/pengaduan'] as $page) {
            $this->withoutVite()->get($page)->assertOk()->assertSee('class="public-site"', false)
                ->assertSeeTextInOrder(['Jalan Contoh 1', 'Kode Pos 01234', 'desa@example.test', '0812 3456 7890', 'YouTube', 'Jumat', '08.00 – 11.30 WITA', '© 2026 Pemerintah Desa Contoh'])
                ->assertSee('tel:+6281234567890', false)->assertDontSeeText('Alamat Lama')->assertDontSeeText('Sabtu')->assertDontSeeText('Instagram');
        }
        $this->get('/admin/login')->assertOk()->assertDontSee('public-site', false);
    }

    public function test_footer_omits_empty_sections(): void
    {
        $this->withoutVite()->get('/statistik')->assertOk()->assertSeeText('Pemerintah Desa Sepang')
            ->assertDontSeeText('Hubungi Kami')->assertDontSeeText('Jam Pelayanan')->assertDontSeeText('Kode Pos');
    }
}
