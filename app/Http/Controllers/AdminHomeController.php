<?php

namespace App\Http\Controllers;

use App\Models\VillageProfile;
use App\Support\VillageUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/** Bagian Kepala Desa di Beranda. Selalu mengubah profil terbaru, yaitu yang tampil di halaman publik. */
class AdminHomeController extends Controller
{
    public function edit(): View
    {
        return view('admin.beranda', ['profile' => VillageProfile::latestRecord()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profile = VillageProfile::latestRecord();
        if ($profile === null) {
            return to_route('admin.beranda');
        }

        $data = $request->validate([
            'head_name' => ['required', 'string', 'max:160'],
            'welcome_message' => ['nullable', 'string', 'max:3000'],
            'head_photo' => VillageUpload::imageRules(),
        ], [
            'head_name.required' => 'Nama Kepala Desa wajib diisi.',
            'head_photo.max' => 'Ukuran foto maksimal 2 MB.',
            'head_photo.*' => 'Gunakan foto JPG atau PNG.',
            '*.max' => 'Gunakan paling banyak :max karakter.',
        ]);
        unset($data['head_photo']);
        $previous = null;

        if ($request->hasFile('head_photo')) {
            try {
                $data['head_photo_path'] = VillageUpload::storeImage($request->file('head_photo'), 'profil');
            } catch (RuntimeException) {
                return back()->withInput()->withErrors(['head_photo' => 'Foto gagal disimpan. Coba unggah lagi.']);
            }
            $previous = $profile->head_photo_path;
        }

        try {
            $profile->update($data);
        } catch (Throwable $exception) {
            if (isset($data['head_photo_path'])) {
                Storage::disk('public')->delete($data['head_photo_path']);
            }
            throw $exception;
        }
        VillageProfile::deleteUnusedPhotos([$previous]);

        return to_route('admin.beranda')->with('home_status', 'Bagian Kepala Desa di Beranda berhasil disimpan.');
    }
}
