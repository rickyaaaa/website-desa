<?php

namespace Tests\Feature;

use App\Enums\BudgetItemType;
use App\Models\VillageBudget;
use Database\Seeders\VillageBudgetSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BudgetModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_preserves_existing_edits_and_adds_downloadable_fixtures(): void
    {
        $disk = Storage::fake('public');
        $this->seed(VillageBudgetSeeder::class);
        $budget = VillageBudget::where('year', 2025)->sole();
        $budget->update(['expenditure' => 123]);

        $this->seed(VillageBudgetSeeder::class);

        $this->assertSame([2025, 2024], VillageBudget::latest('year')->pluck('year')->all());
        $this->assertSame(123, $budget->fresh()->expenditure);
        $this->assertSame(11, $budget->items()->count());
        $this->assertSame(3, $budget->documents()->count());
        foreach ($budget->documents as $document) {
            $disk->assertExists($document->path);
        }
    }

    public function test_budget_items_keep_exact_amounts_and_are_deleted_with_the_budget(): void
    {
        $budget = VillageBudget::create(['year' => 2025, 'revenue' => 5_000_000_001, 'expenditure' => 0, 'development' => 0]);
        $budget->items()->create(['type' => BudgetItemType::Revenue, 'label' => 'Dana desa', 'amount' => 5_000_000_001]);
        $document = $budget->documents()->create([
            'type' => BudgetItemType::Revenue,
            'path' => 'apbdes/2025/pendapatan.pdf',
            'original_name' => 'Pendapatan.pdf',
            'size_bytes' => 2_048,
        ]);

        $item = $budget->items()->sole();
        $this->assertSame(5_000_000_001, $item->budget->revenue);
        $this->assertSame(5_000_000_001, $item->amount);
        $this->assertSame(BudgetItemType::Revenue, $item->type);
        $this->assertTrue($document->budget->is($budget));
        $budget->delete();
        $this->assertDatabaseMissing('budget_items', ['id' => $item->id]);
        $this->assertDatabaseMissing('budget_documents', ['id' => $document->id]);
    }

    public function test_each_year_can_have_only_one_budget(): void
    {
        $attributes = ['year' => 2025, 'revenue' => 0, 'expenditure' => 0, 'development' => 0];
        VillageBudget::create($attributes);

        $this->expectException(QueryException::class);
        VillageBudget::create($attributes);
    }
}
