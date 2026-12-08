<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\KtpPhoto;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'regex:/\A[^\x00]{1,72}\z/'],
        ], [
            'email.required' => 'Masukkan email.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Masukkan kata sandi.',
            'password.regex' => 'Periksa kembali kata sandi Anda.',
        ]);

        if (! Auth::attempt([
            'email' => strtolower($data['email']),
            'password' => $data['password'],
        ])) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        return $this->redirectAfterLogin($request, $request->user());
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/\A\+?(?:[ -]?[0-9]){8,15}\z/'],
            'address' => ['required', 'string', 'max:255'],
            'ktp_photo' => KtpPhoto::rules(),
            'password' => ['required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed'],
        ], [
            'name.required' => 'Masukkan nama lengkap.',
            'name.max' => 'Nama lengkap maksimal :max karakter.',
            'email.required' => 'Masukkan email.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Email maksimal :max karakter.',
            'phone.required' => 'Masukkan nomor WhatsApp.',
            'phone.regex' => 'Masukkan nomor WhatsApp yang terdiri dari 8–15 angka.',
            'address.required' => 'Masukkan alamat domisili beserta RT dan RW.',
            'address.max' => 'Alamat domisili maksimal :max karakter.',
            'password.required' => 'Buat kata sandi.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.regex' => 'Kata sandi terlalu panjang atau mengandung karakter yang tidak didukung.',
            'password.confirmed' => 'Konfirmasi kata sandi belum cocok.',
            ...KtpPhoto::messages(),
        ]);

        $photoPath = KtpPhoto::store($data['ktp_photo']);
        try {
            $user = new User([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'phone' => preg_replace('/[ -]/', '', $data['phone']),
                'address' => $data['address'],
                'password' => $data['password'],
                'role' => 'warga',
            ]);
            $user->queueResidencyReview();
            $user->forceFill(['residency_ktp_path' => $photoPath])->save();
        } catch (Throwable $failure) {
            Storage::disk('local')->delete($photoPath);
            if ($failure instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['email' => 'Email ini sudah terdaftar. Silakan masuk.']);
            }

            throw $failure;
        }

        Auth::login($user);

        return $this->redirectAfterLogin($request, $user);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }

    private function redirectAfterLogin(Request $request, User $user): RedirectResponse
    {
        $request->session()->regenerate();
        $intended = $request->session()->pull('url.intended');
        if ($user->canSubmitReports() && $intended === route('reports.create')) {
            return to_route('reports.create');
        }

        return to_route($user->landingRoute());
    }
}
