<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ReportUpdate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportAttachmentController extends Controller
{
    public function show(Request $request, Report $report): StreamedResponse
    {
        $this->authorizeReport($request->user(), $report);

        return $this->photo($report->attachment_path);
    }

    public function updatePhoto(Request $request, Report $report, ReportUpdate $update): StreamedResponse
    {
        $this->authorizeReport($request->user(), $report);
        abort_unless((int) $update->report_id === $report->id, 404);
        abort_if($request->user()->role === 'warga' && $update->kind === 'guidance', 404);

        return $this->photo($update->attachment_path);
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

    private function photo(?string $path): StreamedResponse
    {
        $disk = Storage::disk('local');
        $mime = match (strtolower(pathinfo($path ?? '', PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => null,
        };
        abort_unless($path && $mime && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
