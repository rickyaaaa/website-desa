<?php

namespace Database\Seeders;

use App\Enums\BudgetItemType;
use App\Models\VillageBudget;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class VillageBudgetSeeder extends Seeder
{
    public function run(): void
    {
        $year = config('apbdes.tahun');
        $summary = config('apbdes.ringkasan');

        foreach ([$year => 100, $year - 1 => 80] as $budgetYear => $scale) {
            DB::transaction(function () use ($budgetYear, $year, $summary, $scale) {
                $budget = VillageBudget::firstOrCreate(['year' => $budgetYear], [
                    'revenue' => intdiv($summary['pendapatan']['jumlah'] * $scale, 100),
                    'expenditure' => intdiv($summary['belanja']['jumlah'] * $scale, 100),
                    'development' => intdiv($summary['pembangunan']['jumlah'] * $scale, 100),
                ]);
                if (! $budget->wasRecentlyCreated) {
                    return;
                }

                foreach (config('apbdes.komposisi') as $position => $row) {
                    $budget->items()->create([
                        'type' => BudgetItemType::Revenue, 'position' => $position,
                        'label' => $row['label'], 'amount' => intdiv($budget->revenue * $row['persen'], 100),
                    ]);
                }
                foreach (['belanja' => BudgetItemType::Expenditure, 'pembangunan' => BudgetItemType::Development] as $key => $type) {
                    foreach (config('apbdes.rincian')[$key] as $position => $row) {
                        $budget->items()->create([
                            'type' => $type, 'position' => $position,
                            'label' => $row['label'], 'amount' => intdiv($row['jumlah'] * $scale, 100),
                        ]);
                    }
                }
                if ($budgetYear === $year) {
                    $this->seedDocuments($budget);
                }
            });
        }
    }

    private function seedDocuments(VillageBudget $budget): void
    {
        $types = ['pendapatan' => BudgetItemType::Revenue, 'belanja' => BudgetItemType::Expenditure, 'pembangunan' => BudgetItemType::Development];
        foreach (config('apbdes.dokumen') as $key => $name) {
            $contents = File::get(public_path('dokumen/apbdes/'.$name));
            $path = "apbdes/contoh/{$budget->year}/{$name}";
            if (! Storage::disk('public')->put($path, $contents)) {
                throw new RuntimeException('Dokumen contoh APBDes tidak dapat disimpan.');
            }
            $budget->documents()->create([
                'type' => $types[$key], 'path' => $path, 'original_name' => $name, 'size_bytes' => strlen($contents),
            ]);
        }
    }
}
