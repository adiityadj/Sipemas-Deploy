<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ReportUpdate;
use App\Models\User;
use App\Support\ReportEvidence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportAttachmentController extends Controller
{
    public function show(Request $request, Report $report): StreamedResponse
    {
        $this->authorizeReport($request->user(), $report);

        return $this->attachment($report->attachment_path);
    }

    public function showUpdate(Request $request, Report $report, ReportUpdate $update): StreamedResponse
    {
        $this->authorizeReport($request->user(), $report);
        abort_unless((int) $update->report_id === $report->id, 404);
        abort_if($request->user()->role === 'warga' && $update->kind === 'guidance', 404);

        return $this->attachment($update->attachment_path);
    }

    private function authorizeReport(User $user, Report $report): void
    {
        $allowed = match ($user->role) {
            'admin', 'kades' => true,
            'petugas' => (int) $report->assigned_to === $user->id,
            'warga' => $user->canSubmitReports() && (int) $report->user_id === $user->id,
            default => false,
        };
        abort_unless($allowed, 404);
    }

    private function attachment(?string $path): StreamedResponse
    {
        $mime = ReportEvidence::mimeType($path);
        abort_unless($mime, 404);

        $disk = Storage::disk('local');
        $headers = [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if (str_starts_with($mime, 'image/')) {
            return $disk->response($path, null, $headers);
        }

        return $disk->download($path, 'bukti-kronologi.'.pathinfo($path, PATHINFO_EXTENSION), $headers);
    }
}
