@extends('layouts.app')

@section('title', 'Pembelian')

@section('content')
@php
    $jumlahItem = $items->count();
    $jumlahQty = $items->sum(fn ($i) => (float) $i->qty);
@endphp

<div class="space-y-3 lg:space-y-4">

    {{-- Judul halaman + nota berjalan --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-lg font-semibold tracking-tight text-slate-900">Pembelian</h1>
            <p class="mt-0.5 text-[13px] text-slate-500">
                Catat stok masuk dari supplier lalu simpan transaksi pembelian.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[12px] text-slate-500 shadow-xs">
                No. Nota
                <span class="font-mono text-[13px] font-semibold tracking-wide text-slate-900">{{ $nota }}</span>
            </span>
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
                <form method="POST" action="{{ route('pembelian.item') }}" class="space-y-3">
                    @csrf

                    <div>
                        <label for="kode" class="mb-1 block text-[12px] font-semibold text-slate-600">Produk</label>
                        <select id="kode" name="kode" required class="input w-full">
                            <option value="">Pilih produk</option>
                            @foreach($produk as $p)
                                <option value="{{ $p->kode }}" data-hpp="{{ $p->hpp }}" data-harga="{{ $p->harga }}" data-nama="{{ $p->nama }}" data-stok="{{ $p->stok }}">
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
                            <span class="text-slate-500">HPP saat ini</span>
                            <span id="info-hpp" class="font-semibold text-slate-900 tabular-nums"></span>
                        </div>
                    </div>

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

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="hpp" class="mb-1 block text-[12px] font-semibold text-slate-600">HPP</label>
                            <input id="hpp" name="hpp" type="number" min="0" step="0.01" required
                                class="input w-full text-right tabular-nums">
                        </div>
                        <div>
                            <label for="harga" class="mb-1 block text-[12px] font-semibold text-slate-600">Harga jual</label>
                            <input id="harga" name="harga" type="number" min="0" step="0.01" required
                                class="input w-full text-right tabular-nums">
                        </div>
                    </div>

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
                    Keranjang Pembelian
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
                            Pilih produk di panel kiri, tentukan qty, HPP, dan harga jual, lalu tekan
                            &ldquo;Tambahkan ke keranjang&rdquo;.
                        </p>
                    </div>
                @else
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="text-left">Produk</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">HPP</th>
                                <th class="text-right">Harga Jual</th>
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
                                    <td class="text-right tabular-nums">{{ \App\Support\Angka::rupiah($item->hpp) }}</td>
                                    <td class="text-right tabular-nums">{{ \App\Support\Angka::rupiah($item->harga) }}</td>
                                    <td class="text-right font-semibold tabular-nums">{{ \App\Support\Angka::rupiah($item->qty * $item->harga) }}</td>
                                    <td class="text-center">
                                        <form method="POST" action="{{ route('pembelian.item.remove', $item->kode) }}" onsubmit="return confirm('Hapus {{ $item->kode }} dari keranjang?')">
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
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50 px-4 py-3">
                    <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500">Total {{ $jumlahItem }} item</span>
                    <span class="text-xl font-semibold tracking-tight text-slate-900 tabular-nums">
                        Rp {{ \App\Support\Angka::rupiah($total) }}
                    </span>
                </div>
            @endif
        </section>
    </div>

    {{-- Supplier + simpan pembelian (selalu tampil) --}}
    <section class="card">
        <div class="card-header">
            <span class="flex items-center gap-2">
                <x-icon name="truck" class="h-4 w-4 text-brand-600" />
                {{ $items->isEmpty() ? 'Data Supplier' : 'Simpan Pembelian' }}
            </span>
            <span class="font-mono text-[12px] font-normal text-slate-500">{{ $nota }}</span>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('pembelian.store') }}"
                class="grid grid-cols-1 gap-3 lg:grid-cols-[1fr_auto] lg:items-end"
                onsubmit="return confirm('Simpan pembelian {{ $nota }}?')">
                @csrf

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-3 space-y-2">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="text-[12px] font-semibold text-slate-600">Supplier</span>
                            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5" role="group" aria-label="Sumber supplier">
                                <label class="cursor-pointer">
                                    <input type="radio" name="supplier_mode" value="daftar" checked class="peer sr-only" onchange="supplierBaru(this.value)">
                                    <span class="block rounded-md px-3 py-1 text-[12px] font-medium text-slate-500 transition-colors duration-150 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                                        Dari daftar
                                    </span>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="supplier_mode" value="baru" class="peer sr-only" onchange="supplierBaru(this.value)">
                                    <span class="block rounded-md px-3 py-1 text-[12px] font-medium text-slate-500 transition-colors duration-150 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                                        Supplier baru
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div id="pilih-supplier" class="sm:max-w-sm">
                            <select id="supp_id" name="supp_id" required class="input w-full">
                                <option value="">Pilih supplier dari daftar</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier }}">{{ $supplier }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="supplier-baru" style="display:none" class="sm:max-w-sm">
                            <input id="nama_supplier" name="nama_supplier" maxlength="20" disabled
                                placeholder="Ketik nama supplier baru" class="input w-full">
                        </div>
                    </div>
                </div>

                @if(! $items->isEmpty())
                    <button class="btn btn-primary lg:min-w-52" type="submit">
                        <x-icon name="check" class="h-4 w-4" />
                        Simpan pembelian
                    </button>
                @else
                    <p class="self-center text-[12px] text-slate-500">
                        Tambahkan produk ke keranjang untuk menyimpan pembelian.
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
    hargaInput.value = option.dataset.harga;

    const info = document.getElementById('produk-info');
    if (info) info.classList.remove('hidden');

    const stok = document.getElementById('info-stok');
    if (stok) stok.textContent = formatAngka(option.dataset.stok) + ' unit';

    const infoHpp = document.getElementById('info-hpp');
    if (infoHpp) infoHpp.textContent = 'Rp ' + formatAngka(option.dataset.hpp);

    updateSubtotal();
}

kodeSelect?.addEventListener('change', updateHarga);
qtyInput?.addEventListener('input', updateSubtotal);
hargaInput?.addEventListener('input', updateSubtotal);

// Tombol − / + hanya mengubah nilai qty lalu memakai ulang logika subtotal.
document.querySelectorAll('[data-qty-step]').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
        const langkah = Number(tombol.dataset.qtyStep) || 0;
        const baru = Math.max(1, Number(qtyInput?.value || 1) + langkah);
        if (qtyInput) qtyInput.value = baru;
        updateSubtotal();
    });
});

function supplierBaru(mode) {
    const baru = mode === 'baru';
    document.getElementById('pilih-supplier').style.display = baru ? 'none' : '';
    document.getElementById('supp_id').disabled = baru;
    document.getElementById('supp_id').required = !baru;
    document.getElementById('supplier-baru').style.display = baru ? '' : 'none';
    document.getElementById('nama_supplier').disabled = !baru;
    document.getElementById('nama_supplier').required = baru;
}
</script>
@endsection
