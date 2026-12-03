<x-admin.layout title="Detail pengaduan">
    <article class="admin-complaints">
        <a class="admin-complaints__link admin-complaints__back" href="{{ route('admin.pengaduan', ['status' => $listContext['filter'], 'q' => $listContext['q'], 'page' => $listContext['page']]) }}">‹ Kembali ke daftar pengaduan</a>
        <header class="admin-complaints__heading"><h1>{{ $report->subject() }}</h1></header>
        <div class="admin-complaints__detail">
            <section class="admin-complaints__card">
                <h2>Detail laporan</h2>
                <dl>
                    <div><dt>Pelapor</dt><dd>{{ $report->name }}</dd></div>
                    <div><dt>Email</dt><dd>{{ $report->email }}</dd></div>
                    <div><dt>Telepon</dt><dd>{{ $report->phone }}</dd></div>
                    <div><dt>Kategori</dt><dd>{{ $report->category->label() }}</dd></div>
                    <div><dt>Tanggal</dt><dd><time datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->timezone('Asia/Makassar')->locale('id')->isoFormat('D MMMM YYYY') }}</time></dd></div>
                </dl>
                <h3>Keluhan</h3><p class="admin-complaints__body">{{ $report->body }}</p>
                <h3>Lampiran foto</h3>
                @if ($hasAttachment)
                    <figure>
                        <img src="{{ route('admin.pengaduan.lampiran', $report) }}" alt="Foto lampiran pengaduan" width="396" height="297">
                        <figcaption>{{ $report->attachment_name }}</figcaption>
                    </figure>
                @elseif ($report->attachment_path)
                    <p>Lampiran foto belum tersedia.</p>
                @else
                    <p>Pengaduan ini tidak memiliki lampiran.</p>
                @endif
            </section>
            <section class="admin-complaints__card">
                <h2>Status pengaduan</h2>
                <p>Status saat ini <strong class="admin-complaints__status" data-status="{{ $report->status->value }}">{{ $report->status->label() }}</strong></p>
                @if (session('complaint_status'))<p class="admin-complaints__notice" role="status">{{ session('complaint_status') }}</p>@endif
                <form method="post" action="{{ route('admin.pengaduan.update', ['complaint' => $report, ...$listContext]) }}">
                    @csrf
                    @method('PATCH')
                    <label for="ubah-status-pengaduan">Ubah status</label>
                    <select id="ubah-status-pengaduan" name="status" class="admin-input" required
                            @error('status') aria-invalid="true" aria-describedby="status-pengaduan-error" @enderror>
                        @foreach (\App\Enums\ComplaintStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected($status->value === old('status', $report->status->value))>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    @error('status')<p class="admin-form-error" id="status-pengaduan-error">{{ $message }}</p>@enderror
                    <button type="submit" class="admin-button">Simpan Status</button>
                </form>
            </section>
        </div>
    </article>
</x-admin.layout>
