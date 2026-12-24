{{-- Berkas Excel (.xls) berbasis tabel HTML. Dibuka native oleh Excel/LibreOffice.
     $ringkas = true: satu baris per nota (history). Selain itu: rincian per item (laporan). --}}
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; }
        td, th { border: 1px solid #cbd5e1; padding: 4px 8px; font-family: Arial, sans-serif; font-size: 12pt; }
        th { background: #b42424; color: #ffffff; font-weight: bold; text-align: center; }
        .title { font-size: 14pt; font-weight: bold; text-align: left; border: none; padding: 6px 0; }
        .meta { text-align: left; border: none; font-size: 10pt; color: #475569; }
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
    // Format angka koma untuk file Excel ini saja (mis. 30,000).
    $fmt = fn ($n) => number_format((float) $n, 0, '.', ',');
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
            <td class="num">{{ $fmt($qty) }}</td>
            <td class="num">{{ $fmt($subtotal) }}</td>
        </tr>
    @empty
        <tr><td colspan="7" style="text-align:center">Tidak ada transaksi pada periode dan kata kunci tersebut.</td></tr>
    @endforelse

    <tr class="total">
        <td colspan="5" class="num">GRAND TOTAL</td>
        <td class="num">{{ $fmt($totalQty) }}</td>
        <td class="num">{{ $fmt($totalNilai) }}</td>
    </tr>
</table>
@else
<table>
    <tr><td class="title" colspan="5">{{ $jenis }} {{ $label }}</td></tr>
    <tr><td class="meta" colspan="5">Periode: {{ $awal->format('d-m-Y') }} s/d {{ $akhir->format('d-m-Y') }}</td></tr>
    @if($keyword !== '')
        <tr><td class="meta" colspan="5">Kata kunci: {{ $keyword }}</td></tr>
    @endif
    <tr><td class="meta" colspan="5">Dicetak: {{ now()->format('d-m-Y H:i') }}</td></tr>
    <tr><td colspan="5"></td></tr>

    {{-- Kepala nota: rincian barang memakai sub-header NAMA/HPP/HARGA/QTY sekali di atas. --}}
    <tr>
        <th>TGL</th>
        <th>NOTA</th>
        <th>{{ $isPembelian ? 'SUPPLIER' : 'MEMBER' }}</th>
        <th>USERS</th>
        <th></th>
    </tr>
    <tr>
        <td></td>
        <th>NAMA</th>
        <th>HPP</th>
        <th>HARGA</th>
        <th>QTY</th>
    </tr>

    @forelse($transaksi as $trx)
        @php
            $items = $detail->get($trx->id, collect());
            $totalQty += $items->sum(fn ($i) => (float) $i->qty);
            $totalNilai += $items->sum(fn ($i) => (float) $i->qty * (float) $i->harga);
        @endphp
        <tr class="trx">
            <td>{{ \Carbon\Carbon::parse($trx->tanggal)->format('d-m-Y') }}</td>
            <td>{{ $trx->nota }}</td>
            <td>{{ $trx->pihak ?: '-' }}</td>
            <td>{{ $trx->opr ?: '-' }}</td>
            <td></td>
        </tr>
        @foreach($items as $item)
            <tr>
                <td></td>
                <td>{{ $item->nama ?? $item->kode }}</td>
                <td class="num">{{ $fmt($item->hpp) }}</td>
                <td class="num">{{ $fmt($item->harga) }}</td>
                <td class="num">{{ $fmt($item->qty) }}</td>
            </tr>
        @endforeach
    @empty
        <tr><td colspan="5" style="text-align:center">Tidak ada transaksi pada periode dan kata kunci tersebut.</td></tr>
    @endforelse

    <tr class="total">
        <td colspan="4" class="num">GRAND TOTAL</td>
        <td class="num">{{ $fmt($totalNilai) }}</td>
    </tr>
    <tr class="total">
        <td colspan="4" class="num">TOTAL QTY</td>
        <td class="num">{{ $fmt($totalQty) }}</td>
    </tr>
</table>
@endif
</body>
</html>
