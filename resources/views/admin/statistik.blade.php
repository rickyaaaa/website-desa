<x-admin.layout title="Statistik Desa">
    <section class="admin-budget admin-stats" x-data="adminEditor" data-open-editor="{{ ! $locked && ($errors->any() || ($isNew && request()->boolean('tambah'))) ? 'yes' : 'no' }}">
        <header class="admin-page-heading">
            <div><h1>Statistik Desa</h1></div>
            @unless ($locked)<button class="admin-button admin-button--edit" type="button" x-ref="edit" x-on:click="startEdit()">{{ $hasStatistics ? 'Edit' : 'Tambah' }}</button>@endunless
        </header>
        <x-admin.year-filter :years="$years" :selected="$selectedYear" route="admin.statistik" :add-url="route('admin.statistik', ['tambah' => 1])"
                             :adding="$isNew && $years->isNotEmpty()" :copied-from="$copiedFrom" />
        <x-admin.archive-notice route="admin.statistik" :year="$selectedYear" :archived="$archived" :correcting="$correcting" />
        <div class="admin-stats__data">
            <x-admin.stats-fields :groups="$groups" :values="$values" />
        </div>
        @if (session('stats_status'))<p class="admin-form-notice admin-preview__notice" role="status">{{ session('stats_status') }}</p>@endif
        <a class="admin-complaints__link admin-contact__public" href="{{ route('statistik') }}">Lihat Statistik Desa</a>

        @if ($hasStatistics)
        <section class="admin-stats__preview" aria-labelledby="pratinjau-statistik" data-statistics="{{ json_encode($values, JSON_THROW_ON_ERROR) }}">
            <h2 id="pratinjau-statistik">Pratinjau Grafik</h2>
            <p class="admin-form-error" role="status" data-statistics-status></p>
            <div class="admin-stats__charts">
                @foreach (array_slice($groups, 1, preserve_keys: true) as $group => $fields)
                    <figure>
                        <figcaption>{{ $group }}</figcaption>
                        <div class="admin-stats__canvas">
                            <canvas aria-hidden="true" data-fields="{{ json_encode($fields, JSON_THROW_ON_ERROR) }}"></canvas>
                        </div>
                    </figure>
                @endforeach
            </div>
        </section>
        @endif

        @unless ($locked)
        <dialog class="admin-dialog" x-ref="dialog" x-on:close="$refs.edit.focus()" aria-labelledby="edit-statistik-title">
            <header>
                <h2 id="edit-statistik-title">Statistik Desa {{ $isNew ? '(Tahun Baru)' : $record->year }}</h2>
                <button class="admin-dialog__close" type="button" x-on:click="$refs.dialog.close()" aria-label="Tutup formulir">×</button>
            </header>
            <form class="admin-dialog__form admin-stats__form" method="post" action="{{ route('admin.statistik.update') }}" x-ref="editForm">
                @csrf
                @method('PUT')
                <x-admin.year-field :record="$record" id="edit-statistik-year" />
                <x-admin.stats-fields :groups="$groups" :values="$values" edit />
                <button class="admin-button admin-dialog__save" type="submit">Simpan</button>
            </form>
        </dialog>
        @endunless
    </section>
</x-admin.layout>
