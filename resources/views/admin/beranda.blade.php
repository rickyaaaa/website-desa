@php
    $old = static fn (string $key, $default) => is_string(old($key, $default)) ? old($key, $default) : '';
@endphp
<x-admin.layout title="Beranda">
    <section class="admin-budget" aria-labelledby="admin-beranda-title">
        <header class="admin-page-heading">
            <div>
                <h1 id="admin-beranda-title">BERANDA</h1>
                <p>Kepala Desa dan sambutannya di halaman depan website</p>
            </div>
        </header>
        @if ($profile)
            <form class="admin-budget__fields" method="post" action="{{ route('admin.beranda.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @if (session('home_status'))<p class="admin-form-notice" role="status">{{ session('home_status') }}</p>@endif
                <div class="admin-field">
                    <label for="beranda-nama">Nama Kepala Desa</label>
                    <input id="beranda-nama" name="head_name" class="admin-input" maxlength="160" required value="{{ $old('head_name', $profile->head_name) }}"
                           @error('head_name') aria-invalid="true" aria-describedby="beranda-nama-error" @enderror>
                    @error('head_name')<p class="admin-form-error" id="beranda-nama-error">{{ $message }}</p>@enderror
                </div>
                <div class="admin-field" x-data="adminImagePreview">
                    <label for="beranda-foto">Foto Kepala Desa</label>
                    <div class="admin-portrait">
                        @if ($profile->head_photo_path)
                            <img x-show="!imageUrl" src="{{ asset('storage/'.$profile->head_photo_path) }}" alt="Foto Kepala Desa saat ini" width="160" height="160">
                        @else
                            <p x-show="!imageUrl">Belum ada foto</p>
                        @endif
                        <template x-if="imageUrl"><img :src="imageUrl" alt="Pratinjau foto baru" width="160" height="160"></template>
                    </div>
                    <input id="beranda-foto" name="head_photo" class="admin-input" type="file" accept="image/jpeg,image/png" x-on:change="previewImage($event)"
                           aria-describedby="beranda-foto-hint @error('head_photo') beranda-foto-error @enderror" @error('head_photo') aria-invalid="true" @enderror>
                    <p id="beranda-foto-hint">JPG atau PNG, maksimal 2 MB. Biarkan kosong jika foto tidak diganti.</p>
                    <p class="admin-form-error" aria-live="polite" x-text="imageError"></p>
                    @error('head_photo')<p class="admin-form-error" id="beranda-foto-error">{{ $message }}</p>@enderror
                </div>
                <div class="admin-field">
                    <label for="beranda-sambutan">Sambutan Kepala Desa</label>
                    <textarea id="beranda-sambutan" name="welcome_message" class="admin-input" rows="7" maxlength="3000"
                              @error('welcome_message') aria-invalid="true" aria-describedby="beranda-sambutan-error" @enderror>{{ $old('welcome_message', $profile->welcome_message) }}</textarea>
                    @error('welcome_message')<p class="admin-form-error" id="beranda-sambutan-error">{{ $message }}</p>@enderror
                </div>
                <div class="admin-form-actions">
                    <button class="admin-button" type="submit">Simpan</button>
                    <a class="admin-complaints__link" href="{{ route('home') }}">Lihat Beranda</a>
                </div>
            </form>
        @else
            <p class="admin-preview__notice">Isi dulu <a class="admin-complaints__link" href="{{ route('admin.profil') }}">Profil Desa</a>, lalu nama, foto, dan sambutan Kepala Desa bisa diatur di sini.</p>
        @endif
    </section>
</x-admin.layout>
