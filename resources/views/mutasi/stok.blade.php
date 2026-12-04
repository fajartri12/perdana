@extends('layouts.app')

@section('title', 'Mutasi Stok')

@section('content')
<div class="space-y-3 lg:space-y-4">
    <x-page-header title="Mutasi Stok" subtitle="Riwayat keluar-masuk stok produk, terbaru di atas.">
        <span class="chip chip-neutral">{{ number_format($mutasi->total(), 0, ',', '.') }} data</span>
        <span class="chip chip-info">{{ $awal->isSameDay($akhir) ? $awal->translatedFormat('d F Y') : $awal->format('d-m-Y').' s/d '.$akhir->format('d-m-Y') }}</span>
    </x-page-header>

    <div class="card">
        <div class="card-header">
            <span class="flex items-center gap-2">
                <x-icon name="swap" class="h-4 w-4 text-brand-600" />
                Filter Mutasi Stok
            </span>
        </div>
        <div class="card-body">
            @include('partials.periode', [
                'action' => route('mutasi.stok'),
                'keyword' => $keyword,
                'awal' => $awal,
                'akhir' => $akhir,
                'placeholder' => 'Kode produk atau No. Nota',
                'periodeCepat' => true,
            ])
        </div>
    </div>

    <div class="card">
        <div class="card-body overflow-x-auto p-0">
            @if($mutasi->isEmpty())
                <table class="data-table">
                    <tr>
                        <td class="px-3 py-6 text-center text-[14px]">
                            <strong>Data belum tersedia.</strong><br>
                            Tidak ada mutasi stok pada periode dan kata kunci tersebut.
                        </td>
                    </tr>
                </table>
            @else
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Tipe</th>
                            <th>Keterangan</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Sisa</th>
                            <th>Executor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($mutasi as $row)
                            <tr>
                                <td class="whitespace-nowrap">{{ \Carbon\Carbon::parse($row->tanggal)->format('d-m-Y H:i') }}</td>
                                <td>{{ $row->kode }}</td>
                                <td>{{ $row->nama }}</td>
                                <td>
                                    @if((int) $row->tipe === 1) Penjualan
                                    @elseif((int) $row->tipe === 2) Pembelian
                                    @else Input @endif
                                </td>
                                <td>{{ $row->ket }}</td>
                                <td class="text-right">{{ \App\Support\Angka::rupiah($row->masuk) }}</td>
                                <td class="text-right">{{ \App\Support\Angka::rupiah($row->keluar) }}</td>
                                <td class="text-right">{{ \App\Support\Angka::rupiah($row->sisa) }}</td>
                                <td>{{ $row->opr }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    @include('partials.paginate', ['paginator' => $mutasi])
</div>
@endsection
