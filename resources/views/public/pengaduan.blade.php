@php($oldText = static fn ($name) => is_string(old($name)) ? old($name) : '')
<x-public.layout title="Pengaduan Desa">
    <div class="complaints-page">
        <header class="public-page-heading">
            <h1>Pengaduan Desa</h1>
        </header>

        <div class="complaints-page__columns">
            <form class="complaints-form" method="post" action="{{ route('pengaduan.store') }}" enctype="multipart/form-data" novalidate x-data="complaintForm"
                  data-field-errors="{{ json_encode($errors->getMessages(), JSON_THROW_ON_ERROR) }}" x-on:submit="submit($event)" x-on:input="retryField($event.target)"
                  x-bind:aria-busy="submitting.toString()" x-on:pageshow.window="submitting = false">
                @csrf
                <p class="complaints-form__instructions">Kolom bertanda <span aria-hidden="true">*</span><span class="sr-only">bintang</span> wajib diisi.</p>
                <div class="complaints-field">
                    <label for="pengaduan-nama">Nama <span aria-hidden="true">*</span></label>
                    <input id="pengaduan-nama" name="nama" value="{{ $oldText('nama') }}" autocomplete="name" maxlength="120" required
                           @error('nama') aria-invalid="true" @enderror x-bind:aria-invalid="errors.nama ? 'true' : null" aria-describedby="pengaduan-nama-error">
                    <p id="pengaduan-nama-error" class="complaints-field__error" aria-live="polite" x-text="errors.nama || ''">{{ $errors->first('nama') }}</p>
                </div>
                <div class="complaints-field">
                    <label for="pengaduan-email">Email <span aria-hidden="true">*</span></label>
                    <input id="pengaduan-email" name="email" value="{{ $oldText('email') }}" type="email" autocomplete="email" maxlength="254" required
                           @error('email') aria-invalid="true" @enderror x-bind:aria-invalid="errors.email ? 'true' : null" aria-describedby="pengaduan-email-error">
                    <p id="pengaduan-email-error" class="complaints-field__error" aria-live="polite" x-text="errors.email || ''">{{ $errors->first('email') }}</p>
                </div>
                <div class="complaints-field">
                    <label for="pengaduan-telepon">Telepon <span aria-hidden="true">*</span></label>
                    <input id="pengaduan-telepon" name="telepon" value="{{ $oldText('telepon') }}" type="tel" autocomplete="tel" maxlength="24" required
                           @error('telepon') aria-invalid="true" @enderror x-bind:aria-invalid="errors.telepon ? 'true' : null" aria-describedby="pengaduan-telepon-error">
                    <p id="pengaduan-telepon-error" class="complaints-field__error" aria-live="polite" x-text="errors.telepon || ''">{{ $errors->first('telepon') }}</p>
                </div>
                <div class="complaints-field">
                    <label for="pengaduan-kategori">Kategori <span aria-hidden="true">*</span></label>
                    <select id="pengaduan-kategori" name="kategori" required @error('kategori') aria-invalid="true" @enderror
                            x-bind:aria-invalid="errors.kategori ? 'true' : null" aria-describedby="pengaduan-kategori-error">
                        <option value="">Pilih kategori</option>
                        @foreach (\App\Enums\ComplaintCategory::cases() as $category)
                            <option value="{{ $category->value }}" @selected($oldText('kategori') === $category->value)>{{ $category->label() }}</option>
                        @endforeach
                    </select>
                    <p id="pengaduan-kategori-error" class="complaints-field__error" aria-live="polite" x-text="errors.kategori || ''">{{ $errors->first('kategori') }}</p>
                </div>
                <div class="complaints-field">
                    <label for="pengaduan-keluhan">Keluhan <span aria-hidden="true">*</span></label>
                    <textarea id="pengaduan-keluhan" name="keluhan" rows="3" maxlength="2000" required @error('keluhan') aria-invalid="true" @enderror
                              x-bind:aria-invalid="errors.keluhan ? 'true' : null" aria-describedby="pengaduan-keluhan-error">{{ $oldText('keluhan') }}</textarea>
                    <p id="pengaduan-keluhan-error" class="complaints-field__error" aria-live="polite" x-text="errors.keluhan || ''">{{ $errors->first('keluhan') }}</p>
                </div>
                <x-public.complaint-photo />
                <button type="submit" class="complaints-button complaints-button--submit" x-bind:disabled="submitting"
                        x-text="submitting ? 'Mengirim…' : 'Kirim Pengaduan'">Kirim Pengaduan</button>
            </form>

            <aside class="complaints-side" aria-label="Informasi pengaduan">
                <section class="complaints-panel" aria-labelledby="dokumen-pengaduan">
                    <h2 id="dokumen-pengaduan">Dokumen Pengaduan</h2>
                    <div class="complaints-panel__body">
                        <img src="{{ asset('images/pengaduan/jalan-desa.webp') }}" alt="Contoh foto pengaduan berupa jalan desa yang berlubang" width="396" height="297" fetchpriority="high">
                        <div class="complaints-panel__download">
                            <img src="{{ asset('images/pengaduan/pdf.webp') }}" alt="" width="42" height="49">
                            <strong>Dokumen Pengaduan.pdf</strong>
                            <span>Belum tersedia</span>
                        </div>
                    </div>
                </section>
                <div class="complaints-panel complaints-panel--contact">
                    <img src="{{ asset('images/pengaduan/kontak.webp') }}" alt="" width="46" height="46">
                    <p>Hubungi pihak Desa Sepang untuk menindaklanjuti pengaduan Anda.</p>
                </div>
            </aside>
        </div>
    </div>
</x-public.layout>
