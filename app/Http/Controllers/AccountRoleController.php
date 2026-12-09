<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountRoleController extends Controller
{
    public function index(Request $request): View
    {
        $actor = $request->user();
        $roles = $this->editableRoles($actor);
        $isSuperAdmin = $actor->role === 'super_admin';
        $filters = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
        ])->valid();
        $query = $filters['q'] ?? '';
        $pattern = '%'.$query.'%';

        $visibleAccounts = User::query()
            ->when(! $isSuperAdmin, fn (Builder $accounts) => $accounts->whereIn('role', $roles));

        $counts = (clone $visibleAccounts)->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
        $kpis = [
            ['label' => 'Total Akun', 'value' => $counts->sum(), 'icon' => 'users', 'tone' => 'slate'],
        ];
        $themes = [
            'warga' => ['user', 'emerald'],
            'petugas' => ['tool', 'blue'],
            'admin' => ['shield', 'teal'],
            'kades' => ['user', 'amber'],
            'super_admin' => ['shield', 'purple'],
        ];
        foreach ($roles as $role) {
            [$icon, $tone] = $themes[$role];
            $kpis[] = [
                'label' => User::ROLES[$role],
                'value' => (int) $counts->get($role, 0),
                'icon' => $icon,
                'tone' => $tone,
            ];
        }

        $accounts = $visibleAccounts
            ->when($query !== '', fn (Builder $accounts) => $accounts->where(
                fn (Builder $users) => $users->whereLike('name', $pattern)->orWhereLike('email', $pattern)
            ))
            ->orderBy('name')->orderBy('id')
            ->paginate(15, ['id', 'name', 'email', 'role'])->withQueryString();

        return view('accounts.index', [
            'accounts' => $accounts,
            'kpis' => $kpis,
            'roleLabels' => User::ROLES,
            'editableRoles' => Arr::only(User::ROLES, $roles),
            'canDeleteAccounts' => $isSuperAdmin,
            'canDeleteOwnAccount' => $isSuperAdmin && $this->hasAnotherSuperAdmin($actor),
            'query' => $query,
        ]);
    }

    public function create(Request $request): View
    {
        return view('accounts.create', [
            'creatableRoles' => $this->creatableRoles($request->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', 'string', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed'],
        ], [
            'name.required' => 'Masukkan nama lengkap.',
            'name.max' => 'Nama lengkap maksimal :max karakter.',
            'email.required' => 'Masukkan email.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Email maksimal :max karakter.',
            'role.required' => 'Pilih peran akun.',
            'role.in' => 'Peran tersebut tidak tersedia.',
            'password.required' => 'Buat kata sandi.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.regex' => 'Kata sandi terlalu panjang atau mengandung karakter yang tidak didukung.',
            'password.confirmed' => 'Konfirmasi kata sandi belum cocok.',
        ]);

        $actorId = $request->user()->id;
        try {
            DB::transaction(function () use ($actorId, $data): void {
                $actor = User::query()->lockForUpdate()->find($actorId);
                abort_unless($actor && isset($this->creatableRoles($actor)[$data['role']]), 403);

                User::create([
                    'name' => $data['name'],
                    'email' => strtolower($data['email']),
                    'role' => $data['role'],
                    'password' => $data['password'],
                ]);
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah digunakan oleh akun lain.']);
        }

        return to_route('accounts.index')->with('success', 'Akun '.User::ROLES[$data['role']].' telah dibuat.');
    }

    public function edit(Request $request, User $account): View
    {
        $actor = $request->user();
        $roles = $this->editableRoles($actor);
        abort_unless(in_array($account->role, $roles, true), 403);

        $isLastSuperAdmin = $account->role === 'super_admin' && ! $this->hasAnotherSuperAdmin($account);

        return view('accounts.edit', [
            'account' => $account,
            'roleLabels' => User::ROLES,
            'editableRoles' => Arr::only(User::ROLES, $isLastSuperAdmin ? ['super_admin'] : $roles),
            'isLastSuperAdmin' => $isLastSuperAdmin,
        ]);
    }

    public function update(Request $request, User $account): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'current_role' => ['required', Rule::in(array_keys(User::ROLES))],
        ], [
            'role.required' => 'Pilih peran akun.',
            'role.in' => 'Peran tersebut tidak tersedia.',
            'current_role.required' => 'Muat ulang halaman sebelum mengubah peran.',
            'current_role.in' => 'Muat ulang halaman sebelum mengubah peran.',
        ]);

        $actorId = $request->user()->id;
        $target = DB::transaction(function () use ($account, $actorId, $data): User {
            $superAdmins = $this->lockSuperAdmins();
            $users = User::query()->whereKey([$actorId, $account->id])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $users->get($actorId);
            $target = $users->get($account->id);
            abort_unless($actor && $target, 404);

            $roles = $this->editableRoles($actor);
            abort_unless(in_array($target->role, $roles, true) && in_array($data['role'], $roles, true), 403);

            if ($target->role !== $data['current_role']) {
                throw ValidationException::withMessages([
                    'role' => 'Peran akun sudah berubah. Muat ulang halaman sebelum menyimpan.',
                ]);
            }

            if ($target->role === $data['role']) {
                return $target;
            }

            if ($target->role === 'super_admin' && $superAdmins->count() === 1) {
                throw ValidationException::withMessages([
                    'role' => 'Tetapkan Super Admin lain sebelum mengubah peran akun ini.',
                ]);
            }

            if ($target->role === 'petugas') {
                $this->requeueActiveAssignments($target, $actor);
            }

            $target->update(['role' => $data['role']]);

            return $target;
        }, attempts: 3);

        $destination = $actorId === $target->id ? $target->landingRoute() : 'accounts.index';

        return to_route($destination)->with('success', 'Peran akun telah disimpan.');
    }

    public function confirmDeletion(Request $request, User $account): View
    {
        $actor = $request->user();
        abort_if($actor->is($account) && ! $this->hasAnotherSuperAdmin($actor), 403,
            'Super Admin terakhir tidak dapat dihapus.');

        return view('accounts.confirm-delete', [
            'account' => $account,
            'roleLabel' => User::ROLES[$account->role] ?? $account->role,
        ]);
    }

    public function destroy(Request $request, User $account): RedirectResponse
    {
        $request->validate(['confirm_delete' => ['accepted']], [
            'confirm_delete.accepted' => 'Konfirmasi penghapusan akun terlebih dahulu.',
        ]);

        $actorId = $request->user()->id;
        DB::transaction(function () use ($actorId, $account): void {
            $superAdmins = $this->lockSuperAdmins();
            $actor = $superAdmins->find($actorId);
            abort_unless($actor, 403);

            $target = $superAdmins->find($account->id)
                ?? User::query()->lockForUpdate()->findOrFail($account->id);
            abort_if($target->is($actor) && $superAdmins->count() === 1, 403,
                'Super Admin terakhir tidak dapat dihapus.');

            $this->requeueActiveAssignments($target, $actor);

            if ($target->email !== null) {
                DB::table(config('auth.passwords.users.table'))->where('email', $target->email)->delete();
            }
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $target->id)->delete();
            }

            $target->delete();
            $photos = array_filter([$target->residency_photo_path, $target->residency_ktp_path, $target->profile_photo_path]);
            if ($photos !== []) {
                DB::afterCommit(fn () => Storage::disk('local')->delete($photos));
            }
        }, attempts: 3);

        if ($actorId === $account->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with('success', 'Akun telah dihapus.');
        }

        return to_route('accounts.index')->with('success', 'Akun telah dihapus.');
    }

    private function editableRoles(User $actor): array
    {
        return match ($actor->role) {
            'admin' => User::COMMUNITY_ROLES,
            'super_admin' => array_keys(User::ROLES),
            default => abort(403),
        };
    }

    private function creatableRoles(User $actor): array
    {
        $roles = match ($actor->role) {
            'admin' => ['petugas', 'kades'],
            'super_admin' => ['admin', 'petugas', 'kades'],
            default => abort(403),
        };

        return Arr::only(User::ROLES, $roles);
    }

    private function hasAnotherSuperAdmin(User $account): bool
    {
        return User::query()->where('role', 'super_admin')->whereKeyNot($account->id)->exists();
    }

    /** @return Collection<int, User> */
    private function lockSuperAdmins(): Collection
    {
        return User::query()->where('role', 'super_admin')->orderBy('id')->lockForUpdate()->get();
    }

    private function requeueActiveAssignments(User $officer, User $actor): void
    {
        Report::query()->where('assigned_to', $officer->id)
            ->whereIn('status', ['ditugaskan', 'sedang_ditangani'])
            ->lockForUpdate()->eachById(function (Report $report) use ($actor): void {
                $report->update(['assigned_to' => null, 'status' => 'menunggu_verifikasi']);
                $report->updates()->create([
                    'user_id' => $actor->id,
                    'status' => $report->status,
                    'kind' => 'reassignment',
                    'note' => 'Laporan menunggu penugasan ulang oleh admin desa.',
                ]);
            });
    }
}
