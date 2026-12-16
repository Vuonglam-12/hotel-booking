<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($serviceIcon)
        @case('hotel')
            <path d="M4 21V5l8-2 8 2v16M2 21h20M9 21v-5h6v5M8 7h1m6 0h1M8 10h1m6 0h1M8 13h1m6 0h1"/>
            @break
        @case('plane')
            <path d="m17 21-5-9-9-5 1-2 9 2 4-4a2.8 2.8 0 0 1 4 4l-4 4 2 9-2 1Z"/>
            @break
        @case('car')
            <path d="m5 7 1.5-4h11L19 7M3 11l2-4h14l2 4v8H3v-8ZM3 13h18M5 19v2m14-2v2M6 16h2m8 0h2"/>
            @break
        @case('tag')
            <path d="M3 3h7l11 11-7 7L3 10V3Z"/><circle cx="7" cy="7" r="1"/>
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>
            @break
        @case('compass')
            <circle cx="12" cy="12" r="9"/><path d="m16 8-2.5 5.5L8 16l2.5-5.5L16 8Z"/>
            @break
        @case('book')
            <path d="M12 5v16M3 3c4-1 7 0 9 2 2-2 5-3 9-2v16c-4-1-7 0-9 2-2-2-5-3-9-2V3Z"/>
            @break
        @case('route')
            <circle cx="6" cy="5" r="2"/><circle cx="18" cy="19" r="2"/><path d="M8 5h8a4 4 0 0 1 0 8H8a3 3 0 0 0 0 6h8"/>
            @break
        @case('swap')
            <path d="M4 8h16m-4-4 4 4-4 4M20 16H4m4-4-4 4 4 4"/>
            @break
        @case('pin')
            <path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>
            @break
    @endswitch
</svg>
