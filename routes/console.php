<?php

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

Artisan::command('sipemas:buat-super-admin', function (): int {
    $name = trim((string) $this->ask('Nama lengkap'));
    $email = strtolower(trim((string) $this->ask('Email')));
    $password = $this->secret('Kata sandi (minimal 8 karakter)');
    $confirmation = $this->secret('Ulangi kata sandi');

    $validator = Validator::make([
        'nama' => $name,
        'email' => $email,
        'password' => $password,
        'password_confirmation' => $confirmation,
    ], [
        'nama' => ['required', 'string', 'max:120'],
        'email' => ['required', 'email', 'max:255', Rule::unique('users')],
        'password' => ['required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    try {
        User::create([...compact('name', 'email', 'password'), 'role' => 'super_admin']);
    } catch (UniqueConstraintViolationException) {
        $this->error('Email ini sudah terdaftar.');

        return 1;
    }

    $this->info('Akun Super Admin telah dibuat.');

    return 0;
})->purpose('Membuat akun Super Admin SIPEMAS');

Artisan::command('sipemas:tetapkan-email {id}', function (): int {
    $account = User::query()->whereNull('email')->find($this->argument('id'));
    if (! $account) {
        $this->error('Tidak ditemukan akun lama tanpa email untuk ID tersebut.');

        return 1;
    }

    $email = strtolower(trim((string) $this->ask('Email pemilik akun '.$account->name)));
    $validator = Validator::make(['email' => $email], [
        'email' => ['required', 'email', 'max:255', Rule::unique('users')],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first('email'));

        return 1;
    }

    try {
        $updated = User::query()->whereKey($account->id)->whereNull('email')->update(['email' => $email]);
    } catch (UniqueConstraintViolationException) {
        $this->error('Email ini sudah terdaftar.');

        return 1;
    }

    if (! $updated) {
        $this->error('Akun ini sudah memiliki email.');

        return 1;
    }

    $this->info('Email telah ditetapkan. Pemilik akun bisa masuk dengan kata sandi sebelumnya.');

    return 0;
})->purpose('Menambahkan email pada akun lama');
