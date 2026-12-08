<?php

namespace Tests\Feature;

use App\Models\ContactSetting;
use App\Models\VillageBudget;
use App\Models\VillageProfile;
use App\Models\VillageStatistic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class YearlyAdminDataTest extends TestCase
{
    use RefreshDatabase;

    private const PROFILE = [
        'head_name' => 'Kepala Contoh', 'postal_code' => '01234', 'address' => 'Alamat Contoh',
        'vision_mission' => 'Visi Contoh', 'history' => 'Sejarah Contoh',
    ];

    public function test_each_year_keeps_its_own_profile_and_admin_can_switch_between_years(): void
    {
        $this->signInAdmin();
        $this->put('/admin/profil', self::PROFILE + ['year' => 2025, 'name' => 'Desa Lama'])->assertRedirect('/admin/profil?tahun=2025');
        $this->put('/admin/profil', self::PROFILE + ['year' => 2026, 'name' => 'Desa Baru'])->assertRedirect('/admin/profil?tahun=2026');

        $this->assertSame([2026, 2025], VillageProfile::years()->all());
        $this->withoutVite()->get('/admin/profil?tahun=2025')->assertOk()
            ->assertSeeText('Menampilkan data tahun 2025')->assertSeeText('Desa Lama')->assertDontSeeText('Desa Baru');
        $this->get('/admin/profil?tahun=2026')->assertOk()->assertSeeText('Desa Baru')->assertDontSeeText('Desa Lama');
        $this->get('/admin/profil?tahun=1999')->assertOk()->assertSeeText('Menampilkan data tahun 2026')->assertSeeText('Desa Baru');
        $this->get('/admin/profil?tahun=abc')->assertOk()->assertSeeText('Desa Baru');

        $this->get('/profil')->assertOk()->assertSeeText('Desa Baru')->assertDontSeeText('Desa Lama');
    }

    public function test_adding_a_year_copies_the_latest_data_and_rejects_a_duplicate_year(): void
    {
        $this->signInAdmin();
        ContactSetting::create(['year' => 2025, 'email' => 'lama@example.test']);

        $this->withoutVite()->get('/admin/kontak?tambah=1')->assertOk()
            ->assertSeeText('Menambahkan data tahun baru, isian awal disalin dari tahun 2025')
            ->assertSee('value="lama@example.test"', false)->assertSee('name="record_id" value=""', false);

        $this->put('/admin/kontak', ['year' => 2025, 'email' => 'dobel@example.test'])->assertSessionHasErrors('year');
        $this->put('/admin/kontak', ['year' => 2026, 'email' => 'baru@example.test'])->assertRedirect('/admin/kontak?tahun=2026');

        $this->assertSame('lama@example.test', ContactSetting::forYear(2025)->sole()->email);
        $this->get('/kontak')->assertOk()->assertSeeText('baru@example.test')->assertDontSeeText('lama@example.test');
    }

    public function test_adding_a_year_starts_with_an_empty_form_for_profile_and_statistics(): void
    {
        $this->signInAdmin();
        $this->put('/admin/profil', self::PROFILE + ['year' => 2025, 'name' => 'Desa Lama Sekali'])->assertRedirect('/admin/profil?tahun=2025');
        VillageStatistic::create(['year' => 2025, 'population' => 98765, 'households' => 4321, 'hamlets' => 3]);

        foreach (['profil' => 'Desa Lama Sekali', 'statistik' => '98765'] as $menu => $oldValue) {
            $this->withoutVite()->get("/admin/{$menu}?tambah=1")->assertOk()
                ->assertSee('data-open-editor="yes"', false)
                ->assertSeeText('Menambahkan data tahun baru.')->assertDontSeeText('disalin dari tahun')
                ->assertDontSee('value="'.$oldValue.'"', false)->assertSee('name="record_id" value=""', false);
        }
        $this->get('/admin/profil?tambah=1')->assertSeeText('Jika tidak diunggah, foto tahun 2025 dipakai.');
        $this->get('/admin/statistik?tahun=2025')->assertSee('value="98765"', false);
    }

    public function test_statistics_per_year_drive_the_dashboard_filter_without_filtering_complaints(): void
    {
        $this->signInAdmin();
        VillageStatistic::create(['year' => 2025, 'population' => 1111, 'households' => 11, 'hamlets' => 1]);
        VillageStatistic::create(['year' => 2026, 'population' => 2222, 'households' => 22, 'hamlets' => 2]);

        $this->withoutVite()->get('/admin/dashboard')->assertOk()->assertSeeText('2.222')->assertDontSeeText('1.111')
            ->assertSee('admin/statistik?tahun=2026', false);
        $this->get('/admin/dashboard?tahun=2025')->assertOk()->assertSeeText('1.111')->assertDontSeeText('2.222')
            ->assertSeeText('Tabel Pengaduan');
        $this->get('/admin/statistik?tahun=2025')->assertOk()->assertSeeText('Menampilkan data tahun 2025');
        $this->get('/statistik')->assertOk()->assertSeeText('2.222');
    }

    public function test_a_new_year_reuses_the_previous_photo_and_replacing_it_keeps_the_older_file(): void
    {
        $disk = Storage::fake('public');
        $this->signInAdmin();
        $this->put('/admin/profil', self::PROFILE + ['year' => 2025, 'name' => 'Desa', 'photo' => UploadedFile::fake()->image('a.jpg')])
            ->assertSessionHasNoErrors();
        $shared = VillageProfile::forYear(2025)->sole()->photo_path;

        $this->put('/admin/profil', self::PROFILE + ['year' => 2026, 'name' => 'Desa'])->assertSessionHasNoErrors();
        $current = VillageProfile::forYear(2026)->sole();
        $this->assertSame($shared, $current->photo_path);

        $this->put('/admin/profil', self::PROFILE + ['year' => 2026, 'name' => 'Desa', 'record_id' => $current->id, 'photo' => UploadedFile::fake()->image('b.png')])
            ->assertSessionHasNoErrors();
        $disk->assertExists($shared);
        $disk->assertExists($current->fresh()->photo_path);
        $this->assertNotSame($shared, $current->fresh()->photo_path);
    }

    public function test_yearly_data_cannot_be_deleted_from_any_admin_menu(): void
    {
        $this->signInAdmin();
        $profile = VillageProfile::create(['year' => 2026, 'name' => 'Desa']);
        $statistic = VillageStatistic::create(['year' => 2026, 'population' => 5]);
        $contact = ContactSetting::create(['year' => 2026, 'email' => 'desa@example.test']);
        $budget = VillageBudget::create(['year' => 2026, 'revenue' => 1, 'expenditure' => 1, 'development' => 1]);

        foreach (['/admin/profil', '/admin/statistik', '/admin/kontak', '/admin/apbdes'] as $url) {
            $this->withoutVite()->get($url)->assertOk()->assertSeeText('Tambah tahun')
                ->assertDontSeeText('Hapus tahun')->assertDontSee('name="_method" value="DELETE"', false);
        }

        foreach ([
            '/admin/profil/'.$profile->id, '/admin/statistik/'.$statistic->id,
            '/admin/kontak/'.$contact->id, '/admin/apbdes/'.$budget->id,
        ] as $url) {
            $this->assertContains($this->delete($url)->getStatusCode(), [404, 405], $url);
        }

        $this->assertSame(1, VillageProfile::count());
        $this->assertSame(1, VillageStatistic::count());
        $this->assertSame(1, ContactSetting::count());
        $this->assertSame(1, VillageBudget::count());
    }

    public function test_empty_menus_explain_that_no_year_has_data_yet(): void
    {
        $this->signInAdmin();
        foreach (['/admin/profil', '/admin/statistik', '/admin/kontak', '/admin/apbdes', '/admin/dashboard'] as $url) {
            $this->withoutVite()->get($url)->assertOk()->assertSeeText('Belum ada data. Tambahkan data tahun ini.');
        }
    }

    public function test_migration_assigns_a_year_to_existing_single_row_settings(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 1])->assertSuccessful();
        DB::table('contact_settings')->insert(['id' => 1, 'email' => 'lama@example.test', 'created_at' => '2024-03-01 08:00:00', 'updated_at' => '2024-05-01 08:00:00']);
        DB::table('village_statistics')->insert(['id' => 1, 'population' => 10, 'created_at' => null, 'updated_at' => null]);

        $this->artisan('migrate')->assertSuccessful();

        $this->assertSame(2024, ContactSetting::sole()->year);
        $this->assertSame('lama@example.test', ContactSetting::sole()->email);
        $this->assertSame((int) now()->year, VillageStatistic::sole()->year);
        $this->assertSame(0, VillageProfile::count());
    }
}
