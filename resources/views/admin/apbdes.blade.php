@php
    $fields = [
        'year' => ['label' => 'Tahun Anggaran', 'min' => 1000, 'max' => 9999],
        'revenue' => ['label' => 'Pendapatan', 'min' => 0, 'max' => 999999999999999],
        'expenditure' => ['label' => 'Belanja Desa', 'min' => 0, 'max' => 999999999999999],
        'development' => ['label' => 'Pembangunan', 'min' => 0, 'max' => 999999999999999],
    ];
@endphp
<x-admin.layout title="APBDes">
    @php
        $adding = ! $budget && request()->boolean('tambah');
        $suggestedYear = $years->isNotEmpty() ? $years->max() + 1 : (int) date('Y');
        $amount = fn (string $name) => is_string(old($name)) ? old($name) : ($budget ? number_format($budget->{$name}, 0, ',', '.') : '');
    @endphp
    <section class="admin-budget" x-data="adminEditor" data-open-editor="{{ ! $locked && ($errors->getBag('default')->any() || $adding) ? 'yes' : 'no' }}" aria-labelledby="judul-admin-apbdes">
        <header class="admin-page-heading">
            <div><h1 id="judul-admin-apbdes">APBDES</h1></div>
            @unless ($locked)<button class="admin-button admin-button--edit" type="button" x-ref="edit" x-on:click="startEdit()">{{ $budget ? 'Edit' : 'Tambah' }}</button>@endunless
        </header>

        <div class="admin-budget__fields">
            <x-admin.year-filter class="admin-year-filter--inline" :years="$years" :selected="$budget?->year" route="admin.apbdes" id="tahun-dikelola"
                                 :add-url="$budget ? route('admin.apbdes', ['tambah' => 1]) : null" :adding="! $budget && $years->isNotEmpty()" />
            <x-admin.archive-notice route="admin.apbdes" :year="$budget?->year" :archived="$archived" :correcting="$correcting" />
            @if (session('budget_status'))<p class="admin-form-notice" role="status">{{ session('budget_status') }}</p>@endif
            @foreach ($fields as $name => $field)
                <div class="admin-field">
                    <label for="ringkasan-{{ $name }}">{{ $field['label'] }}</label>
                    <output id="ringkasan-{{ $name }}" class="admin-input">
                        @if ($name === 'year') {{ $budget?->year ?? 'Belum tersedia' }} @else <x-public.rupiah :amount="$budget?->{$name}" /> @endif
                    </output>
                </div>
            @endforeach

            @if (! $budget)
                <section class="admin-budget__documents" aria-labelledby="kelola-dokumen-apbdes">
                    <h2 id="kelola-dokumen-apbdes">Dokumen Rincian APBDes (PDF)</h2>
                    <p>Simpan dulu data anggaran tahun ini lewat tombol <strong>Tambah</strong>. Setelah itu, dokumen rincian PDF bisa diunggah di bagian ini.</p>
                </section>
            @else
                <section class="admin-budget__documents" aria-labelledby="kelola-dokumen-apbdes">
                    <h2 id="kelola-dokumen-apbdes">Dokumen Rincian APBDes (PDF)</h2>
                    @if ($budget->documents->isNotEmpty())
                        <ul>
                            @foreach ($budget->documents as $document)
                                <li><strong>{{ $document->type->label() }}:</strong> <a class="admin-complaints__link" href="{{ route('apbdes.dokumen', $document) }}">{{ $document->original_name }}</a></li>
                            @endforeach
                        </ul>
                    @elseif ($locked)
                        <p>Tidak ada dokumen untuk tahun ini.</p>
                    @endif
                    @unless ($locked)
                    <form method="post" action="{{ route('admin.apbdes.dokumen') }}" enctype="multipart/form-data" class="admin-field"
                          x-data="budgetPdfUpload" data-upload-error="{{ $errors->getBag('budgetDocument')->first('document') }}"
                          x-on:submit="submit($event)" x-on:pageshow.window="sending = false" x-bind:aria-busy="sending.toString()">
                        @csrf
                        <input type="hidden" name="budget_id" value="{{ $budget->id }}">
                        @if ($correcting)<input type="hidden" name="koreksi" value="1">@endif
                        @error('budget_id', 'budgetDocument')<p class="admin-form-error">{{ $message }}</p>@enderror
                        <label for="jenis-apbdes-pdf">Jenis dokumen</label>
                        <select class="admin-input" id="jenis-apbdes-pdf" name="type" required>
                            <option value="revenue" @selected(old('type') === 'revenue')>Pendapatan Desa</option>
                            <option value="expenditure" @selected(old('type') === 'expenditure')>Belanja Desa</option>
                            <option value="development" @selected(old('type') === 'development')>Pembangunan</option>
                        </select>
                        @error('type', 'budgetDocument')<p class="admin-form-error">{{ $message }}</p>@enderror
                        <label for="apbdes-pdf">File PDF</label>
                        <input id="apbdes-pdf" class="admin-input" type="file" name="document" accept="application/pdf,.pdf" required
                               aria-describedby="apbdes-pdf-info apbdes-pdf-error" @error('document', 'budgetDocument') aria-invalid="true" @enderror
                               x-on:change="select($event)" x-bind:aria-invalid="error ? 'true' : null">
                        <p id="apbdes-pdf-info">Maksimal 5 MB. Unggahan menggantikan PDF untuk jenis dokumen yang dipilih.</p>
                        <p id="apbdes-pdf-error" class="admin-form-error" aria-live="polite" x-text="error">{{ $errors->getBag('budgetDocument')->first('document') }}</p>
                        <p class="admin-budget__selection" role="status" x-text="selection ? 'Siap diunggah: '+selection : ''"></p>
                        <button class="admin-button" type="submit" x-bind:disabled="sending" x-text="sending ? 'Mengunggah…' : 'Unggah PDF'">Unggah PDF</button>
                    </form>
                    @endunless
                </section>
            @endif
        </div>

        @unless ($locked)
        <dialog class="admin-dialog" x-ref="dialog" x-on:close="$refs.edit.focus()" aria-labelledby="judul-edit-apbdes">
            <header>
                <h2 id="judul-edit-apbdes">APBDES</h2>
                <button class="admin-dialog__close" type="button" x-on:click="$refs.dialog.close()" aria-label="Tutup formulir">×</button>
            </header>
            <form class="admin-dialog__form" method="post" action="{{ route('admin.apbdes.update') }}" x-ref="editForm">
                @csrf
                @method('PUT')
                <input type="hidden" name="budget_id" value="{{ $budget?->id }}">
                @if ($correcting)<input type="hidden" name="koreksi" value="1">@endif
                @error('budget_id')<p class="admin-form-error" role="alert">Anggaran tersebut belum tersedia.</p>@enderror
                @foreach ($fields as $name => $field)
                    <div class="admin-field">
                        <label for="edit-{{ $name }}">{{ $field['label'] }}</label>
                        @if ($name === 'year')
                            <input class="admin-input" id="edit-year" name="year" value="{{ old('year', $budget?->year ?? $suggestedYear) }}" type="number" inputmode="numeric" step="1" required
                                   min="{{ $field['min'] }}" max="{{ $field['max'] }}" @error('year') aria-invalid="true" aria-describedby="edit-year-error" @enderror autofocus>
                        @else
                            <input class="admin-input" id="edit-{{ $name }}" name="{{ $name }}" value="{{ $amount($name) }}" type="text" inputmode="numeric" autocomplete="off" required
                                   maxlength="30" placeholder="Contoh: 1.200.000.000" @error($name) aria-invalid="true" aria-describedby="edit-{{ $name }}-error" @enderror>
                        @endif
                        @error($name)<p class="admin-form-error" id="edit-{{ $name }}-error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <button class="admin-button admin-dialog__save" type="submit">Simpan</button>
            </form>
        </dialog>
        @endunless
    </section>
</x-admin.layout>
