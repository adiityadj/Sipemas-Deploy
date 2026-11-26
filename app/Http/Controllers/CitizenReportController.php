<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(Report::CATEGORIES))],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'attachment' => $this->evidenceRules(),
        ], $this->messages());

        $path = $this->storeEvidence($data['attachment']);

        try {
            $report = DB::transaction(function () use ($request, $data, $path): Report {
                $report = Report::create([
                    'user_id' => $request->user()->id,
                    'ticket' => 'BJS-'.now()->format('Y').'-'.strtoupper(bin2hex(random_bytes(6))),
                    'title' => $data['title'],
                    'category' => $data['category'],
                    'location' => $data['location'],
                    'description' => $data['description'],
                    'attachment_path' => $path,
                    'status' => 'menunggu_verifikasi',
                ]);

                $report->updates()->create([
                    'user_id' => $request->user()->id,
                    'status' => $report->status,
                    'kind' => 'submission',
                    'note' => 'Laporan dikirimkan oleh warga.',
                ]);

                return $report;
            });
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

        $data = $request->validate([
            'location' => ['required', 'string', 'max:255'],
            'attachment' => $this->evidenceRules(),
        ], $this->messages());

        $path = $this->storeEvidence($data['attachment']);

        try {
            DB::transaction(function () use ($request, $report, $data, $path): void {
                $current = Report::query()->lockForUpdate()->findOrFail($report->id);
                abort_unless($current->status === 'perlu_perbaikan', 409, 'Laporan sudah diperbarui.');

                $current->update([
                    'location' => $data['location'],
                    'status' => 'menunggu_verifikasi',
                ]);

                $current->updates()->create([
                    'user_id' => $request->user()->id,
                    'status' => $current->status,
                    'kind' => 'supplement',
                    'note' => 'Warga mengirim ulang laporan dengan lokasi dan bukti pendukung yang diperbarui.',
                    'attachment_path' => $path,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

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

    private function readTicket(Request $request): array
    {
        $input = $request->query('ticket', '');
        $ticket = is_string($input) ? strtoupper(trim($input)) : '';

        if (! is_string($input) || ($ticket !== '' && ! preg_match('/\ABJS-[0-9]{4}-[A-Z0-9]{4,20}\z/', $ticket))) {
            return [substr($ticket, 0, 29), 'Masukkan nomor tiket lengkap sesuai nomor yang Anda terima.'];
        }

        return [$ticket, null];
    }

    private function evidenceRules(): array
    {
        return ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
    }

    private function messages(): array
    {
        return [
            'title.required' => 'Judul pengaduan wajib diisi.',
            'title.max' => 'Judul pengaduan maksimal :max karakter.',
            'category.required' => 'Pilih kategori pengaduan.',
            'category.in' => 'Pilih kategori pengaduan yang tersedia.',
            'location.required' => 'Lokasi kejadian wajib diisi.',
            'location.max' => 'Lokasi kejadian maksimal :max karakter.',
            'description.required' => 'Deskripsi kronologi wajib diisi.',
            'description.max' => 'Deskripsi kronologi maksimal :max karakter.',
            'attachment.required' => 'Unggah foto bukti pendukung.',
            'attachment.file' => 'Lampiran harus berupa berkas foto.',
            'attachment.mimes' => 'Gunakan foto berformat JPG, PNG, atau WebP.',
            'attachment.max' => 'Ukuran foto maksimal 5 MB.',
            'attachment.uploaded' => 'Foto gagal diunggah. Gunakan ukuran maksimal 5 MB dan coba lagi.',
        ];
    }

    private function storeEvidence(UploadedFile $attachment): string
    {
        $path = $attachment->store('report-evidence', 'local');

        if ($path === false) {
            throw new RuntimeException('Bukti pendukung gagal disimpan.');
        }

        return $path;
    }
}
