@props(['name' => 'arrow-right'])

<svg {{ $attributes->merge(['class' => 'icon', 'width' => '20', 'height' => '20', 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '2', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true', 'focusable' => 'false']) }}>
    @switch($name)
        @case('menu')
            <path d="M4 7h16M4 12h16M4 17h16" />
            @break
        @case('close')
            <path d="M6 6l12 12M18 6L6 18" />
            @break
        @case('arrow-right')
            <path d="M5 12h14M13 6l6 6-6 6" />
            @break
        @case('arrow-left')
            <path d="M19 12H5M11 6l-6 6 6 6" />
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="3" />
            <path d="M8 3v4M16 3v4M3 10h18" />
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
            @break
        @case('map-pin')
            <path d="M12 21s7-5.4 7-11a7 7 0 1 0-14 0c0 5.6 7 11 7 11z" />
            <circle cx="12" cy="10" r="2.6" />
            @break
        @case('users')
            <path d="M16 20v-1.5a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4V20" />
            <circle cx="9" cy="7" r="3.2" />
            <path d="M22 20v-1.5a4 4 0 0 0-3-3.8M16 3.6a3.2 3.2 0 0 1 0 6.3" />
            @break
        @case('ticket')
            <path d="M4 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2.5a2.5 2.5 0 0 0 0 5V17a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2.5a2.5 2.5 0 0 0 0-5V7z" />
            <path d="M14 5v3M14 11v2M14 16v3" />
            @break
        @case('check')
            <path d="M5 12.5l4.5 4.5L19 7.5" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('trash')
            <path d="M4 7h16M9 7V4h6v3M7 7l1 13h8l1-13M10 11v5M14 11v5" />
            @break
        @case('pencil')
            <path d="M4 20h4L19 9l-4-4L4 16v4zM14 6l4 4" />
            @break
        @case('download')
            <path d="M12 4v11M7 11l5 5 5-5M5 20h14" />
            @break
        @case('logout')
            <path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4M15 8l4 4-4 4M19 12H9" />
            @break
        @case('grid')
            <rect x="4" y="4" width="7" height="7" rx="2" />
            <rect x="13" y="4" width="7" height="7" rx="2" />
            <rect x="4" y="13" width="7" height="7" rx="2" />
            <rect x="13" y="13" width="7" height="7" rx="2" />
            @break
        @case('flag')
            <path d="M5 21V4M5 5h11l-2 4 2 4H5" />
            @break
        @case('image')
            <rect x="3" y="4" width="18" height="16" rx="3" />
            <circle cx="8.5" cy="9.5" r="1.5" />
            <path d="M4 17l5-5 4 4 3-3 4 4" />
            @break
        @case('file-text')
            <path d="M6 3h8l4 4v14H6V3zM14 3v4h4M9 12h6M9 16h6" />
            @break
        @case('user')
            <circle cx="12" cy="8" r="4" />
            <path d="M4 21a8 8 0 0 1 16 0" />
            @break
        @case('external')
            <path d="M14 5h5v5M19 5l-8 8M11 6H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-5" />
            @break
        @case('alert')
            <path d="M12 4l9 16H3L12 4zM12 10v4M12 17.5v.5" />
            @break
        @case('copy')
            <rect x="9" y="9" width="11" height="11" rx="2" />
            <path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1" />
            @break
        @case('chevron-down')
            <path d="M6 9l6 6 6-6" />
            @break
        @case('heart')
            <path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.5A4 4 0 0 1 19 10c0 5.6-7 10-7 10z" />
            @break
        @case('mail')
            <rect x="3" y="5" width="18" height="14" rx="3" />
            <path d="M4 7l8 6 8-6" />
            @break
        @case('instagram')
            <rect x="4" y="4" width="16" height="16" rx="5" />
            <circle cx="12" cy="12" r="3.5" />
            <path d="M16.8 7.3v.1" />
            @break
        @case('whatsapp')
            <path d="M20 11.5a8 8 0 0 1-11.8 7L4 20l1.6-4A8 8 0 1 1 20 11.5z" />
            <path d="M9 8.8c.4 2.6 2.4 4.6 5 5l.9-1.4 1.6 1c-.5 1.6-1.9 2-3.5 1.6-2.8-.7-5-2.9-5.7-5.7-.3-1 .2-1.8 1.1-2.2l1.3 1z" />
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
            @break
        @case('moon')
            <path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a7 7 0 0 0 10.5 10.5z" />
            @break
        @default
            <circle cx="12" cy="12" r="8" />
    @endswitch
</svg>
