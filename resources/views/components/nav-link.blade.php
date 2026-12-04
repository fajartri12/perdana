{{-- Item navigasi sidebar: ikon + label, dengan status aktif --}}
@props(['href', 'active' => false, 'icon' => 'dashboard'])

<a href="{{ $href }}" @if($active) aria-current="page" @endif
    class="group flex min-h-11 items-center gap-2.5 rounded-lg border border-transparent px-3 py-1.5 text-[13px] font-medium transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-400 lg:min-h-9 {{ $active ? 'bg-brand-500/15 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
    <x-icon :name="$icon" @class(['h-4 w-4 shrink-0', 'text-brand-300' => $active, 'text-slate-500 group-hover:text-slate-300' => ! $active]) />
    <span class="truncate">{{ $slot }}</span>
</a>
