<?php

namespace App\Http\Controllers;

use App\Enums\BudgetItemType;
use App\Models\BudgetDocument;
use App\Models\VillageBudget;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicBudgetController extends Controller
{
    public function index(): View
    {
        // Publik hanya melihat anggaran terbaru; tahun sebelumnya menjadi arsip di panel admin.
        $budget = VillageBudget::query()->with(['items', 'documents'])->latest('year')->first();
        $summary = $items = $documents = $composition = [];

        if ($budget !== null) {
            $groups = ['pendapatan' => 'revenue', 'belanja' => 'expenditure', 'pembangunan' => 'development'];
            $byType = $budget->items->groupBy(fn ($item) => $item->type->value);
            $fileByType = $budget->documents->keyBy(fn ($document) => $document->type->value);

            foreach ($groups as $key => $type) {
                $summary[$key] = config('apbdes.ringkasan')[$key];
                $summary[$key]['jumlah'] = $budget->{$type};
                $items[$key] = ($byType->get($type) ?? collect())->map(fn ($item) => [
                    'label' => $item->label, 'jumlah' => $item->amount,
                ])->all();
                $file = $fileByType->get($type);
                if ($file !== null && $this->hasDownload($file)) {
                    $documents[$key] = route('apbdes.dokumen', $file);
                }
            }

            $revenue = $byType->get(BudgetItemType::Revenue->value) ?? collect();
            $total = $revenue->sum('amount');
            $colors = ['#1d73a9', '#ff7e0d', '#2da12a', '#d72225', '#9362b7', '#166c68', '#a6500f'];
            if ($total > 0) {
                $composition = $revenue->where('amount', '>', 0)->values()->map(fn ($item, $index) => [
                    'label' => $item->label, 'persen' => round($item->amount * 100 / $total, 1),
                    'warna' => $colors[$index % count($colors)],
                ])->all();
            }
        }

        return view('public.apbdes', [
            'year' => $budget?->year,
            'ringkasan' => $summary, 'komposisi' => $composition, 'rincian' => $items, 'dokumen' => $documents,
        ]);
    }

    public function download(Request $request, BudgetDocument $document): StreamedResponse
    {
        $public = (int) $document->budget->year === (int) VillageBudget::query()->max('year');
        abort_unless(($public || $request->user() !== null) && $this->hasDownload($document), 404);

        $name = "apbdes-{$document->budget->year}-{$document->type->value}.pdf";

        return Storage::disk('public')->download($document->path, $name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function hasDownload(BudgetDocument $document): bool
    {
        return BudgetDocument::allowsPath($document->path) && Storage::disk('public')->exists($document->path);
    }
}
