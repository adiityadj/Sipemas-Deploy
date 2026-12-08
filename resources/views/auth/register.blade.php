@extends('layouts.app')

@section('title', 'Daftar Akun Warga')
@section('hide-navigation', 'true')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endpush

@section('content')
    <div class="auth-layout">
        <aside class="auth-aside green-gradient">
            <x-brand subtitle="Registrasi Warga Desa" />
            <div class="auth-aside-copy">
                <p class="glass-label"><span aria-hidden="true"></span> Pendaftaran Akun Warga</p>
                <h2>Satu akun untuk semua layanan pengaduan.</h2>
                <p>Siapkan foto KTP, nomor WhatsApp, dan alamat domisili di Desa Bojongsoang beserta RT/RW.</p>
            </div>
            <p class="auth-aside-note glass-card">Gunakan email yang kamu daftarkan untuk masuk ke SIPEMAS.</p>
        </aside>

        <div class="auth-pane">
            <div class="auth-inner">
                <form class="panel auth-card form-panel" action="{{ route('register') }}" method="post" enctype="multipart/form-data" data-motion-reveal>
                    @csrf
                    <header class="auth-heading form-panel-heading">
                        <p class="auth-heading-label">Pendaftaran Warga</p>
                        <h1>Buat Akun Warga Baru</h1>
                        <p>Pengaduan dapat diajukan setelah akun disetujui oleh admin desa.</p>
                    </header>
                    <div class="form-panel-body auth-fields">
                        <div class="field">
                            <label class="field-label" for="name">Nama Lengkap</label>
                            <input
                                class="input"
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name') }}"
                                autocomplete="name"
                                maxlength="120"
                                placeholder="Nama lengkap"
                                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                                required
                            >
                            @error('name')
                                <p id="name-error" class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="auth-field-grid">
                            <div class="field">
                                <label class="field-label" for="email">Email</label>
                                <input
                                    class="input"
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email') }}"
                                    autocomplete="email"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    maxlength="255"
                                    placeholder="nama@contoh.com"
                                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                                    required
                                >
                                @error('email')
                                    <p id="email-error" class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="field">
                                <label class="field-label" for="phone">Nomor WhatsApp</label>
                                <input
                                    class="input"
                                    id="phone"
                                    name="phone"
                                    type="tel"
                                    value="{{ old('phone') }}"
                                    autocomplete="tel"
                                    maxlength="25"
                                    placeholder="08xxxxxxxxxx"
                                    @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                                    required
                                >
                                @error('phone')
                                    <p id="phone-error" class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="field">
                            <label class="field-label" for="address">Alamat Domisili (RT / RW)</label>
                            <textarea
                                class="input"
                                id="address"
                                name="address"
                                autocomplete="street-address"
                                maxlength="255"
                                rows="2"
                                placeholder="Nama jalan, RT/RW, Desa Bojongsoang"
                                @error('address') aria-invalid="true" aria-describedby="address-error" @enderror
                                required
                            >{{ old('address') }}</textarea>
                            @error('address')
                                <p id="address-error" class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field-label" for="ktp-photo">Foto KTP (wajib)</label>
                            <input class="input" id="ktp-photo" name="ktp_photo" type="file"
                                   accept="image/jpeg,image/png,image/webp" required
                                   @error('ktp_photo') aria-invalid="true" @enderror
                                   aria-describedby="ktp-photo-hint{{ $errors->has('ktp_photo') ? ' ktp-photo-error' : '' }}">
                            <p id="ktp-photo-hint" class="field-hint">Pastikan data pada KTP terbaca. Unggah JPG, PNG, atau WebP maksimal 5 MB untuk diperiksa admin.</p>
                            @error('ktp_photo')
                                <p id="ktp-photo-error" class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field-label" for="password">Buat Kata Sandi</label>
                            <div class="auth-password">
                                <input
                                    class="input"
                                    id="password"
                                    name="password"
                                    type="password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    placeholder="Minimal 8 karakter"
                                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                                    required
                                >
                                <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false" hidden>Tampilkan</button>
                            </div>
                            @error('password')
                                <p id="password-error" class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field-label" for="password_confirmation">Ulangi Kata Sandi</label>
                            <input
                                class="input"
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                minlength="8"
                                placeholder="Masukkan kembali kata sandi"
                                required
                            >
                        </div>

                        <button class="btn btn-primary" type="submit">Daftar untuk Verifikasi <span aria-hidden="true">→</span></button>
                    </div>
                </form>

                <p class="auth-footer">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
            </div>
        </div>
    </div>
@endsection
