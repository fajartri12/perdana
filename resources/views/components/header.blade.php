{{-- Header aplikasi: tombol menu mobile, identitas aplikasi, dan user aktif. --}}
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-14 w-full max-w-[1600px] items-center justify-between gap-3 px-3 lg:px-5">
        <div class="flex items-center gap-2.5">
            <button type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="false"
                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 lg:hidden">
                <span class="sr-only">Buka menu</span>
                <x-icon name="menu" class="h-5 w-5" />
            </button>

            <a href="{{ route('dashboard.index') }}" class="flex items-center gap-2.5 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
                <span aria-hidden="true"
                    class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-700 text-sm font-bold text-white shadow-xs">P</span>
                <span class="leading-tight">
                    <span class="block text-[15px] font-semibold tracking-tight text-slate-900">Perdana</span>
                    <span class="hidden text-[11px] uppercase tracking-[0.14em] text-slate-400 sm:block">Sistem Penjualan</span>
                </span>
            </a>
        </div>

        @if(session('USERNAME'))
            <div class="flex items-center gap-2.5">
                <div class="hidden text-right leading-tight sm:block">
                    <p class="text-[13px] font-semibold text-slate-900">{{ session('NAME') ?: session('USERNAME') }}</p>
                    <p class="text-[11px] uppercase tracking-[0.1em] text-slate-400">{{ session('TYPE') }}</p>
                </div>
                <span aria-hidden="true"
                    class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-50 text-[13px] font-bold uppercase text-brand-700 ring-1 ring-brand-100">
                    {{ substr((string) session('USERNAME'), 0, 2) }}
                </span>
            </div>
        @endif
    </div>
</header>
