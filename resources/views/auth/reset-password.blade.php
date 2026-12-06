@extends('layouts.app')

@section('title', 'Atur Ulang Kata Sandi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
    <div class="page-shell">
        <section class="panel form-panel account-recovery" aria-labelledby="reset-heading">
            <header class="form-panel-heading">
                <h1 id="reset-heading">Atur Ulang Kata Sandi</h1>
                <p>Buat kata sandi baru untuk akun SIPEMAS Anda.</p>
            </header>
            <form action="{{ route('password.update') }}" method="post" class="form-panel-body stack">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                @error('token')
                    <p class="alert alert-danger" role="alert">{{ $message }}</p>
                @enderror
                <div class="field">
                    <label class="field-label" for="email">Email</label>
                    <input class="input" id="email" name="email" type="email" autocomplete="email" maxlength="255"
                           value="{{ is_string(old('email')) ? old('email') : $email }}"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror required>
                    @error('email')
                        <p class="field-error" id="email-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="field">
                    <label class="field-label" for="password">Kata Sandi Baru</label>
                    <div class="auth-password">
                        <input class="input" id="password" name="password" type="password" autocomplete="new-password"
                               minlength="8" required
                               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button class="password-toggle" type="button" data-password-toggle aria-controls="password"
                                aria-pressed="false" hidden>Tampilkan</button>
                    </div>
                    @error('password')
                        <p class="field-error" id="password-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="field">
                    <label class="field-label" for="password-confirmation">Ulangi Kata Sandi Baru</label>
                    <input class="input" id="password-confirmation" name="password_confirmation" type="password"
                           autocomplete="new-password" minlength="8" required>
                </div>
                <div class="cluster">
                    <button class="btn btn-primary" type="submit">Simpan kata sandi</button>
                    <a class="btn btn-text" href="{{ route('password.request') }}">Minta tautan baru</a>
                </div>
            </form>
        </section>
    </div>
@endsection
