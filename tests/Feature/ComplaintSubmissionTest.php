<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\ContactSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_submission_saves_a_pending_complaint_and_keeps_the_photo_private(): void
    {
        $private = Storage::fake('local');
        $public = Storage::fake('public');

        $this->withoutVite()->get('/pengaduan/sukses')->assertRedirect('/pengaduan');
        $this->post('/pengaduan', [
            'nama' => 'Warga Contoh', 'email' => 'contoh@example.test', 'telepon' => '081234567890',
            'kategori' => 'infrastruktur', 'keluhan' => 'Jalan perlu diperiksa.',
            'foto' => UploadedFile::fake()->image('jalan.png'), 'status' => 'selesai',
        ])->assertRedirect('/pengaduan/sukses');

        $report = Complaint::sole();
        $this->assertSame(ComplaintStatus::Pending, $report->status);
        $private->assertExists($report->attachment_path);
        $public->assertMissing($report->attachment_path);
        $this->get('/pengaduan/sukses')->assertOk()->assertSeeText('Pengaduan berhasil dikirim')
            ->assertDontSee('contoh@example.test');
        $this->get('/pengaduan/sukses')->assertRedirect('/pengaduan');
    }

    public function test_server_rejects_invalid_data_even_without_javascript(): void
    {
        $this->from('/pengaduan')->post('/pengaduan', ['nama' => ['bad'], 'email' => 'invalid'])
            ->assertRedirect('/pengaduan')->assertSessionHasErrors(['nama', 'email', 'telepon', 'kategori', 'keluhan']);
        $this->withoutVite()->get('/pengaduan')->assertOk()->assertSeeText('Masukkan alamat email yang valid.');
        $this->assertDatabaseCount('complaints', 0);
    }

    public function test_success_page_offers_whatsapp_confirmation_without_creating_a_second_report(): void
    {
        ContactSetting::create(['whatsapp' => '0812 3456 7890']);
        $this->post('/pengaduan', [
            'nama' => 'Warga WhatsApp', 'email' => 'wa@example.test', 'telepon' => '081234567890',
            'kategori' => 'layanan', 'keluhan' => 'Mohon informasi jadwal pelayanan.',
        ])->assertRedirect('/pengaduan/sukses');

        $response = $this->withoutVite()->get('/pengaduan/sukses')->assertOk();
        $response->assertSeeText('PENG-000001')->assertSee('https://wa.me/6281234567890?text=', false)
            ->assertSeeText('Konfirmasi via WhatsApp');
        $this->assertDatabaseCount('complaints', 1);
        $this->get('/pengaduan/sukses')->assertRedirect('/pengaduan');
        $this->assertDatabaseCount('complaints', 1);
    }

    public function test_success_page_explains_when_village_whatsapp_is_unavailable(): void
    {
        $this->post('/pengaduan', [
            'nama' => 'Warga Tanpa WA', 'email' => 'tanpa-wa@example.test', 'telepon' => '081234567890',
            'kategori' => 'lainnya', 'keluhan' => 'Informasi desa.',
        ]);

        $this->withoutVite()->get('/pengaduan/sukses')->assertOk()
            ->assertSeeText('Nomor WhatsApp desa belum tersedia.');
    }
}
