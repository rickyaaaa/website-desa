@php
    $fields = ['name' => 'Nama Desa', 'postal_code' => 'Kode Pos', 'address' => 'Alamat Desa', 'vision_mission' => 'Visi dan Misi Desa', 'history' => 'Sejarah Desa'];
    $multiline = ['vision_mission' => 3000, 'history' => 12000];
    $photos = ['photo' => 'Foto Desa'];
@endphp
<x-admin.layout title="Profil Desa">
    <section class="admin-budget" x-data="adminEditor" data-open-editor="{{ ! $locked && ($errors->any() || ($isNew && request()->boolean('tambah'))) ? 'yes' : 'no' }}">
        <header class="admin-page-heading">
            <div><h1>Profil Desa</h1></div>
            @unless ($locked)<button class="admin-button admin-button--edit" type="button" x-ref="edit" x-on:click="startEdit()">{{ $hasProfile ? 'Edit' : 'Tambah' }}</button>@endunless
        </header>
        <x-admin.profile-tabs />
        <x-admin.year-filter :years="$years" :selected="$selectedYear" route="admin.profil" :add-url="route('admin.profil', ['tambah' => 1])"
                             :adding="$isNew && $years->isNotEmpty()" :copied-from="$copiedFrom" />
        <x-admin.archive-notice route="admin.profil" :year="$selectedYear" :archived="$archived" :correcting="$correcting" />
        @if (session('profile_status'))<p class="admin-form-notice admin-preview__notice" role="status">{{ session('profile_status') }}</p>@endif
        <p class="admin-preview__notice">Nama, foto, dan sambutan Kepala Desa diubah di menu <a class="admin-complaints__link" href="{{ route('admin.beranda') }}">Beranda</a>.</p>
        <div class="admin-preview__summary">
            <div class="admin-preview__values">
                @foreach ($fields as $key => $label)
                    <div @class(['admin-field', 'admin-preview__wide' => $key === 'address' || isset($multiline[$key])])>
                        <label for="profil-{{ $key }}">{{ $label }}</label>
                        <output id="profil-{{ $key }}" class="admin-input">{{ $profile->{$key} ?: 'Belum tersedia' }}</output>
                    </div>
                @endforeach
                @foreach ($boundaryLabels as $key => $label)
                    <div class="admin-field">
                        <label for="profil-boundary-{{ $key }}">{{ $label }}</label>
                        <output id="profil-boundary-{{ $key }}" class="admin-input">{{ $profile->boundaries[$key] ?? 'Belum tersedia' }}</output>
                    </div>
                @endforeach
            </div>
            <div class="admin-field admin-budget__image admin-preview__image">
                <h2>Foto Desa</h2>
                <div class="admin-budget__preview">
                    @if ($profile->photo_path)
                        <img src="{{ asset('storage/'.$profile->photo_path) }}" alt="Foto Desa Sepang" width="412" height="162">
                    @else
                        <p>Belum ada foto</p>
                    @endif
                </div>
                <a class="admin-complaints__link" href="{{ route('profil') }}">Lihat Profil Desa</a>
            </div>
        </div>
        @unless ($locked)
        <dialog class="admin-dialog" x-ref="dialog" x-on:close="$dispatch('reset-profile-image'); $refs.edit.focus()" aria-labelledby="edit-profil-title">
            <header>
                <h2 id="edit-profil-title">Profil Desa {{ $isNew ? '(Tahun Baru)' : $profile->year }}</h2>
                <button class="admin-dialog__close" type="button" x-on:click="$refs.dialog.close()" aria-label="Tutup formulir">×</button>
            </header>
            <form class="admin-dialog__form admin-preview__edit" method="post" action="{{ route('admin.profil.update') }}" enctype="multipart/form-data" x-ref="editForm">
                @csrf
                @method('PUT')
                <x-admin.year-field :record="$profile" id="edit-profil-year" class="admin-preview__wide" />
                @foreach ($fields as $key => $label)
                    @php($value = is_string(old($key, $profile->{$key})) ? old($key, $profile->{$key}) : '')
                    <div @class(['admin-field', 'admin-preview__wide' => !in_array($key, ['postal_code', 'address'], true)])>
                        <label for="edit-profil-{{ $key }}">{{ $label }}</label>
                        @if (isset($multiline[$key]))
                            <textarea id="edit-profil-{{ $key }}" name="{{ $key }}" class="admin-input" rows="2" maxlength="{{ $multiline[$key] }}"
                                      required @error($key) aria-invalid="true" aria-describedby="profil-error-{{ $key }}" @enderror>{{ $value }}</textarea>
                        @else
                            <input id="edit-profil-{{ $key }}" name="{{ $key }}" class="admin-input" value="{{ $value }}" required
                                   @if ($key === 'postal_code') inputmode="numeric" pattern="[0-9]{5}" maxlength="5" title="5 digit kode pos" @else maxlength="{{ $key === 'address' ? 255 : 160 }}" @endif
                                   @if ($key === 'name') autofocus @endif @error($key) aria-invalid="true" aria-describedby="profil-error-{{ $key }}" @enderror>
                        @endif
                        @error($key)<p class="admin-form-error" id="profil-error-{{ $key }}">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <fieldset class="admin-preview__wide admin-profile__boundaries">
                    <legend>Batas Wilayah di Beranda</legend>
                    @if ($isNew && $years->isNotEmpty())<p class="admin-preview__wide">Jika semua dikosongkan, batas wilayah tahun {{ $years->first() }} dipakai.</p>@endif
                    @error('boundaries')<p class="admin-form-error" role="alert">{{ $message }}</p>@enderror
                    @foreach ($boundaryLabels as $key => $label)
                        @php($value = old('boundaries.'.$key, $profile->boundaries[$key] ?? ''))
                        <div class="admin-field">
                            <label for="edit-boundary-{{ $key }}">{{ $label }}</label>
                            <input id="edit-boundary-{{ $key }}" name="boundaries[{{ $key }}]" class="admin-input" type="text" maxlength="160"
                                   value="{{ is_string($value) ? $value : '' }}" @error('boundaries.'.$key) aria-invalid="true" aria-describedby="boundary-error-{{ $key }}" @enderror>
                            @error('boundaries.'.$key)<p class="admin-form-error" id="boundary-error-{{ $key }}">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </fieldset>
                @foreach ($photos as $key => $label)
                    <div class="admin-field admin-preview__wide" x-data="adminImagePreview" x-on:reset-profile-image.window="resetImage()">
                        <label for="edit-profil-{{ $key }}">{{ $label }} (opsional)</label>
                        <input id="edit-profil-{{ $key }}" name="{{ $key }}" class="admin-input" type="file" accept="image/jpeg,image/png"
                               x-on:change="previewImage($event)" aria-describedby="profil-hint-{{ $key }} @error($key) profil-error-{{ $key }} @enderror"
                               @error($key) aria-invalid="true" @enderror>
                        <template x-if="imageUrl"><img class="admin-profile__new-photo" :src="imageUrl" alt="Pratinjau {{ strtolower($label) }}" width="200" height="140"></template>
                        <p id="profil-hint-{{ $key }}">JPG atau PNG, maksimal 2 MB.@if ($isNew && $years->isNotEmpty()) Jika tidak diunggah, foto tahun {{ $years->first() }} dipakai.@endif</p>
                        <p class="admin-form-error" aria-live="polite" x-text="imageError"></p>
                        @error($key)<p class="admin-form-error" id="profil-error-{{ $key }}">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <button class="admin-button admin-dialog__save admin-preview__wide" type="submit">Simpan</button>
            </form>
        </dialog>
        @endunless
    </section>
</x-admin.layout>
