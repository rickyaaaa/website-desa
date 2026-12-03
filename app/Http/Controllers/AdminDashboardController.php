<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\VillageStatistic;
use App\Support\YearFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        // Kartu metrik mengikuti tahun Statistik yang dipilih; tabel pengaduan tidak difilter.
        $years = VillageStatistic::years();
        $selectedYear = YearFilter::resolve($request, $years);
        $stats = $selectedYear === null ? null : VillageStatistic::forYear($selectedYear)->first();
        $metrics = [
            ['label' => 'Kartu Keluarga', 'value' => $stats?->households, 'theme' => 'families', 'image' => 'images/admin/dashboard/kartu-keluarga.png', 'dimensions' => [106, 88], 'target' => 'stat-keluarga'],
            ['label' => 'Penduduk Desa', 'value' => $stats?->population, 'theme' => 'residents', 'image' => 'images/admin/dashboard/penduduk.png', 'dimensions' => [72, 88], 'target' => 'stat-penduduk'],
            ['label' => 'Wilayah Dusun', 'value' => $stats?->hamlets, 'theme' => 'hamlets', 'image' => 'images/berita/infrastruktur.png', 'dimensions' => [68, 64], 'target' => 'stat-dusun'],
        ];

        return view('admin.dashboard', [
            'metrics' => $metrics,
            'years' => $years,
            'selectedYear' => $selectedYear,
            'reports' => Complaint::query()->latest()->latest('id')->limit(5)->get(),
            'pending' => Complaint::where('status', ComplaintStatus::Pending->value)->count(),
        ]);
    }
}
