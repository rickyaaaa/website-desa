<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBudgetDocumentRequest;
use App\Models\BudgetDocument;
use App\Models\VillageBudget;
use App\Support\ArchiveLock;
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

        return view('admin.apbdes', ['years' => $years, 'budget' => $budget] + ArchiveLock::state($request, $budget?->year, $years));
    }

    public function update(Request $request): RedirectResponse
    {
        $id = $request->validate(['budget_id' => ['nullable', 'integer', 'exists:village_budgets,id']])['budget_id'] ?? null;
        $budget = $id ? VillageBudget::findOrFail($id) : new VillageBudget;
        ArchiveLock::ensureEditable($request, $budget->year, VillageBudget::query()->pluck('year'));
        $uniqueYear = Rule::unique('village_budgets', 'year');
        if ($budget->exists) {
            $uniqueYear->ignore($budget);
        }

        // Admin biasa menulis nominal dengan titik ribuan ("1.200.000.000") atau awalan "Rp".
        $request->merge(collect(['revenue', 'expenditure', 'development'])
            ->filter(fn (string $key) => is_string($request->input($key)))
            ->mapWithKeys(fn (string $key) => [$key => self::normalizeRupiah($request->input($key))])
            ->all());

        $data = $request->validate([
            'year' => ['required', 'integer', 'between:1000,9999', $uniqueYear],
            'revenue' => ['required', 'integer', 'between:0,999999999999999'],
            'expenditure' => ['required', 'integer', 'between:0,999999999999999'],
            'development' => ['required', 'integer', 'between:0,999999999999999'],
        ], [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka bulat tanpa koma, misalnya 1.200.000.000.',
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

        $status = $budget->wasRecentlyCreated
            ? 'Anggaran tahun '.$budget->year.' berhasil disimpan. Sekarang dokumen rincian PDF bisa diunggah di bawah.'
            : 'Anggaran berhasil disimpan.';

        return to_route('admin.apbdes', ['tahun' => $budget->year])->with('budget_status', $status);
    }

    /** "Rp 1.200.000.000" -> "1200000000"; teks lain dibiarkan agar validasi menolaknya. */
    private static function normalizeRupiah(string $value): string
    {
        $digits = preg_replace('/^\s*Rp\.?|[\s\x{00A0}.]/iu', '', $value);

        return preg_match('/\A[0-9]+\z/', $digits) ? $digits : $value;
    }

    public function upload(StoreBudgetDocumentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $budget = VillageBudget::findOrFail($data['budget_id']);
        ArchiveLock::ensureEditable($request, $budget->year, VillageBudget::query()->pluck('year'));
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
