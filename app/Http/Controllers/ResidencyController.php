<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResidencyController extends Controller
{
    public function show(Request $request): View
    {
        return view('residency.show', ['account' => $request->user()]);
    }

    public function resubmit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
        ], [
            'name.required' => 'Masukkan nama lengkap.',
            'name.max' => 'Nama lengkap maksimal :max karakter.',
            'address.required' => 'Masukkan alamat domisili beserta RT dan RW.',
            'address.max' => 'Alamat domisili maksimal :max karakter.',
        ]);

        DB::transaction(function () use ($request, $data): void {
            $account = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($account->role === 'warga', 403);
            if ($account->residency_status !== User::RESIDENCY_REJECTED) {
                throw ValidationException::withMessages(['address' => 'Permohonan ini sudah diperbarui. Periksa status terbaru.']);
            }

            $account->fill($data);
            $account->queueResidencyReview();
            $account->save();
        }, attempts: 3);

        return to_route('residency.show')->with('success', 'Data domisili diajukan ulang.');
    }

    public function index(): View
    {
        $accounts = User::query()
            ->where('role', 'warga')
            ->where('residency_status', User::RESIDENCY_PENDING)
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(10, ['id', 'name', 'email', 'address', 'residency_version']);

        return view('residency.index', compact('accounts'));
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
