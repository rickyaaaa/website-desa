<x-admin.layout title="Pengaduan">
    <div class="admin-complaints">
        <header class="admin-complaints__heading"><h1>Pengaduan Warga</h1></header>
        <form class="admin-complaints__search" method="get" action="{{ route('admin.pengaduan') }}" role="search">
            <label for="cari-pengaduan">Cari pengaduan</label>
            <input id="cari-pengaduan" name="q" type="search" class="admin-input" maxlength="100" value="{{ $search }}" placeholder="Nama, kategori, isi, atau nomor laporan">
            @if ($selected)<input type="hidden" name="status" value="{{ $selected->value }}">@endif
            <button class="admin-button" type="submit">Cari</button>
        </form>
        <form class="admin-complaints__filter" method="get" action="{{ route('admin.pengaduan') }}">
            <label for="status-pengaduan">Status pengaduan</label>
            <select id="status-pengaduan" name="status" class="admin-input">
                <option value="">Semua status</option>
                @foreach (\App\Enums\ComplaintStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected($status === $selected)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <button class="admin-button" type="submit">Tampilkan</button>
        </form>
        <div class="admin-complaints__table">
            @if ($reports->count())
                <table>
                    <caption class="sr-only">Daftar pengaduan warga</caption>
                    <thead><tr><th scope="col">Pengaduan</th><th scope="col">Kategori</th><th scope="col">Tanggal</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        @foreach ($reports as $report)
                            @php($date = $report->created_at->timezone('Asia/Makassar'))
                            <tr>
                                <th scope="row">
                                    <a class="admin-complaints__link" href="{{ route('admin.pengaduan.show', ['complaint' => $report, 'filter' => $selected?->value, 'q' => $search ?: null, 'page' => $reports->currentPage() > 1 ? $reports->currentPage() : null]) }}">{{ $report->subject() }}</a>
                                    <span>{{ $report->name }}</span>
                                    <span class="admin-complaints__stack">{{ $report->category->label() }} · {{ $date->locale('id')->isoFormat('D MMM YYYY') }}</span>
                                </th>
                                <td>{{ $report->category->label() }}</td>
                                <td><time datetime="{{ $date->toDateString() }}">{{ $date->locale('id')->isoFormat('D MMM YYYY') }}</time></td>
                                <td><span class="admin-complaints__status" data-status="{{ $report->status->value }}">{{ $report->status->label() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="admin-complaints__empty">{{ $search !== '' ? 'Tidak ada pengaduan yang cocok.' : ($selected ? 'Belum ada pengaduan dengan status ini.' : 'Belum ada pengaduan.') }}</p>
            @endif
        </div>
        {{ $reports->links('components.pagination') }}
    </div>
</x-admin.layout>
