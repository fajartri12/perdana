{{-- Item navigasi sidebar: ikon + label. Aktif ditandai permukaan oranye tua
     pekat (kontras teks putih 5.2:1, lulus AA) plus bayangan tipis, bukan warna saja. --}}
@props(['href', 'active' => false, 'icon' => 'dashboard'])

<a href="{{ $href }}" @if($active) aria-current="page" @endif
    @class([
        'nav-row group flex min-h-11 items-center gap-2.5 rounded-xl px-3 py-1.5 text-[13px] font-medium transition-[background-color,color,box-shadow] duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 md:min-h-9',
        'bg-brand-700 text-white shadow-sm shadow-brand-800/30' => $active,
        'text-slate-600 hover:bg-white/70 hover:text-slate-900' => ! $active,
    ])>
    <x-icon :name="$icon"
        @class([
            'h-4 w-4 shrink-0',
            'text-white' => $active,
            'text-slate-500 group-hover:text-brand-700' => ! $active,
        ]) />
    <span class="nav-label truncate">{{ $slot }}</span>
</a>