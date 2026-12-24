@extends('layouts.app')

@section('title', $mode === 2 ? 'Penjualan Partai' : 'Penjualan')

@section('content')
@php
    $isPartai = $mode === 2;
    $jumlahItem = $items->count();
    $jumlahQty = $items->sum(fn ($i) => (float) $i->qty);
    $routeItem = $isPartai ? 'partai.item' : 'penjualan.item';
    $routeHapus = $isPartai ? 'partai.item.remove' : 'penjualan.item.remove';
    $routeSimpan = $isPartai ? 'partai.store' : 'penjualan.store';
@endphp

<div class="space-y-3 lg:space-y-4">

    {{-- Judul halaman + nota berjalan --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">
                {{ $isPartai ? 'Penjualan Partai' : 'Penjualan' }}
            </h1>
            <p class="mt-0.5 text-[12.5px] text-slate-500">
                {{ $isPartai
                    ? 'Penjualan tunai / grosir. Harga grosir otomatis dipakai mulai qty 5.'
                    : 'Transaksi credit atau cash untuk member.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[12px] text-slate-500 shadow-xs">
                No. Nota
                <span class="font-mono text-[13px] font-semibold tracking-wide text-slate-900">{{ $nota }}</span>
            </span>
            <a href="{{ route('history.credit') }}" class="btn">
                <x-icon name="clock" class="h-4 w-4" />
                History
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-3 xl:grid-cols-3">

        {{-- Panel tambah produk --}}
        <section class="card xl:col-span-1">
            <div class="card-header">
                <span class="flex items-center gap-2">
                    <x-icon name="box" class="h-4 w-4 text-brand-600" />
                    Tambah Produk
                </span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route($routeItem) }}" class="space-y-3">
                    @csrf

                    <div>
                        <label for="kode" class="mb-1 block text-[12px] font-semibold text-slate-600">Produk</label>
                        <select id="kode" name="kode" required class="input w-full">
                            <option value="">Pilih produk</option>
                            @foreach($produk as $p)
                                <option value="{{ $p->kode }}" data-hpp="{{ $p->hpp }}" data-harga="{{ $p->harga }}" data-harga2="{{ $p->harga2 }}" data-nama="{{ $p->nama }}" data-stok="{{ $p->stok }}">
                                    {{ $p->kode }} - {{ $p->nama }} (stok {{ $p->stok }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="produk-info" class="hidden rounded-lg border border-slate-100 bg-slate-50 px-3 py-2.5 text-[12px]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500">Stok tersedia</span>
                            <span id="info-stok" class="font-semibold text-slate-900 tabular-nums"></span>
                        </div>
                        <div class="mt-1 flex items-center justify-between gap-2">
                            <span class="text-slate-500">Harga satuan</span>
                            <span id="info-harga" class="font-semibold text-slate-900 tabular-nums"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="qty" class="mb-1 block text-[12px] font-semibold text-slate-600">Qty</label>
                            <div class="flex items-stretch">
                                <button type="button" data-qty-step="-1" aria-label="Kurangi qty"
                                    class="btn shrink-0 rounded-r-none border-slate-200 px-3 text-slate-500">−</button>
                                <input id="qty" name="qty" type="number" min="1" step="1" value="1" required
                                    class="input w-full min-w-0 rounded-none border-x-0 text-center tabular-nums">
                                <button type="button" data-qty-step="1" aria-label="Tambah qty"
                                    class="btn shrink-0 rounded-l-none border-slate-200 px-3 text-slate-500">+</button>
                            </div>
                        </div>
                        <div>
                            <label for="harga" class="mb-1 block text-[12px] font-semibold text-slate-600">Harga</label>
                            <input id="harga" name="harga" type="number" min="1" step="0.01" required
                                class="input w-full text-right tabular-nums">
                        </div>
                    </div>

                    <input type="hidden" id="hpp" name="hpp" value="0">

                    <div class="flex items-center justify-between gap-2 rounded-lg bg-brand-50 px-3 py-2.5">
                        <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-brand-700">Subtotal</span>
                        <span id="subtotal-preview" class="text-[16px] font-semibold text-brand-800 tabular-nums">Rp 0</span>
                    </div>

                    <button class="btn btn-primary w-full" type="submit">
                        <x-icon name="plus" class="h-4 w-4" />
                        Tambahkan ke keranjang
                    </button>
                </form>
            </div>
        </section>

        {{-- Keranjang --}}
        <section class="card flex flex-col xl:col-span-2">
            <div class="card-header">
                <span class="flex items-center gap-2">
                    <x-icon name="cart" class="h-4 w-4 text-brand-600" />
                    Keranjang
                </span>
                <span class="chip chip-neutral">
                    {{ $jumlahItem }} item &middot; {{ \App\Support\Angka::rupiah($jumlahQty) }} qty
                </span>
            </div>

            <div class="flex-1 overflow-x-auto">
                @if($items->isEmpty())
                    <div class="flex flex-col items-center justify-center gap-2 px-4 py-12 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                            <x-icon name="cart" class="h-6 w-6" />
                        </span>
                        <p class="text-[14px] font-semibold text-slate-900">Keranjang masih kosong</p>
                        <p class="max-w-xs text-[12px] leading-relaxed text-slate-500">
                            Pilih produk di panel kiri, tentukan qty dan harga, lalu tekan
                            &ldquo;Tambahkan ke keranjang&rdquo;.
                        </p>
                    </div>
                @else
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="text-left">Produk</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Harga</th>
                                <th class="text-right">Subtotal</th>
                                <th class="w-20">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $item)
                                <tr>
                                    <td>
                                        <span class="block font-medium text-slate-900">{{ $item->nama ?? $item->kode }}</span>
                                        <span class="block text-[11px] uppercase tracking-[0.08em] text-slate-400">{{ $item->kode }}</span>
                                    </td>
                                    <td class="text-right tabular-nums">{{ \App\Support\Angka::rupiah($item->qty) }}</td>
                                    <td class="text-right tabular-nums">{{ \App\Support\Angka::rupiah($item->harga) }}</td>
                                    <td class="text-right font-semibold tabular-nums">{{ \App\Support\Angka::rupiah($item->qty * $item->harga) }}</td>
                                    <td class="text-center">
                                        <form method="POST" action="{{ route($routeHapus, $item->kode) }}" onsubmit="return confirm('Hapus {{ $item->kode }} dari keranjang?')">
                                            @csrf @method('DELETE')
                                            <button class="btn min-h-8 border-red-200 px-2.5 py-1 text-red-600 hover:border-red-300 hover:bg-red-50 hover:text-red-700"
                                                type="submit" aria-label="Hapus {{ $item->kode }} dari keranjang">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            @if(! $items->isEmpty())
                <div class="border-t border-slate-200 bg-slate-50/80 px-4 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
                        <div class="flex flex-wrap items-end gap-x-6 gap-y-2">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500">Item</p>
                                <p class="mt-0.5 text-lg font-semibold leading-none tracking-tight text-slate-900 tabular-nums">{{ $jumlahItem }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500">Total Qty</p>
                                <p class="mt-0.5 text-lg font-semibold leading-none tracking-tight text-slate-900 tabular-nums">{{ \App\Support\Angka::rupiah($jumlahQty) }}</p>
                            </div>
                        </div>
                        <div class="text-left sm:text-right">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500">Total</p>
                            <p class="mt-0.5 text-2xl font-semibold leading-none tracking-tight text-slate-900 tabular-nums">Rp {{ \App\Support\Angka::rupiah($total) }}</p>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    </div>

    {{-- Data member / pembeli + simpan transaksi (selalu tampil) --}}
    <section class="card">
        <div class="card-header">
            <span class="flex items-center gap-2">
                <x-icon name="users" class="h-4 w-4 text-brand-600" />
                {{ $items->isEmpty() ? ($isPartai ? 'Data Pembeli' : 'Data Member') : 'Simpan Transaksi' }}
            </span>
            <span class="font-mono text-[12px] font-normal text-slate-500">{{ $nota }}</span>
        </div>
            <div class="card-body">
                <form method="POST" action="{{ route($routeSimpan) }}"
                    class="grid grid-cols-1 gap-3 lg:grid-cols-[1fr_auto] lg:items-end"
                    onsubmit="return confirm('Simpan transaksi {{ $nota }}?')">
                    @csrf

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @if($isPartai)
                            <input type="hidden" name="member_mode" value="baru">
                            <div class="sm:col-span-2">
                                <label for="nama_member" class="mb-1 block text-[12px] font-semibold text-slate-600">Nama pembeli</label>
                                <input type="text" id="nama_member" name="nama_member" value="{{ 'Umum_'.date('YdmHis') }}"
                                    required maxlength="50" class="input w-full">
                            </div>
                        @else
                            <div class="sm:col-span-3 space-y-2">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="text-[12px] font-semibold text-slate-600">Nama Member</span>
                                    <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5" role="group" aria-label="Sumber nama member">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="member_mode" value="baru" checked class="peer sr-only" onchange="pilihMember(this.value)">
                                            <span class="block rounded-md px-3 py-1 text-[12px] font-medium text-slate-500 transition-colors duration-150 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                                                Member baru
                                            </span>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="member_mode" value="daftar" class="peer sr-only" onchange="pilihMember(this.value)">
                                            <span class="block rounded-md px-3 py-1 text-[12px] font-medium text-slate-500 transition-colors duration-150 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                                                Dari daftar
                                            </span>
                                        </label>
                                    </div>
                                </div>

                                <div id="nama-baru" class="sm:max-w-sm">
                                    <input type="text" id="nama_member" name="nama_member" maxlength="50" required
                                        placeholder="Ketik nama member baru" class="input w-full">
                                </div>

                                <div id="member-terdaftar" style="display:none" class="sm:max-w-sm">
                                    <select id="mbid" name="mbid" disabled class="input w-full">
                                        <option value="">Pilih member dari daftar</option>
                                        @foreach($members as $member)
                                            <option value="{{ $member->mbid }}">{{ $member->nama }} — utang {{ \App\Support\Angka::rupiah($member->utang) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            @if(! $items->isEmpty())
                            <fieldset class="sm:col-span-3">
                                <legend class="mb-1 block text-[12px] font-semibold text-slate-600">Pembayaran</legend>
                                <div class="grid grid-cols-2 gap-2 sm:max-w-xs">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="tpbyr" value="1" checked class="peer sr-only">
                                        <span class="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-[13px] font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-800 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                                            <x-icon name="card" class="h-4 w-4" />
                                            Credit
                                        </span>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="tpbyr" value="2" class="peer sr-only">
                                        <span class="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-[13px] font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-800 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                                            <x-icon name="banknote" class="h-4 w-4" />
                                            Cash
                                        </span>
                                    </label>
                                </div>
                            </fieldset>
                            @endif
                        @endif
                    </div>

                    @if(! $items->isEmpty())
                        <button class="btn btn-primary lg:min-w-52" type="submit">
                            <x-icon name="check" class="h-4 w-4" />
                            Simpan transaksi
                        </button>
                    @else
                        <p class="self-center text-[12px] text-slate-500">
                            Tambahkan produk ke keranjang untuk menyimpan transaksi.
                        </p>
                    @endif
                </form>
            </div>
        </section>
</div>
@endsection

@section('scripts')
<script>
const kodeSelect = document.getElementById('kode');
const qtyInput = document.getElementById('qty');
const hargaInput = document.getElementById('harga');
const hppInput = document.getElementById('hpp');

function formatAngka(n) {
    return (Number(n) || 0).toLocaleString('id-ID');
}

function updateSubtotal() {
    const el = document.getElementById('subtotal-preview');
    if (!el) return;
    el.textContent = 'Rp ' + formatAngka(Number(qtyInput?.value || 0) * Number(hargaInput?.value || 0));
}

function updateHarga() {
    const option = kodeSelect?.selectedOptions[0];
    if (!option || !option.value) return;
    hppInput.value = option.dataset.hpp;
    hargaInput.value = {{ $mode === 2 ? "(Number(qtyInput.value || 0) >= 5 ? option.dataset.harga2 : option.dataset.harga)" : "option.dataset.harga" }};

    const info = document.getElementById('produk-info');
    if (info) info.classList.remove('hidden');

    const stok = document.getElementById('info-stok');
    if (stok) stok.textContent = formatAngka(option.dataset.stok) + ' unit';

    const harga = document.getElementById('info-harga');
    if (harga) harga.textContent = 'Rp ' + formatAngka(hargaInput.value);

    updateSubtotal();
}

kodeSelect?.addEventListener('change', updateHarga);
qtyInput?.addEventListener('input', updateHarga);
hargaInput?.addEventListener('input', updateSubtotal);

// Tombol − / + hanya mengubah nilai qty lalu memakai ulang logika harga.
document.querySelectorAll('[data-qty-step]').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
        const langkah = Number(tombol.dataset.qtyStep) || 0;
        const baru = Math.max(1, Number(qtyInput?.value || 1) + langkah);
        if (qtyInput) qtyInput.value = baru;
        updateHarga();
    });
});

function pilihMember(mode) {
    const isDaftar = mode === 'daftar';
    document.getElementById('nama-baru').style.display = isDaftar ? 'none' : '';
    document.getElementById('nama_member').required = !isDaftar;
    document.getElementById('nama_member').disabled = isDaftar;
    document.getElementById('member-terdaftar').style.display = isDaftar ? '' : 'none';
    document.getElementById('mbid').disabled = !isDaftar;
    document.getElementById('mbid').required = isDaftar;
}
</script>
@endsection
