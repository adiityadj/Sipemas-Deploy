<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetAccountPassword extends ResetPassword
{
    protected function resetUrl($notifiable): string
    {
        $path = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], absolute: false);

        return rtrim((string) config('app.url'), '/').$path;
    }

    protected function buildMailMessage($url): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Atur ulang kata sandi SIPEMAS')
            ->greeting('Halo,')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun SIPEMAS Anda.')
            ->action('Atur ulang kata sandi', $url)
            ->line("Tautan berlaku selama {$minutes} menit.")
            ->line('Jika Anda tidak meminta perubahan ini, abaikan email ini.');
    }
}
