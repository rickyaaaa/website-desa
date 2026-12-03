<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminComplaintTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_list_filters_database_records_and_attachment_access_is_restricted(): void
    {
        Storage::fake('local');
        $data = ['nama' => 'Warga Contoh', 'email' => 'warga@example.test', 'telepon' => '081234567890', 'kategori' => 'infrastruktur'];
        $this->post('/pengaduan', $data + ['keluhan' => 'Jalan rusak', 'foto' => UploadedFile::fake()->image('jalan.png')]);
        $report = Complaint::sole();
        $this->post('/pengaduan', $data + ['keluhan' => 'Saluran tersumbat']);
        Complaint::where('body', 'Saluran tersumbat')->update(['status' => ComplaintStatus::Resolved->value]);

        $this->signInAdmin();
        $this->withoutVite()->get('/admin/pengaduan?status=menunggu')->assertOk()
            ->assertSeeText('Jalan rusak')->assertDontSeeText('Saluran tersumbat');
        $attachment = route('admin.pengaduan.lampiran', $report);
        $this->get(route('admin.pengaduan.show', $report))->assertOk()->assertSee($attachment)->assertSeeText('warga@example.test');
        $response = $this->get($attachment)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringStartsWith("\x89PNG", $response->streamedContent());
        $this->app['auth']->forgetGuards();
        $this->get($attachment)->assertRedirect('/admin/login');
    }

    public function test_admin_can_update_report_status_and_dashboard_and_filters_reflect_it(): void
    {
        $report = Complaint::create([
            'name' => 'Warga Contoh', 'email' => 'warga@example.test', 'phone' => '081234567890',
            'category' => 'infrastruktur', 'body' => 'Lampu jalan padam.',
        ]);
        $url = route('admin.pengaduan.show', ['complaint' => $report, 'filter' => 'menunggu', 'page' => 2]);
        $this->patch(route('admin.pengaduan.update', $report), ['status' => 'selesai'])->assertRedirect('/admin/login');

        $this->signInAdmin();
        $this->withoutVite()->get('/admin/dashboard')->assertOk()->assertSeeText('1 laporan menunggu');
        $this->from($url)->patch($url, ['status' => 'unknown'])->assertRedirect($url)->assertSessionHasErrors('status');
        $this->assertSame(ComplaintStatus::Pending, $report->fresh()->status);

        $this->patch($url, ['status' => 'selesai', 'body' => 'Isi tidak boleh ditimpa'])->assertRedirect($url)->assertSessionHasNoErrors();
        $this->assertSame(ComplaintStatus::Resolved, $report->fresh()->status);
        $this->get($url)->assertOk()->assertSeeText('Status pengaduan berhasil disimpan.')
            ->assertSee('data-status="selesai"', false)->assertSeeText('Lampu jalan padam.');
        $this->get('/admin/pengaduan?status=selesai')->assertSeeText('Lampu jalan padam.');
        $this->get('/admin/pengaduan?status=menunggu')->assertDontSeeText('Lampu jalan padam.');
        $this->get('/admin/dashboard')->assertOk()->assertSeeText('0 laporan menunggu');
    }

    public function test_admin_can_search_reports_by_text_and_id_without_a_delete_action(): void
    {
        $report = Complaint::create([
            'name' => 'Warga Pencarian', 'email' => 'cari@example.test', 'phone' => '081234567890',
            'category' => 'layanan', 'body' => 'Mohon jadwal pelayanan desa.',
        ]);
        Complaint::create([
            'name' => 'Warga Lain', 'email' => 'lain@example.test', 'phone' => '081234567891',
            'category' => 'lingkungan', 'body' => 'Sampah di jalan.',
        ]);
        $this->signInAdmin();

        $this->withoutVite()->get('/admin/pengaduan?q=jadwal')->assertOk()
            ->assertSeeText('Mohon jadwal pelayanan desa.')->assertDontSeeText('Sampah di jalan.');
        $this->get('/admin/pengaduan?q='.$report->id)->assertSeeText('Mohon jadwal pelayanan desa.');
        $this->get('/admin/pengaduan?q=LAYANAN&status=menunggu')->assertSeeText('Warga Pencarian');
        $this->get('/admin/pengaduan?q=tidak-ada')->assertSeeText('Tidak ada pengaduan yang cocok.');
    }
}
