<?php

namespace App\Http\Requests;

use App\Models\VillageStatistic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateVillageStatisticRequest extends FormRequest
{
    public function rules(): array
    {
        $fields = [...array_keys(VillageStatistic::FORM_COLUMNS), ...VillageStatistic::AGE_FIELDS, ...VillageStatistic::JOB_FIELDS];

        return VillageStatistic::yearRules($this->input('record_id')) + array_replace(array_fill_keys($fields, ['required', 'integer', 'between:0,1000000000']), [
            'luas' => ['required', 'numeric', 'decimal:0,2', 'between:0,1000000000'],
        ]);
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $fields = $validator->validated();
            $population = (int) $fields['penduduk'];
            if ((int) $fields['laki_laki'] + (int) $fields['perempuan'] !== $population) {
                $validator->errors()->add('perempuan', 'Jumlah laki-laki dan perempuan harus sama dengan jumlah penduduk.');
            }
            if (array_sum(array_intersect_key($fields, array_flip(VillageStatistic::AGE_FIELDS))) !== $population) {
                $validator->errors()->add('lansia', 'Jumlah semua kategori usia harus sama dengan jumlah penduduk.');
            }
            if (array_sum(array_intersect_key($fields, array_flip(VillageStatistic::JOB_FIELDS))) > $population) {
                $validator->errors()->add('lainnya', 'Jumlah warga menurut pekerjaan tidak boleh melebihi jumlah penduduk.');
            }
        }];
    }

    public function messages(): array
    {
        return VillageStatistic::yearMessages() + [
            'required' => 'Kolom ini wajib diisi.', 'integer' => 'Masukkan bilangan bulat.',
            'numeric' => 'Masukkan angka.', 'between' => 'Nilai harus antara 0 dan 1.000.000.000.',
            'decimal' => 'Masukkan maksimal dua angka di belakang pemisah desimal.',
        ];
    }
}
