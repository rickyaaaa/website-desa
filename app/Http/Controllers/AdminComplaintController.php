<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('status');
        $selected = is_string($filter) ? ComplaintStatus::tryFrom($filter) : null;
        $input = $request->query('q');
        $search = is_string($input) ? mb_substr(trim($input), 0, 100) : '';
        $reports = Complaint::query()->latest()->latest('id');
        if ($selected !== null) {
            $reports->where('status', $selected->value);
        }
        if ($search !== '') {
            $pattern = '%'.strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $reports->where(function ($query) use ($pattern, $search) {
                $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(phone) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(body) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(category) LIKE ? ESCAPE '!'", [$pattern]);
                if (ctype_digit($search)) {
                    $query->orWhereKey((int) $search);
                }
            });
        }

        return view('admin.pengaduan', [
            'reports' => $reports->paginate(10)->appends(['status' => $selected?->value, 'q' => $search ?: null]),
            'selected' => $selected,
            'search' => $search,
        ]);
    }

    public function show(Request $request, Complaint $complaint): View
    {
        return view('admin.pengaduan-detail', [
            'report' => $complaint,
            'hasAttachment' => $this->hasAttachment($complaint),
            'listContext' => $this->listContext($request),
        ]);
    }

    public function update(Request $request, Complaint $complaint): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ComplaintStatus::class)],
        ], [
            'status.required' => 'Pilih status pengaduan.',
            'status.enum' => 'Pilih status pengaduan yang tersedia.',
        ]);
        $complaint->status = ComplaintStatus::from($data['status']);
        $complaint->save();

        return to_route('admin.pengaduan.show', ['complaint' => $complaint, ...$this->listContext($request)])
            ->with('complaint_status', 'Status pengaduan berhasil disimpan.');
    }

    public function attachment(Complaint $complaint): StreamedResponse
    {
        abort_unless($this->hasAttachment($complaint), 404);
        $type = str_ends_with($complaint->attachment_path, '.png') ? 'image/png' : 'image/jpeg';

        return Storage::disk('local')->response($complaint->attachment_path, null, [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function hasAttachment(Complaint $complaint): bool
    {
        $path = $complaint->attachment_path;

        return $path !== null && preg_match('~\Apengaduan/[a-f0-9-]{36}\.(jpg|png)\z~', $path)
            && Storage::disk('local')->exists($path);
    }

    private function listContext(Request $request): array
    {
        $filter = $request->query('filter', $request->query('status'));
        $search = $request->query('q');
        $page = $request->query('page');

        return [
            'filter' => is_string($filter) ? ComplaintStatus::tryFrom($filter)?->value : null,
            'page' => is_string($page) && ctype_digit($page) ? $page : null,
            'q' => is_string($search) ? mb_substr(trim($search), 0, 100) : null,
        ];
    }
}
