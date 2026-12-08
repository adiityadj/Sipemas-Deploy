<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\KtpPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ResidencyController extends Controller
{
    public function show(Request $request): View
    {
        $account = $request->user();
        $hasKtpPhoto = KtpPhoto::isAvailable($account->residency_ktp_path);

        return view('residency.show', compact('account', 'hasKtpPhoto'));
    }

    public function resubmit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'ktp_photo' => KtpPhoto::rules(false),
        ], [
            'name.required' => 'Masukkan nama lengkap.',
            'name.max' => 'Nama lengkap maksimal :max karakter.',
            'address.required' => 'Masukkan alamat domisili beserta RT dan RW.',
            'address.max' => 'Alamat domisili maksimal :max karakter.',
            ...KtpPhoto::messages(),
        ]);

        $photoPath = isset($data['ktp_photo']) ? KtpPhoto::store($data['ktp_photo']) : null;

        try {
            $retiredPhoto = DB::transaction(function () use ($request, $data, $photoPath): ?string {
                $account = User::query()->lockForUpdate()->findOrFail($request->user()->id);
                abort_unless($account->role === 'warga', 403);

                $hasKtpPhoto = KtpPhoto::isAvailable($account->residency_ktp_path);
                if (! $account->canResubmitResidency($hasKtpPhoto)) {
                    throw ValidationException::withMessages(['address' => 'Permohonan ini sudah diperbarui. Periksa status terbaru.']);
                }
                if ($photoPath === null && ! $hasKtpPhoto) {
                    throw ValidationException::withMessages(['ktp_photo' => 'Unggah foto KTP untuk verifikasi akun.']);
                }

                $retiredPhoto = $photoPath !== null ? $account->residency_ktp_path : null;
                $account->fill(['name' => $data['name'], 'address' => $data['address']]);
                $account->queueResidencyReview();
                $account->residency_ktp_path = $photoPath ?? $account->residency_ktp_path;
                $account->save();

                return $retiredPhoto;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('local')->delete($photoPath);
            }

            throw $exception;
        }

        if ($retiredPhoto) {
            Storage::disk('local')->delete($retiredPhoto);
        }

        return to_route('residency.show')->with('success', 'Data domisili diajukan ulang.');
    }

    public function index(): View
    {
        $accounts = User::query()
            ->where('role', 'warga')
            ->where('residency_status', User::RESIDENCY_PENDING)
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(10, ['id', 'name', 'email', 'phone', 'address', 'residency_version', 'residency_ktp_path']);
        $photoAccountIds = $accounts->getCollection()
            ->filter(fn (User $account) => KtpPhoto::isAvailable($account->residency_ktp_path))
            ->pluck('id');

        return view('residency.index', compact('accounts', 'photoAccountIds'));
    }

    public function photo(Request $request, User $account): StreamedResponse
    {
        $viewer = $request->user();
        abort_unless($account->role === 'warga'
            && ($viewer->is($account) || in_array($viewer->role, ['admin', 'super_admin'], true)), 404);

        $path = $account->residency_ktp_path;
        $mime = KtpPhoto::mimeType($path);
        abort_unless($mime, 404);

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function review(Request $request, User $account): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'string', Rule::in([User::RESIDENCY_APPROVED, User::RESIDENCY_REJECTED])],
            'version' => ['required', 'integer', 'min:1'],
            'confirmed_match' => ['exclude_unless:decision,approved', 'accepted'],
            'note' => ['exclude_unless:decision,rejected', 'required', 'string', 'max:500'],
        ], [
            'decision.in' => 'Pilih keputusan verifikasi yang tersedia.',
            'version.required' => 'Muat ulang halaman sebelum menyimpan keputusan.',
            'confirmed_match.accepted' => 'Konfirmasikan bahwa nama dan alamat sudah dicocokkan dengan daftar warga resmi.',
            'note.required' => 'Tulis alasan agar warga tahu data yang perlu diperbaiki.',
            'note.max' => 'Alasan maksimal :max karakter.',
        ]);

        $reviewerId = $request->user()->id;
        DB::transaction(function () use ($account, $data, $reviewerId): void {
            $users = User::query()->whereKey([$account->id, $reviewerId])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $target = $users->get($account->id);
            $reviewer = $users->get($reviewerId);
            abort_unless($reviewer && in_array($reviewer->role, ['admin', 'super_admin'], true), 403);
            abort_unless($target?->role === 'warga', 404);

            if ($target->residency_status !== User::RESIDENCY_PENDING || $target->residency_version !== (int) $data['version']) {
                throw ValidationException::withMessages(['decision' => 'Data akun sudah berubah. Periksa data terbaru sebelum menyimpan keputusan.']);
            }
            if ($data['decision'] === User::RESIDENCY_APPROVED && blank($target->address)) {
                throw ValidationException::withMessages(['confirmed_match' => 'Alamat domisili belum diisi. Minta warga melengkapi datanya.']);
            }
            if ($data['decision'] === User::RESIDENCY_APPROVED && ! KtpPhoto::isAvailable($target->residency_ktp_path)) {
                throw ValidationException::withMessages(['ktp_photo' => 'Foto KTP pendaftar belum tersedia. Minta warga mengunggahnya.']);
            }

            $target->forceFill([
                'residency_status' => $data['decision'],
                'residency_version' => $target->residency_version + 1,
                'residency_reviewed_at' => now(),
                'residency_reviewed_by' => $reviewerId,
                'residency_note' => $data['note'] ?? null,
            ])->save();
        }, attempts: 3);

        return to_route('residency.index')->with('success', 'Keputusan verifikasi domisili disimpan.');
    }
}
