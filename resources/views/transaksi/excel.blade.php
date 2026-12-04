{{-- Berkas Excel (.xls) berbasis tabel HTML. Dibuka native oleh Excel/LibreOffice.
     $ringkas = true: satu baris per nota (history). Selain itu: rincian per item (laporan). --}}
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; }
        td, th { border: 1px solid #cbd5e1; padding: 4px 8px; font-family: Arial, sans-serif; font-size: 12px; }
        th { background: #b42424; color: #ffffff; font-weight: bold; text-align: center; }
        .title { font-size: 15px; font-weight: bold; text-align: left; border: none; padding: 6px 0; }
        .meta { text-align: left; border: none; font-size: 11px; color: #475569; }
        .trx { background: #fff1f1; font-weight: bold; }
        .num { text-align: right; mso-number-format: "#,##0"; }
        .total { background: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
@php
    $isPembelian = $mode === 'pembelian';
    $ringkas = $ringkas ?? false;
    $jenis = $jenis ?? 'Laporan';
    $totalQty = 0;
    $totalNilai = 0;
    $labelBayar = fn ($trx) => $isPembelian ? 'TUNAI' : ((int) $trx->tpbyr === 1 ? 'CREDIT' : 'CASH');
@endphp

@if($ringkas)
<table>
    <tr><td class="title" colspan="7">{{ $jenis }} {{ $label }}</td></tr>
    <tr><td class="meta" colspan="7">Periode: {{ $awal->format('d-m-Y') }} s/d {{ $akhir->format('d-m-Y') }}</td></tr>
    @if($keyword !== '')
        <tr><td class="meta" colspan="7">Kata kunci: {{ $keyword }}</td></tr>
    @endif
    <tr><td class="meta" colspan="7">Dicetak: {{ now()->format('d-m-Y H:i') }}</td></tr>
    <tr><td colspan="7"></td></tr>

    <tr>
        <th>No</th>
        <th>Tanggal</th>
        <th>No. Nota</th>
        <th>{{ $isPembelian ? 'Supplier' : 'Member' }}</th>
        <th>Bayar</th>
        <th>Qty</th>
        <th>Total</th>
    </tr>

    @forelse($transaksi as $i => $trx)
        @php
            $items = $detail->get($trx->id, collect());
            $subtotal = $items->sum(fn ($d) => (float) $d->qty * (float) $d->harga);
            $qty = $items->sum(fn ($d) => (float) $d->qty);
            $totalQty += $qty;
            $totalNilai += $subtotal;
        @endphp
        <tr>
            <td class="num">{{ $i + 1 }}</td>
            <td>{{ \Carbon\Carbon::parse($trx->tanggal)->format('d-m-Y H:i') }}</td>
            <td>{{ $trx->nota }}</td>
            <td>{{ $trx->pihak ?: '-' }}</td>
            <td>{{ $labelBayar($trx) }}</td>
            <td class="num">{{ \App\Support\Angka::rupiah($qty) }}</td>
            <td class="num">{{ \App\Support\Angka::rupiah($subtotal) }}</td>
        </tr>
    @empty
        <tr><td colspan="7" style="text-align:center">Tidak ada transaksi pada periode dan kata kunci tersebut.</td></tr>
    @endforelse

    <tr class="total">
        <td colspan="5" class="num">GRAND TOTAL</td>
        <td class="num">{{ \App\Support\Angka::rupiah($totalQty) }}</td>
        <td class="num">{{ \App\Support\Angka::rupiah($totalNilai) }}</td>
    </tr>
</table>
@else
<table>
    <tr><td class="title" colspan="9">{{ $jenis }} {{ $label }}</td></tr>
    <tr><td class="meta" colspan="9">Periode: {{ $awal->format('d-m-Y') }} s/d {{ $akhir->format('d-m-Y') }}</td></tr>
    @if($keyword !== '')
        <tr><td class="meta" colspan="9">Kata kunci: {{ $keyword }}</td></tr>
    @endif
    <tr><td class="meta" colspan="9">Dicetak: {{ now()->format('d-m-Y H:i') }}</td></tr>
    <tr><td colspan="9"></td></tr>

    <tr>
        <th>Tanggal</th>
        <th>No. Nota</th>
        <th>{{ $isPembelian ? 'Supplier' : 'Member' }}</th>
        <th>Bayar</th>
        <th>Kode</th>
        <th>Nama Produk</th>
        <th>HPP</th>
        <th>Harga</th>
        <th>Qty</th>
    </tr>

    @forelse($transaksi as $trx)
        @php
            $items = $detail->get($trx->id, collect());
            $subtotalTrx = $items->sum(fn ($i) => (float) $i->qty * (float) $i->harga);
            $totalQty += $items->sum(fn ($i) => (float) $i->qty);
            $totalNilai += $subtotalTrx;
        @endphp
        <tr class="trx">
            <td>{{ \Carbon\Carbon::parse($trx->tanggal)->format('d-m-Y H:i') }}</td>
            <td>{{ $trx->nota }}</td>
            <td>{{ $trx->pihak ?: '-' }}</td>
            <td>{{ $labelBayar($trx) }}</td>
            <td colspan="4">{{ $trx->opr }}</td>
            <td></td>
        </tr>
        @foreach($items as $item)
            <tr>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td>{{ $item->kode }}</td>
                <td>{{ $item->nama ?? $item->kode }}</td>
                <td class="num">{{ \App\Support\Angka::rupiah($item->hpp) }}</td>
                <td class="num">{{ \App\Support\Angka::rupiah($item->harga) }}</td>
                <td class="num">{{ \App\Support\Angka::rupiah($item->qty) }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="8" class="num"><em>Subtotal {{ $trx->nota }}</em></td>
            <td class="num"><em>{{ \App\Support\Angka::rupiah($subtotalTrx) }}</em></td>
        </tr>
    @empty
        <tr><td colspan="9" style="text-align:center">Tidak ada transaksi pada periode dan kata kunci tersebut.</td></tr>
    @endforelse

    <tr class="total">
        <td colspan="8" class="num">GRAND TOTAL</td>
        <td class="num">{{ \App\Support\Angka::rupiah($totalNilai) }}</td>
    </tr>
    <tr class="total">
        <td colspan="8" class="num">TOTAL QTY</td>
        <td class="num">{{ \App\Support\Angka::rupiah($totalQty) }}</td>
    </tr>
</table>
@endif
</body>
</html>
