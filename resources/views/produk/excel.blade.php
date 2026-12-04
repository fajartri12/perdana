{{-- Berkas Excel (.xls) berbasis tabel HTML. Dibuka native oleh Excel/LibreOffice. --}}
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; }
        td, th { border: 1px solid #cbd5e1; padding: 4px 8px; font-family: Arial, sans-serif; font-size: 12px; }
        th { background: #b42424; color: #ffffff; font-weight: bold; text-align: center; }
        .title { font-size: 15px; font-weight: bold; text-align: left; border: none; padding: 6px 0; }
        .meta { text-align: left; border: none; font-size: 11px; color: #475569; }
        .num { text-align: right; mso-number-format: "#,##0"; }
        .total { background: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
@php
    $totalStok = 0;
    $totalNilai = 0;
@endphp
<table>
    <tr><td class="title" colspan="10">Data Produk</td></tr>
    @if($keyword !== '')
        <tr><td class="meta" colspan="10">Kata kunci: {{ $keyword }}</td></tr>
    @endif
    <tr><td class="meta" colspan="10">Dicetak: {{ now()->format('d-m-Y H:i') }}</td></tr>
    <tr><td colspan="10"></td></tr>

    <tr>
        <th>No</th>
        <th>Kode</th>
        <th>Kategori</th>
        <th>Nama</th>
        <th>Deskripsi</th>
        <th>HPP</th>
        <th>Harga</th>
        <th>Harga Grosir</th>
        <th>Stok</th>
        <th>Total</th>
    </tr>

    @forelse($produk as $i => $row)
        @php
            $nilai = (float) $row->stok * (float) $row->harga;
            $totalStok += (float) $row->stok;
            $totalNilai += $nilai;
        @endphp
        <tr>
            <td class="num">{{ $i + 1 }}</td>
            <td>{{ $row->kode }}</td>
            <td>{{ config('perdana.kategori.'.$row->kategori, 'Lainnya') }}</td>
            <td>{{ $row->nama }}</td>
            <td>{{ $row->desk }}</td>
            <td class="num">{{ \App\Support\Angka::rupiah($row->hpp) }}</td>
            <td class="num">{{ \App\Support\Angka::rupiah($row->harga) }}</td>
            <td class="num">{{ \App\Support\Angka::rupiah($row->harga2) }}</td>
            <td class="num">{{ \App\Support\Angka::rupiah($row->stok) }}</td>
            <td class="num">{{ \App\Support\Angka::rupiah($nilai) }}</td>
        </tr>
    @empty
        <tr><td colspan="10" style="text-align:center">Tidak ada produk yang cocok.</td></tr>
    @endforelse

    @if($produk->isNotEmpty())
        <tr class="total">
            <td colspan="8" class="num">GRAND TOTAL</td>
            <td class="num">{{ \App\Support\Angka::rupiah($totalStok) }}</td>
            <td class="num">{{ \App\Support\Angka::rupiah($totalNilai) }}</td>
        </tr>
    @endif
</table>
</body>
</html>
