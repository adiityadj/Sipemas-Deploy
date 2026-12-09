<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\User;
use App\Support\ReportEvidence;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CitizenReportController extends Controller
{
    public function index(Request $request): View
    {
        [$ticket, $searchError] = $this->readTicket($request);

        $ownedReports = Report::query()->where('user_id', $request->user()->id);
        $counts = (clone $ownedReports)->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')->pluck('total', 'status');
        $kpis = [
            ['label' => 'Total pengaduan', 'value' => $counts->sum(), 'icon' => 'inbox', 'tone' => 'slate'],
            [
                'label' => 'Dalam proses',
                'value' => $counts->only(['menunggu_verifikasi', 'ditugaskan', 'sedang_ditangani', 'menunggu_pemeriksaan'])->sum(),
                'icon' => 'clock',
                'tone' => 'blue',
            ],
            ['label' => 'Perlu perbaikan', 'value' => $counts->get('perlu_perbaikan', 0), 'icon' => 'alert', 'tone' => 'amber'],
            ['label' => 'Selesai', 'value' => $counts->get('selesai', 0), 'icon' => 'check', 'tone' => 'emerald'],
        ];

        $reports = $ownedReports
            ->with(['updates' => fn (HasMany $query) => $query
                ->whereIn('kind', ['request_changes', 'submit_result', 'finish'])
                ->latest('id')])
            ->when($ticket !== '', fn (Builder $query) => $query->where('ticket', $ticket))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('reports.index', compact('reports', 'ticket', 'searchError', 'kpis'));
    }

    public function create(): View
    {
        return view('reports.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateReport($request);
        $path = $this->storeEvidence($data['attachment']);

        try {
            $report = DB::transaction(function () use ($request, $data, $path): Report {
                $this->ensureActiveResident($request);

                $report = Report::create([
                    ...Arr::except($data, 'attachment'),
                    'user_id' => $request->user()->id,
                    'ticket' => 'BJS-'.now()->format('Y').'-'.strtoupper(bin2hex(random_bytes(6))),
                    'attachment_path' => $path,
                    'status' => 'menunggu_verifikasi',
                ]);

                $report->updates()->create([
                    'user_id' => $request->user()->id,
                    'status' => $report->status,
                    'kind' => 'submission',
                    'note' => 'Laporan dikirimkan oleh warga.',
                    'attachment_path' => $path,
                ]);

                return $report;
            }, attempts: 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        return redirect()->route('reports.index')->with('submittedReport', [
            'id' => $report->id,
            'ticket' => $report->ticket,
        ]);
    }

    public function show(Request $request, Report $report): View
    {
        $this->authorizeOwner($request, $report);

        $report->load([
            'officer',
            'updates' => fn (HasMany $query) => $query
                ->where(fn (Builder $scope) => $scope->whereNull('kind')->orWhere('kind', '!=', 'guidance'))
                ->with('user')
                ->orderBy('id'),
        ]);
        $latestByKind = $report->updates->keyBy('kind');

        return view('reports.show', [
            'report' => $report,
            'revision' => $latestByKind->get('request_changes'),
            'fieldResult' => $latestByKind->get('submit_result'),
            'finalReview' => $latestByKind->get('finish'),
        ]);
    }

    public function supplement(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeOwner($request, $report);
        abort_unless($report->status === 'perlu_perbaikan', 409, 'Laporan belum memerlukan perbaikan.');

        $data = $this->validateReport($request, evidenceRequired: ! ReportEvidence::isAvailable($report->attachment_path));
        $path = isset($data['attachment']) ? $this->storeEvidence($data['attachment']) : null;

        try {
            DB::transaction(function () use ($request, $report, $data, $path): void {
                $this->ensureActiveResident($request);
                $current = Report::query()->lockForUpdate()->findOrFail($report->id);
                $this->authorizeOwner($request, $current);
                abort_unless($current->status === 'perlu_perbaikan', 409, 'Laporan sudah diperbarui.');

                if ($path !== null) {
                    $this->preserveEvidence($current);
                }

                $current->update([
                    ...Arr::except($data, 'attachment'),
                    'attachment_path' => $path ?? $current->attachment_path,
                    'status' => 'menunggu_verifikasi',
                ]);

                $current->updates()->create([
                    'user_id' => $request->user()->id,
                    'status' => $current->status,
                    'kind' => 'supplement',
                    'note' => 'Warga mengirim ulang laporan setelah melengkapi perbaikan.',
                    'attachment_path' => $path,
                ]);
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()->route('reports.show', $report)
            ->with('success', 'Laporan sudah dilengkapi dan dikirim kembali untuk verifikasi.');
    }

    public function track(Request $request): View
    {
        [$ticket, $searchError] = $this->readTicket($request);
        $report = null;

        if ($ticket !== '' && $searchError === null) {
            $report = Report::query()
                ->select(['ticket', 'status', 'updated_at'])
                ->where('ticket', $ticket)
                ->first();
        }

        return view('reports.track', compact('ticket', 'searchError', 'report'));
    }

    private function authorizeOwner(Request $request, Report $report): void
    {
        abort_unless((int) $report->user_id === (int) $request->user()->id, 404);
    }

    private function ensureActiveResident(Request $request): void
    {
        $account = User::query()->lockForUpdate()->find($request->user()->id);
        abort_unless($account?->canSubmitReports(), 403, 'Verifikasi domisili diperlukan untuk mengirim pengaduan.');
    }

    private function readTicket(Request $request): array
    {
        $input = $request->query('ticket', '');
        $ticket = is_string($input) ? strtoupper(trim($input)) : '';

        if (! is_string($input) || ($ticket !== '' && ! preg_match('/\ABJS-[0-9]{4}-[A-Z0-9]{4,20}\z/', $ticket))) {
            return [substr($ticket, 0, 29), 'Masukkan nomor tiket lengkap sesuai nomor yang Anda terima.'];
        }

        return [$ticket, null];
    }

    private function validateReport(Request $request, bool $evidenceRequired = true): array
    {
        $category = $request->input('category');
        $subcategories = is_string($category) ? (Report::SUBCATEGORIES[$category] ?? []) : [];

        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', Rule::in(array_keys(Report::CATEGORIES))],
            'subcategory' => ['required', 'string', Rule::in(array_keys($subcategories))],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'attachment' => [
                'bail',
                $evidenceRequired ? 'required' : 'nullable',
                'file',
                'max:5120',
                static function (string $attribute, UploadedFile $file, Closure $fail): void {
                    if (! ReportEvidence::acceptsUpload($file)) {
                        $fail('Gunakan berkas JPG, PNG, WebP, PDF, atau Word (.doc atau .docx).');
                    }
                },
            ],
        ], $this->messages());
    }

    private function preserveEvidence(Report $report): void
    {
        $previous = $report->attachment_path;
        if (! $previous || $report->updates()->where('attachment_path', $previous)->exists()) {
            return;
        }

        $submission = $report->updates()->where('kind', 'submission')->whereNull('attachment_path')->first();
        if ($submission) {
            $submission->update(['attachment_path' => $previous]);

            return;
        }

        $report->updates()->create([
            'user_id' => $report->user_id,
            'status' => $report->status,
            'kind' => 'previous_evidence',
            'note' => 'Bukti kronologi sebelum revisi.',
            'attachment_path' => $previous,
        ]);
    }

    private function messages(): array
    {
        return [
            'title.required' => 'Judul pengaduan wajib diisi.',
            'title.max' => 'Judul pengaduan maksimal :max karakter.',
            'category.required' => 'Pilih kategori pengaduan.',
            'category.in' => 'Pilih kategori pengaduan yang tersedia.',
            'subcategory.required' => 'Pilih subkategori pengaduan.',
            'subcategory.in' => 'Pilih subkategori yang sesuai dengan kategori pengaduan.',
            'location.required' => 'Lokasi kejadian wajib diisi.',
            'location.max' => 'Lokasi kejadian maksimal :max karakter.',
            'description.required' => 'Deskripsi kronologi wajib diisi.',
            'description.max' => 'Deskripsi kronologi maksimal :max karakter.',
            'attachment.required' => 'Unggah bukti kronologi.',
            'attachment.file' => 'Lampiran harus berupa berkas.',
            'attachment.max' => 'Ukuran berkas maksimal 5 MB.',
            'attachment.uploaded' => 'Berkas gagal diunggah. Gunakan ukuran maksimal 5 MB dan coba lagi.',
        ];
    }

    private function storeEvidence(UploadedFile $attachment): string
    {
        $extension = strtolower($attachment->getClientOriginalExtension());
        $path = $attachment->storeAs('report-evidence', Str::random(40).'.'.$extension, 'local');

        if ($path === false) {
            throw new RuntimeException('Bukti kronologi gagal disimpan.');
        }

        return $path;
    }
}
