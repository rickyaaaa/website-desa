<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreComplaintRequest;
use App\Models\ContactSetting;
use App\Models\Complaint;
use App\Support\VillageUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ComplaintController extends Controller
{
    public function store(StoreComplaintRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $file = $request->file('foto');
        $path = null;
        if ($file !== null) {
            try {
                $path = VillageUpload::storeImage($file, 'pengaduan', 'local');
            } catch (RuntimeException) {
                return back()->withInput()->withErrors(['foto' => 'Foto gagal disimpan. Silakan pilih kembali dan coba lagi.']);
            }
        }

        try {
            $complaint = Complaint::create([
                'name' => $data['nama'], 'email' => $data['email'], 'phone' => $data['telepon'],
                'category' => $data['kategori'], 'body' => $data['keluhan'], 'attachment_path' => $path,
                'attachment_name' => $file ? Str::limit($file->getClientOriginalName(), 250, '') : null,
            ]);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return to_route('pengaduan.sukses')->with('complaint_submitted', $complaint->id);
    }

    public function success(Request $request): Response|RedirectResponse
    {
        $id = $request->session()->pull('complaint_submitted');
        if (! is_numeric($id)) {
            return to_route('pengaduan');
        }

        $complaint = Complaint::find((int) $id);
        if ($complaint === null) {
            return to_route('pengaduan');
        }

        $number = ContactSetting::internationalNumber(ContactSetting::latestRecord()?->whatsapp);
        $reference = 'PENG-'.str_pad((string) $complaint->id, 6, '0', STR_PAD_LEFT);
        $message = implode("\n", [
            'Halo Admin Desa Sepang, saya sudah mengirim pengaduan melalui website.',
            'Nomor laporan: '.$reference,
            'Nama: '.$complaint->name,
            'Kategori: '.$complaint->category->label(),
            'Isi pengaduan: '.$complaint->body,
            'Waktu: '.$complaint->created_at->timezone('Asia/Makassar')->format('d-m-Y H:i').' WITA',
            'Lampiran foto: '.($complaint->attachment_path ? 'Ada' : 'Tidak ada'),
        ]);

        return response()->view('public.pengaduan-sukses', [
            'complaint' => $complaint,
            'reference' => $reference,
            'whatsappUrl' => $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : null,
        ])->header('Cache-Control', 'no-store, private');
    }
}
