@extends('layouts.app')

@section('title', 'Kelola Peran')
@section('brand-subtitle', 'Kelola Peran')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}">
    <link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
    <div class="page-shell staff-page">
        @include('staff.partials.notices')

        <header class="staff-between">
            <div class="accounts-heading">
                <h1>Kelola Peran</h1>
                <p>Cari akun untuk meninjau dan mengatur aksesnya.</p>
            </div>
            <a class="btn btn-primary" href="{{ route('accounts.create') }}"><x-ui-icon name="user" /> Buat Akun</a>
        </header>

        <x-kpi-grid :items="$kpis" />

        <section class="panel form-panel accounts-table-panel" aria-labelledby="accounts-heading" data-motion-reveal>
            <header class="form-panel-heading staff-between">
                <h2 id="accounts-heading">Daftar Akun</h2>

                <form class="cluster accounts-search" action="{{ route('accounts.index') }}" method="get" role="search">
                    <div>
                        <input class="input" type="search" name="q" value="{{ $query }}" maxlength="100"
                               aria-label="Cari akun berdasarkan nama atau email" placeholder="Nama atau email">
                    </div>
                    <button class="btn btn-secondary" type="submit"><x-ui-icon name="search" /> Cari</button>
                </form>
            </header>

            @if ($accounts->isEmpty())
                <div class="form-panel-body">
                    <div class="staff-empty">
                        <p>{{ $query === '' ? 'Belum ada akun yang dapat dikelola.' : 'Akun tidak ditemukan.' }}</p>
                    </div>
                </div>
            @else
                <div class="staff-table-wrap" tabindex="0" role="region" aria-label="Daftar akun">
                    <table class="staff-table">
                        <thead>
                            <tr>
                                <th scope="col">Akun</th>
                                <th scope="col">Peran saat ini</th>
                                <th scope="col">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($accounts as $account)
                                <tr>
                                    <td>
                                        <span class="staff-list-description">
                                            <strong>{{ $account->name }}</strong>
                                            <small class="staff-preserve">{{ $account->email ?? 'Email belum terdaftar · ID '.$account->id }}</small>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="role-chip role-chip--{{ $account->role }}">
                                            {{ $roleLabels[$account->role] ?? $account->role }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="cluster">
                                            @if (isset($editableRoles[$account->role]))
                                                <a class="btn btn-secondary" href="{{ route('accounts.edit', $account) }}"
                                                   aria-label="Ubah Role {{ $account->name }}">Ubah Role</a>
                                            @endif
                                            @if ($canDeleteAccounts && ($canDeleteOwnAccount || ! $account->is(auth()->user())))
                                                <a class="btn btn-danger" href="{{ route('accounts.confirm-delete', $account) }}"
                                                   aria-label="Hapus akun {{ $account->name }}">Hapus akun</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($accounts->hasPages())
                <nav class="staff-between staff-pagination form-panel-body" aria-label="Halaman daftar akun">
                    @if ($accounts->previousPageUrl())
                        <a class="btn btn-secondary" href="{{ $accounts->previousPageUrl() }}">Sebelumnya</a>
                    @endif
                    <span>Halaman {{ $accounts->currentPage() }} dari {{ $accounts->lastPage() }}</span>
                    @if ($accounts->nextPageUrl())
                        <a class="btn btn-secondary" href="{{ $accounts->nextPageUrl() }}">Berikutnya</a>
                    @endif
                </nav>
            @endif
        </section>
    </div>
@endsection
