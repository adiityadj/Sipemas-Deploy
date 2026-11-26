@extends('layouts.app')

@section('title', 'Hapus Akun')
@section('brand-subtitle', 'Kelola Peran')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}">
    <link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
    <div class="page-shell staff-page">
        <a class="staff-back" href="{{ route('accounts.index') }}">← Kembali ke Kelola Peran</a>
        @include('staff.partials.notices')

        <div class="account-action-grid">
            @include('accounts.partials.summary')

            <section class="panel form-panel account-action" aria-labelledby="account-delete-heading" data-motion-reveal>
                <header class="form-panel-heading">
                    <h1 id="account-delete-heading">Hapus akun {{ $account->name }}?</h1>
                </header>
                <div class="form-panel-body staff-stack">
                    <p class="staff-muted">Akses akun akan dihapus permanen. Pengaduan dan riwayatnya tetap tersimpan.</p>
                    <form class="cluster" action="{{ route('accounts.destroy', $account) }}" method="post">
                        @csrf
                        @method('DELETE')
                        <a class="btn btn-secondary" href="{{ route('accounts.index') }}">Batal</a>
                        <button class="btn btn-danger" name="confirm_delete" value="1" type="submit">Hapus akun</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
