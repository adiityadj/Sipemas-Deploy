@props(['name'])

<svg {{ $attributes->class(['ui-icon']) }} aria-hidden="true" focusable="false"
     xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
     stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    @switch($name)
        @case('inbox')
            <path d="M4 4h16l2 10v5a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1v-5L4 4Z"/>
            <path d="M2 14h6l2 3h4l2-3h6"/>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 7v5l3 2"/>
            @break
        @case('tool')
            <path d="M20.4 4.2a5 5 0 0 1-6.5 6.5l-7.7 7.7a2.1 2.1 0 0 1-3-3l7.7-7.7a5 5 0 0 1 6.5-6.5L15 3.6 17.9 6l2.5-1.8Z" transform="translate(0 2)"/>
            @break
        @case('check')
            <circle cx="12" cy="12" r="9"/>
            <path d="m8 12 2.7 2.7L16 9"/>
            @break
        @case('users')
            <circle cx="9" cy="8" r="3"/>
            <path d="M3 20v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2m1-15a3 3 0 0 1 0 6m2 3a4 4 0 0 1 3 4v2"/>
            @break
        @case('shield')
            <path d="m12 3 8 3v5c0 5-3.3 8.3-8 10-4.7-1.7-8-5-8-10V6l8-3Z"/>
            <path d="m9 12 2 2 4-4"/>
            @break
        @case('user')
            <circle cx="12" cy="8" r="4"/>
            <path d="M4 21v-1a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v1"/>
            @break
        @case('chart')
            <path d="M4 4v16h16M8 15v-3m4 3V8m4 7v-5m4 5V6"/>
            @break
        @case('search')
            <circle cx="11" cy="11" r="6"/>
            <path d="m16 16 4 4"/>
            @break
        @case('pin')
            <path d="M20 10c0 5-8 11-8 11s-8-6-8-11a8 8 0 1 1 16 0Z"/>
            <circle cx="12" cy="10" r="2.5"/>
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2"/>
            <path d="M16 3v4M8 3v4M3 10h18m-12 5h6"/>
            @break
        @case('photo')
            <rect x="3" y="4" width="18" height="16" rx="2"/>
            <circle cx="8.5" cy="9" r="1.5"/>
            <path d="m3 17 5-4 4 3 4-5 5 5"/>
            @break
        @case('alert')
            <path d="m11 4-8 14a1.3 1.3 0 0 0 1.1 2h15.8a1.3 1.3 0 0 0 1.1-2L13 4a1.2 1.2 0 0 0-2 0Z"/>
            <path d="M12 9v4m0 3h.01"/>
            @break
        @case('arrow')
            <path d="M4 12h15m-6-6 6 6-6 6"/>
            @break
    @endswitch
</svg>
