<?php

namespace Tests\Feature;

use App\Models\ContactSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_update_appears_on_public_page_without_creating_second_settings_row(): void
    {
        $this->signInAdmin();
        $this->put('/admin/kontak', [
            'office_hours' => "Senin - Kamis: 08.00 - 15.00\nJumat: 08:00 - 11:30",
            'email' => 'desa@example.test', 'phone' => '0361 1234567', 'whatsapp' => '0812 3456 7890',
            'youtube_url' => 'https://www.youtube.com/', 'year' => 2026,
        ])->assertRedirect('/admin/kontak?tahun=2026');
        $id = ContactSetting::sole()->id;
        $this->put('/admin/kontak', ['record_id' => $id, 'year' => 2026, 'email' => 'layanan@example.test'])->assertRedirect('/admin/kontak?tahun=2026');
        $this->assertDatabaseCount('contact_settings', 1);
        $this->assertSame('15:00', ContactSetting::sole()->office_hours[0]['tutup']);

        $this->withoutVite()->get('/kontak')->assertOk()->assertSeeText('layanan@example.test')
            ->assertSeeText('Senin - Kamis')->assertSee('https://wa.me/6281234567890');
        $this->get('/admin/kontak')->assertOk()->assertSeeText('Jumat: 08:00 - 11:30');
    }

    public function test_invalid_fields_and_overnight_hours_are_rejected_without_overwriting_contact(): void
    {
        $this->signInAdmin();
        $id = ContactSetting::create(['year' => 2026, 'email' => 'lama@example.test'])->id;
        $this->put('/admin/kontak', ['record_id' => $id, 'year' => 2026, 'email' => 'invalid', 'phone' => '1234567x', 'instagram_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors(['email', 'phone', 'instagram_url']);
        $this->put('/admin/kontak', ['record_id' => $id, 'year' => 2026, 'office_hours' => 'Jumat: 12:00 - 08:00'])->assertSessionHasErrors('office_hours');
        $this->put('/admin/kontak', ['year' => 2026, 'email' => 'duplikat@example.test'])->assertSessionHasErrors('year');
        $this->assertSame('lama@example.test', ContactSetting::sole()->email);
        $this->app['auth']->forgetGuards();
        $this->put('/admin/kontak', ['email' => 'other@example.test'])->assertRedirect('/admin/login');
    }
}
