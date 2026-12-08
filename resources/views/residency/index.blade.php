@extends('layouts.app')

@section('title', 'Verifikasi Domisili Warga')
@section('brand-subtitle', 'Verifikasi Domisili')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}">
    <link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
    <div class="page-shell staff-page">
        <a class="staff-back" href="{{ route('accounts.index') }}">← Kembali ke Kelola Peran</a>
        @include('staff.partials.notices')

        <header class="accounts-heading">
            <h1>Verifikasi Domisili Warga</h1>
            <p>Periksa foto KTP dan cocokkan nama serta alamat pemohon dengan daftar resmi warga Desa Bojongsoang sebelum menyetujui akun.</p>
        </header>

        @forelse ($accounts as $account)
            @php($hasKtpPhoto = $photoAccountIds->contains($account->id))
            <section class="panel form-panel" aria-labelledby="residency-account-{{ $account->id }}" data-motion-reveal>
                <header class="form-panel-heading">
                    <h2 id="residency-account-{{ $account->id }}">{{ $account->name }}</h2>
                    <p>{{ $account->email }}</p>
                </header>

                <div class="form-panel-body stack">
                    <dl class="account-action-grid account-summary">
                        <div>
                            <dt>Alamat Domisili (RT / RW)</dt>
                            <dd class="staff-preserve">{{ $account->address ?? 'Alamat belum diisi.' }}</dd>
                        </div>
                        <div>
                            <dt>Nomor Telepon</dt>
                            <dd>{{ $account->phone ?? 'Nomor telepon belum diisi.' }}</dd>
                        </div>
                    </dl>

                    @if ($hasKtpPhoto)
                        <div>
                            <a class="btn btn-secondary" href="{{ route('residency.photo', $account) }}" target="_blank" rel="noopener"
                               aria-label="Lihat foto KTP {{ $account->name }} (tab baru)">Lihat Foto KTP</a>
                        </div>
                    @else
                        <p class="alert">Foto KTP tidak tersedia. Minta warga mengunggah foto KTP agar akun bisa disetujui.</p>
                    @endif

                    <div class="account-action-grid">
                        <form class="stack" action="{{ route('residency.review', $account) }}" method="post">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="approved">
                            <input type="hidden" name="version" value="{{ $account->residency_version }}">

                            <label class="cluster">
                                <input type="checkbox" name="confirmed_match" value="1" required @disabled(! $hasKtpPhoto)>
                                Foto KTP sudah diperiksa dan data pemohon cocok dengan daftar resmi warga Desa Bojongsoang.
                            </label>
                            <div><button class="btn btn-primary" type="submit" @disabled(! $hasKtpPhoto)>Setujui Akun</button></div>
                        </form>

                        <form class="stack" action="{{ route('residency.review', $account) }}" method="post">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="rejected">
                            <input type="hidden" name="version" value="{{ $account->residency_version }}">

                            <div class="field">
                                <label class="field-label" for="residency-note-{{ $account->id }}">Keterangan untuk Warga</label>
                                <textarea class="input" id="residency-note-{{ $account->id }}" name="note" rows="2" maxlength="500"
                                          placeholder="Jelaskan data yang perlu diperbaiki" required></textarea>
                            </div>
                            <div><button class="btn btn-secondary" type="submit">Minta Perbaikan</button></div>
                        </form>
                    </div>
                </div>
            </section>
        @empty
            <div class="panel staff-empty">Belum ada verifikasi domisili yang menunggu pemeriksaan.</div>
        @endforelse

        @if ($accounts->hasPages())
            <nav class="staff-between staff-pagination" aria-label="Halaman verifikasi domisili">
                @if ($accounts->previousPageUrl())
                    <a class="btn btn-secondary" href="{{ $accounts->previousPageUrl() }}">Sebelumnya</a>
                @endif
                <span>Halaman {{ $accounts->currentPage() }} dari {{ $accounts->lastPage() }}</span>
                @if ($accounts->nextPageUrl())
                    <a class="btn btn-secondary" href="{{ $accounts->nextPageUrl() }}">Berikutnya</a>
                @endif
            </nav>
        @endif
    </div>
@endsection
