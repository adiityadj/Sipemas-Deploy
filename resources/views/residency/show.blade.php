@extends('layouts.app')

@section('title', 'Verifikasi Domisili')
@section('brand-subtitle', 'Verifikasi Domisili')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}">
    <link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
    @php
        $isApproved = $account->residency_status === \App\Models\User::RESIDENCY_APPROVED;
        $isRejected = $account->residency_status === \App\Models\User::RESIDENCY_REJECTED;
        $name = old('name');
        $address = old('address');
    @endphp

    <div class="page-shell stack">
        @include('staff.partials.notices')

        <section class="panel form-panel account-create-panel" aria-labelledby="residency-heading" data-motion-reveal>
            <header class="form-panel-heading accounts-heading">
                <h1 id="residency-heading">Verifikasi Domisili</h1>
            </header>

            <div class="form-panel-body stack">
                @if ($account->canSubmitReports())
                    @if ($isApproved)
                        <p class="alert alert-success" role="status">Domisili disetujui. Kamu sudah bisa mengajukan pengaduan.</p>
                    @else
                        <p>Akunmu terdaftar sebelum proses pemeriksaan domisili ini diterapkan.</p>
                    @endif
                    <div><a class="btn btn-primary" href="{{ route('reports.index') }}">Pengaduan Saya</a></div>
                @elseif ($account->canResubmitResidency($hasKtpPhoto))
                    @if ($isRejected)
                        <p class="alert alert-danger" role="status">Akun belum disetujui. Perbaiki data sesuai keterangan admin, lalu ajukan ulang.</p>
                        <div>
                            <strong>Keterangan admin</strong>
                            <p class="staff-preserve">{{ $account->residency_note }}</p>
                        </div>
                    @else
                        <p class="alert" role="status">Unggah foto KTP agar admin dapat memeriksa pendaftaranmu.</p>
                    @endif
                    <form class="stack" action="{{ route('residency.resubmit') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')

                        <div class="field">
                            <label class="field-label" for="residency-name">Nama Lengkap</label>
                            <input class="input" id="residency-name" name="name" autocomplete="name" maxlength="120"
                                   value="{{ is_string($name) ? $name : $account->name }}" required>
                        </div>
                        <div class="field">
                            <label class="field-label" for="residency-address">Alamat Domisili (RT / RW)</label>
                            <textarea class="input" id="residency-address" name="address" autocomplete="street-address"
                                      maxlength="255" rows="3" required>{{ is_string($address) ? $address : $account->address }}</textarea>
                        </div>
                        <div class="field">
                            <label class="field-label" for="residency-ktp-photo">{{ $hasKtpPhoto ? 'Ganti Foto KTP (opsional)' : 'Foto KTP (wajib)' }}</label>
                            <input class="input" id="residency-ktp-photo" name="ktp_photo" type="file"
                                   accept="image/jpeg,image/png,image/webp" aria-describedby="residency-ktp-hint"
                                   @error('ktp_photo') aria-invalid="true" @enderror
                                   @if (! $hasKtpPhoto) required @endif>
                            <p class="field-hint" id="residency-ktp-hint">Unggah JPG, PNG, atau WebP maksimal 5 MB. Pastikan data pada KTP terbaca.</p>
                        </div>
                        <div><button class="btn btn-primary" type="submit">{{ $isRejected ? 'Ajukan Ulang' : 'Ajukan Verifikasi' }}</button></div>
                    </form>
                @else
                    <p class="alert" role="status">Pendaftaran menunggu pemeriksaan admin desa.</p>
                    <p>Admin akan memeriksa data pendaftaran dan foto KTP. Kamu bisa mulai mengajukan pengaduan setelah akun disetujui.</p>
                    <div><a class="btn btn-secondary" href="{{ route('profile.edit') }}">Periksa Data Profil</a></div>
                @endif

                @if ($hasKtpPhoto)
                    <div><a class="btn btn-secondary" href="{{ route('residency.photo', $account) }}">Lihat Foto KTP Saya</a></div>
                @endif
            </div>
        </section>
    </div>
@endsection
