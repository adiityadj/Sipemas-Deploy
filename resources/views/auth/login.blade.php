@extends('layouts.app')

@section('title', 'Masuk')
@section('hide-navigation', 'true')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
    <div class="auth-layout">
        <aside class="auth-aside green-gradient">
            <x-brand />
            <div class="auth-aside-copy">
                <p class="glass-label"><span aria-hidden="true"></span> Layanan Pengaduan Warga</p>
                <h2>Suara warga,<br> ditindak nyata.</h2>
                <p>Sampaikan pengaduan, saran, dan aspirasi warga Desa Bojongsoang melalui SIPEMAS.</p>
            </div>
            <p class="auth-aside-note glass-card">Sudah punya nomor tiket? <a href="{{ route('reports.track') }}" class="auth-aside-link">Lacak status pengaduan.</a></p>
        </aside>

        <div class="auth-pane">
            <div class="auth-inner">
                @if (session('status'))
                    <p class="alert alert-success" role="status">{{ session('status') }}</p>
                @endif

                <form class="panel auth-card form-panel" action="{{ route('login') }}" method="post" data-motion-reveal>
                    @csrf
                    <header class="auth-heading form-panel-heading">
                        <p class="auth-heading-label">Portal Masyarakat &amp; Perangkat Desa</p>
                        <h1>Selamat datang kembali</h1>
                        <p>Masuk dengan email akun SIPEMAS.</p>
                    </header>
                    <div class="form-panel-body auth-fields">
                        <div class="field">
                            <label class="field-label" for="email">Email</label>
                            <input
                                class="input"
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                autocomplete="username"
                                autocapitalize="none"
                                spellcheck="false"
                                placeholder="nama@contoh.com"
                                maxlength="255"
                                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                                required
                            >
                            @error('email')
                                <p id="email-error" class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field-label" for="password">Kata Sandi</label>
                            <div class="auth-password">
                                <input
                                    class="input"
                                    id="password"
                                    name="password"
                                    type="password"
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                                    required
                                >
                                <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false" hidden>Tampilkan</button>
                            </div>
                            @error('password')
                                <p id="password-error" class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <p class="field-hint"><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
                        <button class="btn btn-primary" type="submit">Masuk <span aria-hidden="true">→</span></button>
                    </div>
                </form>

                <p class="auth-footer">Belum punya akun warga? <a href="{{ route('register') }}">Daftar Akun Warga Baru</a></p>
            </div>
        </div>
    </div>
@endsection
