@extends('layouts.app')

@section('title', 'Buat Akun')
@section('brand-subtitle', 'Kelola Peran')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}">
    <link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
    @php
        $name = old('name');
        $email = old('email');
        $selectedRole = old('role');
    @endphp

    <div class="page-shell staff-page">
        <a class="staff-back" href="{{ route('accounts.index') }}">← Kembali ke Kelola Peran</a>

        <section class="panel form-panel account-create-panel" aria-labelledby="account-create-heading" data-motion-reveal>
            <header class="form-panel-heading accounts-heading">
                <h1 id="account-create-heading">Buat Akun</h1>
                <p>Pemilik akun dapat masuk dengan email dan kata sandi yang ditetapkan di sini.</p>
            </header>

            <form class="form-panel-body staff-stack" action="{{ route('accounts.store') }}" method="post">
                @csrf

                <div class="field">
                    <label class="field-label" for="account-name">Nama Lengkap</label>
                    <input class="input" id="account-name" name="name" type="text" value="{{ is_string($name) ? $name : '' }}"
                           autocomplete="off" maxlength="120"
                           @error('name') aria-invalid="true" aria-describedby="account-name-error" @enderror required>
                    @error('name')
                        <p class="field-error" id="account-name-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="field-label" for="account-email">Email</label>
                    <input class="input" id="account-email" name="email" type="email" value="{{ is_string($email) ? $email : '' }}"
                           autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="255"
                           @error('email') aria-invalid="true" aria-describedby="account-email-error" @enderror required>
                    @error('email')
                        <p class="field-error" id="account-email-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="field-label" for="account-role">Peran</label>
                    <select class="input" id="account-role" name="role"
                            @error('role') aria-invalid="true" aria-describedby="account-role-error" @enderror required>
                        <option value="" @selected(! in_array($selectedRole, array_keys($creatableRoles), true)) disabled>Pilih peran</option>
                        @foreach ($creatableRoles as $role => $label)
                            <option value="{{ $role }}" @selected($selectedRole === $role)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="field-error" id="account-role-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="field-label" for="account-password">Kata Sandi</label>
                    <div class="auth-password">
                        <input class="input" id="account-password" name="password" type="password"
                               autocomplete="new-password" minlength="8" placeholder="Minimal 8 karakter"
                               @error('password') aria-invalid="true" aria-describedby="account-password-error" @enderror required>
                        <button class="password-toggle" type="button" data-password-toggle aria-controls="account-password"
                                aria-pressed="false" hidden>Tampilkan</button>
                    </div>
                    @error('password')
                        <p class="field-error" id="account-password-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="field-label" for="account-password-confirmation">Ulangi Kata Sandi</label>
                    <input class="input" id="account-password-confirmation" name="password_confirmation"
                           type="password" autocomplete="new-password" minlength="8"
                           @error('password_confirmation') aria-invalid="true" aria-describedby="account-password-confirmation-error" @enderror required>
                    @error('password_confirmation')
                        <p class="field-error" id="account-password-confirmation-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <button class="btn btn-primary" type="submit">Buat Akun</button>
                </div>
            </form>
        </section>
    </div>
@endsection
