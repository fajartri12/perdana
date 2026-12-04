{{-- Sidebar navigasi: identitas user, grup menu, dan tombol keluar. --}}
<nav aria-label="Menu utama"
    class="flex flex-col rounded-xl border border-slate-800 bg-slate-900 p-2 shadow-sm">
    <div class="mb-1 flex items-center gap-2.5 rounded-lg bg-slate-800/70 px-3 py-2.5">
        <span aria-hidden="true"
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-brand-700 text-[12px] font-bold uppercase text-white">
            {{ substr((string) session('USERNAME'), 0, 2) }}
        </span>
        <span class="min-w-0 leading-tight">
            <span class="block truncate text-[13px] font-semibold text-white">{{ session('NAME') ?: session('USERNAME') }}</span>
            <span class="block text-[11px] uppercase tracking-[0.1em] text-slate-400">{{ session('TYPE') }}</span>
        </span>
    </div>

    <p class="px-2.5 pb-1 pt-2.5 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500">Transaksi</p>
    <ul class="space-y-0.5">
        <li><x-nav-link :href="route('penjualan.index')" :active="request()->routeIs('penjualan.*')" icon="cart">Penjualan</x-nav-link></li>
        <li><x-nav-link :href="route('partai.index')" :active="request()->routeIs('partai.*')" icon="receipt">Partai</x-nav-link></li>
        <li><x-nav-link :href="route('pembelian.index')" :active="request()->routeIs('pembelian.*')" icon="truck">Pembelian</x-nav-link></li>
    </ul>

    <p class="px-2.5 pb-1 pt-2.5 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500">Mutasi & Piutang</p>
    <ul class="space-y-0.5">
        <li><x-nav-link :href="route('mutasi.stok')" :active="request()->routeIs('mutasi.stok')" icon="swap">Mutasi Stok</x-nav-link></li>
        <li><x-nav-link :href="route('mutasi.piutang')" :active="request()->routeIs('mutasi.piutang')" icon="banknote">Mutasi Piutang</x-nav-link></li>
        <li><x-nav-link :href="route('piutang.index')" :active="request()->routeIs('piutang.*')" icon="card">Piutang</x-nav-link></li>
    </ul>

    <p class="px-2.5 pb-1 pt-2.5 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500">History & Laporan</p>
    <ul class="space-y-0.5">
        <li><x-nav-link :href="route('history.credit')" :active="request()->routeIs('history.*')" icon="clock">History</x-nav-link></li>
        <li><x-nav-link :href="route('laporan.credit')" :active="request()->routeIs('laporan.*')" icon="chart">Laporan</x-nav-link></li>
    </ul>

    <p class="px-2.5 pb-1 pt-2.5 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500">Data</p>
    <ul class="space-y-0.5">
        <li><x-nav-link :href="route('produk.index')" :active="request()->routeIs('produk.*')" icon="box">Produk</x-nav-link></li>
        @if(strtolower((string) session('TYPE')) === 'admin')
            <li><x-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')" icon="users">User</x-nav-link></li>
        @endif
    </ul>

    <div class="mt-2 border-t border-slate-800 pt-2">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-slate-700 px-3 py-1.5 text-[13px] font-semibold text-slate-300 transition-colors duration-150 hover:border-red-500/60 hover:bg-red-500/10 hover:text-red-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-400 lg:min-h-9">
                <x-icon name="logout" class="h-4 w-4" />
                Log Out
            </button>
        </form>
    </div>
</nav>
