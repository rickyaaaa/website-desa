<?php

namespace Tests\Feature;

use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminHomeAndOfficialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_updates_the_village_head_shown_on_the_home_page(): void
    {
        $disk = Storage::fake('public');
        $this->signInAdmin();
        $this->withoutVite()->get('/admin/beranda')->assertOk()->assertSeeText('Isi dulu Profil Desa');
        $this->put('/admin/beranda', ['head_name' => 'Tanpa Profil'])->assertRedirect('/admin/beranda');

        $older = VillageProfile::create(['year' => 2025, 'name' => 'Desa', 'head_name' => 'Kades Lama']);
        $latest = VillageProfile::create(['year' => 2026, 'name' => 'Desa', 'head_name' => 'Kades Lama']);

        $this->put('/admin/beranda', ['head_name' => ''])->assertSessionHasErrors('head_name');
        $this->put('/admin/beranda', ['head_name' => 'Kades', 'head_photo' => UploadedFile::fake()->image('a.gif')])->assertSessionHasErrors('head_photo');
        $this->put('/admin/beranda', ['head_name' => 'Kades Baru', 'welcome_message' => 'Selamat datang, warga.', 'head_photo' => UploadedFile::fake()->image('a.jpg')])
            ->assertRedirect('/admin/beranda')->assertSessionHasNoErrors();

        $first = $latest->fresh()->head_photo_path;
        $disk->assertExists($first);
        $this->assertSame('Kades Lama', $older->fresh()->head_name);
        $this->get('/')->assertOk()->assertSeeTextInOrder(['Kades Baru', 'Selamat datang, warga.'])->assertSee($first);
        $this->get('/profil')->assertOk()->assertSeeText('Kades Baru')->assertSee($first);

        $this->put('/admin/beranda', ['head_name' => 'Kades Baru', 'head_photo' => UploadedFile::fake()->image('b.png')])->assertSessionHasNoErrors();
        $disk->assertMissing($first);
        $disk->assertExists($latest->fresh()->head_photo_path);
    }

    public function test_a_new_profile_year_keeps_the_home_page_content(): void
    {
        $this->signInAdmin();
        VillageProfile::create([
            'year' => 2026, 'name' => 'Desa', 'head_name' => 'Kades Sekarang', 'welcome_message' => 'Sambutan tetap ada.', 'boundaries' => ['north' => 'Desa Utara'],
        ]);
        $data = ['name' => 'Desa', 'postal_code' => '01234', 'address' => 'Alamat', 'vision_mission' => 'Visi', 'history' => 'Sejarah'];
        $empty = ['north' => '', 'south' => '', 'east' => '', 'west' => ''];

        $this->put('/admin/profil', $data + ['year' => 2027, 'boundaries' => $empty])->assertSessionHasNoErrors();
        $this->withoutVite()->get('/')->assertSeeTextInOrder(['Kades Sekarang', 'Sambutan tetap ada.', 'Desa Utara']);

        $this->put('/admin/profil', $data + ['year' => 2020, 'boundaries' => $empty])->assertSessionHasNoErrors();
        $this->assertNull(VillageProfile::forYear(2020)->sole()->head_name);
    }

    public function test_the_official_chart_is_filled_by_the_migration_and_published(): void
    {
        VillageProfile::create(['name' => 'Desa', 'head_name' => 'Kepala Contoh']);

        $this->withoutVite()->get('/profil')->assertOk()->assertSeeTextInOrder([
            'Kepala Contoh', 'Badan Permusyawaratan Desa', 'LK/Tokoh Adat', 'Sekretariat Desa', 'Leksianus Jebarut', 'Sekretaris Desa',
            'Pelaksana Teknis', 'Theresia V. Dahul', 'Pelaksana Kewilayahan', 'Elteus Madi', 'Kepala Dusun Lekaturi',
        ]);

        // Kode bisa lebih dulu ter-deploy daripada migration.
        Schema::drop('village_officials');
        $this->get('/profil')->assertOk()->assertSeeText('Kepala Contoh')->assertDontSeeText('Sekretariat Desa');
    }

    public function test_admin_manages_officials(): void
    {
        $disk = Storage::fake('public');
        $this->get('/admin/profil/struktur')->assertRedirect('/admin/login');
        $this->signInAdmin();

        $this->withoutVite()->get('/admin/profil/struktur')->assertOk()->assertSee('data-open-editor="no"', false)->assertSeeText('Daniel Danhit');
        $this->get('/admin/profil/struktur?tambah=1')->assertOk()->assertSeeText('Tambah Perangkat Desa')->assertSee('data-open-editor="yes"', false);
        $this->get('/admin/profil/struktur?ubah=abc')->assertOk()->assertSee('data-open-editor="no"', false);

        $this->post('/admin/profil/struktur', ['unit' => 'lain', 'position' => ''])->assertSessionHasErrors(['unit', 'position']);
        $this->post('/admin/profil/struktur', ['unit' => 'teknis', 'position' => 'Kasi Baru', 'name' => 'Orang Baru', 'photo' => UploadedFile::fake()->image('a.jpg')])
            ->assertRedirect('/admin/profil/struktur')->assertSessionHasNoErrors();
        $official = VillageOfficial::where('position', 'Kasi Baru')->sole();
        $this->assertSame(4, $official->sort_order);
        $disk->assertExists($photo = $official->photo_path);

        $this->patch("/admin/profil/struktur/{$official->id}/urutan", ['arah' => 'naik'])->assertSessionHasNoErrors();
        $this->assertSame(['Kasi Pelayanan', 'Kasi Kesra', 'Kasi Baru', 'Kasi Pemerintahan'], VillageOfficial::where('unit', 'teknis')->ordered()->pluck('position')->all());
        $first = VillageOfficial::where('position', 'Kasi Pelayanan')->sole();
        $this->patch("/admin/profil/struktur/{$first->id}/urutan", ['arah' => 'naik']);
        $this->assertSame(1, $first->fresh()->sort_order);

        $this->get("/admin/profil/struktur?ubah={$official->id}")->assertOk()->assertSee('value="Orang Baru"', false);
        $this->put("/admin/profil/struktur/{$official->id}", ['unit' => 'kewilayahan', 'position' => 'Kepala Dusun Baru', 'name' => '', 'hapus_foto' => 1])
            ->assertSessionHasNoErrors();
        $official->refresh();
        $this->assertSame(['kewilayahan', null, null, 3], [$official->unit->value, $official->name, $official->photo_path, $official->sort_order]);
        $disk->assertMissing($photo);

        $this->delete("/admin/profil/struktur/{$official->id}")->assertRedirect('/admin/profil/struktur');
        $this->assertModelMissing($official);
    }

    public function test_migration_replaces_only_the_sample_head_name_and_address(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 1])->assertSuccessful();
        $sample = ['head_name' => 'Nama Kepala Desa', 'address' => 'Desa Sepang, Kecamatan Boleng, Kabupaten Manggarai Barat, NTT'];
        DB::table('village_profiles')->insert([
            ['year' => 2026, 'name' => 'Desa Sepang'] + $sample,
            ['year' => 2025, 'name' => 'Desa Sepang', 'head_name' => 'Isian Admin', 'address' => 'Alamat Admin'],
        ]);

        $this->artisan('migrate')->assertSuccessful();

        $this->assertSame('Titus Tarting, S.T.', VillageProfile::forYear(2026)->sole()->head_name);
        $this->assertStringContainsString('Lekaturi', VillageProfile::forYear(2026)->sole()->address);
        $this->assertSame(['Isian Admin', 'Alamat Admin'], array_values(VillageProfile::forYear(2025)->sole()->only(['head_name', 'address'])));
    }
}
