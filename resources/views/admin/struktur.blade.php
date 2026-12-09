@php
    $old = static fn (string $key, $default) => is_string(old($key, $default)) ? old($key, $default) : '';
@endphp
<x-admin.layout title="Struktur Organisasi">
    <section class="admin-budget" x-data="adminEditor" data-open-editor="{{ $editing ? 'yes' : 'no' }}" aria-labelledby="admin-struktur-title">
        <header class="admin-page-heading">
            <div><h1 id="admin-struktur-title">Struktur Organisasi</h1></div>
            <a class="admin-button admin-button--edit" x-ref="edit" href="{{ route('admin.profil.struktur', ['tambah' => 1]) }}">Tambah</a>
        </header>
        <x-admin.profile-tabs />
        @if (session('official_status'))<p class="admin-form-notice admin-preview__notice" role="status">{{ session('official_status') }}</p>@endif

        <div class="admin-officials">
            <section aria-labelledby="unit-kepala-desa">
                <h2 id="unit-kepala-desa">Kepala Desa</h2>
                <ul>
                    <li>
                        <span class="admin-officials__photo">@if ($head?->head_photo_path)<img src="{{ asset('storage/'.$head->head_photo_path) }}" alt="" width="48" height="48">@endif</span>
                        <p><strong>{{ $head?->head_name ?: 'Nama belum diisi' }}</strong><span>Kepala Desa</span></p>
                        <div class="admin-officials__actions"><a class="admin-complaints__link" href="{{ route('admin.beranda') }}">Ubah di menu Beranda</a></div>
                    </li>
                </ul>
            </section>
            @foreach ($units as $unit)
                @php($members = $officials->get($unit->value, collect()))
                <section aria-labelledby="unit-{{ $unit->value }}">
                    <h2 id="unit-{{ $unit->value }}">{{ $unit->label() }}</h2>
                    @if ($members->isEmpty())<p>Belum ada jabatan di bagian ini.</p>@endif
                    <ul>
                        @foreach ($members as $official)
                            <li>
                                <span class="admin-officials__photo">@if ($official->photo_path)<img src="{{ asset('storage/'.$official->photo_path) }}" alt="" width="48" height="48">@endif</span>
                                <p><strong>{{ $official->name ?: 'Nama belum diisi' }}</strong><span>{{ $official->position }}</span></p>
                                <div class="admin-officials__actions">
                                    <form method="post" action="{{ route('admin.profil.struktur.urutan', $official) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" name="arah" value="naik" @disabled($loop->first)>Naik<span class="sr-only"> {{ $official->position }}</span></button>
                                        <button type="submit" name="arah" value="turun" @disabled($loop->last)>Turun<span class="sr-only"> {{ $official->position }}</span></button>
                                    </form>
                                    <a href="{{ route('admin.profil.struktur', ['ubah' => $official->id]) }}">Ubah<span class="sr-only"> {{ $official->position }}</span></a>
                                    <form method="post" action="{{ route('admin.profil.struktur.destroy', $official) }}" data-nama="{{ $official->position }}"
                                          x-on:submit="confirm('Hapus '+$el.dataset.nama+' dari struktur organisasi?') || $event.preventDefault()">
                                        @csrf
                                        @method('DELETE')
                                        <button class="admin-officials__delete" type="submit">Hapus<span class="sr-only"> {{ $official->position }}</span></button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
        <a class="admin-complaints__link admin-contact__public" href="{{ route('profil') }}#struktur-desa">Lihat di halaman Profil Desa</a>

        @if ($editing)
            <dialog class="admin-dialog" x-ref="dialog" x-on:close="$refs.edit.focus()" aria-labelledby="edit-struktur-title">
                <header>
                    <h2 id="edit-struktur-title">{{ $editing->exists ? 'Ubah Perangkat Desa' : 'Tambah Perangkat Desa' }}</h2>
                    <button class="admin-dialog__close" type="button" x-on:click="$refs.dialog.close()" aria-label="Tutup formulir">×</button>
                </header>
                <form class="admin-dialog__form" method="post" enctype="multipart/form-data" x-ref="editForm"
                      action="{{ $editing->exists ? route('admin.profil.struktur.update', $editing) : route('admin.profil.struktur.store') }}">
                    @csrf
                    @if ($editing->exists) @method('PUT') @endif
                    <div class="admin-field">
                        <label for="perangkat-nama">Nama (boleh dikosongkan)</label>
                        <input id="perangkat-nama" name="name" class="admin-input" maxlength="160" autofocus value="{{ $old('name', $editing->name) }}"
                               @error('name') aria-invalid="true" aria-describedby="perangkat-nama-error" @enderror>
                        @error('name')<p class="admin-form-error" id="perangkat-nama-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="admin-field">
                        <label for="perangkat-jabatan">Jabatan</label>
                        <input id="perangkat-jabatan" name="position" class="admin-input" maxlength="120" required value="{{ $old('position', $editing->position) }}"
                               @error('position') aria-invalid="true" aria-describedby="perangkat-jabatan-error" @enderror>
                        @error('position')<p class="admin-form-error" id="perangkat-jabatan-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="admin-field">
                        <label for="perangkat-bagian">Bagian</label>
                        <select id="perangkat-bagian" name="unit" class="admin-input" required @error('unit') aria-invalid="true" aria-describedby="perangkat-bagian-error" @enderror>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->value }}" @selected($old('unit', $editing->unit?->value ?? 'sekretariat') === $unit->value)>{{ $unit->label() }}</option>
                            @endforeach
                        </select>
                        @error('unit')<p class="admin-form-error" id="perangkat-bagian-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="admin-field" x-data="adminImagePreview">
                        <label for="perangkat-foto">Foto (opsional)</label>
                        @if ($editing->photo_path)
                            <img class="admin-profile__new-photo" x-show="!imageUrl" src="{{ asset('storage/'.$editing->photo_path) }}" alt="Foto saat ini" width="140" height="140">
                        @endif
                        <template x-if="imageUrl"><img class="admin-profile__new-photo" :src="imageUrl" alt="Pratinjau foto baru" width="140" height="140"></template>
                        <input id="perangkat-foto" name="photo" class="admin-input" type="file" accept="image/jpeg,image/png" x-on:change="previewImage($event)"
                               aria-describedby="perangkat-foto-hint @error('photo') perangkat-foto-error @enderror" @error('photo') aria-invalid="true" @enderror>
                        <p id="perangkat-foto-hint">JPG atau PNG, maksimal 2 MB.</p>
                        <p class="admin-form-error" aria-live="polite" x-text="imageError"></p>
                        @error('photo')<p class="admin-form-error" id="perangkat-foto-error">{{ $message }}</p>@enderror
                        @if ($editing->photo_path)
                            <label class="admin-officials__remove"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto saat ini</label>
                        @endif
                    </div>
                    <button class="admin-button admin-dialog__save" type="submit">Simpan</button>
                </form>
            </dialog>
        @endif
    </section>
</x-admin.layout>
