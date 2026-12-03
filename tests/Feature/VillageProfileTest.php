<?php

namespace Tests\Feature;

use App\Models\ContactSetting;
use App\Models\VillageProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VillageProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_profile_changes_and_validated_photo_appear_publicly(): void
    {
        $disk = Storage::fake('public');
        $this->signInAdmin();
        $data = [
            'name' => 'Desa Contoh', 'head_name' => 'Kepala Contoh', 'postal_code' => '01234',
            'address' => 'Alamat Contoh', 'vision_mission' => 'Visi Contoh', 'history' => 'Sejarah Contoh', 'year' => 2026,
        ];
        $this->put('/admin/profil', $data + ['photo' => UploadedFile::fake()->image('invalid.gif')])->assertSessionHasErrors('photo');
        $this->put('/admin/profil', $data + ['photo' => UploadedFile::fake()->image('foto.jpg')])->assertRedirect('/admin/profil?tahun=2026');
        $old = VillageProfile::sole()->photo_path;
        $data['record_id'] = VillageProfile::sole()->id;
        $this->withoutVite()->get('/profil')->assertOk()->assertSeeText('Kepala Contoh')->assertSeeText('01234')->assertSee($old);

        $this->put('/admin/profil', $data + ['photo' => UploadedFile::fake()->image('baru.png')])->assertRedirect('/admin/profil?tahun=2026');
        $disk->assertMissing($old);
        $disk->assertExists(VillageProfile::sole()->photo_path);
    }

    public function test_profile_preserves_postal_codes_and_remains_separate_from_existing_contact_settings(): void
    {
        $contact = ContactSetting::create(['email' => 'warga@example.test']);
        VillageProfile::create(['name' => 'Desa Contoh', 'postal_code' => '01234']);

        $profile = VillageProfile::sole();
        $this->assertSame('01234', $profile->postal_code);
        $this->assertNull($profile->head_photo_path);
        $this->assertSame('warga@example.test', $contact->fresh()->email);
    }
}
