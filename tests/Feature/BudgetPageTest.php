<?php

namespace Tests\Feature;

use App\Enums\BudgetItemType;
use App\Models\VillageBudget;
use Database\Seeders\VillageBudgetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BudgetPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_budget_has_no_placeholder_chart_or_download(): void
    {
        $this->withoutVite()->get('/apbdes')
            ->assertOk()
            ->assertSeeText('Ringkasan anggaran belum tersedia.')
            ->assertSeeText('Komposisi anggaran belum tersedia.')
            ->assertSeeText('Dokumen PDF belum tersedia.')
            ->assertSeeText('Rincian pos anggaran belum tersedia.')
            ->assertDontSee('data-budget-chart')
            ->assertDontSee('budget-documents__download');
    }

    public function test_zero_budget_is_formatted_as_zero_rupiah(): void
    {
        VillageBudget::create(['year' => 2025, 'revenue' => 0, 'expenditure' => 0, 'development' => 0]);

        $this->withoutVite()->get('/apbdes')
            ->assertOk()
            ->assertSeeText("Rp\u{00a0}0");
    }

    public function test_public_page_shows_only_the_latest_year_and_older_documents_need_an_admin(): void
    {
        Storage::fake('public');
        $this->seed(VillageBudgetSeeder::class);
        $document = VillageBudget::where('year', 2025)->sole()->documents()->where('type', BudgetItemType::Revenue)->sole();
        $url = route('apbdes.dokumen', $document);

        foreach (['/apbdes', '/apbdes?tahun=2024', '/apbdes?tahun[]=2024'] as $page) {
            $this->withoutVite()->get($page)->assertOk()->assertSeeText('Tahun Anggaran 2025')
                ->assertSeeText("Rp\u{00a0}5.000.000.000")->assertDontSeeText("Rp\u{00a0}4.000.000.000")
                ->assertSee($url)->assertDontSee('name="tahun"', false);
        }
        $this->get($url)->assertOk();

        VillageBudget::create(['year' => 2026, 'revenue' => 1, 'expenditure' => 1, 'development' => 1]);
        $this->withoutVite()->get('/apbdes')->assertSeeText('Tahun Anggaran 2026')->assertDontSee($url);
        $this->get($url)->assertNotFound();
        $this->signInAdmin();
        $this->get($url)->assertOk();
    }

    public function test_public_download_requires_an_existing_registered_pdf_within_the_budget_directory(): void
    {
        $disk = Storage::fake('public');
        $this->seed(VillageBudgetSeeder::class);
        $document = VillageBudget::where('year', 2025)->sole()->documents()->where('type', BudgetItemType::Revenue)->sole();
        $response = $this->get(route('apbdes.dokumen', $document));
        $response->assertOk()->assertDownload('apbdes-2025-revenue.pdf')->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('%PDF-', $response->streamedContent());

        $disk->delete($document->path);
        $this->get(route('apbdes.dokumen', $document))->assertNotFound();
        $disk->put('outside.pdf', '%PDF-');
        $document->update(['path' => 'apbdes/../outside.pdf']);
        $this->get(route('apbdes.dokumen', $document))->assertNotFound();
    }
}
