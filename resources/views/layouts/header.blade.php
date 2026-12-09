@php
    $publicHeader = ($appearance ?? null) === 'public';
    $viewer = auth()->user();
    $hasStaffDashboard = $viewer?->landingRoute() === 'staff.index';
    $canManageAccounts = in_array($viewer?->role, ['admin', 'super_admin'], true);
    $isHome = request()->routeIs('home');
    $roleLabel = \App\Models\User::ROLES[$viewer?->role] ?? null;
    $activeSubtitle = trim($__env->yieldContent('brand-subtitle'));
@endphp

<header @class(['site-header', 'site-header-public' => $publicHeader]) data-site-header>
    <div class="container header-items">
        <x-brand :subtitle="$activeSubtitle !== '' ? $activeSubtitle : null" />

        <button class="header-menu-toggle" type="button" aria-controls="site-header-content"
                aria-expanded="false" data-header-toggle hidden>
            <span class="header-menu-icon" aria-hidden="true"></span>
            <span>Menu</span>
        </button>

        <div class="header-links" id="site-header-content">
            <nav class="site-nav" aria-label="Navigasi utama">
                @hasSection('navigation')
                    @yield('navigation')
                @else
                    @if ($publicHeader || !$viewer)
                        <a href="{{ route('home') }}" @if ($isHome) aria-current="page" @endif>Beranda</a>
                    @endif
                    @if ($publicHeader)
                        <a href="#profil-desa">Profil Desa</a>
                    @endif
                    @if ($hasStaffDashboard)
                        <a href="{{ route('staff.index') }}" @if (request()->routeIs('staff.*')) aria-current="page" @endif>Dashboard</a>
                    @elseif ($viewer?->requiresResidencyReview())
                        <a href="{{ route('residency.show') }}" @if (request()->routeIs('residency.show')) aria-current="page" @endif>Verifikasi Domisili</a>
                    @elseif (!$viewer || $viewer->role === 'warga')
                        @if ($viewer)
                            <a href="{{ route('reports.index') }}" @if (request()->routeIs('reports.index', 'reports.show')) aria-current="page" @endif>Pengaduan Saya</a>
                        @endif
                        <a href="{{ route('reports.create') }}" @if (request()->routeIs('reports.create')) aria-current="page" @endif>Buat Pengaduan</a>
                    @endif
                    @if ($canManageAccounts)
                        <a href="{{ route('accounts.index') }}" @if (request()->routeIs('accounts.*')) aria-current="page" @endif>Kelola Peran</a>
                        <a href="{{ route('residency.index') }}" @if (request()->routeIs('residency.index')) aria-current="page" @endif>Verifikasi Warga</a>
                    @endif
                    @if ($viewer?->role === 'super_admin')
                        <a href="{{ route('appearance.edit') }}" @if (request()->routeIs('appearance.*')) aria-current="page" @endif>Tampilan Situs</a>
                    @endif
                    <a href="{{ route('reports.track') }}" @if (request()->routeIs('reports.track')) aria-current="page" @endif>Lacak Tiket</a>
                @endif
            </nav>

            <div class="header-actions">
                @auth
                    <details class="header-account" data-header-account>
                        <summary class="header-account-trigger" aria-label="Menu akun {{ $viewer->name }}">
                            @if ($viewer->hasProfilePhoto())
                                <img class="header-avatar" src="{{ route('profile.photo') }}" alt="" width="29" height="29">
                            @else
                                <span class="header-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($viewer->name, 0, 1)) }}</span>
                            @endif
                            <span class="header-user" title="{{ $viewer->name }}">{{ $viewer->name }}</span>
                            <span class="header-account-chevron" aria-hidden="true"></span>
                        </summary>
                        <div class="header-account-links">
                            @if ($viewer->role === 'warga')
                                <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>Profil Saya</a>
                            @endif
                            <form action="{{ route('logout') }}" method="post">
                                @csrf
                                <button type="submit">Keluar</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a class="header-register" href="{{ route('register') }}">Daftar</a>
                    <a class="btn {{ $publicHeader ? 'btn-light' : 'btn-primary' }} header-button" href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>
        </div>
        @if ($roleLabel)
            <span @class(['role-chip', 'header-role-chip', 'role-chip--'.$viewer->role])>{{ $roleLabel }}</span>
        @endif
    </div>
</header>
