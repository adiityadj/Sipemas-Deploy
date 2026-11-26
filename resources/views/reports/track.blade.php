@extends('layouts.app')

@section('title', 'Lacak Pengaduan')
@section('brand-subtitle', 'Portal Masyarakat')

@include('reports.styles')

@section('content')
    <div class="page-shell report-grid report-track">
        <section class="panel report-panel form-panel" aria-labelledby="track-title" data-motion-reveal>
            <div class="report-heading form-panel-heading">
                <h1 id="track-title">Lacak Tiket</h1>
                <p>Masukkan nomor tiket yang Anda terima setelah mengirim laporan.</p>
            </div>
            <div class="form-panel-body report-form-body">
                <form class="report-search" action="{{ route('reports.track') }}" method="GET" role="search" aria-label="Lacak pengaduan">
                    <div class="field">
                        <label class="field-label" for="ticket">Nomor tiket</label>
                        <input class="input" id="ticket" name="ticket" value="{{ $ticket }}" placeholder="Contoh: BJS-2026-0412" maxlength="29" required
                            @if ($searchError) aria-invalid="true" aria-describedby="search-error" @endif>
                        @if ($searchError) <p class="field-error" id="search-error">{{ $searchError }}</p> @endif
                    </div>
                    <div class="report-search-actions">
                        <button class="btn btn-primary" type="submit"><x-ui-icon name="search" /> Lacak Tiket</button>
                    </div>
                </form>

                @if ($report)
                    <div class="report-track-result ticket-selected" role="status">
                        <div class="report-card-meta">
                            <strong class="report-ticket">{{ $report->ticket }}</strong>
                            @include('reports.status', ['status' => $report->status])
                        </div>
                        <p>Terakhir diperbarui pada <time datetime="{{ $report->updated_at->toIso8601String() }}">{{ $report->updated_at->translatedFormat('d M Y, H:i') }} WIB</time>.</p>
                    </div>
                @elseif ($ticket !== '' && ! $searchError)
                    <p class="alert alert-danger" role="status">Tiket tidak ditemukan. Periksa kembali nomor yang Anda masukkan.</p>
                @endif
            </div>
        </section>

        <section class="panel report-panel report-steps" aria-labelledby="track-timeline-title" data-motion-reveal>
            <div class="report-heading">
                <h2 id="track-timeline-title">Tahap Penanganan</h2>
            </div>
            @include('reports.timeline', ['status' => $report?->status])
        </section>
    </div>
@endsection
