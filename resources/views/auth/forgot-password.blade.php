@extends('layouts.app')

@section('title', 'Lupa Kata Sandi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
    <div class="page-shell">
        <section class="panel form-panel account-recovery" aria-labelledby="forgot-heading">
            <header class="form-panel-heading">
                <h1 id="forgot-heading">Lupa Kata Sandi</h1>
                <p>Masukkan email akun SIPEMAS untuk menerima tautan atur ulang.</p>
            </header>
            <form action="{{ route('password.email') }}" method="post" class="form-panel-body stack">
                @csrf
                @if (session('status'))
                    <p class="alert alert-success" role="status">{{ session('status') }}</p>
                @endif
                @error('token')
                    <p class="alert alert-danger" role="alert">{{ $message }}</p>
                @enderror
                <div class="field">
                    <label class="field-label" for="email">Email</label>
                    <input class="input" id="email" name="email" type="email" autocomplete="email"
                           value="{{ is_string(old('email')) ? old('email') : '' }}" maxlength="255"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror required>
                    @error('email')
                        <p class="field-error" id="email-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="cluster">
                    <button class="btn btn-primary" type="submit">Kirim tautan</button>
                    <a class="btn btn-text" href="{{ route('login') }}">Kembali ke Masuk</a>
                </div>
            </form>
        </section>
    </div>
@endsection
