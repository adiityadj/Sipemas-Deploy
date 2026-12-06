<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\ResetAccountPassword;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Masukkan alamat email.',
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        try {
            Password::sendResetLink(['email' => strtolower($data['email'])],
                fn (User $user, string $token) => $user->notify(new ResetAccountPassword($token)));
        } catch (TransportExceptionInterface $failure) {
            report($failure);
        }

        return to_route('password.request')->with('status',
            'Jika email terdaftar, tautan untuk mengatur ulang kata sandi akan dikirim. Periksa kotak masuk dan folder spam.');
    }

    public function resetForm(Request $request, string $token): Response
    {
        $email = $request->query('email');

        return response()->view('auth.reset-password', [
            'token' => $token,
            'email' => is_string($email) ? $email : '',
        ])->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed'],
        ], [
            'token.required' => 'Buka tautan yang dikirim ke email Anda.',
            'email.required' => 'Masukkan alamat email.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Masukkan kata sandi baru.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.regex' => 'Kata sandi terlalu panjang atau mengandung karakter yang tidak didukung.',
            'password.confirmed' => 'Konfirmasi kata sandi belum cocok.',
        ]);
        $data['email'] = strtolower($data['email']);

        $status = DB::transaction(function () use ($data): string {
            User::query()->where('email', $data['email'])->lockForUpdate()->first();

            return Password::reset($data, function (User $user, string $password): void {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();

                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table'))
                        ->where('user_id', $user->id)->delete();
                }

                event(new PasswordReset($user));
            });
        }, attempts: 3);

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'token' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.',
            ])->redirectTo(route('password.request'));
        }

        return to_route('login')->with('status', 'Kata sandi berhasil diubah. Masuk dengan kata sandi baru Anda.');
    }
}
