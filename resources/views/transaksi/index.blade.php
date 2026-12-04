@extends('layouts.app')

@section('title', $title)

@section('content')
@php
    $showRoute = $section === 'laporan' ? 'laporan.show' : 'history.show';
    $pihak = $mode === 'pembelian' ? 'Supplier' : 'Member';
    $tabPrefix = $section === 'laporan' ? 'laporan' : 'history';
    $modeLabel = $mode === 'pembelian' ? 'pembelian' : ('penjualan ' . ($mode === 'credit' ? 'credit' : 'cash'));
@endphp

<div class="space-y-3 lg:space-y-4">
    <x-page-header title="{{ $title }}" subtitle="{{ $section === 'laporan' ? 'Rekap transaksi' : 'Riwayat transaksi' }} {{ $modeLabel }} per periode.">
        <a class="btn btn-primary"
            href="{{ route('laporan.export', ['mode' => $mode, 'awal' => $awal->format('Y-m-d'), 'akhir' => $akhir->format('Y-m-d'), 'keyword' => $keyword, 'ringkas' => $section === 'laporan' ? 0 : 1]) }}">
            <x-icon name="arrow-up-right" class="h-4 w-4" />
            Download Excel
        </a>
        <span class="chip chip-neutral">{{ number_format($transaksi->total(), 0, ',', '.') }} transaksi</span>
    </x-page-header>

    <div class="card">
        <div class="card-body space-y-3">
            <div class="inline-flex flex-wrap gap-1 rounded-lg border border-slate-200 bg-white p-0.5">
                @foreach(['credit' => 'Penjualan Credit', 'cash' => 'Penjualan Cash', 'pembelian' => 'Pembelian'] as $kode => $label)
                    <a class="rounded-md px-3 py-1.5 text-[13px] font-medium transition-colors duration-150 {{ $mode === $kode ? 'bg-brand-50 text-brand-700' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-700' }}"
                        href="{{ route($tabPrefix.'.'.$kode) }}">{{ $label }}</a>
                @endforeach
            </div>

            @include('partials.periode', [
                'action' => request()->url(),
                'keyword' => $keyword,
                'awal' => $awal,
                'akhir' => $akhir,
                'perPage' => $perPage,
                'placeholder' => $mode === 'pembelian' ? 'No. Nota atau Supplier' : 'No. Nota atau Nama Member',
            ])
        </div>
    </div>

    <div class="card">
        <div class="card-body overflow-x-auto p-0">
            @if($transaksi->isEmpty())
                <table class="data-table">
                    <tr>
                        <td class="px-3 py-6 text-center text-[14px]">
                            <strong>Data belum tersedia.</strong><br>
                            Tidak ada transaksi pada periode dan kata kunci tersebut.
                        </td>
                    </tr>
                </table>
            @else
                @if($section === 'laporan' && $mode !== 'pembelian' && $laporanDetail !== null)
                    @php
                        $totalKulak = 0;
                        $totalJual = 0;
                    @endphp
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>No. Nota</th>
                                <th>Produk</th>
                                <th class="text-right">Kulak</th>
                                <th class="text-right">Jual</th>
                                <th class="text-right">Laba</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($laporanDetail as $item)
                                @php
                                    $trx = $trxMap[$item->ref] ?? null;
                                @endphp
                                @if($trx === null)
                                    @continue
                                @endif
                                @php
                                    $kulak = (float) $item->hpp * (float) $item->qty;
                                    $jual = (float) $item->harga * (float) $item->qty;
                                    $totalKulak += $kulak;
                                    $totalJual += $jual;
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap">{{ \Carbon\Carbon::parse($trx->tanggal)->format('d-m-Y H:i') }}</td>
                                    <td>{{ $trx->nota }}</td>
                                    <td>{{ $item->nama ?: $item->kode }}</td>
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($kulak) }}</td>
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($jual) }}</td>
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($jual - $kulak) }}</td>
                                    <td class="text-center">
                                        <a class="btn" href="{{ route($showRoute, [$mode, $item->ref]) }}">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-right">Total</th>
                                <th class="text-right">{{ \App\Support\Angka::rupiah($totalKulak) }}</th>
                                <th class="text-right">{{ \App\Support\Angka::rupiah($totalJual) }}</th>
                                <th class="text-right">{{ \App\Support\Angka::rupiah($totalJual - $totalKulak) }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                @else
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>No. Nota</th>
                                <th>{{ $pihak }}</th>
                                <th>Executor</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($transaksi as $row)
                                <tr>
                                    <td class="whitespace-nowrap">{{ \Carbon\Carbon::parse($row->tanggal)->format('d-m-Y H:i') }}</td>
                                    <td>{{ $row->nota }}</td>
                                    <td>{{ $row->pihak }}</td>
                                    <td>{{ $row->opr }}</td>
                                    <td class="text-center">
                                        <a class="btn" href="{{ route($showRoute, [$mode, $row->id]) }}">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            @endif
        </div>
    </div>

    @include('partials.paginate', ['paginator' => $transaksi])
</div>
@endsection
