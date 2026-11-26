@extends('layouts.app')

@section('title', 'Ubah Role')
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
            @include('accounts.partials.summary', ['roleLabel' => $roleLabels[$account->role]])

            <section class="panel form-panel account-action" aria-labelledby="role-change-heading" data-motion-reveal>
                <header class="form-panel-heading">
                    <h1 id="role-change-heading">Ubah Role</h1>
                </header>
                <form class="form-panel-body staff-stack" action="{{ route('accounts.update', $account) }}" method="post">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="current_role" value="{{ $account->role }}">
                    <div class="field">
                        <label class="field-label" for="account-role">Peran baru</label>
                        <select class="input" id="account-role" name="role" @disabled($isLastSuperAdmin) required>
                            @foreach ($editableRoles as $role => $label)
                                <option value="{{ $role }}" @selected(old('role', $account->role) === $role)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($isLastSuperAdmin)
                        <p class="staff-muted">Tetapkan Super Admin lain sebelum mengubah peran akun ini.</p>
                    @else
                        <div><button class="btn btn-primary" type="submit">Simpan peran</button></div>
                    @endif
                </form>
            </section>
        </div>
    </div>
@endsection
