@props(['article', 'categories'])
@php
    $open = $article->exists;
    $oldText = static fn ($key, $value) => is_scalar(old($key, $value)) ? old($key, $value) : '';
@endphp
<dialog open class="admin-dialog admin-news__editor" x-ref="editor" x-on:close="window.location.replace($root.dataset.indexUrl)" aria-labelledby="form-berita-title">
    <header>
        <h2 id="form-berita-title">{{ $open ? 'Edit Berita' : 'Tambah Berita' }}</h2>
        <a class="admin-dialog__close" href="{{ route('admin.berita') }}" aria-label="Tutup formulir">×</a>
    </header>
    <form class="admin-dialog__form" method="post" enctype="multipart/form-data"
          x-on:submit="if (saving) $event.preventDefault(); else saving = true" x-bind:aria-busy="saving.toString()"
          action="{{ $open ? route('admin.berita.update', $article) : route('admin.berita.store') }}">
        @csrf
        @if ($open) @method('PUT') @endif
        <div class="admin-field">
            <label for="edit-news-date">Hari / Tanggal</label>
            <input type="date" class="admin-input" id="edit-news-date" name="published_at" required autofocus
                   value="{{ $oldText('published_at', $article->published_at?->toDateString() ?? now()->toDateString()) }}"
                   @error('published_at') aria-invalid="true" aria-describedby="news-date-error" @enderror>
            @error('published_at')<p class="admin-form-error" id="news-date-error">{{ $message }}</p>@enderror
        </div>
        <div class="admin-field">
            <label for="edit-news-category">Kategori Berita</label>
            <select id="edit-news-category" name="news_category_id" class="admin-input" required
                    @error('news_category_id') aria-invalid="true" aria-describedby="news-category-error" @enderror>
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) $oldText('news_category_id', $article->news_category_id) === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @if ($categories->isEmpty())<p class="admin-form-error">Kategori berita belum tersedia. Jalankan seeder kategori sebelum menambah berita.</p>@endif
            @error('news_category_id')<p class="admin-form-error" id="news-category-error">{{ $message }}</p>@enderror
        </div>
        <div class="admin-field">
            <label for="edit-news-title">Judul Berita</label>
            <input id="edit-news-title" name="title" class="admin-input" value="{{ $oldText('title', $article->title) }}" maxlength="255" required
                   @error('title') aria-invalid="true" aria-describedby="news-title-error" @enderror>
            @error('title')<p class="admin-form-error" id="news-title-error">{{ $message }}</p>@enderror
        </div>
        <div class="admin-field admin-news__picture" x-data="adminImagePreview">
            <p>Gambar Berita</p>
            <div class="admin-budget__preview">
                @if ($article->image_path)
                    <img x-show="!imageUrl" src="{{ asset('storage/'.$article->image_path) }}" alt="{{ $article->image_alt }}" width="396" height="180">
                @else
                    <p x-show="!imageUrl">Belum ada gambar</p>
                @endif
                <template x-if="imageUrl"><img :src="imageUrl" alt="Pratinjau gambar berita" width="396" height="180"></template>
            </div>
            <input id="edit-news-image" name="image" class="sr-only" type="file" accept="image/jpeg,image/png"
                   x-on:change="previewImage($event)" aria-describedby="news-image-error"
                   x-bind:aria-invalid="imageError || @js($errors->has('image')) ? 'true' : null">
            <label for="edit-news-image" class="admin-button admin-budget__image-picker">Gambar<span class="sr-only"> berita</span></label>
            <div class="admin-form-error" id="news-image-error">
                @error('image')<p>{{ $message }}</p>@enderror
                <p role="status" x-text="imageError"></p>
            </div>
        </div>
        <div class="admin-field">
            <label for="edit-news-body">Isi Berita</label>
            <textarea id="edit-news-body" name="body" class="admin-input" rows="3" maxlength="10000" required
                      @error('body') aria-invalid="true" aria-describedby="news-body-error" @enderror>{{ $oldText('body', $article->body) }}</textarea>
            @error('body')<p class="admin-form-error" id="news-body-error">{{ $message }}</p>@enderror
        </div>
        <x-admin.news-gallery :article="$article" />
        <p role="status" x-show="saving" x-cloak>Berita dan media sedang disimpan. Tunggu sampai proses selesai.</p>
        <button class="admin-button admin-dialog__save" type="submit" x-bind:disabled="saving || @js($categories->isEmpty())"
                x-text="saving ? 'Menyimpan…' : @js($open ? 'Ubah' : 'Tambah')">{{ $open ? 'Ubah' : 'Tambah' }}</button>
    </form>
</dialog>
