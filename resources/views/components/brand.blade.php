@props(['subtitle' => null])

@php
    $siteAppearance = \App\Models\SiteAppearance::current();
    $logo = $siteAppearance->logoUrl();
@endphp

<a href="{{ route('home') }}" {{ $attributes->class(['brand']) }}>
    @if ($logo)
        <img class="brand-logo" src="{{ $logo }}" width="64" height="56" alt="">
    @else
        <span class="brand-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($siteAppearance->name, 0, 1)) }}</span>
    @endif
    <span class="brand-copy">
        <strong>{{ $siteAppearance->name }}</strong>
        <small>{{ $subtitle ?? $siteAppearance->subtitle }}</small>
    </span>
</a>
