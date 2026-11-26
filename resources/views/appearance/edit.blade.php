@extends('layouts.app')

@section('title', 'Tampilan Situs')
@section('brand-subtitle', 'Tampilan Situs')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/appearance.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/appearance.js') }}" defer></script>
@endpush

@section('content')
    @php
        $logo = $appearance->logoUrl();
        $configuredLogo = \App\Models\SiteAppearance::configuredLogoUrl();
    @endphp
    <div class="page-shell appearance-page stack">
        <div class="appearance-heading cluster">
            <div>
                <h1>Tampilan Situs</h1>
                <p class="field-hint">Sesuaikan nama situs, teks di bawah logo, dan logo.</p>
            </div>
            <a class="btn btn-secondary" href="{{ route('home') }}">Buka Beranda</a>
        </div>
        @include('staff.partials.notices')

        <form class="stack" action="{{ route('appearance.update') }}" method="post" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <div class="appearance-form-grid">
                <section class="panel form-panel" aria-labelledby="appearance-identity" data-motion-reveal>
                    <header class="form-panel-heading">
                        <h2 id="appearance-identity">Identitas Situs</h2>
                    </header>
                    <div class="form-panel-body stack">
                        <div class="field">
                            <label class="field-label" for="appearance-name">Nama Situs</label>
                            <input class="input" id="appearance-name" name="name" value="{{ old('name', $appearance->name) }}"
                                   maxlength="80" required @error('name') aria-invalid="true" @enderror>
                        </div>
                        <div class="field">
                            <label class="field-label" for="appearance-subtitle">Teks di Bawah Logo</label>
                            <input class="input" id="appearance-subtitle" name="subtitle" value="{{ old('subtitle', $appearance->subtitle) }}"
                                   maxlength="120" required @error('subtitle') aria-invalid="true" @enderror>
                        </div>
                    </div>
                </section>

                <section class="panel form-panel" aria-labelledby="appearance-logo" data-motion-reveal
                         @unless ($configuredLogo) data-appearance-media @endunless>
                    <header class="form-panel-heading">
                        <h2 id="appearance-logo">Logo</h2>
                    </header>
                    <div class="form-panel-body stack">
                        <div class="appearance-preview appearance-preview-logo">
                            <img data-image-preview alt="Pratinjau logo" @if ($logo) src="{{ $logo }}" @else hidden @endif>
                            <span data-image-fallback @if ($logo) hidden @endif aria-hidden="true">{{ mb_strtoupper(mb_substr($appearance->name, 0, 1)) }}</span>
                        </div>
                        @if ($configuredLogo)
                            <p class="field-hint">Logo aktif diatur lewat <code>config/sipemas.php</code>.</p>
                        @else
                            <div class="field">
                                <label class="field-label" for="logo-file">Unggah Logo</label>
                                <input class="input" id="logo-file" name="logo" type="file" accept="image/jpeg,image/png,image/webp"
                                       aria-describedby="logo-hint" @error('logo') aria-invalid="true" @enderror>
                                <p class="field-hint" id="logo-hint">Format JPG, PNG, atau WebP. Maksimal 2 MB.</p>
                            </div>
                            @if ($logo)
                                <label class="appearance-remove">
                                    <input type="checkbox" name="remove_logo" value="1"> Gunakan logo bawaan
                                </label>
                            @endif
                        @endif
                    </div>
                </section>
            </div>

            <div class="cluster">
                <button class="btn btn-primary" type="submit">Simpan Tampilan</button>
            </div>
        </form>
    </div>
@endsection
