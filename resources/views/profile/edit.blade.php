@extends('layouts.app')

@section('title', 'Profil Saya')
@section('brand-subtitle', 'Profil Saya')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}">
@endpush

@section('content')
    <div class="page-shell profile-page stack">
        <div class="profile-heading">
            <h1>Profil Saya</h1>
        </div>

        <div class="profile-grid">
            <section class="panel form-panel profile-card" aria-labelledby="profile-detail-heading" data-motion-reveal>
                <h2 id="profile-detail-heading" class="form-panel-heading">Informasi Akun</h2>

                @if (session('profile_status'))
                    <p class="alert alert-success" role="status">{{ session('profile_status') }}</p>
                @endif

                <form class="stack form-panel-body" action="{{ route('profile.update') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    @method('PATCH')

                    <div class="profile-photo-field">
                        @if ($account->hasProfilePhoto())
                            <img class="profile-avatar" src="{{ route('profile.photo') }}" alt="Foto profil {{ $account->name }}" width="80" height="80">
                        @else
                            <span class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($account->name, 0, 1)) }}</span>
                        @endif
                        <div class="field">
                            <label class="field-label" for="profile-photo">Foto Profil</label>
                            <input class="input" id="profile-photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp"
                                   @error('profile_photo', 'profile')
                                       aria-invalid="true" aria-describedby="profile-photo-hint profile-photo-error"
                                   @else
                                       aria-describedby="profile-photo-hint"
                                   @enderror>
                            <p id="profile-photo-hint" class="field-hint">Pilih foto JPG, PNG, atau WebP maksimal 5 MB, lalu simpan profil.</p>
                            @error('profile_photo', 'profile')
                                <p id="profile-photo-error" class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="field">
                        <label class="field-label" for="profile-name">Nama Lengkap</label>
                        <input class="input" id="profile-name" name="name" value="{{ old('name', $account->name) }}"
                               autocomplete="name" maxlength="120"
                               @error('name', 'profile') aria-invalid="true" aria-describedby="profile-name-error" @enderror required>
                        @error('name', 'profile')
                            <p id="profile-name-error" class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label" for="profile-email">Email</label>
                        <input class="input" id="profile-email" type="email" name="email" value="{{ old('email', $account->email) }}"
                               autocomplete="email" autocapitalize="none" spellcheck="false" maxlength="255"
                               @error('email', 'profile') aria-invalid="true" aria-describedby="profile-email-error" @enderror required>
                        @error('email', 'profile')
                            <p id="profile-email-error" class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label" for="profile-phone">Nomor WhatsApp</label>
                        <input class="input" id="profile-phone" type="tel" name="phone" value="{{ old('phone', $account->phone) }}"
                               autocomplete="tel" maxlength="31"
                               @error('phone', 'profile') aria-invalid="true" aria-describedby="profile-phone-error" @enderror>
                        @error('phone', 'profile')
                            <p id="profile-phone-error" class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label" for="profile-address">Alamat Domisili</label>
                        <textarea class="input" id="profile-address" name="address" autocomplete="street-address" maxlength="255" rows="2"
                                  @error('address', 'profile') aria-invalid="true" aria-describedby="profile-address-error" @enderror>{{ old('address', $account->address) }}</textarea>
                        @error('address', 'profile')
                            <p id="profile-address-error" class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label" for="profile-current-password">Kata Sandi Saat Ini</label>
                        <input class="input" id="profile-current-password" name="current_password" type="password"
                               autocomplete="current-password"
                               @error('current_password', 'profile')
                                   aria-invalid="true" aria-describedby="profile-email-hint profile-current-error"
                               @else
                                   aria-describedby="profile-email-hint"
                               @enderror>
                        <p id="profile-email-hint" class="field-hint">Isi jika mengganti alamat email.</p>
                        @error('current_password', 'profile')
                            <p id="profile-current-error" class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="cluster">
                        <button class="btn btn-primary" type="submit">Simpan Profil</button>
                    </div>
                </form>
            </section>

            <section class="panel form-panel profile-card" aria-labelledby="profile-password-heading" data-motion-reveal>
                <h2 id="profile-password-heading" class="form-panel-heading">Ubah Kata Sandi</h2>

                @if (session('password_status'))
                    <p class="alert alert-success" role="status">{{ session('password_status') }}</p>
                @endif

                <form class="stack form-panel-body" action="{{ route('profile.password') }}" method="post">
                    @csrf
                    @method('PATCH')

                    <div class="field">
                        <label class="field-label" for="password-current">Kata Sandi Saat Ini</label>
                        <input class="input" id="password-current" type="password" name="current_password" autocomplete="current-password"
                               @error('current_password', 'password') aria-invalid="true" aria-describedby="password-current-error" @enderror required>
                        @error('current_password', 'password')
                            <p id="password-current-error" class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label" for="password-new">Kata Sandi Baru</label>
                        <div class="auth-password">
                            <input class="input" id="password-new" type="password" name="password" autocomplete="new-password" minlength="8"
                                   @error('password', 'password')
                                       aria-invalid="true" aria-describedby="password-new-hint password-new-error"
                                   @else
                                       aria-describedby="password-new-hint"
                                   @enderror required>
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="password-new" aria-pressed="false" hidden>Tampilkan</button>
                        </div>
                        <p id="password-new-hint" class="field-hint">Minimal 8 karakter.</p>
                        @error('password', 'password')
                            <p id="password-new-error" class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label" for="password-confirmation">Ulangi Kata Sandi Baru</label>
                        <input class="input" id="password-confirmation" type="password" name="password_confirmation"
                               autocomplete="new-password" minlength="8" required>
                    </div>

                    <div class="cluster">
                        <button class="btn btn-primary" type="submit">Simpan Kata Sandi</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
