<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class StaffReportController extends Controller
{
    private const ROLES = [
        'admin' => 'Panel Admin Desa',
        'petugas' => 'Tugas Saya',
        'kades' => 'Dashboard Kepala Desa',
    ];

    private const SUMMARY_CARDS = [
        'admin' => [
            ['Total Pengaduan', 'inbox', 'teal', []],
            ['Menunggu Verifikasi', 'clock', 'amber', ['menunggu_verifikasi']],
            ['Perlu Pemeriksaan', 'shield', 'purple', ['menunggu_pemeriksaan']],
            ['Selesai', 'check', 'emerald', ['selesai']],
        ],
        'petugas' => [
            ['Total Tugas Saya', 'inbox', 'blue', []],
            ['Penugasan Baru', 'clock', 'amber', ['ditugaskan']],
            ['Dalam Pengerjaan', 'tool', 'teal', ['sedang_ditangani']],
            ['Hasil Dikirim', 'check', 'emerald', ['menunggu_pemeriksaan', 'selesai']],
        ],
        'kades' => [
            ['Pengaduan Periode Ini', 'inbox', 'slate', []],
            ['Menunggu Verifikasi', 'clock', 'amber', ['menunggu_verifikasi']],
            ['Dalam Penanganan', 'tool', 'blue', ['ditugaskan', 'sedang_ditangani', 'menunggu_pemeriksaan']],
            ['Selesai', 'check', 'emerald', ['selesai']],
        ],
    ];

    private const ACTIONS = [
        'assign' => ['admin', 'menunggu_verifikasi', 'ditugaskan', 'Laporan telah diverifikasi dan ditugaskan.'],
        'request_changes' => ['admin', 'menunggu_verifikasi', 'perlu_perbaikan', 'Permintaan perbaikan dikirim ke pelapor.'],
        'accept' => ['petugas', 'ditugaskan', 'sedang_ditangani', 'Penugasan telah diterima.'],
        'progress' => ['petugas', 'sedang_ditangani', 'sedang_ditangani', 'Progres lapangan telah disimpan.'],
        'submit_result' => ['petugas', 'sedang_ditangani', 'menunggu_pemeriksaan', 'Hasil dan foto telah dikirim ke admin desa.'],
        'finish' => ['admin', 'menunggu_pemeriksaan', 'selesai', 'Pengaduan telah ditetapkan selesai.'],
        'guidance' => ['kades', null, null, 'Arahan tersimpan dan dapat dibaca oleh admin desa serta petugas yang ditugaskan.'],
    ];

    public function index(Request $request): View
    {
        return $this->listing($request);
    }

    public function show(Request $request, Report $report): View
    {
        $staff = $this->staffUser($request);
        $report = $this->visibleReports($staff)->findOrFail($report->id);

        if ($staff->role === 'kades' || ($staff->role === 'admin' && $report->status === 'menunggu_verifikasi')) {
            return $this->listing($request, $report);
        }

        return view('staff.show', [
            'staff' => $staff,
            'panelName' => self::ROLES[$staff->role],
            'selected' => $this->loadReport($report),
        ]);
    }

    public function update(Request $request, Report $report): RedirectResponse
    {
        $staff = $this->staffUser($request);
        $report = $this->visibleReports($staff)->findOrFail($report->id);
        $intent = $request->validate([
            'action' => ['required', Rule::in(array_keys(self::ACTIONS))],
            'expected_update' => ['required', 'integer', 'min:0'],
        ]);
        $action = $intent['action'];
        [$role, $from, $to, $notice] = self::ACTIONS[$action];
        abort_unless($staff->role === $role, 403);

        $rules = match ($action) {
            'assign', 'request_changes', 'finish', 'guidance' => ['note' => ['required', 'string', 'max:3000']],
            'progress' => [
                'progress' => ['required', 'integer', 'between:0,99'],
                'note' => ['required', 'string', 'max:3000'],
            ],
            'submit_result' => [
                'note' => ['required', 'string', 'max:3000'],
                'attachment' => ['required', File::types(['jpg', 'jpeg', 'png', 'webp'])->max('5mb')],
            ],
            'accept' => [],
        };
        $data = $request->validate($rules);

        $attachment = null;
        if ($action === 'submit_result') {
            $attachment = $data['attachment']->store('reports/results', 'local');
            if (! $attachment) {
                throw ValidationException::withMessages(['attachment' => 'Foto belum tersimpan. Coba unggah kembali.']);
            }
        }

        try {
            DB::transaction(function () use ($staff, $report, $intent, $action, $role, $from, $to, $data, $attachment) {
                $currentStaff = User::query()->lockForUpdate()->find($staff->id);
                abort_unless($currentStaff?->role === $role, 403);

                $assignedTo = null;
                if ($action === 'assign') {
                    $officers = $this->assignmentOfficers()->lockForUpdate()->get(['id']);
                    $problem = $this->assignmentProblem($officers->count());
                    if ($problem !== null) {
                        throw ValidationException::withMessages(['action' => $problem]);
                    }

                    $assignedTo = $officers->first()->id;
                }

                $current = $this->visibleReports($currentStaff)->lockForUpdate()->findOrFail($report->id);
                $latestUpdate = (int) $current->updates()->max('id');

                if (($from !== null && $current->status !== $from) || $latestUpdate !== (int) $intent['expected_update']) {
                    throw ValidationException::withMessages(['action' => 'Pengaduan sudah diperbarui. Periksa status terbaru sebelum mengulangi tindakan.']);
                }

                $progress = match ($action) {
                    'accept' => 0,
                    'progress' => (int) $data['progress'],
                    'submit_result' => 100,
                    default => null,
                };
                if ($action === 'progress') {
                    $acceptedAt = (int) $current->updates()->where('kind', 'accept')->max('id');
                    $lastProgress = (int) $current->updates()->where('id', '>=', $acceptedAt)->max('progress');
                    if ($progress < $lastProgress) {
                        throw ValidationException::withMessages(['progress' => 'Masukkan persentase yang sama dengan atau lebih besar dari progres sebelumnya.']);
                    }
                }

                if ($action !== 'guidance') {
                    $current->fill([
                        'status' => $to,
                        'assigned_to' => $assignedTo ?? $current->assigned_to,
                    ])->touch();
                }

                $current->updates()->create([
                    'user_id' => $staff->id,
                    'kind' => $action,
                    'status' => $current->status,
                    'note' => $data['note'] ?? 'Petugas menerima penugasan dan mulai menangani pengaduan.',
                    'progress' => $progress,
                    'attachment_path' => $attachment,
                ]);
            }, attempts: 3);
        } catch (Throwable $failure) {
            if ($attachment) {
                Storage::disk('local')->delete($attachment);
            }

            throw $failure;
        }

        return to_route('staff.show', $report)->with('success', $notice);
    }

    private function listing(Request $request, ?Report $selected = null): View
    {
        $staff = $this->staffUser($request);
        $categories = $staff->role === 'admin'
            ? Report::CATEGORIES
            : Report::CATEGORIES + Report::LEGACY_CATEGORIES;
        $filters = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(array_keys($categories))],
            'status' => ['nullable', Rule::in(array_keys(Report::STATUSES))],
            'month' => ['nullable', 'date_format:Y-m'],
        ])->valid();

        $search = $filters['q'] ?? '';
        $category = $filters['category'] ?? '';
        $status = $filters['status'] ?? '';
        $month = $filters['month'] ?? $selected?->created_at->format('Y-m') ?? now()->format('Y-m');
        $monthStart = Carbon::createFromFormat('!Y-m', $month);
        $query = $this->visibleReports($staff);

        if ($staff->role === 'kades') {
            $query->where('created_at', '>=', $monthStart)
                ->where('created_at', '<', $monthStart->copy()->addMonth());
        }

        $counts = (clone $query)->selectRaw('status, count(*) as total')
            ->groupBy('status')->pluck('total', 'status');
        $kpis = array_map(function (array $card) use ($counts): array {
            [$label, $icon, $tone, $statuses] = $card;

            return [
                'label' => $label,
                'icon' => $icon,
                'tone' => $tone,
                'value' => $statuses === [] ? $counts->sum() : $counts->only($statuses)->sum(),
            ];
        }, self::SUMMARY_CARDS[$staff->role]);

        $reports = $query
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                ->whereLike('ticket', '%'.$search.'%')->orWhereLike('title', '%'.$search.'%')))
            ->when($category !== '', fn (Builder $query) => $query->where('category', $category))
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->with('officer:id,name')
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        if (! $selected && $staff->role === 'admin') {
            $selected = $reports->firstWhere('status', 'menunggu_verifikasi');
        }

        if (! $selected && $staff->role === 'kades') {
            $selected = $reports->first();
        }

        $officers = $staff->role === 'admin' && $selected?->status === 'menunggu_verifikasi'
            ? $this->assignmentOfficers()->get(['id', 'name'])
            : collect();
        $assignmentProblem = $this->assignmentProblem($officers->count());

        return view('staff.index', [
            'staff' => $staff,
            'panelName' => self::ROLES[$staff->role],
            'reports' => $reports,
            'selected' => $selected ? $this->loadReport($selected) : null,
            'categories' => $categories,
            'statuses' => Report::STATUSES,
            'search' => $search,
            'category' => $category,
            'status' => $status,
            'month' => $month,
            'monthLabel' => $monthStart->locale('id')->translatedFormat('F Y'),
            'kpis' => $kpis,
            'reviews' => $counts->get('menunggu_pemeriksaan', 0),
            'assignmentOfficer' => $assignmentProblem === null ? $officers->first() : null,
            'assignmentProblem' => $assignmentProblem,
        ]);
    }

    private function assignmentOfficers(): Builder
    {
        return User::query()->where('role', 'petugas')->orderBy('id')->limit(2);
    }

    private function assignmentProblem(int $count): ?string
    {
        return match ($count) {
            0 => 'Buat akun Petugas agar laporan bisa ditugaskan.',
            1 => null,
            default => 'Penugasan otomatis tersedia jika hanya ada satu akun dengan peran Petugas.',
        };
    }

    private function staffUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user && isset(self::ROLES[$user->role]), 403);

        return $user;
    }

    private function visibleReports(User $staff): Builder
    {
        return Report::query()->when(
            $staff->role === 'petugas',
            fn (Builder $query) => $query->where('assigned_to', $staff->id),
        );
    }

    private function loadReport(Report $report): Report
    {
        return $report->load([
            'user:id,name',
            'officer:id,name',
            'updates' => fn ($query) => $query->reorder('id', 'desc'),
            'updates.user:id,name',
        ]);
    }
}
