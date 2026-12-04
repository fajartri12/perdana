@extends('layouts.app')

@section('title', 'Mutasi Piutang')

@section('content')
<div class="space-y-3 lg:space-y-4">
    <x-page-header title="Mutasi Piutang" subtitle="Riwayat penambahan utang dan pembayaran piutang member.">
        <span class="chip chip-neutral">{{ number_format($mutasi->total(), 0, ',', '.') }} data</span>
    </x-page-header>

    <div class="card">
        <div class="card-header">
            <span class="flex items-center gap-2">
                <x-icon name="wallet" class="h-4 w-4 text-brand-600" />
                Filter Mutasi Piutang
            </span>
        </div>
        <div class="card-body">
            @include('partials.periode', [
                'action' => route('mutasi.piutang'),
                'keyword' => $keyword,
                'awal' => $awal,
                'akhir' => $akhir,
                'placeholder' => 'Nama member',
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
                            Tidak ada mutasi piutang pada periode dan kata kunci tersebut.
                        </td>
                    </tr>
                </table>
            @else
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Member</th>
                            <th>Keterangan</th>
                            <th>Utang</th>
                            <th>Bayar</th>
                            <th>Sisa</th>
                            <th>Executor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($mutasi as $row)
                            <tr>
                                <td class="whitespace-nowrap">{{ \Carbon\Carbon::parse($row->tanggal)->format('d-m-Y H:i') }}</td>
                                <td>{{ $row->nama }}</td>
                                <td>{{ $row->ket }}</td>
                                <td class="text-right">{{ \App\Support\Angka::rupiah($row->utang) }}</td>
                                <td class="text-right">{{ \App\Support\Angka::rupiah($row->bayar) }}</td>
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
