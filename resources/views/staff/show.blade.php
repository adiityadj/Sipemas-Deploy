@extends('layouts.app')

@section('title', $selected->ticket)
@section('brand-subtitle', $panelName)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}">
@endpush

@section('content')
<div class="page-shell staff-page">
    <a class="staff-back" href="{{ route('staff.index') }}">← Kembali ke {{ $staff->role === 'admin' ? 'Data Pengaduan' : 'Tugas Saya' }}</a>
    @include('staff.partials.notices')

    @php
        $result = $selected->updates->firstWhere('kind', 'submit_result');
        $checking = $staff->role === 'admin' && $selected->status === 'menunggu_pemeriksaan';
        $progress = $selected->updates->first(fn ($update) => $update->progress !== null);
        $assignment = $selected->updates->firstWhere('kind', 'assign');
    @endphp

    <div @class(['staff-grid', 'staff-grid-split', 'staff-grid-even' => $staff->role === 'petugas' && $selected->status === 'sedang_ditangani'])>
        <div class="staff-stack">
            @if ($result)
                <section class="panel staff-panel staff-stack staff-highlight" data-motion-reveal>
                    <div class="staff-between">
                        <span class="staff-ticket staff-ticket-label">{{ $selected->ticket }}</span>
                        <span class="staff-officer">{{ $selected->officer?->name ?? $result->user?->name }}</span>
                    </div>
                    <h1>Hasil Penanganan Lapangan Petugas</h1>
                    <div class="staff-note staff-tone-emerald">
                        <strong>Ringkasan Penanganan</strong>
                        <p class="staff-preserve">{{ $result->note }}</p>
                    </div>
                    @include('staff.partials.attachment-preview', [
                        'attachmentPath' => $result->attachment_path,
                        'attachmentUrl' => route('reports.updates.attachment', [$selected, $result]),
                        'photoLabel' => 'foto bukti tindak lanjut',
                        'missingLabel' => 'foto bukti tindak lanjut',
                    ])
                </section>
            @elseif ($staff->role === 'petugas' && $assignment)
                <section class="panel staff-panel staff-stack" data-motion-reveal>
                    <div class="staff-between">
                        <span class="staff-ticket staff-ticket-label">{{ $selected->ticket }}</span>
                        @include('staff.partials.status', ['value' => $selected->status])
                    </div>
                    <h1>{{ $selected->title }}</h1>
                    <p class="staff-muted">{{ $selected->location }}</p>
                    <div class="staff-note staff-tone-emerald">
                        <strong>Instruksi Admin Desa</strong>
                        <p class="staff-preserve">{{ $assignment->note }}</p>
                    </div>
                    @if ($progress)
                        <div>
                            <div class="staff-between">
                                <label class="field-label" for="staff-current-progress">Progres Pengerjaan</label>
                                <strong class="staff-officer">{{ $progress->progress }}%</strong>
                            </div>
                            <progress id="staff-current-progress" max="100" value="{{ $progress->progress }}">{{ $progress->progress }}%</progress>
                        </div>
                    @endif
                </section>
            @endif

            @include('staff.partials.report', ['primaryDetail' => !$result && !($staff->role === 'petugas' && $assignment)])
        </div>

        <div class="staff-stack">
            @if ($checking || ($staff->role === 'petugas' && in_array($selected->status, ['ditugaskan', 'sedang_ditangani'], true)))
                @include('staff.partials.actions')
            @endif
            @include('staff.partials.history')
        </div>
    </div>
</div>
@endsection
