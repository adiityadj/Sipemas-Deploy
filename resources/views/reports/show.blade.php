@extends('layouts.app')

@section('title', 'Detail Pengaduan')
@section('brand-subtitle', 'Portal Masyarakat')

@include('reports.styles')

@section('content')
    <div class="page-shell report-detail">
        <div class="report-detail-top">
            <a class="report-back" href="{{ route('reports.index') }}"><span aria-hidden="true">←</span> Pengaduan Saya</a>
            <span class="report-ticket">{{ $report->ticket }}</span>
        </div>

        @if (session('success'))
            <p class="alert alert-success" role="status">{{ session('success') }}</p>
        @endif

        <div class="report-grid">
            <div class="report-list">
                <section class="panel report-panel report-summary ticket-selected" aria-labelledby="detail-title" data-motion-reveal>
                    <div class="report-card-meta">
                        <span class="report-category">
                            {{ $report->categoryLabel() }}
                            @if ($subcategory = $report->subcategoryLabel()) · {{ $subcategory }} @endif
                        </span>
                        @include('reports.status', ['status' => $report->status])
                    </div>
                    <div class="report-heading">
                        <h1 id="detail-title">{{ $report->title }}</h1>
                        <div class="report-location-date">
                            <span><x-ui-icon name="pin" /> {{ $report->location }}</span>
                            <time datetime="{{ $report->created_at->toIso8601String() }}">
                                <x-ui-icon name="calendar" /> {{ $report->created_at->translatedFormat('d M Y, H:i') }} WIB
                            </time>
                        </div>
                    </div>
                    <p class="report-copy">{{ $report->description }}</p>

                    @if ($report->officer)
                        <p class="report-officer">Ditangani oleh {{ $report->officer->name }}</p>
                    @endif

                    @if ($report->status === 'selesai' && ($fieldResult || $finalReview))
                        <div class="report-callout report-callout--success">
                            <div>
                                @if ($fieldResult)
                                    <h2>Hasil Penanganan Lapangan</h2>
                                    <p class="report-copy">{{ $fieldResult->note }}</p>
                                @endif
                                @if ($finalReview)
                                    <div class="report-final-review">
                                        <strong>Verifikasi Akhir Admin Desa</strong>
                                        <p class="report-copy">{{ $finalReview->note }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($report->attachment_path || ($report->status === 'selesai' && $fieldResult?->attachment_path))
                        <div class="report-fields">
                            @php($evidenceMime = \App\Support\ReportEvidence::mimeType($report->attachment_path))
                            @if ($evidenceMime && str_starts_with($evidenceMime, 'image/'))
                                <a class="report-evidence" href="{{ route('reports.attachment', $report) }}">
                                    <img src="{{ route('reports.attachment', $report) }}" alt="" width="360" height="216" loading="lazy" decoding="async">
                                    <span class="report-evidence-caption">
                                        <strong>Foto bukti warga</strong>
                                        <span>Buka foto <x-ui-icon name="arrow" /></span>
                                    </span>
                                </a>
                            @elseif ($evidenceMime)
                                <a class="report-back" href="{{ route('reports.attachment', $report) }}">
                                    Unduh bukti kronologi ({{ strtoupper(pathinfo($report->attachment_path, PATHINFO_EXTENSION)) }})
                                </a>
                            @elseif ($report->attachment_path)
                                <p class="report-copy">Bukti kronologi tidak tersedia.</p>
                            @endif
                            @if ($report->status === 'selesai' && $fieldResult?->attachment_path)
                                @if (str_starts_with(\App\Support\ReportEvidence::mimeType($fieldResult->attachment_path) ?? '', 'image/'))
                                    <a class="report-evidence report-evidence--outcome" href="{{ route('reports.updates.attachment', [$report, $fieldResult]) }}">
                                        <img src="{{ route('reports.updates.attachment', [$report, $fieldResult]) }}" alt="" width="360" height="216" loading="lazy" decoding="async">
                                        <span class="report-evidence-caption">
                                            <strong>Bukti tindak lanjut</strong>
                                            <span>Buka foto <x-ui-icon name="arrow" /></span>
                                        </span>
                                    </a>
                                @else
                                    <p class="report-copy">Foto bukti tindak lanjut tidak tersedia.</p>
                                @endif
                            @endif
                        </div>
                    @endif
                </section>

                @if ($report->status === 'perlu_perbaikan')
                    @include('reports.history')
                @endif
            </div>

            @if ($report->status === 'perlu_perbaikan')
                <section id="lengkapi" class="panel report-panel report-revision form-panel" aria-labelledby="revision-title" data-motion-reveal>
                    <div class="report-heading form-panel-heading">
                        <p class="report-eyebrow report-eyebrow--revision">Revisi Data Laporan</p>
                        <h2 id="revision-title">Lengkapi Laporan</h2>
                        <p>Perbaikan akan dikirim dengan nomor tiket yang sama.</p>
                    </div>

                    <div class="form-panel-body report-form-body">
                        @if ($errors->any())
                            <p class="alert alert-danger" role="alert">Periksa isian yang ditandai sebelum mengirim pengaduan.</p>
                        @endif

                        @if ($revision?->note)
                            <div class="report-callout report-callout--revision">
                                <div>
                                    <strong>Catatan Admin Desa</strong>
                                    <p class="report-copy">{{ $revision->note }}</p>
                                </div>
                            </div>
                        @endif

                        <form class="report-form" action="{{ route('reports.supplement', $report) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @include('reports.form-fields', ['report' => $report])
                            <button type="submit" class="btn btn-primary">Kirim Ulang Pengaduan</button>
                        </form>
                    </div>
                </section>
            @else
                @include('reports.history')
            @endif
        </div>
    </div>
@endsection
