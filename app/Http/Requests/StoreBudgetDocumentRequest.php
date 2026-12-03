<?php

namespace App\Http\Requests;

use App\Enums\BudgetItemType;
use App\Support\VillageUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBudgetDocumentRequest extends FormRequest
{
    protected $errorBag = 'budgetDocument';

    public function rules(): array
    {
        return [
            'budget_id' => ['required', 'integer', 'exists:village_budgets,id'],
            'type' => ['required', Rule::in(array_column(BudgetItemType::cases(), 'value'))],
            'document' => VillageUpload::pdfRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'document.required' => 'Pilih dokumen PDF yang akan diunggah.',
            'document.file' => 'Dokumen tidak dapat dibaca.',
            'document.mimes' => 'Dokumen harus berupa PDF.',
            'document.extensions' => 'Nama dokumen harus berekstensi .pdf.',
            'document.max' => 'Ukuran dokumen maksimal 5 MB.',
            'document.uploaded' => 'Dokumen gagal diunggah. Periksa ukuran file dan coba lagi.',
            'budget_id.exists' => 'Anggaran tersebut belum tersedia.',
            'type.in' => 'Pilih jenis dokumen yang tersedia.',
        ];
    }
}
