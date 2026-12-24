{{-- Ikon garis 24px. Ukuran diatur lewat class dari pemanggil (default h-4 w-4). --}}
@props(['name' => 'dashboard'])

<svg {{ $attributes->merge([
    'viewBox' => '0 0 24 24',
    'fill' => 'none',
    'stroke' => 'currentColor',
    'stroke-width' => '1.75',
    'stroke-linecap' => 'round',
    'stroke-linejoin' => 'round',
    'aria-hidden' => 'true',
    'focusable' => 'false',
    'class' => 'h-4 w-4',
]) }}>
    @switch($name)
        @case('dashboard')
            <rect x="3" y="3" width="7.5" height="7.5" rx="1.8" />
            <rect x="13.5" y="3" width="7.5" height="7.5" rx="1.8" />
            <rect x="3" y="13.5" width="7.5" height="7.5" rx="1.8" />
            <rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.8" />
            @break
        @case('cart')
            <path d="M3 4h2l2.3 11a2 2 0 0 0 2 1.6h8.1a2 2 0 0 0 2-1.6L21 8H6" />
            <circle cx="10" cy="20" r="1.2" />
            <circle cx="18" cy="20" r="1.2" />
            @break
        @case('receipt')
            <path d="M6 2h12v20l-3-2-3 2-3-2-3 2V2z" />
            <path d="M9 7h6M9 11h6M9 15h4" />
            @break
        @case('truck')
            <path d="M2 4h10v12H2z" />
            <path d="M12 8h4.5L20 11.5V16h-8" />
            <circle cx="5.5" cy="18.5" r="1.7" />
            <circle cx="17.5" cy="18.5" r="1.7" />
            @break
        @case('swap')
            <path d="M4 8h13M14 5l3 3-3 3" />
            <path d="M20 16H7M10 13l-3 3 3 3" />
            @break
        @case('banknote')
            <rect x="2" y="6" width="20" height="12" rx="2" />
            <circle cx="12" cy="12" r="2.5" />
            <path d="M6 12h.01M18 12h.01" />
            @break
        @case('card')
            <rect x="2" y="5" width="20" height="14" rx="2" />
            <path d="M2 10h20M6 15h4" />
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7.5V12l3 2" />
            @break
        @case('chart')
            <path d="M4 20v-7M10 20V5M16 20v-4M22 20H2" />
            @break
        @case('box')
            <path d="M21 8 12 3 3 8v8l9 5 9-5V8z" />
            <path d="m3 8 9 5 9-5M12 13v8" />
            @break
        @case('users')
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2.5 20a6.5 6.5 0 0 1 13 0" />
            <path d="M16.8 5.3a3.5 3.5 0 0 1 0 5.4" />
            <path d="M18.4 14.3A6.5 6.5 0 0 1 21.5 20" />
            @break
        @case('wallet')
            <path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H18a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5.5A2.5 2.5 0 0 1 3 16.5v-9z" />
            <path d="M3 8h17M16 12.5h.01" />
            @break
        @case('alert')
            <path d="M12 3 2.5 20.5h19L12 3z" />
            <path d="M12 9v5M12 17.5h.01" />
            @break
        @case('trend-up')
            <path d="m3 17 6-6 4 4 7.5-8.5" />
            <path d="M15 6.5h5.5V12" />
            @break
        @case('trend-down')
            <path d="m3 7 6 6 4-4 7.5 8.5" />
            <path d="M15 17.5h5.5V12" />
            @break
        @case('logout')
            <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3" />
            <path d="m10 17-5-5 5-5M5 12h9" />
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('trash')
            <path d="M4 7h16M10 11v6M14 11v6M6.5 7l.9 12a2 2 0 0 0 2 1.9h5.2a2 2 0 0 0 2-1.9l.9-12M9 7V4.5A1.5 1.5 0 0 1 10.5 3h3A1.5 1.5 0 0 1 15 4.5V7" />
            @break
        @case('check')
            <path d="m5 12.5 4.5 4.5L19 7" />
            @break
        @case('arrow-right')
            <path d="M5 12h14M13 6l6 6-6 6" />
            @break
        @case('arrow-up-right')
            <path d="M7 17 17 7M9 7h8v8" />
            @break
        @case('printer')
            <path d="M7 8V3h10v5" />
            <path d="M5 8h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2z" />
            <path d="M7 14h10v7H7z" />
            @break
        @case('chevron-down')
            <path d="m6 9 6 6 6-6" />
            @break
        @case('chevron-left')
            <path d="m15 6-6 6 6 6" />
            @break
        @case('panel-open')
            {{-- Tata letak dua kolom: sidebar lebar + konten (state terbuka). --}}
            <rect x="3" y="4" width="18" height="16" rx="2" />
            <path d="M9.5 4v16" />
            @break
        @case('panel-close')
            {{-- Tata letak dua kolom: sidebar sempit (state ciut). --}}
            <rect x="3" y="4" width="18" height="16" rx="2" />
            <path d="M6 4v16" />
            @break
        @case('x')
            <path d="M6 6l12 12M18 6 6 18" />
            @break
        @default
            <circle cx="12" cy="12" r="9" />
    @endswitch
</svg>
