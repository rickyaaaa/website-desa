<x-admin.layout title="Dashboard">
    <div class="dashboard-page">
        <h1 class="sr-only">Dashboard Admin</h1>
        <x-admin.year-filter class="dashboard-year" :years="$years" :selected="$selectedYear" route="admin.dashboard" id="tahun-dashboard" />

        <section class="dashboard-stats" aria-label="Ringkasan desa">
            @foreach ($metrics as $metric)
                <article class="dashboard-stat dashboard-stat--{{ $metric['theme'] }}">
                    <h2><a href="{{ route('admin.statistik', array_filter(['tahun' => $selectedYear])) }}#{{ $metric['target'] }}">{{ $metric['label'] }}</a></h2>
                    <div class="dashboard-stat__total">
                        <p @class(['dashboard-stat__empty' => $metric['value'] === null])>{{ $metric['value'] === null ? 'Belum tersedia' : number_format($metric['value'], 0, ',', '.') }}</p>
                        <img src="{{ asset($metric['image']) }}" alt="" width="{{ $metric['dimensions'][0] }}" height="{{ $metric['dimensions'][1] }}">
                    </div>
                </article>
            @endforeach
        </section>

        <section class="dashboard-reports" aria-labelledby="judul-tabel-pengaduan">
            <h2 id="judul-tabel-pengaduan">Tabel Pengaduan</h2>
            <p class="dashboard-reports__pending"><a class="admin-complaints__link" href="{{ route('admin.pengaduan', ['status' => 'menunggu']) }}">{{ number_format($pending, 0, ',', '.') }} laporan menunggu</a></p>
            @if ($reports->isNotEmpty())
                <div class="dashboard-reports__table" role="region" aria-label="Pengaduan terbaru" tabindex="0">
                    <table>
                        <thead>
                            <tr><th scope="col">No</th><th scope="col">Nama Pengadu</th><th scope="col">Email</th><th scope="col">Kategori</th><th scope="col">Perihal</th><th scope="col">Tanggal</th><th scope="col">Gambar</th><th scope="col">Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($reports as $report)
                                @php($date = $report->created_at->timezone('Asia/Makassar'))
                                <tr>
                                    <td>{{ $loop->iteration }}</td><th scope="row">{{ $report->name }}</th>
                                    <td>{{ $report->email }}</td><td>{{ $report->category->label() }}</td>
                                    <td><a class="admin-complaints__link" href="{{ route('admin.pengaduan.show', $report) }}">{{ $report->subject() }}</a></td>
                                    <td><time datetime="{{ $date->toDateString() }}">{{ $date->format('d-m-Y') }}</time></td>
                                    <td>{{ $report->attachment_name ?? 'Tanpa foto' }}</td>
                                    <td><span class="admin-complaints__status" data-status="{{ $report->status->value }}">{{ $report->status->label() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p>Belum ada pengaduan untuk ditampilkan.</p>
            @endif
            <a class="admin-complaints__link dashboard-reports__all" href="{{ route('admin.pengaduan') }}">Lihat semua pengaduan</a>
        </section>
    </div>
</x-admin.layout>
