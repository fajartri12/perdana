@php
    $kolom = $bisaUbah ? 7 : 5;
@endphp

<div class="card">
    <div class="card-header">
        <span class="flex items-center gap-2">
            <x-icon name="receipt" class="h-4 w-4 text-brand-600" />
            Rincian Item
        </span>
        @if($bisaUbah)
            <span class="text-[12px] font-normal text-slate-500">
                Centang item lalu ubah HPP, harga, atau qty langsung di tabel.
            </span>
        @endif
    </div>

    @if($detail->isEmpty())
        <div class="card-body">
            <p class="py-4 text-center text-[14px]">Detail transaksi belum tersedia.</p>
        </div>
    @else
        <form method="POST" action="{{ url('/history/credit/'.$transaksi->id.'/detail') }}" id="form-detail-kredit">
            @csrf
            @method('PUT')
            <input type="hidden" name="aksi" id="aksi-detail" value="update">

            <div class="card-body overflow-x-auto p-0">
                <table class="data-table">
                    <thead>
                        <tr>
                            @if($bisaUbah)
                                <th class="w-10">
                                    <input type="checkbox" id="centang-semua" aria-label="Centang semua item"
                                        class="h-4 w-4 accent-brand-600" onchange="centangSemua(this)">
                                </th>
                            @endif
                            <th>Kode</th>
                            <th>Nama</th>
                            <th class="w-32">HPP</th>
                            <th class="w-32">Harga</th>
                            <th class="w-24">Qty</th>
                            <th>Subtotal</th>
                            <th>Laba</th>
                        </tr>
                    </thead>
                    <tbody id="daftar-detail">
                        @foreach($detail as $row)
                            <tr data-kode="{{ $row->kode }}" data-harga="{{ (float) $row->harga }}" data-hpp="{{ (float) $row->hpp }}">
                                @if($bisaUbah)
                                    <td class="text-center">
                                        <input type="checkbox" name="kode[]" value="{{ $row->kode }}" form="form-detail-kredit"
                                            class="centang-item h-4 w-4 accent-brand-600" aria-label="Pilih {{ $row->nama }}"
                                            onchange="perbaruiTombol()">
                                        <input type="hidden" name="items[{{ $row->kode }}][kode]" value="{{ $row->kode }}"
                                            form="form-detail-kredit">
                                    </td>
                                @endif
                                <td class="whitespace-nowrap">{{ $row->kode }}</td>
                                <td>{{ $row->nama }}</td>
                                @if($bisaUbah)
                                    <td>
                                        <input type="number" step="0.01" min="0" required
                                            class="input isian-angka w-full text-right"
                                            name="items[{{ $row->kode }}][hpp]" form="form-detail-kredit"
                                            value="{{ (float) $row->hpp }}" aria-label="HPP {{ $row->nama }}"
                                            oninput="hitungBaris(this.closest('tr'))">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" required
                                            class="input isian-angka w-full text-right"
                                            name="items[{{ $row->kode }}][harga]" form="form-detail-kredit"
                                            value="{{ (float) $row->harga }}" aria-label="Harga {{ $row->nama }}"
                                            oninput="hitungBaris(this.closest('tr'))">
                                    </td>
                                    <td>
                                        <input type="number" step="1" min="1" required
                                            class="input isian-angka w-full text-right"
                                            name="items[{{ $row->kode }}][qty]" form="form-detail-kredit"
                                            value="{{ (float) $row->qty }}" aria-label="Qty {{ $row->nama }}"
                                            oninput="hitungBaris(this.closest('tr'))">
                                    </td>
                                @else
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($row->hpp) }}</td>
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($row->harga) }}</td>
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($row->qty) }}</td>
                                @endif
                                <td class="text-right" data-sel="subtotal">{{ \App\Support\Angka::rupiah((float) $row->qty * (float) $row->harga) }}</td>
                                <td class="text-right" data-sel="laba">{{ \App\Support\Angka::rupiah((float) $row->qty * ((float) $row->harga - (float) $row->hpp)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="{{ $kolom }}" class="text-right">Total</td>
                            <td class="text-right" id="total-subtotal">{{ \App\Support\Angka::rupiah($total) }}</td>
                            <td class="text-right" id="total-laba">{{ \App\Support\Angka::rupiah($totalLaba) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if($bisaUbah)
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50 px-3 py-3">
                    <p class="text-[12px] text-slate-600">
                        <strong id="jumlah-pilih">0</strong> item dipilih.
                        <span class="text-slate-400">Perubahan stok &amp; piutang mengikuti qty dan harga baru.</span>
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" class="btn btn-primary" onclick="document.getElementById('aksi-detail').value='update'">
                            <x-icon name="check" class="h-3.5 w-3.5" /> Update
                        </button>
                        <button type="submit" class="btn btn-danger" onclick="return siapkanHapus()">
                            <x-icon name="trash" class="h-3.5 w-3.5" /> Hapus
                        </button>
                    </div>
                </div>
            @endif
        </form>
    @endif
</div>
