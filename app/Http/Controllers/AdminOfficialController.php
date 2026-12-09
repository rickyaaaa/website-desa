<?php

namespace App\Http\Controllers;

use App\Enums\OfficialUnit;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\Support\VillageUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class AdminOfficialController extends Controller
{
    public function index(Request $request): View
    {
        $editing = null;
        $id = $request->query('ubah');
        if ($request->boolean('tambah')) {
            $editing = new VillageOfficial;
        } elseif (is_string($id) && ctype_digit($id)) {
            $editing = VillageOfficial::find($id);
        }

        return view('admin.struktur', [
            'units' => OfficialUnit::cases(),
            'officials' => VillageOfficial::ordered()->get()->groupBy(fn (VillageOfficial $official) => $official->unit->value),
            'head' => VillageProfile::latestRecord(),
            'editing' => $editing,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new VillageOfficial);
    }

    public function update(Request $request, VillageOfficial $official): RedirectResponse
    {
        return $this->save($request, $official);
    }

    public function move(Request $request, VillageOfficial $official): RedirectResponse
    {
        $up = $request->validate(['arah' => ['required', Rule::in(['naik', 'turun'])]])['arah'] === 'naik';

        DB::transaction(function () use ($official, $up): void {
            $siblings = VillageOfficial::where('unit', $official->unit->value)->ordered()->lockForUpdate()->get()->all();
            $from = array_search($official->id, array_map(fn (VillageOfficial $sibling) => $sibling->id, $siblings), true);
            $to = $up ? $from - 1 : $from + 1;
            if ($from !== false && isset($siblings[$to])) {
                [$siblings[$from], $siblings[$to]] = [$siblings[$to], $siblings[$from]];
            }
            foreach ($siblings as $index => $sibling) {
                $sibling->update(['sort_order' => $index + 1]);
            }
        });

        return to_route('admin.profil.struktur')->with('official_status', 'Urutan '.$official->position.' diperbarui.');
    }

    public function destroy(VillageOfficial $official): RedirectResponse
    {
        $official->delete();
        VillageOfficial::deletePhoto($official->photo_path);

        return to_route('admin.profil.struktur')->with('official_status', $official->position.' dihapus dari struktur organisasi.');
    }

    private function save(Request $request, VillageOfficial $official): RedirectResponse
    {
        $data = $request->validate([
            'unit' => ['required', Rule::enum(OfficialUnit::class)],
            'position' => ['required', 'string', 'max:120'],
            'name' => ['nullable', 'string', 'max:160'],
            'photo' => VillageUpload::imageRules(),
        ], [
            'unit.*' => 'Pilih bagian yang tersedia.',
            'position.required' => 'Jabatan wajib diisi.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.*' => 'Gunakan foto JPG atau PNG.',
            '*.max' => 'Gunakan paling banyak :max karakter.',
        ]);
        unset($data['photo']);
        $previous = $uploaded = null;

        if ($request->hasFile('photo')) {
            try {
                $uploaded = VillageUpload::storeImage($request->file('photo'), 'perangkat');
            } catch (RuntimeException) {
                return back()->withInput()->withErrors(['photo' => 'Foto gagal disimpan. Coba unggah lagi.']);
            }
        }
        if ($uploaded !== null || $request->boolean('hapus_foto')) {
            $previous = $official->photo_path;
            $data['photo_path'] = $uploaded;
        }

        $unit = OfficialUnit::from($data['unit']);
        if (! $official->exists || $official->unit !== $unit) {
            $data['sort_order'] = VillageOfficial::nextOrder($unit);
        }

        try {
            $official->fill($data)->save();
        } catch (Throwable $exception) {
            if ($uploaded !== null) {
                Storage::disk('public')->delete($uploaded);
            }
            throw $exception;
        }
        VillageOfficial::deletePhoto($previous);

        return to_route('admin.profil.struktur')->with('official_status', $official->position.' berhasil disimpan.');
    }
}
