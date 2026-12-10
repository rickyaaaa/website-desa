<?php

namespace Tests\Feature;

use App\Models\VillageProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_is_available_without_a_database(): void
    {
        $connection = config('database.default');
        config(['database.default' => 'not-configured']);

        try {
            $this->withoutVite()->get('/')
                ->assertOk()
                ->assertSeeText('Sambutan Kepala Desa')
                ->assertSeeText('Sambutan kepala desa belum tersedia.')
                ->assertSeeText('Data belum tersedia.')
                ->assertSeeText('Peta Desa')
                ->assertSee('src="https://www.google.com/maps/embed?pb=', false)
                ->assertSee('href="https://maps.app.goo.gl/gyWFPbpYSPTeeShw8"', false);
        } finally {
            config(['database.default' => $connection]);
        }
    }

    public function test_admin_profile_changes_publish_the_home_greeting_portrait_and_boundaries(): void
    {
        Storage::fake('public');
        $this->withoutVite()->get('/')->assertOk()->assertSeeText('Sambutan kepala desa belum tersedia.');
        $this->signInAdmin();

        $profile = [
            'name' => 'Desa Contoh', 'postal_code' => '01234',
            'address' => 'Alamat Contoh', 'vision_mission' => 'Visi Contoh', 'history' => 'Sejarah Contoh', 'year' => 2026,
        ];
        $this->put('/admin/profil', $profile + ['boundaries' => ['unknown' => 'Batas yang tidak valid']])
            ->assertSessionHasErrors('boundaries');

        $this->put('/admin/profil', $profile + [
            'boundaries' => ['north' => 'Desa Utara', 'west' => 'Desa Barat'],
        ])->assertRedirect('/admin/profil?tahun=2026')->assertSessionHasNoErrors();
        $this->put('/admin/beranda', [
            'head_name' => 'Kepala Contoh', 'welcome_message' => 'Selamat datang dari Kepala Desa.', 'head_photo' => UploadedFile::fake()->image('kepala.png'),
        ])->assertRedirect('/admin/beranda')->assertSessionHasNoErrors();

        $published = VillageProfile::sole();
        Storage::disk('public')->assertExists($published->head_photo_path);
        $this->get('/')->assertOk()
            ->assertSeeTextInOrder(['Desa Contoh', 'Kepala Contoh', 'Selamat datang dari Kepala Desa.', 'Desa Utara', 'Desa Barat'])
            ->assertSee($published->head_photo_path);

        $this->put('/admin/profil', $profile + ['record_id' => $published->id, 'boundaries' => ['north' => '']])
            ->assertRedirect('/admin/profil?tahun=2026')->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertDontSeeText('Desa Utara')->assertSeeText('Desa Barat')
            ->assertSeeText('Selamat datang dari Kepala Desa.')->assertSee($published->head_photo_path);
    }
}
