@props(['article'])
@php
    $saved = $article->media->keyBy('id');
    $removed = collect(is_array(old('removed_media')) ? old('removed_media') : [])->filter(fn ($id) => is_scalar($id))
        ->map('strval')->intersect($saved->keys()->map('strval'))->values()->all();
    $rows = [];
    $prior = old('gallery');
    $missingFiles = false;
    $order = is_array($prior) ? $prior : $saved->map(fn ($media) => ['id' => $media->id, 'caption' => $media->caption])->values()->all();
    foreach ($order as $item) {
        if (!is_array($item) || !is_scalar($item['id'] ?? null)) {
            $missingFiles = true;
            continue;
        }
        $media = $saved->get($item['id']);
        if (!$media || in_array((string) $media->id, $removed, true)) continue;
        $rows[] = [
            'key' => 'saved-'.$media->id, 'id' => $media->id, 'type' => $media->type,
            'url' => asset('storage/'.$media->path), 'name' => $media->original_name,
            'caption' => is_string($item['caption'] ?? null) ? $item['caption'] : '',
        ];
    }
    foreach ($saved as $media) {
        if (in_array((string) $media->id, $removed, true) || in_array($media->id, array_column($rows, 'id'), true)) continue;
        $rows[] = ['key' => 'saved-'.$media->id, 'id' => $media->id, 'type' => $media->type, 'url' => asset('storage/'.$media->path), 'name' => $media->original_name, 'caption' => $media->caption ?? ''];
    }
    $galleryErrors = collect($errors->getMessages())->filter(fn ($messages, $key) => str_starts_with($key, 'gallery') || str_starts_with($key, 'removed_media'))->flatten()->unique();
@endphp
<fieldset class="news-gallery-editor" x-data="newsGalleryEditor"
          data-media="{{ json_encode($rows, JSON_THROW_ON_ERROR) }}" data-removed="{{ json_encode($removed, JSON_THROW_ON_ERROR) }}">
    <legend>Galeri Foto dan Video</legend>
    <p id="gallery-upload-hint">Foto JPG, PNG, WebP maksimal 2 MB. Video MP4, WebM maksimal 20 MB. Maksimal 20 file baru dan total 120 MB sekali simpan.</p>
    @if ($galleryErrors->isNotEmpty())
        <ul class="admin-form-error" role="alert">@foreach ($galleryErrors as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @if ($missingFiles || ($errors->any() && is_array($prior)))
        <p class="admin-form-error">Periksa kembali galeri. Unggahan baru perlu dipilih ulang setelah formulir gagal disimpan.</p>
    @endif
    <div class="news-gallery-editor__picker" x-cloak>
        <label for="news-gallery-files">Tambah foto atau video</label>
        <input id="news-gallery-files" type="file" class="admin-input" multiple x-ref="galleryPicker"
               accept="image/jpeg,image/png,image/webp,video/mp4,video/webm"
               x-on:change="addFiles($event)" aria-describedby="gallery-upload-hint gallery-upload-error">
    </div>
    <p id="gallery-upload-error" class="admin-form-error" role="status" x-text="error"></p>
    <p class="news-gallery-editor__status" role="status" x-text="notice"></p>
    <p x-show="!items.length">Belum ada media galeri. Gambar utama berita tetap digunakan sebagai sampul.</p>
    <ol class="news-gallery-editor__items">
        <template x-for="(item, index) in items" :key="item.key">
            <li :data-gallery-key="item.key">
                <div class="news-gallery-editor__preview">
                    <template x-if="item.type === 'image'">
                        <img :src="item.url" :alt="item.caption || item.name" width="320" height="200" loading="lazy">
                    </template>
                    <template x-if="item.type === 'video'">
                        <video :src="item.url" controls preload="metadata" playsinline :aria-label="item.caption || item.name"></video>
                    </template>
                </div>
                <div class="news-gallery-editor__details">
                    <p><strong x-text="item.id ? 'Sudah tersimpan' : 'Unggahan baru'"></strong> · <span x-text="index + 1"></span></p>
                    <p class="news-gallery-editor__filename" x-text="item.name"></p>
                    <template x-if="item.id">
                        <input type="hidden" :name="'gallery[' + index + '][id]'" :value="item.id">
                    </template>
                    <template x-if="!item.id">
                        <input type="file" class="sr-only" tabindex="-1" aria-hidden="true"
                               :name="'gallery[' + index + '][file]'" x-init="attachFile($el, item.file)">
                    </template>
                    <label :for="'caption-' + item.key">Keterangan <span class="sr-only" x-text="item.name"></span></label>
                    <input class="admin-input" :id="'caption-' + item.key" :name="'gallery[' + index + '][caption]'" x-model="item.caption" maxlength="500">
                    <div class="news-gallery-editor__actions">
                        <button type="button" class="admin-button" :disabled="index === 0" :aria-label="'Naikkan ' + item.name" x-on:click="move(item.key, -1)">Naik</button>
                        <button type="button" class="admin-button" :disabled="index === items.length - 1" :aria-label="'Turunkan ' + item.name" x-on:click="move(item.key, 1)">Turun</button>
                        <button type="button" class="admin-button admin-news__danger" :aria-label="'Hapus media ' + item.name" x-on:click="remove(item.key)">Hapus</button>
                    </div>
                </div>
            </li>
        </template>
    </ol>
    <template x-for="id in removed" :key="id"><input type="hidden" name="removed_media[]" :value="id"></template>
    <noscript><p>Aktifkan JavaScript untuk menambah, mengurutkan, atau menghapus media galeri.</p></noscript>
    <p x-show="items.length || removed.length" class="news-gallery-editor__hint">Perubahan galeri diterapkan setelah berita disimpan.</p>
</fieldset>
