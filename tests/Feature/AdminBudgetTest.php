<?php

namespace Tests\Feature;

use App\Models\VillageBudget;
use Database\Seeders\VillageBudgetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBudgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_updates_existing_amounts_and_can_create_a_distinct_year(): void
    {
        $this->signInAdmin();
        $budget = VillageBudget::create(['year' => 2025, 'revenue' => 5_000_000_000, 'expenditure' => 1, 'development' => 2]);
        $values = ['year' => 2025, 'revenue' => 6_200_000_000, 'expenditure' => 4, 'development' => 8];

        $this->put('/admin/apbdes', ['budget_id' => $budget->id] + $values)->assertRedirect('/admin/apbdes?tahun=2025');
        $this->assertSame(6_200_000_000, $budget->fresh()->revenue);
        $this->put('/admin/apbdes', $values)->assertSessionHasErrors('year');
        $this->put('/admin/apbdes', array_replace($values, ['year' => 2026, 'revenue' => -1]))->assertSessionHasErrors('revenue');
        $this->put('/admin/apbdes', array_replace($values, ['year' => 2026]))->assertRedirect('/admin/apbdes?tahun=2026');
        $this->assertDatabaseCount('village_budgets', 2);
        $this->withoutVite()->get('/apbdes')->assertOk()->assertSeeText('Tahun Anggaran 2026')->assertSeeText("Rp\u{00a0}6.200.000.000");
    }

    public function test_choosing_a_new_year_opens_the_form_and_accepts_rupiah_formatted_amounts(): void
    {
        $this->signInAdmin();
        VillageBudget::create(['year' => 2025, 'revenue' => 5_000_000_000, 'expenditure' => 1, 'development' => 2]);

        $this->withoutVite()->get('/admin/apbdes?tambah=1')->assertOk()
            ->assertSee('data-open-editor="yes"', false)->assertSee('name="year" value="2026"', false);
        $this->withoutVite()->get('/admin/apbdes?tahun=2025')->assertSee('data-open-editor="no"', false)
            ->assertSee('value="5.000.000.000"', false);

        $this->put('/admin/apbdes', ['year' => 2026, 'revenue' => '1.200.000.000', 'expenditure' => 'Rp 950.000.000', 'development' => ' 300 000 000 '])
            ->assertSessionHasNoErrors()->assertRedirect('/admin/apbdes?tahun=2026');
        $budget = VillageBudget::where('year', 2026)->sole();
        $this->assertSame([1_200_000_000, 950_000_000, 300_000_000], [$budget->revenue, $budget->expenditure, $budget->development]);
        $this->withoutVite()->get('/admin/apbdes?tahun=2026')->assertSeeText('dokumen rincian PDF bisa diunggah di bawah')
            ->assertSee('name="document"', false)->assertDontSeeText('Gambar Pengelolaan');
        $this->withoutVite()->get('/admin/apbdes?tambah=1')->assertDontSee('name="document"', false)
            ->assertSeeText('Simpan dulu data anggaran tahun ini');

        $this->put('/admin/apbdes', ['year' => 2027, 'revenue' => '1.200,50', 'expenditure' => 'satu juta', 'development' => '1'])
            ->assertSessionHasErrors(['revenue', 'expenditure']);
        $this->assertDatabaseMissing('village_budgets', ['year' => 2027]);
    }

    public function test_unauthenticated_remote_requests_cannot_access_budget_admin(): void
    {
        $this->get('/admin/apbdes')->assertRedirect('/admin/login');
        $this->putJson('/admin/apbdes')->assertUnauthorized();
    }

    public function test_pdf_upload_replaces_the_previous_document_and_rejects_non_pdf_and_oversize_files(): void
    {
        $this->signInAdmin();
        $disk = Storage::fake('public');
        $this->seed(VillageBudgetSeeder::class);
        $budget = VillageBudget::where('year', 2025)->sole();
        $previous = $budget->documents()->where('type', 'revenue')->sole();
        $payload = ['budget_id' => $budget->id, 'type' => 'revenue'];

        $this->post('/admin/apbdes/dokumen', $payload + ['document' => UploadedFile::fake()->createWithContent('fake.pdf', 'text')])
            ->assertSessionHasErrorsIn('budgetDocument', 'document');
        $this->post('/admin/apbdes/dokumen', $payload + ['document' => UploadedFile::fake()->createWithContent('large.pdf', "%PDF-1.4\n".str_repeat('x', 5 * 1024 * 1024))])
            ->assertSessionHasErrorsIn('budgetDocument', 'document');
        $disk->assertExists($previous->path);

        $source = public_path('dokumen/apbdes/contoh-pendapatan-desa.pdf');
        $pdf = new UploadedFile($source, 'Pendapatan baru.pdf', 'application/pdf', UPLOAD_ERR_OK, true);
        $this->post('/admin/apbdes/dokumen', $payload + ['document' => $pdf])->assertRedirect('/admin/apbdes?tahun=2025');
        $replacement = $previous->fresh();
        $disk->assertMissing($previous->path);
        $disk->assertExists($replacement->path);
        $this->assertSame('Pendapatan baru.pdf', $replacement->original_name);
        $this->get(route('apbdes.dokumen', $replacement))->assertDownload('apbdes-2025-revenue.pdf');
    }
}
