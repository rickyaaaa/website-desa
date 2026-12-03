<x-admin.layout title="Berita Desa">
    <section class="admin-budget admin-news" x-data="adminNewsList" data-index-url="{{ route('admin.berita') }}">
        <header class="admin-page-heading admin-news__heading">
            <div><h1>Berita Desa</h1></div>
            <form class="admin-news__search" role="search" action="{{ route('admin.berita') }}">
                <label for="cari-berita-admin" class="sr-only">Cari berita</label>
                <input id="cari-berita-admin" name="q" type="search" class="admin-input" maxlength="100" placeholder="Cari berita" value="{{ $search }}">
                <button class="admin-button" type="submit">Cari</button>
            </form>
        </header>
        @if (session('news_status'))<p class="admin-form-notice" role="status">{{ session('news_status') }}</p>@endif
        @error('ids')<p class="admin-form-error" role="alert">{{ $message }}</p>@enderror
        @error('ids.*')<p class="admin-form-error" role="alert">{{ $message }}</p>@enderror

        <form id="hapus-berita" action="{{ route('admin.berita.destroy') }}" method="post">
            @csrf
            @method('DELETE')
            <div class="admin-news__table">
                <table>
                    <caption class="sr-only">Daftar berita desa</caption>
                    <thead><tr><th scope="col">No</th><th scope="col">Hari / Tanggal</th><th scope="col">Kategori</th><th scope="col">Judul Berita</th><th scope="col">Gambar Berita</th><th scope="col">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($articles as $row)
                            @php($date = $row->published_at->locale('id')->isoFormat('dddd, D MMMM YYYY'))
                            <tr>
                                <td>{{ $articles->firstItem() + $loop->index }}</td>
                                <td><time datetime="{{ $row->published_at->toDateString() }}">{{ $date }}</time></td>
                                <td>{{ $row->category->name }}</td>
                                <th scope="row"><span>{{ $row->title }}</span><small>{{ $row->category->name }} · {{ $date }}</small></th>
                                <td>{{ $row->image_path ? 'Tersedia' : 'Belum tersedia' }}</td>
                                <td>
                                    <input type="checkbox" name="ids[]" value="{{ $row->id }}" x-model="selection" x-bind:disabled="!deleting" x-show="deleting" x-cloak aria-label="Pilih {{ $row->title }}">
                                    <a class="admin-button admin-news__danger admin-news__edit-link" href="{{ route('admin.berita.edit', $row) }}" x-show="!deleting" aria-label="Edit {{ $row->title }}">Edit</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($articles->isEmpty())
                    <p class="admin-news__empty">{{ $search !== '' ? 'Tidak ada berita yang cocok.' : 'Belum ada berita.' }}</p>
                @endif
                {{ $articles->links('components.pagination') }}
            </div>
        </form>
        <div class="admin-news__actions">
            <a class="admin-button" href="{{ route('admin.berita.create') }}" x-show="!deleting">Tambah</a>
            @if ($articles->isNotEmpty())
                <button type="button" class="admin-button admin-news__danger" x-ref="deleteMode" x-show="!deleting" x-on:click="startDelete()" x-cloak>Hapus</button>
                <button type="button" class="admin-button" x-ref="cancelDelete" x-show="deleting" x-on:click="cancel()" x-cloak>Batal</button>
                <button type="button" class="admin-button admin-news__danger" x-ref="confirmDelete" x-show="deleting" x-bind:disabled="!selection.length"
                        x-on:click="$refs.confirm.showModal()" x-text="'Hapus ('+selection.length+')'" x-cloak></button>
            @endif
        </div>

        <dialog class="admin-dialog admin-news__confirm" x-ref="confirm" x-on:close="$refs.confirmDelete.focus()" aria-labelledby="hapus-berita-title">
            <h2 id="hapus-berita-title">Hapus berita?</h2>
            <p x-text="selection.length + ' berita akan dihapus dari situs desa.'"></p>
            <div class="admin-news__actions">
                <button type="button" class="admin-button" x-on:click="$refs.confirm.close()" autofocus>Batal</button>
                <button type="submit" form="hapus-berita" class="admin-button admin-news__danger">Hapus berita</button>
            </div>
        </dialog>

        @if ($editing)
            <x-admin.news-editor :article="$editing" :categories="$categories" />
        @endif
    </section>
</x-admin.layout>
