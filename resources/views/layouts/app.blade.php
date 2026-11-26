@php($siteAppearance = \App\Models\SiteAppearance::current())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sistem Pengaduan Masyarakat Desa Bojongsoang. Ajukan pengaduan dan pantau status penanganannya.">
    <title>@hasSection('title')@yield('title') · @endif{{ $siteAppearance->name }}</title>
    @if ($siteAppearance->logoUrl())
        <link rel="icon" href="{{ $siteAppearance->logoUrl() }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}?v=sipemas-1" type="image/x-icon" sizes="16x16 32x32 48x48">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css"
          integrity="sha384-/rJKQnzOkEo+daG0jMjU1IwwY9unxt1NBw3Ef2fmOJ3PW/TfAg2KXVoWwMZQZtw9" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/ui-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/motion.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"
            integrity="sha384-n1AULnKdMJlK1oQCLNDL9qZsDgXtH6jRYFCpBtWFc+a9Yve0KSoMn575rk755NJZ"
            crossorigin="anonymous" data-motion-library="aos" async></script>
    @if (request()->routeIs('home'))
        <script src="https://cdn.jsdelivr.net/npm/vanilla-tilt@1.8.1/dist/vanilla-tilt.min.js"
                integrity="sha384-0k1dj5tm+KUH/4vkNk/i90XsjDA8Ltmt+ybcrFoH4t0dgv/WZsPpVBnkhcroX8UL"
                crossorigin="anonymous" data-motion-library="tilt" async></script>
    @endif
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body class="@yield('body-class')">
    <a class="skip-link" href="#main-content">Langsung ke konten</a>
    @hasSection('shell')
        @yield('shell')
    @else
        @unless ($__env->hasSection('hide-navigation'))
            @include('layouts.header')
        @endunless
        <main id="main-content" tabindex="-1">
            @yield('content')
        </main>
    @endif
    @stack('scripts')
</body>
</html>
