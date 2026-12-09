<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateVillageProfileRequest;
use App\Models\VillageProfile;
use App\Support\ArchiveLock;
use App\Support\VillageUpload;
use App\Support\YearFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AdminProfileController extends Controller
{
    private const PHOTOS = ['photo' => 'photo_path'];

    public function edit(Request $request): View
    {
        $state = YearFilter::forEdit($request, VillageProfile::class, copyLatest: false);

        return view('admin.profil', $state + [
            'profile' => $state['record'],
            'hasProfile' => $state['record']->exists,
            'boundaryLabels' => VillageProfile::BOUNDARY_LABELS,
        ]);
    }

    public function update(UpdateVillageProfileRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['photo', 'record_id']);
        $recordId = $request->validated('record_id');
        if ($recordId) {
            ArchiveLock::ensureEditable($request, VillageProfile::findOrFail($recordId)->year, VillageProfile::years());
        }
        $uploads = [];
        $disk = Storage::disk('public');

        foreach (self::PHOTOS as $field => $attribute) {
            if ($request->hasFile($field)) {
                try {
                    $uploads[$attribute] = VillageUpload::storeImage($request->file($field), 'profil');
                } catch (RuntimeException) {
                    $disk->delete(array_values($uploads));

                    return back()->withInput()->withErrors([$field => 'Foto gagal disimpan. Coba unggah lagi.']);
                }
            }
        }

        try {
            [$profile, $previous] = DB::transaction(function () use ($data, $uploads, $recordId) {
                $profile = $recordId ? VillageProfile::lockForUpdate()->findOrFail($recordId) : new VillageProfile;
                if (! $profile->exists) {
                    // Tahun baru memakai foto tahun terbaru bila admin tidak mengunggah foto baru.
                    $source = VillageProfile::latestRecord();
                    $profile->fill(array_filter($source?->only(array_values(self::PHOTOS)) ?? []));
                    // Beranda memakai tahun terbaru, jadi isinya ikut dibawa agar tidak kosong saat tahun bertambah.
                    if ($source && $data['year'] > $source->year) {
                        $profile->fill($source->only(['head_name', 'head_photo_path', 'welcome_message']));
                        if (array_filter($data['boundaries'] ?? []) === []) {
                            $data['boundaries'] = $source->boundaries ?? [];
                        }
                    }
                }
                $old = $profile->exists ? array_intersect_key($profile->getAttributes(), $uploads) : [];
                if (isset($data['boundaries'])) {
                    $data['boundaries'] = array_replace($profile->boundaries ?? [], $data['boundaries']);
                }
                $profile->fill($data + $uploads)->save();

                return [$profile, $old];
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $disk->delete(array_values($uploads));
            throw ValidationException::withMessages(['year' => VillageProfile::yearMessages()['year.unique']]);
        } catch (Throwable $exception) {
            $disk->delete(array_values($uploads));
            throw $exception;
        }

        VillageProfile::deleteUnusedPhotos($previous);

        return to_route('admin.profil', ['tahun' => $profile->year])->with('profile_status', 'Profil desa tahun '.$profile->year.' berhasil disimpan.');
    }
}
