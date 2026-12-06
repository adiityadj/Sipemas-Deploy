@extends('layouts.app')

@section('title', 'Buat Pengaduan Baru')
@section('brand-subtitle', 'Portal Masyarakat')

@include('reports.styles')

@section('content')
    <div class="page-shell report-grid">
        <section class="panel report-panel form-panel" aria-labelledby="report-title" data-motion-reveal>
            <div class="report-heading form-panel-heading">
                <p class="report-eyebrow">Formulir Aspirasi &amp; Laporan</p>
                <h1 id="report-title">Buat Pengaduan Baru</h1>
                <p>Kolom bertanda (*) wajib diisi sebelum laporan dikirim.</p>
            </div>

            <div class="form-panel-body report-form-body">
                @if ($errors->any())
                    <p class="alert alert-danger" role="alert">Periksa isian yang ditandai sebelum mengirim pengaduan.</p>
                @endif

                <form class="report-form" action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @include('reports.form-fields', ['report' => null])
                    <button type="submit" class="btn btn-primary">Kirim Pengaduan <x-ui-icon name="arrow" /></button>
                </form>
            </div>
        </section>

        <aside class="panel report-panel report-steps" aria-labelledby="guide-title" data-motion-reveal>
            <div class="report-heading">
                <h2 id="guide-title">Setelah laporan terkirim</h2>
                <p>Gunakan nomor tiket untuk memantau setiap tahap penanganan.</p>
            </div>
            @include('reports.timeline', ['status' => null])
            <a class="btn btn-secondary" href="{{ route('reports.index') }}">Lihat Pengaduan Saya <x-ui-icon name="arrow" /></a>
        </aside>
    </div>
@endsection
