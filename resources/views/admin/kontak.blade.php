@php
    $oldText = static fn (string $key, $default) => is_string(old($key, $default)) ? old($key, $default) : '';
    $fields = [
        'email' => ['Email', 'email', 'email', 254],
        'phone' => ['Telepon', 'telepon', 'tel', 24],
        'whatsapp' => ['WhatsApp', 'whatsapp', 'tel', 24],
        'facebook_url' => ['Facebook', 'facebook', 'url', 2048],
        'youtube_url' => ['YouTube', 'youtube', 'url', 2048],
        'instagram_url' => ['Instagram', 'instagram', 'url', 2048],
    ];
@endphp
<x-admin.layout title="Kontak">
    <section class="admin-budget admin-contact" x-data="adminEditor" data-open-editor="{{ ! $locked && ($errors->any() || ($isNew && request()->boolean('tambah'))) ? 'yes' : 'no' }}" aria-labelledby="admin-kontak-title">
        <header class="admin-page-heading">
            <div><h1 id="admin-kontak-title">KONTAK</h1></div>
            @unless ($locked)<button class="admin-button admin-button--edit" type="button" x-ref="edit" x-on:click="startEdit()">{{ $hasSetting ? 'Edit' : 'Tambah' }}</button>@endunless
        </header>
        <x-admin.year-filter :years="$years" :selected="$selectedYear" route="admin.kontak" :add-url="route('admin.kontak', ['tambah' => 1])"
                             :adding="$isNew && $years->isNotEmpty()" :copied-from="$copiedFrom" />
        <x-admin.archive-notice route="admin.kontak" :year="$selectedYear" :archived="$archived" :correcting="$correcting" />
        <div class="admin-contact__summary">
            @if (session('contact_status'))<p class="admin-form-notice" role="status">{{ session('contact_status') }}</p>@endif
            <div class="admin-field admin-contact__hours">
                <label for="stored-jam-kontak">Jam Operasional</label>
                <output id="stored-jam-kontak" class="admin-input">{{ $schedule ?: 'Belum tersedia' }}</output>
            </div>
            <div class="admin-contact__channels">
                @foreach ($fields as $name => [$label, $icon, $type, $length])
                    <div class="admin-field">
                        <label for="stored-{{ $name }}">{{ $label }}</label>
                        <div class="admin-contact__field-icon">
                            <output id="stored-{{ $name }}" class="admin-input">{{ $setting->{$name} ?: 'Belum tersedia' }}</output>
                            <img src="{{ asset('images/kontak/'.$icon.'.webp') }}" alt="" width="30" height="30">
                        </div>
                    </div>
                @endforeach
            </div>
            <a class="admin-complaints__link admin-contact__public" href="{{ route('kontak') }}">Lihat halaman Kontak</a>
        </div>

        @unless ($locked)
        <dialog class="admin-dialog" x-ref="dialog" x-on:close="$refs.edit.focus()" aria-labelledby="ubah-kontak-title">
            <header>
                <h2 id="ubah-kontak-title">KONTAK {{ $isNew ? '(Tahun Baru)' : $setting->year }}</h2>
                <button class="admin-dialog__close" type="button" x-on:click="$refs.dialog.close()" aria-label="Tutup formulir">×</button>
            </header>
            <form class="admin-dialog__form" method="post" action="{{ route('admin.kontak.update') }}" x-ref="editForm">
                @csrf
                @method('PUT')
                <x-admin.year-field :record="$setting" id="edit-kontak-year" />
                <div class="admin-field admin-contact__hours">
                    <label for="edit-jam-kontak">Jam Operasional</label>
                    <textarea id="edit-jam-kontak" class="admin-input" name="office_hours" rows="4" maxlength="1600" autofocus
                              aria-describedby="jam-kontak-hint @error('office_hours') jam-kontak-error @enderror" @error('office_hours') aria-invalid="true" @enderror>{{ $oldText('office_hours', $schedule) }}</textarea>
                    <p id="jam-kontak-hint">Gunakan waktu WITA. Tulis satu jadwal per baris, misalnya Jumat: 08:00 - 11:30.</p>
                    @error('office_hours')<p class="admin-form-error" id="jam-kontak-error">{{ $message }}</p>@enderror
                </div>
                <div class="admin-contact__channels">
                    @foreach ($fields as $name => [$label, $icon, $type, $length])
                        <div class="admin-field">
                            <label for="edit-{{ $name }}">{{ $label }}</label>
                            <div class="admin-contact__field-icon">
                                <input id="edit-{{ $name }}" type="{{ $type }}" name="{{ $name }}" class="admin-input" value="{{ $oldText($name, $setting->{$name}) }}" maxlength="{{ $length }}"
                                       @if ($type === 'url') placeholder="https://" @endif @if ($type === 'tel') inputmode="tel" @endif
                                       @error($name) aria-invalid="true" aria-describedby="contact-error-{{ $name }}" @enderror>
                                <img src="{{ asset('images/kontak/'.$icon.'.webp') }}" alt="" width="30" height="30">
                            </div>
                            @error($name)<p class="admin-form-error" id="contact-error-{{ $name }}">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
                <button class="admin-button admin-dialog__save" type="submit">Simpan</button>
            </form>
        </dialog>
        @endunless
    </section>
</x-admin.layout>
