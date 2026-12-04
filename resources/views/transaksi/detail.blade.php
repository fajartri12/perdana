@extends('layouts.app')

@section('title', $title)

@section('content')
@php
    $backRoute = $section === 'laporan'
        ? ($mode === 'credit' ? 'laporan.credit' : ($mode === 'cash' ? 'laporan.cash' : 'laporan.pembelian'))
        : ($mode === 'credit' ? 'history.credit' : ($mode === 'cash' ? 'history.cash' : 'history.pembelian'));
    $pihak = $mode === 'pembelian' ? 'Supplier' : 'Member';
    $total = $detail->sum(fn ($d) => (float) $d->qty * (float) $d->harga);
    $totalLaba = $detail->sum(fn ($d) => (float) $d->qty * ((float) $d->harga - (float) $d->hpp));
    $jumlahItem = $detail->count();
    $totalQty = $detail->sum(fn ($d) => (float) $d->qty);
    // Data cetak nota (format lama): bulan singkatan Indonesia, nota dipenggal di tanda "-".
    $arbul = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nop', 'Des'];
    $tglParse = \Carbon\Carbon::parse($transaksi->tanggal);
    $tglCetak = $tglParse->format('d').' '.$arbul[(int) $tglParse->format('n')].' '.$tglParse->format('Y');
    $notaCetak = str_replace('-', '<br>-', e($transaksi->nota));
    $bayare = (int) ($transaksi->tpbyr ?? 0) === 1 ? 'BON' : 'TUNAI';
@endphp

<div class="space-y-3 no-print lg:space-y-4">
    <x-page-header title="{{ $title }}" subtitle="Nota {{ $transaksi->nota }}.">
        <button type="button" class="btn btn-primary" onclick="window.print()">
            <x-icon name="printer" class="h-4 w-4" />
            Cetak
        </button>
        <a class="btn" href="{{ route($backRoute) }}">Kembali</a>
    </x-page-header>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <article class="stat-card">
            <div class="flex items-start justify-between gap-2">
                <p class="stat-label">Total Transaksi</p>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                    <x-icon name="receipt" class="h-4 w-4" />
                </span>
            </div>
            <p class="stat-value">Rp {{ \App\Support\Angka::rupiah($total) }}</p>
            <div class="stat-sub"><span>{{ $jumlahItem }} jenis item</span></div>
        </article>

        <article class="stat-card">
            <div class="flex items-start justify-between gap-2">
                <p class="stat-label">Laba</p>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <x-icon name="trend-up" class="h-4 w-4" />
                </span>
            </div>
            <p class="stat-value">Rp {{ \App\Support\Angka::rupiah($totalLaba) }}</p>
            <div class="stat-sub"><span>harga jual dikurangi HPP</span></div>
        </article>

        <article class="stat-card">
            <div class="flex items-start justify-between gap-2">
                <p class="stat-label">Pembayaran</p>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                    <x-icon name="banknote" class="h-4 w-4" />
                </span>
            </div>
            <p class="stat-value">{{ $mode === 'pembelian' ? 'Pembelian' : ((int) $transaksi->tpbyr === 1 ? 'Credit' : 'Cash') }}</p>
            <div class="stat-sub"><span>via {{ $transaksi->opr }}</span></div>
        </article>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="flex items-center gap-2">
                <x-icon name="receipt" class="h-4 w-4 text-brand-600" />
                Rincian Nota
            </span>
        </div>
        <div class="card-body">
            <dl class="grid max-w-xl grid-cols-[110px_1fr] gap-x-2 gap-y-1">
                <dt class="text-slate-600">Tanggal</dt><dd>: {{ \Carbon\Carbon::parse($transaksi->tanggal)->format('d-m-Y H:i') }}</dd>
                <dt class="text-slate-600">No. Nota</dt><dd>: {{ $transaksi->nota }}</dd>
                <dt class="text-slate-600">{{ $pihak }}</dt><dd>: {{ $transaksi->pihak }}</dd>
                <dt class="text-slate-600">Executor</dt><dd>: {{ $transaksi->opr }}</dd>
                @if($mode !== 'pembelian')
                    <dt class="text-slate-600">Pembayaran</dt><dd>: {{ (int) $transaksi->tpbyr === 1 ? 'Credit' : 'Cash' }}</dd>
                @endif
            </dl>
        </div>
    </div>

    @include('transaksi.detail_items')
</div>

{{-- Cetakan nota: format nota lama (print.php), hanya tampil saat print. --}}
<div class="print-nota">
    <table class="pn-info">
        <tr>
            <td>Kepada Yth.</td>
            <td class="pn-no">No: {!! $notaCetak !!}</td>
        </tr>
        <tr>
            <td>Nama</td>
            <td>: {{ $transaksi->pihak }}</td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td>: {{ $tglCetak }}</td>
        </tr>
        @if($mode !== 'pembelian')
            <tr>
                <td>Pembayaran</td>
                <td>: {{ $bayare }}</td>
            </tr>
        @endif
    </table>

    <table class="pn-items">
        <thead>
            <tr>
                <th class="pn-qty">Qty</th>
                <th class="pn-produk">Produk</th>
                <th class="pn-num">Harga</th>
                <th class="pn-num pn-last">&#931; Subtotal</th>
            </tr>
            <tr class="pn-sep">
                <td colspan="4"></td>
            </tr>
        </thead>
        <tbody>
            @foreach($detail as $row)
                <tr>
                    <td class="pn-num">{{ rtrim(rtrim(number_format((float) $row->qty, 2, ',', ''), '0'), ',') }}</td>
                    <td class="pn-produk">{{ $row->nama }}</td>
                    <td class="pn-num">{{ \App\Support\Angka::rupiah($row->harga) }}</td>
                    <td class="pn-num pn-last">{{ \App\Support\Angka::rupiah((float) $row->qty * (float) $row->harga) }}</td>
                </tr>
            @endforeach
            <tr class="pn-total">
                <td colspan="2"></td>
                <td class="pn-num pn-bold">Item</td>
                <td class="pn-num pn-bold pn-last">{{ \App\Support\Angka::rupiah($totalQty) }}</td>
            </tr>
            <tr>
                <td colspan="2"></td>
                <td class="pn-num pn-bold">Total Rp.</td>
                <td class="pn-num pn-bold pn-last">{{ \App\Support\Angka::rupiah($total) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="pn-sign">
        <tr>
            <td>
                <div class="pn-sign-judul">{{ $mode === 'pembelian' ? 'Supplier' : 'Penerima/Pembeli' }}</div>
                <div class="pn-sign-garis">_________________</div>
            </td>
            <td>
                <div class="pn-sign-judul">Admin</div>
                <div class="pn-sign-nama">{{ $transaksi->opr }}</div>
            </td>
        </tr>
    </table>
</div>
@endsection

@if($bisaUbah)
    @section('scripts')
    <script>
        const rupiah = (n) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(n);

        function angka(el) {
            const n = parseFloat(String(el.value).replace(',', '.'));
            return Number.isFinite(n) ? n : 0;
        }

        // Hitung ulang subtotal, laba, dan total saat isian baris berubah.
        function hitungBaris(tr) {
            if (!tr) return;
            const harga = tr.querySelector('[name$="[harga]"]');
            const hpp = tr.querySelector('[name$="[hpp]"]');
            const qty = tr.querySelector('[name$="[qty]"]');
            if (!harga || !hpp || !qty) return;

            const subtotal = angka(qty) * angka(harga);
            const laba = angka(qty) * (angka(harga) - angka(hpp));
            tr.querySelector('[data-sel="subtotal"]').textContent = rupiah(subtotal);
            tr.querySelector('[data-sel="laba"]').textContent = rupiah(laba);
            hitungTotal();
        }

        function hitungTotal() {
            let subtotal = 0;
            let laba = 0;
            document.querySelectorAll('#daftar-detail tr').forEach(function (tr) {
                const harga = tr.querySelector('[name$="[harga]"]');
                const hpp = tr.querySelector('[name$="[hpp]"]');
                const qty = tr.querySelector('[name$="[qty]"]');
                if (!harga || !hpp || !qty) return;
                subtotal += angka(qty) * angka(harga);
                laba += angka(qty) * (angka(harga) - angka(hpp));
            });
            document.getElementById('total-subtotal').textContent = rupiah(subtotal);
            document.getElementById('total-laba').textContent = rupiah(laba);
        }

        function centangSemua(sumber) {
            document.querySelectorAll('.centang-item').forEach(function (cb) {
                cb.checked = sumber.checked;
            });
            perbaruiTombol();
        }

        function perbaruiTombol() {
            const terpilih = document.querySelectorAll('.centang-item:checked').length;
            document.getElementById('jumlah-pilih').textContent = terpilih;
            document.getElementById('aksi-detail').value = 'update';
        }

        function siapkanHapus() {
            const terpilih = document.querySelectorAll('.centang-item:checked').length;
            if (terpilih === 0) {
                alert('Centang dulu item yang akan dihapus.');
                return false;
            }
            if (!confirm('Hapus ' + terpilih + ' item terpilih dari nota ini?')) {
                return false;
            }
            document.getElementById('aksi-detail').value = 'hapus';
            return true;
        }
    </script>
    @endsection
@endif
