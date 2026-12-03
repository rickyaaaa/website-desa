<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBudgetDocumentRequest;
use App\Models\BudgetDocument;
use App\Models\VillageBudget;
use App\Support\VillageUpload;
use App\Support\YearFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AdminBudgetController extends Controller
{
    public function edit(Request $request): View
    {
        $years = VillageBudget::query()->latest('year')->pluck('year');
        $year = YearFilter::resolve($request, $years);
        $budget = $request->boolean('tambah') || $year === null ? null : VillageBudget::with('documents')->where('year', $year)->first();

        return view('admin.apbdes', ['years' => $years, 'budget' => $budget]);
    }

    public function update(Request $request): RedirectResponse
    {
        $id = $request->validate(['budget_id' => ['nullable', 'integer', 'exists:village_budgets,id']])['budget_id'] ?? null;
        $budget = $id ? VillageBudget::findOrFail($id) : new VillageBudget;
        $uniqueYear = Rule::unique('village_budgets', 'year');
        if ($budget->exists) {
            $uniqueYear->ignore($budget);
        }

        $data = $request->validate([
            'year' => ['required', 'integer', 'between:1000,9999', $uniqueYear],
            'revenue' => ['required', 'integer', 'between:0,999999999999999'],
            'expenditure' => ['required', 'integer', 'between:0,999999999999999'],
            'development' => ['required', 'integer', 'between:0,999999999999999'],
        ], [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'between' => ':attribute harus antara :min dan :max.',
            'year.unique' => 'Anggaran untuk tahun ini sudah ada.',
        ], [
            'year' => 'Tahun anggaran', 'revenue' => 'Pendapatan', 'expenditure' => 'Belanja desa', 'development' => 'Pembangunan',
        ]);
        try {
            $budget->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['year' => 'Anggaran untuk tahun ini sudah ada.']);
        }

        return to_route('admin.apbdes', ['tahun' => $budget->year])->with('budget_status', 'Anggaran berhasil disimpan.');
    }

    public function upload(StoreBudgetDocumentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $budget = VillageBudget::findOrFail($data['budget_id']);
        $file = $request->file('document');
        $disk = Storage::disk('public');
        try {
            $path = VillageUpload::storePdf($file, 'apbdes/'.$budget->year);
        } catch (RuntimeException) {
            return back()->withErrors(['document' => 'Dokumen gagal disimpan. Coba unggah lagi.'], 'budgetDocument');
        }

        try {
            $oldPath = DB::transaction(function () use ($budget, $data, $file, $path) {
                $locked = VillageBudget::lockForUpdate()->findOrFail($budget->id);
                $document = $locked->documents()->firstOrNew(['type' => $data['type']]);
                $previous = $document->path;
                $document->fill([
                    'path' => $path,
                    'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                    'size_bytes' => $file->getSize(),
                ])->save();

                return $previous;
            });
        } catch (Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }
        if ($oldPath !== null && BudgetDocument::allowsPath($oldPath)) {
            $disk->delete($oldPath);
        }

        return to_route('admin.apbdes', ['tahun' => $budget->fresh()->year])->with('budget_status', 'Dokumen PDF berhasil disimpan.');
    }
}
