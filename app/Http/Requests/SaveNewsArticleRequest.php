<?php

namespace App\Http\Requests;

use App\Support\VillageUpload;
use App\Rules\NewsGalleryFile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveNewsArticleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'published_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'news_category_id' => ['required', 'integer', 'exists:news_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'image' => VillageUpload::imageRules(),
            'gallery' => ['sometimes', 'array', 'list', 'max:100'],
            'gallery.*' => ['array:id,file,caption'],
            'gallery.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('news_media', 'id')->where('news_article_id', $this->route('article')?->id ?? 0)],
            'gallery.*.file' => ['bail', 'nullable', 'file', 'max:20480', new NewsGalleryFile],
            'gallery.*.caption' => ['nullable', 'string', 'max:500'],
            'removed_media' => ['sometimes', 'array', 'list', 'max:100'],
            'removed_media.*' => ['integer', 'distinct', Rule::exists('news_media', 'id')->where('news_article_id', $this->route('article')?->id ?? 0)],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date_format' => 'Masukkan tanggal yang valid.',
            'after_or_equal' => 'Masukkan tahun antara 1000 dan 9999.',
            'before_or_equal' => 'Masukkan tahun antara 1000 dan 9999.',
            'exists' => 'Pilih kategori berita yang tersedia.',
            'image.*' => 'Pilih gambar JPG atau PNG berukuran maksimal 2 MB.',
            'gallery.max' => 'Maksimal 100 media dapat diatur sekali simpan.',
            'gallery.*.file.max' => 'Ukuran video maksimal 20 MB dan foto maksimal 2 MB.',
            'gallery.*.file.uploaded' => 'Unggahan galeri gagal. Foto maksimal 2 MB dan video maksimal 20 MB.',
            'gallery.*.caption.max' => 'Keterangan media maksimal 500 karakter.',
            'gallery.*.id.exists' => 'Media galeri tidak tersedia pada berita ini. Muat ulang halaman.',
            'removed_media.*.exists' => 'Media yang dihapus tidak tersedia pada berita ini. Muat ulang halaman.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return ['published_at' => 'Tanggal berita', 'news_category_id' => 'Kategori berita', 'title' => 'Judul berita', 'body' => 'Isi berita'];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $data = $validator->validated();
            $items = $data['gallery'] ?? [];
            $newCount = 0;
            $totalBytes = $this->file('image')?->getSize() ?? 0;
            foreach ($items as $index => $item) {
                $hasFile = isset($item['file']);
                if (isset($item['id']) === $hasFile) {
                    $validator->errors()->add("gallery.$index.file", 'Pilih satu file baru atau media yang sudah tersimpan.');
                }
                if ($hasFile) {
                    $newCount++;
                    $totalBytes += $item['file']->getSize();
                }
                if (isset($item['id']) && in_array($item['id'], $data['removed_media'] ?? [], false)) {
                    $validator->errors()->add('gallery', 'Media yang dihapus tidak boleh tetap berada di urutan galeri.');
                }
            }
            if ($newCount > 20) {
                $validator->errors()->add('gallery', 'Unggah maksimal 20 file galeri baru sekali simpan.');
            }
            if ($totalBytes > 120 * 1024 * 1024) {
                $validator->errors()->add('gallery', 'Total file sekali simpan maksimal 120 MB. Kurangi file lalu coba lagi.');
            }
        }];
    }
}
