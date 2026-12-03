<?php

namespace Tests\Feature;

use App\Models\ContactSetting;
use Database\Seeders\ContactSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_seed_initializes_missing_settings_without_resetting_an_admin_edit(): void
    {
        $this->seed(ContactSettingSeeder::class);
        $setting = ContactSetting::sole();
        $this->assertSame('desasepang@example.test', $setting->email);
        $this->assertNull($setting->facebook_url);
        $setting->update(['email' => 'layanan@example.test']);

        $this->seed(ContactSettingSeeder::class);
        $this->assertDatabaseCount('contact_settings', 1);
        $this->assertSame('layanan@example.test', $setting->fresh()->email);
    }

    public function test_contact_settings_store_the_schedule_as_structured_data(): void
    {
        $hours = [['hari' => 'Jumat', 'buka' => '08:00', 'tutup' => '11:30']];
        ContactSetting::create(['office_hours' => $hours, 'email' => 'warga@example.test']);

        $setting = ContactSetting::sole();
        $this->assertSame((int) now()->year, $setting->year);
        $this->assertSame($hours, $setting->office_hours);
        $this->assertNull($setting->whatsapp);
    }

    public function test_absent_schedule_and_empty_channel_render_without_a_stale_link(): void
    {
        $this->withoutVite()->get('/kontak')
            ->assertOk()
            ->assertSeeTextInOrder(['Jadwal kantor desa', 'Belum tersedia', 'Email', 'Belum tersedia'])
            ->assertDontSee('mailto:');
    }

    public function test_public_page_reads_database_values_and_restricts_external_links_to_https(): void
    {
        ContactSetting::create([
            'office_hours' => [['hari' => 'Jumat', 'buka' => '08:00', 'tutup' => '11:30']],
            'email' => 'desa+layanan@example.test', 'phone' => '0361-1234567', 'whatsapp' => '0812 3456 7890',
            'facebook_url' => 'https://www.facebook.com/desa', 'instagram_url' => 'javascript:alert(1)',
        ]);

        $this->withoutVite()->get('/kontak')->assertOk()->assertSeeText('Jumat')->assertSeeText('WITA')
            ->assertSee('mailto:desa%2Blayanan@example.test')->assertSee('tel:+623611234567')
            ->assertSee('https://wa.me/6281234567890')->assertSee('https://www.facebook.com/desa')
            ->assertDontSee('javascript:alert(1)');
    }

    public function test_partial_settings_show_available_values_without_invalid_links_or_times(): void
    {
        ContactSetting::create([
            'office_hours' => ['invalid row', ['hari' => 'Selasa', 'buka' => '08:00']],
            'email' => 'alamat tidak valid', 'phone' => '123', 'youtube_url' => 'https://www.youtube.com/',
        ]);

        $this->withoutVite()->get('/kontak')->assertOk()->assertSeeTextInOrder(['Selasa', 'Belum tersedia', 'Email', 'Belum tersedia'])
            ->assertSee('https://www.youtube.com/')->assertDontSee('mailto:')->assertDontSee('tel:')->assertDontSee('datetime="08:00"', false);
    }
}
