<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateVillageStatisticRequest;
use App\Models\VillageStatistic;
use App\Support\ArchiveLock;
use App\Support\YearFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VillageStatisticController extends Controller
{
    public function index(): View
    {
        $statistic = VillageStatistic::latestRecord();

        return view('public.statistik', ['values' => $statistic?->formValues(), 'groups' => config('statistik.groups')]);
    }

    public function edit(Request $request): View
    {
        $state = YearFilter::forEdit($request, VillageStatistic::class, copyLatest: false);

        return view('admin.statistik', $state + [
            'values' => $state['record']->formValues(),
            'hasStatistics' => $state['record']->exists,
            'groups' => config('statistik.groups'),
        ]);
    }

    public function update(UpdateVillageStatisticRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $statistic = isset($data['record_id']) ? VillageStatistic::findOrFail($data['record_id']) : new VillageStatistic;
        ArchiveLock::ensureEditable($request, $statistic->year, VillageStatistic::years());
        try {
            $statistic->fill(['year' => $data['year']] + VillageStatistic::attributesFromForm($data))->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['year' => VillageStatistic::yearMessages()['year.unique']]);
        }

        return to_route('admin.statistik', ['tahun' => $statistic->year])->with('stats_status', 'Statistik desa tahun '.$statistic->year.' berhasil disimpan.');
    }
}
