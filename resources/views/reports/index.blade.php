@extends('layouts.app')

@section('title', 'Pengaduan Saya')
@section('brand-subtitle', 'Portal Masyarakat')

@include('reports.styles')

@section('content')
    <div class="page-shell report-list">
        <div class="report-list-header">
            <div class="report-heading">
                <h1>Daftar Pengaduan Saya</h1>
                <p>Pantau penanganan dan lengkapi laporan saat Admin Desa meminta perbaikan.</p>
            </div>
            <a href="{{ route('reports.create') }}" class="btn btn-primary">
                <x-ui-icon name="arrow" /> Buat Pengaduan
            </a>
        </div>

        <x-kpi-grid :items="$kpis" />

        @if ($submitted = session('submittedReport'))
            <section class="panel report-panel report-guide report-confirmation" aria-labelledby="confirmation-title" role="status">
                <div class="report-guide-icon" aria-hidden="true"><x-ui-icon name="check" /></div>
                <div>
                    <p class="report-eyebrow">Pengaduan Berhasil Terkirim</p>
                    <h2 id="confirmation-title">Terima kasih, {{ auth()->user()->name }}!</h2>
                    <p>Laporan Anda diteruskan ke Admin Desa Bojongsoang untuk diverifikasi.</p>
                </div>
                <div class="report-ticket-highlight">
                    <p>Nomor Tiket Pengaduan</p>
                    <strong>{{ $submitted['ticket'] }}</strong>
                </div>
                <a href="{{ route('reports.show', $submitted['id']) }}" class="btn btn-primary">Lihat Detail Pengaduan</a>
            </section>
        @endif

        <form class="panel report-search report-list-search" action="{{ route('reports.index') }}" method="GET" role="search" aria-label="Cari pengaduan saya" data-motion-reveal>
            <div class="field">
                <label class="field-label" for="ticket">Cari nomor tiket</label>
                <input class="input" id="ticket" name="ticket" value="{{ $ticket }}" placeholder="BJS-2026-0412" maxlength="29"
                    @if ($searchError) aria-invalid="true" aria-describedby="search-error" @endif>
                @if ($searchError) <p class="field-error" id="search-error">{{ $searchError }}</p> @endif
            </div>
            <div class="report-search-actions">
                <button class="btn btn-secondary" type="submit"><x-ui-icon name="search" /> Cari</button>
                @if ($ticket !== '' || $searchError)
                    <a class="btn btn-text" href="{{ route('reports.index') }}">Hapus pencarian</a>
                @endif
            </div>
        </form>

        @if (! $searchError)
            @forelse ($reports as $report)
                @php
                    $revision = $report->updates->firstWhere('kind', 'request_changes');
                    $finalReview = $report->updates->firstWhere('kind', 'finish');
                    $evidenceMime = \App\Support\ReportEvidence::mimeType($report->attachment_path);
                @endphp
                <article @class([
                    'panel report-panel report-card',
                    'report-card--revision' => $report->status === 'perlu_perbaikan',
                    'ticket-selected' => $ticket === $report->ticket,
                ]) @if ($ticket === $report->ticket) aria-current="true" @endif data-motion-reveal>
                    <div class="report-card-preview">
                        @if ($evidenceMime && str_starts_with($evidenceMime, 'image/'))
                            <a class="report-card-media" href="{{ route('reports.attachment', $report) }}"
                                aria-label="Buka foto bukti untuk tiket {{ $report->ticket }}">
                                <img src="{{ route('reports.attachment', $report) }}" alt="" width="176" height="144" loading="lazy" decoding="async">
                            </a>
                        @endif
                        <div class="report-card-content">
                            <div class="report-card-meta">
                                <div class="report-meta">
                                    <span class="report-ticket">{{ $report->ticket }}</span>
                                    <span class="report-category">
                                        {{ $report->categoryLabel() }}
                                        @if ($subcategory = $report->subcategoryLabel()) · {{ $subcategory }} @endif
                                    </span>
                                </div>
                                @include('reports.status', ['status' => $report->status])
                            </div>
                            <h2 class="report-card-title"><a href="{{ route('reports.show', $report) }}">{{ $report->title }}</a></h2>
                            <p class="report-copy">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($report->description), 180) }}</p>
                            <div class="report-location-date">
                                <span><x-ui-icon name="pin" /> {{ $report->location }}</span>
                                <time datetime="{{ $report->created_at->toIso8601String() }}">
                                    <x-ui-icon name="calendar" /> {{ $report->created_at->translatedFormat('d M Y, H:i') }} WIB
                                </time>
                            </div>
                            @if ($evidenceMime && ! str_starts_with($evidenceMime, 'image/'))
                                <a class="report-back" href="{{ route('reports.attachment', $report) }}">Unduh bukti kronologi</a>
                            @endif
                        </div>
                    </div>

                    @if ($report->status === 'perlu_perbaikan' && $revision)
                        <div class="report-callout report-callout--revision">
                            <div>
                                <strong>Catatan Perbaikan dari Admin Desa</strong>
                                <p class="report-copy">{{ $revision->note }}</p>
                            </div>
                            <a href="{{ route('reports.show', $report) }}#lengkapi" class="btn btn-danger">Lengkapi Laporan</a>
                        </div>
                    @elseif ($report->status === 'selesai' && $finalReview)
                        <div class="report-callout report-callout--success">
                            <div>
                                <strong>Hasil Penanganan Akhir</strong>
                                <p class="report-copy">{{ $finalReview->note }}</p>
                            </div>
                        </div>
                    @endif
                </article>
            @empty
                <section class="panel report-panel report-empty">
                    <h2>{{ $ticket ? 'Tiket tidak ditemukan' : 'Belum ada pengaduan' }}</h2>
                    <p>{{ $ticket ? 'Periksa nomor tiket atau tampilkan kembali semua pengaduan Anda.' : 'Laporan yang Anda kirim akan muncul di sini.' }}</p>
                </section>
            @endforelse

            @if ($reports->hasPages())
                <nav class="report-pagination" aria-label="Halaman pengaduan">
                    @if ($reports->previousPageUrl())
                        <a class="btn btn-secondary" href="{{ $reports->previousPageUrl() }}">Sebelumnya</a>
                    @endif
                    <span>Halaman {{ $reports->currentPage() }} dari {{ $reports->lastPage() }}</span>
                    @if ($reports->nextPageUrl())
                        <a class="btn btn-secondary" href="{{ $reports->nextPageUrl() }}">Berikutnya</a>
                    @endif
                </nav>
            @endif
        @endif
    </div>
@endsection
