@extends('layouts.app')

@section('title', 'Beranda')
@section('shell')
    @php
        $viewer = auth()->user();
        $staff = $viewer && $viewer->role !== 'warga';
        $needsResidencyReview = $viewer?->requiresResidencyReview();
        $primaryUrl = $staff || $needsResidencyReview ? route($viewer->landingRoute()) : route('reports.create');
        $primaryLabel = match ($viewer?->role) {
            'super_admin' => 'Kelola Peran',
            'admin', 'petugas', 'kades' => 'Buka Dashboard',
            default => $needsResidencyReview ? 'Cek Verifikasi Domisili' : 'Buat Pengaduan',
        };
        $completion = $stats['total'] > 0 ? round(100 * $stats['selesai'] / $stats['total']) : 0;
        $number = fn ($value) => number_format($value, 0, ',', '.');
        $cover = \App\Models\SiteAppearance::current()->coverUrl();
        $summary = [
            ['label' => 'Total Pengaduan', 'value' => $number($stats['total']), 'icon' => 'inbox'],
            ['label' => 'Persentase Selesai', 'value' => $number($completion).'%', 'icon' => 'chart'],
            ['label' => 'Dalam Penanganan', 'value' => $number($stats['proses']), 'icon' => 'clock'],
            ['label' => 'Pengaduan Selesai', 'value' => $number($stats['selesai']), 'icon' => 'check'],
        ];
    @endphp

    @include('layouts.header', ['appearance' => 'public'])
    <div @class(['home-hero', 'green-gradient', 'home-hero--photo' => $cover])>
        @if ($cover)
            <img class="home-hero-photo" src="{{ $cover }}" alt="" fetchpriority="high">
        @endif
        <main id="main-content" class="container home-hero-grid" tabindex="-1">
            <div class="hero-copy">
                <p class="glass-label"><span aria-hidden="true"></span> Layanan Pengaduan Desa Bojongsoang</p>
                <h1 id="home-heading">Suaramu penting.<br>Kami dengarkan.</h1>
                <p class="hero-intro">Platform pengaduan warga Desa Bojongsoang, Kabupaten Bandung. Laporkan masalah di lingkunganmu dan pantau langsung perkembangannya.</p>
                <div class="hero-actions">
                    <a class="btn btn-light" href="{{ $primaryUrl }}">
                        <span class="hero-action-icon" aria-hidden="true">{{ $staff || $needsResidencyReview ? '↗' : '+' }}</span> {{ $primaryLabel }}
                    </a>
                    <a class="btn btn-glass" href="{{ route('reports.track') }}">
                        <x-ui-icon name="search" /> Lacak Tiket
                    </a>
                </div>
            </div>

            <dl class="hero-stats" aria-label="Statistik pengaduan">
                @foreach ($summary as $item)
                    <div class="glass-card stat-card" data-tilt data-tilt-max="6" data-tilt-gyroscope="false" data-motion-reveal>
                        <dt>{{ $item['label'] }}</dt>
                        <dd class="stat-value">{{ $item['value'] }}</dd>
                        <dd class="stat-icon" aria-hidden="true"><x-ui-icon :name="$item['icon']" /></dd>
                    </div>
                @endforeach
            </dl>
        </main>
    </div>

    <footer class="home-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <x-brand />
                    <p class="footer-intro">Sampaikan pengaduan, saran, dan aspirasi warga Desa Bojongsoang serta ikuti perkembangan penanganannya melalui SIPEMAS.</p>
                </div>
                <div>
                    <h2>Layanan</h2>
                    <ul>
                        <li><a href="{{ $primaryUrl }}">{{ $primaryLabel }}</a></li>
                        <li><a href="{{ route('reports.track') }}">Lacak Tiket &amp; Riwayat</a></li>
                        @guest
                            <li><a href="{{ route('register') }}">Registrasi Akun Warga</a></li>
                            <li><a href="{{ route('login') }}">Portal Perangkat Desa</a></li>
                        @endguest
                    </ul>
                </div>
                <div id="profil-desa">
                    <h2>Profil Desa</h2>
                    <p>Desa Bojongsoang, Kecamatan Bojongsoang<br>Kabupaten Bandung, Jawa Barat</p>
                </div>
            </div>
            <p class="footer-copyright">© {{ now()->format('Y') }} Sistem Pengaduan Masyarakat Desa Bojongsoang.</p>
        </div>
    </footer>
@endsection
