{{-- Sidebar navigasi: satu panel kaca penuh setinggi layar. Brand di atas,
     identitas user, grup menu, dan keluar di dasar. Tanpa kotak bertumpuk. --}}
<div class="flex min-h-full flex-col gap-3 p-3">

    {{-- Baris atas: brand, plus tombol tutup (mobile) / ciutkan vs lebarkan (desktop). --}}
    <div class="sidebar-header flex items-center gap-1.5">
        <a href="{{ route('penjualan.index') }}"
            class="sidebar-brand flex min-w-0 flex-1 items-center gap-2.5 rounded-xl px-1.5 py-1.5 transition-colors duration-150 hover:bg-white/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
            <span aria-hidden="true"
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 via-brand-600 to-brand-700 text-sm font-bold text-white shadow-sm shadow-brand-700/30">P</span>
            <span class="sidebar-brand-text min-w-0 leading-tight">
                <span class="block truncate text-[15px] font-semibold tracking-tight text-slate-900">Perdana</span>
                <span class="block truncate text-[10px] uppercase tracking-[0.16em] text-slate-600">Sistem Penjualan</span>
            </span>
        </a>

        {{-- Mobile: tutup drawer --}}
        <button type="button" onclick="tutupSidebar()" aria-label="Tutup menu"
            class="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl text-slate-500 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 md:hidden">
            <x-icon name="x" class="h-5 w-5" />
        </button>

        {{-- Desktop: ciutkan/lebarkan (ikon panel, bukan panah) --}}
        <button type="button" id="sidebar-collapse" aria-expanded="true" aria-controls="app-sidebar" aria-label="Ciutkan menu"
            class="hidden h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-lg text-slate-500 transition-colors duration-150 hover:bg-white/80 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 md:flex">
            <x-icon name="panel-open" id="icon-panel-open" class="h-5 w-5" />
            <x-icon name="panel-close" id="icon-panel-close" class="hidden h-5 w-5" />
        </button>
    </div>

    {{-- Identitas user aktif + tombol keluar. Tombol keluar menempel di area
         profil, jadi aksesinya bersama identitas user. Saat sidebar ciut,
         nama user disembunyikan dan tombol tetap berdiri sebagai ikon. --}}
    <div class="sidebar-user flex items-center gap-2.5 rounded-xl bg-slate-900/[0.04] px-2.5 py-2">
        <span aria-hidden="true"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[11px] font-bold uppercase text-brand-700 ring-1 ring-brand-200">
            {{ substr((string) session('USERNAME'), 0, 2) }}
        </span>
        <span class="sidebar-user-meta min-w-0 flex-1 leading-tight">
            <span class="block truncate text-[13px] font-semibold text-slate-900">{{ session('NAME') ?: session('USERNAME') }}</span>
            @if(session('TYPE'))
                <span class="mt-0.5 inline-flex items-center rounded-full bg-slate-200/80 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.1em] text-slate-600">{{ session('TYPE') }}</span>
            @endif
        </span>
        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
            @csrf
            <button type="submit" aria-label="Keluar" title="Keluar"
                class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-lg text-slate-500 transition-colors duration-150 hover:bg-red-50 hover:text-red-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-400">
                <x-icon name="logout" class="h-4.5 w-4.5" />
            </button>
        </form>
    </div>

    {{-- Menu utama --}}
    <nav aria-label="Menu utama" class="flex-1 space-y-1">
        <p class="nav-group-label px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-600">Transaksi</p>
        <ul class="space-y-0.5">
            <li><x-nav-link :href="route('penjualan.index')" :active="request()->routeIs('penjualan.*')" icon="cart">Penjualan</x-nav-link></li>
            <li><x-nav-link :href="route('partai.index')" :active="request()->routeIs('partai.*')" icon="receipt">Partai</x-nav-link></li>
            <li><x-nav-link :href="route('pembelian.index')" :active="request()->routeIs('pembelian.*')" icon="truck">Pembelian</x-nav-link></li>
        </ul>

        <p class="nav-group-label px-2.5 pb-1 pt-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-600">Mutasi & Piutang</p>
        <ul class="space-y-0.5">
            <li><x-nav-link :href="route('mutasi.stok')" :active="request()->routeIs('mutasi.stok')" icon="swap">Mutasi Stok</x-nav-link></li>
            <li><x-nav-link :href="route('mutasi.piutang')" :active="request()->routeIs('mutasi.piutang')" icon="banknote">Mutasi Piutang</x-nav-link></li>
            <li><x-nav-link :href="route('piutang.index')" :active="request()->routeIs('piutang.*')" icon="card">Piutang</x-nav-link></li>
        </ul>

        <p class="nav-group-label px-2.5 pb-1 pt-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-600">History & Laporan</p>
        <ul class="space-y-0.5">
            <li><x-nav-link :href="route('history.credit')" :active="request()->routeIs('history.*')" icon="clock">History</x-nav-link></li>
            <li><x-nav-link :href="route('laporan.credit')" :active="request()->routeIs('laporan.*')" icon="chart">Laporan</x-nav-link></li>
        </ul>

        <p class="nav-group-label px-2.5 pb-1 pt-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-600">Data</p>
        <ul class="space-y-0.5">
            <li><x-nav-link :href="route('produk.index')" :active="request()->routeIs('produk.*')" icon="box">Produk</x-nav-link></li>
            @if(strtolower((string) session('TYPE')) === 'admin')
                <li><x-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')" icon="users">User</x-nav-link></li>
            @endif
        </ul>
    </nav>
</div>
