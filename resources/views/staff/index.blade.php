@extends('layouts.app')

@section('title', $panelName)
@section('brand-subtitle', $panelName)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}">
@endpush

@section('content')
<div class="page-shell staff-page">
    @include('staff.partials.notices')

    @php
        $headings = [
            'admin' => 'Data Pengaduan Masuk',
            'petugas' => 'Daftar Penugasan',
            'kades' => 'Rekapitulasi Pengaduan',
        ];
        $currentFilters = array_filter([
            'q' => $search,
            'category' => $category,
            'status' => $status,
            'month' => $staff->role === 'kades' ? $month : '',
            'page' => $reports->currentPage() > 1 ? $reports->currentPage() : null,
        ], fn ($value) => $value !== '' && $value !== null);
    @endphp

    <div class="staff-dashboard-heading">
        <h1>{{ $panelName }}</h1>
        @if ($staff->role === 'kades')
            <p class="staff-period"><x-ui-icon name="calendar" /> Periode {{ $monthLabel }}</p>
        @endif
    </div>
    <x-kpi-grid :items="$kpis" />

    <div class="staff-grid {{ $selected || $staff->role === 'kades' ? 'staff-grid-split' : '' }}">
        <section class="panel staff-panel staff-stack" aria-labelledby="staff-list-heading" data-motion-reveal>
            <div class="staff-between">
                <h2 id="staff-list-heading">{{ $headings[$staff->role] }}</h2>
                @if ($staff->role === 'admin')
                    <a class="badge staff-tone-purple" href="{{ route('staff.index', ['status' => 'menunggu_pemeriksaan']) }}">
                        Menunggu Pemeriksaan Hasil ({{ $reviews }})
                    </a>
                @endif
            </div>

            <form class="staff-filters" method="get" action="{{ route('staff.index') }}">
                <label class="field" for="staff-q">
                    <span class="field-label">Cari Pengaduan</span>
                    <input class="input" name="q" id="staff-q" type="search" maxlength="100" value="{{ $search }}" placeholder="Nomor tiket / judul">
                </label>
                @if ($staff->role === 'kades')
                    <label class="field" for="staff-month">
                        <span class="field-label">Periode</span>
                        <input class="input" name="month" id="staff-month" type="month" value="{{ $month }}">
                    </label>
                @endif
                <label class="field" for="staff-category">
                    <span class="field-label">Kategori</span>
                    <select class="input" name="category" id="staff-category">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field" for="staff-status">
                    <span class="field-label">Status</span>
                    <select class="input" name="status" id="staff-status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="btn btn-secondary">Terapkan</button>
            </form>

            @if ($reports->isEmpty())
                <div class="staff-empty">
                    <x-ui-icon name="inbox" />
                    <h3>{{ $staff->role === 'petugas' ? 'Belum ada tugas' : 'Belum ada pengaduan' }}</h3>
                    <p>Tidak ada data yang sesuai dengan pilihan ini.</p>
                </div>
            @elseif ($staff->role === 'admin')
                <div class="staff-table-wrap staff-report-table-wrap" tabindex="0" role="region" aria-label="Daftar pengaduan" data-motion-reveal>
                    <table class="staff-table staff-report-table">
                        <thead>
                            <tr>
                                <th scope="col">Pengaduan</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reports as $entry)
                                <tr @class(['ticket-selected' => $selected?->is($entry)])>
                                    <td>
                                        <a class="staff-entry-link" href="{{ route('staff.show', ['report' => $entry] + $currentFilters) }}"
                                           @if ($selected?->is($entry)) aria-current="true" @endif>
                                            @include('staff.partials.entry')
                                        </a>
                                    </td>
                                    <td>
                                        {{ $entry->categoryLabel() }}
                                        @if ($subcategoryLabel = $entry->subcategoryLabel())
                                            <br><small class="staff-muted">{{ $subcategoryLabel }}</small>
                                        @endif
                                    </td>
                                    <td>@include('staff.partials.status', ['value' => $entry->status])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="staff-cards">
                    @foreach ($reports as $entry)
                        <a @class(['staff-list-card', 'ticket-selected' => $selected?->is($entry)])
                           href="{{ route('staff.show', ['report' => $entry] + $currentFilters) }}"
                           @if ($selected?->is($entry)) aria-current="true" @endif data-motion-reveal>
                            @include('staff.partials.entry', ['showCategory' => true])
                            @include('staff.partials.status', ['value' => $entry->status])
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($reports->hasPages())
                <nav class="staff-between staff-pagination" aria-label="Halaman daftar pengaduan">
                    @if ($reports->previousPageUrl())
                        <a class="btn btn-secondary" href="{{ $reports->previousPageUrl() }}">Sebelumnya</a>
                    @endif
                    <span>Halaman {{ $reports->currentPage() }} dari {{ $reports->lastPage() }}</span>
                    @if ($reports->nextPageUrl())
                        <a class="btn btn-secondary" href="{{ $reports->nextPageUrl() }}">Berikutnya</a>
                    @endif
                </nav>
            @endif
        </section>

        @if ($selected)
            <div class="staff-stack">
                @include('staff.partials.actions')
                @include('staff.partials.report')
            </div>
        @elseif ($staff->role === 'kades')
            <aside class="panel staff-panel form-panel" data-motion-reveal>
                <div class="form-panel-heading">
                    <h2>Berikan Arahan Tindak Lanjut</h2>
                </div>
                <div class="form-panel-body">
                    <p class="staff-muted">Pilih pengaduan dari rekapitulasi untuk mencatat arahan.</p>
                </div>
            </aside>
        @endif
    </div>
</div>
@endsection
