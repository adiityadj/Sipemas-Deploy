<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfileController extends Controller
{
    private const PASSWORD_FORMAT = 'regex:/\A[^\x00]{1,72}\z/';

    public function edit(Request $request): View
    {
        return view('profile.edit', ['account' => $request->user()]);
    }

    public function photo(Request $request): StreamedResponse
    {
        $account = $request->user();
        abort_unless($account->hasProfilePhoto(), 404);

        $path = $account->profile_photo_path;
        $mimeType = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        };

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/\A\+?(?:[ -]?[0-9]){8,15}\z/'],
            'address' => ['sometimes', $request->user()->residency_status === null ? 'nullable' : 'required', 'string', 'max:255'],
            'profile_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'current_password' => ['nullable', 'string', self::PASSWORD_FORMAT],
        ], [
            'name.required' => 'Masukkan nama lengkap.',
            'name.max' => 'Nama lengkap maksimal :max karakter.',
            'email.required' => 'Masukkan email.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Email maksimal :max karakter.',
            'phone.regex' => 'Masukkan nomor WhatsApp yang terdiri dari 8–15 angka.',
            'address.required' => 'Masukkan alamat domisili beserta RT dan RW.',
            'address.max' => 'Alamat domisili maksimal :max karakter.',
            'profile_photo.file' => 'Unggah foto profil dalam bentuk berkas gambar.',
            'profile_photo.mimes' => 'Gunakan foto profil berformat JPG, PNG, atau WebP.',
            'profile_photo.max' => 'Ukuran foto profil maksimal 5 MB.',
            'profile_photo.uploaded' => 'Foto profil gagal diunggah. Periksa ukuran foto dan coba lagi.',
            'current_password.regex' => 'Periksa kembali kata sandi saat ini.',
        ]);

        $profile = Arr::only($data, ['name', 'email', 'phone', 'address']);
        $profile['email'] = strtolower($profile['email']);
        if (isset($profile['phone'])) {
            $profile['phone'] = preg_replace('/[ -]/', '', $profile['phone']);
        }

        $newPhoto = isset($data['profile_photo']) ? $data['profile_photo']->store(User::PROFILE_PHOTO_DIRECTORY, 'local') : null;
        if ($newPhoto === false) {
            throw ValidationException::withMessages([
                'profile_photo' => 'Foto profil belum tersimpan. Coba unggah kembali.',
            ])->errorBag('profile');
        }

        try {
            [$reviewQueued, $retiredPhotos] = DB::transaction(function () use ($request, $profile, $data, $newPhoto): array {
                $account = User::query()->lockForUpdate()->findOrFail($request->user()->id);
                abort_unless($account->role === 'warga', 403);
                if ($account->email !== $profile['email']) {
                    if (! isset($data['current_password']) || ! Hash::check($data['current_password'], $account->getAuthPassword())) {
                        throw ValidationException::withMessages([
                            'current_password' => 'Masukkan kata sandi saat ini untuk mengganti email.',
                        ])->errorBag('profile');
                    }

                    $account->email_verified_at = null;
                }

                $addressChanged = array_key_exists('address', $profile) && $account->address !== $profile['address'];
                $reviewQueued = $account->residency_status !== null
                    && ($account->name !== $profile['name'] || $addressChanged);

                $account->fill($profile);
                $retiredPhotos = [];
                if ($reviewQueued) {
                    $retiredPhotos[] = $account->residency_photo_path;
                    $account->queueResidencyReview();
                }
                if ($newPhoto !== null) {
                    $retiredPhotos[] = $account->profile_photo_path;
                    $account->profile_photo_path = $newPhoto;
                }
                $account->save();

                return [$reviewQueued, array_filter($retiredPhotos)];
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($newPhoto !== null) {
                Storage::disk('local')->delete($newPhoto);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'email' => 'Email ini sudah digunakan oleh akun lain.',
                ])->errorBag('profile');
            }

            throw $exception;
        }

        if ($retiredPhotos !== []) {
            DB::afterCommit(fn () => Storage::disk('local')->delete($retiredPhotos));
        }

        if ($reviewQueued) {
            return to_route('residency.show')->with('success', 'Profil disimpan. Perubahan domisili menunggu pemeriksaan admin.');
        }

        return to_route('profile.edit')->with('profile_status', 'Profil telah disimpan.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'string', self::PASSWORD_FORMAT],
            'password' => ['required', 'string', 'min:8', self::PASSWORD_FORMAT, 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini.',
            'current_password.regex' => 'Periksa kembali kata sandi saat ini.',
            'password.required' => 'Masukkan kata sandi baru.',
            'password.min' => 'Kata sandi baru minimal :min karakter.',
            'password.regex' => 'Kata sandi terlalu panjang atau mengandung karakter yang tidak didukung.',
            'password.confirmed' => 'Konfirmasi kata sandi belum cocok.',
            'password.different' => 'Gunakan kata sandi yang berbeda dari kata sandi saat ini.',
        ]);

        $account = DB::transaction(function () use ($request, $data): User {
            $account = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($account->role === 'warga', 403);
            if (! Hash::check($data['current_password'], $account->getAuthPassword())) {
                throw ValidationException::withMessages([
                    'current_password' => 'Kata sandi saat ini tidak sesuai.',
                ])->errorBag('password');
            }

            $account->password = Hash::make($data['password']);
            $account->setRememberToken(Str::random(60));
            $account->save();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $account->id)
                    ->where('id', '!=', $request->session()->getId())
                    ->delete();
            }

            return $account;
        }, attempts: 3);

        $request->user()->setRawAttributes($account->getAttributes(), sync: true);
        $request->session()->regenerate(destroy: true);

        return to_route('profile.edit')->with('password_status', 'Kata sandi telah diperbarui.');
    }
}
