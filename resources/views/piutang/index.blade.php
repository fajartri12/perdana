@extends('layouts.app')

@section('title', 'Data Piutang')

@section('content')
@php
    $totalPiutang = (float) $piutang->sum('utang');
    $jumlahMember = $piutang->count();
@endphp

<div class="space-y-3 lg:space-y-4">
    <x-page-header title="Data Piutang" subtitle="Daftar member yang masih memiliki sisa utang beserta form pembayaran.">
        <span class="chip chip-neutral">{{ $jumlahMember }} member</span>
    </x-page-header>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <article class="stat-card">
            <div class="flex items-start justify-between gap-2">
                <p class="stat-label">Member Berutang</p>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                    <x-icon name="users" class="h-4 w-4" />
                </span>
            </div>
            <p class="stat-value">{{ number_format($jumlahMember, 0, ',', '.') }}</p>
            <div class="stat-sub"><span>member dengan utang berjalan</span></div>
        </article>

        <article class="stat-card">
            <div class="flex items-start justify-between gap-2">
                <p class="stat-label">Total Piutang</p>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <x-icon name="wallet" class="h-4 w-4" />
                </span>
            </div>
            <p class="stat-value">Rp {{ \App\Support\Angka::rupiah($totalPiutang) }}</p>
            <div class="stat-sub"><span>akumulasi sisa utang semua member</span></div>
        </article>
    </div>

    <div class="flex flex-wrap items-start gap-3">
        <div class="min-w-0 flex-1 basis-[420px]">
            <div class="card">
                <div class="card-header">
                    <span class="flex items-center gap-2">
                        <x-icon name="receipt" class="h-4 w-4 text-brand-600" />
                        Daftar Piutang Member
                    </span>
                </div>
                <div class="card-body overflow-x-auto p-0">
                    @if($piutang->isEmpty())
                        <table class="data-table">
                            <tr>
                                <td class="px-3 py-6 text-center text-[14px]">
                                    <strong>Tidak ada piutang.</strong><br>
                                    Semua member sudah lunas.
                                </td>
                            </tr>
                        </table>
                    @else
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Piutang</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($piutang as $row)
                                    <tr>
                                        <td>{{ $row->nama }}</td>
                                        <td class="text-right">{{ \App\Support\Angka::rupiah($row->utang) }}</td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-primary"
                                                data-mbid="{{ $row->mbid }}"
                                                data-nama="{{ $row->nama }}"
                                                data-utang="{{ (float) $row->utang }}"
                                                onclick="pilihBayar(this)">Bayar</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td>TOTAL</td>
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($totalPiutang) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </div>
            </div>
        </div>

        <div class="w-full shrink-0 sm:w-[340px] sm:min-w-[280px]">
            <div class="card" id="panel-bayar" style="display:none">
                <div class="card-header">
                    <span class="flex items-center gap-2">
                        <x-icon name="banknote" class="h-4 w-4 text-brand-600" />
                        Bayar Hutang <span id="bayar-nama"></span>
                    </span>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('piutang.bayar') }}">
                        @csrf
                        <input type="hidden" name="mbid" id="bayar-mbid" value="">
                        <div class="grid grid-cols-[38%_1fr] items-center gap-x-2 gap-y-1.5">
                            <label>Hutang</label>
                            <strong id="bayar-utang"></strong>

                            <label for="jmlbyr">Jml Bayar</label>
                            <input type="number" id="jmlbyr" name="jmlbyr" min="1000" step="1" required
                                class="input w-full text-right" onfocus="this.select()">

                            <label for="via">Via</label>
                            <select id="via" name="via" required class="input w-full">
                                <option value="TUNAI">TUNAI</option>
                                <option value="AFILIASI">AFILIASI</option>
                                <option value="BCA">BCA</option>
                                <option value="MANDIRI">MANDIRI</option>
                                <option value="ADJUSTMENT">ADJUSTMENT</option>
                            </select>

                            <label for="ket">Keterangan</label>
                            <input type="text" id="ket" name="ket" maxlength="255" class="input w-full">

                            <span></span>
                            <span class="flex gap-1.5">
                                <button type="submit" class="btn btn-primary">Bayar</button>
                                <button type="button" class="btn" onclick="tutupBayar()">Tutup</button>
                            </span>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function pilihBayar(btn) {
        const d = btn.dataset;
        document.getElementById('bayar-mbid').value = d.mbid;
        document.getElementById('bayar-nama').textContent = d.nama;
        document.getElementById('bayar-utang').textContent = d.utang.toLocaleString('id-ID');
        const panel = document.getElementById('panel-bayar');
        panel.style.display = '';
        const input = document.getElementById('jmlbyr');
        input.max = d.utang;
        input.value = '';
        input.focus();
    }

    function tutupBayar() {
        document.getElementById('panel-bayar').style.display = 'none';
    }
</script>
@endsection
