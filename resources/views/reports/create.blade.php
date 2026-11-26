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
                    <div class="field">
                        <label class="field-label" for="title">Judul pengaduan *</label>
                        <input class="input" id="title" name="title" value="{{ old('title') }}" placeholder="Contoh: Saluran air tersumbat di RW 04" maxlength="150" required
                            @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                        @error('title') <p class="field-error" id="title-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="report-fields">
                        <div class="field">
                            <label class="field-label" for="category">Kategori *</label>
                            <select class="input" id="category" name="category" required
                                @error('category') aria-invalid="true" aria-describedby="category-error" @enderror>
                                <option value="">Pilih kategori</option>
                                @foreach (\App\Models\Report::CATEGORIES as $value => $label)
                                    <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('category') <p class="field-error" id="category-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label class="field-label" for="location">Lokasi kejadian *</label>
                            <input class="input" id="location" name="location" value="{{ old('location') }}" placeholder="Alamat, RT/RW, atau patokan" maxlength="255" required
                                @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
                            @error('location') <p class="field-error" id="location-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="description">Kronologi kejadian *</label>
                        <textarea class="input" id="description" name="description" rows="5" maxlength="5000" placeholder="Ceritakan kejadian, waktunya, dan dampaknya." required
                            @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description') }}</textarea>
                        @error('description') <p class="field-error" id="description-error">{{ $message }}</p> @enderror
                    </div>
                    @include('reports.evidence-field', ['label' => 'Unggah bukti pendukung *'])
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
