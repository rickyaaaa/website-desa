<?php

namespace Tests\Feature;

use App\Models\ContactSetting;
use App\Models\VillageBudget;
use App\Models\VillageProfile;
use App\Models\VillageStatistic;
use App\Support\ArchiveLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchiveLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_years_before_both_the_current_and_the_latest_year_are_archived(): void
    {
        $this->travelTo('2026-12-10');
        $this->assertTrue(ArchiveLock::isArchived(2025, collect([2027, 2026, 2025])));
        $this->assertFalse(ArchiveLock::isArchived(2026, collect([2027, 2026, 2025])));
        $this->assertFalse(ArchiveLock::isArchived(null, collect([2026])));

        $this->travelTo('2027-01-05');
        $this->assertFalse(ArchiveLock::isArchived(2026, collect([2026, 2025])));
        $this->assertTrue(ArchiveLock::isArchived(2026, collect([2027, 2026])));
    }

    public function test_archived_years_are_view_only_in_every_menu_until_correction_mode_is_opened(): void
    {
        $this->travelTo('2026-12-10');
        $this->signInAdmin();
        foreach ([2025, 2026] as $year) {
            VillageProfile::create(['year' => $year, 'name' => 'Desa']);
            VillageStatistic::create(['year' => $year]);
            ContactSetting::create(['year' => $year]);
            VillageBudget::create(['year' => $year, 'revenue' => 1, 'expenditure' => 1, 'development' => 1]);
        }

        foreach (['profil', 'statistik', 'kontak', 'apbdes'] as $menu) {
            $this->withoutVite()->get("/admin/{$menu}?tahun=2025")->assertOk()
                ->assertSeeText('Data tahun 2025 sudah menjadi arsip')->assertSeeText('Koreksi data arsip')
                ->assertDontSee('startEdit()', false)->assertDontSee('<dialog', false)->assertDontSee('name="document"', false);
            $this->get("/admin/{$menu}?tahun=2025&koreksi=1")->assertOk()
                ->assertSeeText('Mode koreksi data tahun 2025')->assertSee('startEdit()', false)
                ->assertSee('name="koreksi" value="1"', false);
            $this->get("/admin/{$menu}?tahun=2026&koreksi=1")->assertOk()
                ->assertDontSeeText('Mode koreksi')->assertSee('startEdit()', false);
        }
    }

    public function test_server_rejects_changes_to_archived_data_without_correction_mode(): void
    {
        $this->travelTo('2026-12-10');
        $this->signInAdmin();
        $disk = Storage::fake('public');
        $profile = VillageProfile::create(['year' => 2025, 'name' => 'Desa Lama']);
        $contact = ContactSetting::create(['year' => 2025, 'email' => 'lama@example.test']);
        $statistic = VillageStatistic::create(['year' => 2025, 'population' => 7]);
        $budget = VillageBudget::create(['year' => 2025, 'revenue' => 1, 'expenditure' => 1, 'development' => 1]);
        VillageProfile::create(['year' => 2026, 'name' => 'Desa']);
        ContactSetting::create(['year' => 2026]);
        VillageStatistic::create(['year' => 2026]);
        VillageBudget::create(['year' => 2026, 'revenue' => 1, 'expenditure' => 1, 'development' => 1]);

        $profileData = [
            'record_id' => $profile->id, 'year' => 2025, 'name' => 'Desa Ubah', 'head_name' => 'Kades', 'postal_code' => '12345',
            'address' => 'Alamat', 'vision_mission' => 'Visi', 'history' => 'Sejarah', 'photo' => UploadedFile::fake()->image('a.jpg'),
        ];
        // Tahun dari input tidak boleh dipakai untuk melewati kunci.
        $budgetData = ['budget_id' => $budget->id, 'year' => 2028, 'revenue' => 9, 'expenditure' => 9, 'development' => 9];
        $upload = ['budget_id' => $budget->id, 'type' => 'revenue', 'document' => UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n%%EOF")];

        $this->put('/admin/profil', $profileData)->assertSessionHasErrors('arsip');
        $this->put('/admin/kontak', ['record_id' => $contact->id, 'year' => 2025, 'email' => 'baru@example.test'])->assertSessionHasErrors('arsip');
        $this->put('/admin/statistik', config('statistik.admin_preview') + ['record_id' => $statistic->id, 'year' => 2025])->assertSessionHasErrors('arsip');
        $this->put('/admin/apbdes', $budgetData)->assertSessionHasErrors('arsip');
        $this->post('/admin/apbdes/dokumen', $upload)->assertSessionHasErrors('arsip');

        $this->assertSame('Desa Lama', $profile->fresh()->name);
        $this->assertSame('lama@example.test', $contact->fresh()->email);
        $this->assertSame(7, $statistic->fresh()->population);
        $this->assertSame([2025, 1], [$budget->fresh()->year, $budget->fresh()->revenue]);
        $this->assertSame([], $disk->allFiles());

        $this->put('/admin/apbdes', ['koreksi' => 1, 'year' => 2025] + $budgetData)->assertSessionHasNoErrors();
        $this->post('/admin/apbdes/dokumen', ['koreksi' => 1] + $upload)->assertSessionHasNoErrors();
        $this->assertSame(9, $budget->fresh()->revenue);
        $this->assertSame(1, $budget->documents()->count());
        $this->withoutVite()->get('/admin/apbdes?tahun=2025')->assertSeeText('Pendapatan Desa:')->assertSeeText('a.pdf');
    }
}
