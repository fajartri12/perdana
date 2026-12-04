@extends('layouts.app')

@section('title', 'Data Produk')

@section('content')
<div class="space-y-3 lg:space-y-4">
    <x-page-header title="Data Produk" subtitle="Master data produk: HPP, harga jual, harga grosir, dan stok.">
        <a class="btn btn-primary"
            href="{{ route('produk.export', array_filter(['keyword' => $keyword])) }}">
            <x-icon name="arrow-up-right" class="h-4 w-4" />
            Download Excel
        </a>
        @if($userAdmin)
            <button type="button" class="btn btn-primary" onclick="bukaTambah()">
                <x-icon name="plus" />
                Tambah Produk
            </button>
        @endif
    </x-page-header>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <article class="stat-card">
            <div class="flex items-start justify-between gap-2">
                <p class="stat-label">Total Produk</p>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                    <x-icon name="box" class="h-4 w-4" />
                </span>
            </div>
            <p class="stat-value">{{ number_format($produk->total(), 0, ',', '.') }}</p>
            <div class="stat-sub"><span>produk ditampilkan</span></div>
        </article>

        <article class="stat-card">
            <div class="flex items-start justify-between gap-2">
                <p class="stat-label">Nilai Persediaan</p>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <x-icon name="wallet" class="h-4 w-4" />
                </span>
            </div>
            <p class="stat-value">Rp {{ \App\Support\Angka::rupiah($totHarga) }}</p>
            <div class="stat-sub"><span>harga jual × stok</span></div>
        </article>
    </div>

    <div class="space-y-3">
        <div class="card">
            <div class="card-header">Data Produk</div>
            <div class="card-body">
                <form method="GET" action="{{ route('produk.index') }}" class="flex flex-wrap items-end justify-start gap-2 lg:justify-end">
                    <div class="flex items-center gap-1.5">
                        <label for="keyword" class="font-semibold text-slate-600">Pencarian</label>
                        <input type="text" id="keyword" name="keyword" value="{{ $keyword }}" size="24" placeholder="Kode atau nama produk" class="input">
                    </div>
                    <div class="flex items-center gap-1.5">
                        <label for="jml" class="font-semibold text-slate-600">Jml</label>
                        <input type="number" id="jml" name="jml" value="{{ $perPage }}" min="1" max="500" class="input w-16 text-right">
                    </div>
                    <button type="submit" class="btn">Cari</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body overflow-x-auto p-0">
                @if($produk->isEmpty())
                    <table class="data-table">
                        <tr>
                            <td class="px-3 py-6 text-center text-[14px]">
                                <strong>Data belum tersedia.</strong><br>
                                Tambahkan produk lewat tombol "Tambah Produk" atau ubah kata kunci pencarian.
                            </td>
                        </tr>
                    </table>
                @else
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Kategori</th>
                                <th>Nama</th>
                                <th>Deskripsi</th>
                                <th>HPP</th>
                                <th>Harga</th>
                                <th>Hrg Grosir</th>
                                <th>Stok</th>
                                <th>Total</th>
                                @if($userAdmin)<th>Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($produk as $row)
                                <tr @if($userAdmin) class="clickable" role="button" tabindex="0" aria-label="Edit produk {{ $row->kode }}" onclick="isiFormEdit(this)" onkeydown="if(event.key === 'Enter' || event.key === ' '){event.preventDefault();isiFormEdit(this)}" @endif
                                    data-kode="{{ $row->kode }}"
                                    data-nama="{{ $row->nama }}"
                                    data-desk="{{ $row->desk }}"
                                    data-hpp="{{ $row->hpp }}"
                                    data-harga="{{ $row->harga }}"
                                    data-harga2="{{ $row->harga2 }}"
                                    data-kategori="{{ $row->kategori }}"
                                    data-stok="{{ $row->stok }}">
                                    <td class="whitespace-nowrap">{{ $row->kode }}</td>
                                    <td>{{ config('perdana.kategori.'.$row->kategori, 'Lainnya') }}</td>
                                    <td>{{ $row->nama }}</td>
                                    <td>{{ $row->desk }}</td>
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($row->hpp) }}</td>
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($row->harga) }}</td>
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($row->harga2) }}</td>
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($row->stok) }}</td>
                                    <td class="text-right">{{ \App\Support\Angka::rupiah($row->stok * $row->harga) }}</td>
                                    @if($userAdmin)
                                        <td class="text-center" onclick="event.stopPropagation()">
                                            <form method="POST" action="{{ route('produk.hide', $row->kode) }}" style="display:inline" onsubmit="return confirm('Sembunyikan produk {{ $row->kode }}?')">
                                                @csrf
                                                <button type="submit" class="btn">Sembunyikan</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="8" class="text-center">Total Global</td>
                                <td class="text-right">{{ \App\Support\Angka::rupiah($totHarga) }}</td>
                                @if($userAdmin)<td></td>@endif
                            </tr>
                        </tfoot>
                    </table>
                @endif
            </div>
        </div>

        @include('partials.paginate', ['paginator' => $produk])

        @if($userAdmin)
            <div id="form-tambah" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="tambah-judul">
                <div class="w-[calc(100%-2rem)] max-w-md max-h-[85vh] overflow-y-auto rounded-xl bg-white shadow-xl">
                    <div class="card-header"><span id="tambah-judul">Input Data Produk</span></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('produk.store') }}">
                            @csrf
                            <div class="grid grid-cols-[38%_1fr] items-center gap-x-2 gap-y-1.5">
                                <label for="kode">Kode</label>
                                <input type="text" id="kode" name="kode" value="{{ old('kode') }}" maxlength="20" required class="input w-full">

                                <label for="nama">Nama</label>
                                <input type="text" id="nama" name="nama" value="{{ old('nama') }}" maxlength="50" required class="input w-full">

                                <label for="desk" class="self-start pt-1">Deskripsi</label>
                                <textarea id="desk" name="desk" rows="2" maxlength="100" class="input w-full">{{ old('desk') }}</textarea>

                                <label for="hpp">HPP</label>
                                <input type="number" step="0.01" min="0" id="hpp" name="hpp" value="{{ old('hpp', 0) }}" required class="input w-full text-right">

                                <label for="harga">Harga</label>
                                <input type="number" step="0.01" min="0" id="harga" name="harga" value="{{ old('harga', 0) }}" required class="input w-full text-right">

                                <label for="harga2">Harga Grosir</label>
                                <input type="number" step="0.01" min="0" id="harga2" name="harga2" value="{{ old('harga2', 0) }}" required class="input w-full text-right">

                                <label for="stok">Stok Awal</label>
                                <input type="number" step="0.01" min="0" id="stok" name="stok" value="{{ old('stok', 0) }}" required class="input w-full text-right">

                                <label for="kategori">Kategori</label>
                                <select id="kategori" name="kategori" required class="input w-full">
                                    @foreach(config('perdana.kategori') as $nilai => $label)
                                        <option value="{{ $nilai }}" @selected((int) old('kategori', 1) === $nilai)>{{ $label }}</option>
                                    @endforeach
                                </select>

                                <span></span>
                                <span class="flex flex-wrap gap-1.5">
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                    <button type="button" class="btn" onclick="tutupTambah()">Batal</button>
                                </span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div id="form-edit" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="edit-judul">
                <div class="w-[calc(100%-2rem)] max-w-md max-h-[85vh] overflow-y-auto rounded-xl bg-white shadow-xl">
                    <div class="card-header">Edit Produk <span id="edit-kode"></span><span class="sr-only" id="edit-judul">Edit produk</span></div>
                    <div class="card-body">
                        <form method="POST" id="form-update" action="">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="keyword" value="{{ $keyword }}">
                            <input type="hidden" id="e_stok_lama" name="stok" value="0">
                            <div class="grid grid-cols-[22%_1fr] items-center gap-x-2 gap-y-1.5">
                                <label for="e_nama">Nama</label>
                                <input type="text" id="e_nama" name="nama" maxlength="50" required class="input w-full">

                                <label for="e_desk" class="self-start pt-1">Deskripsi</label>
                                <textarea id="e_desk" name="desk" rows="2" maxlength="100" class="input w-full"></textarea>

                                <label for="e_hpp">HPP</label>
                                <div class="flex flex-wrap items-center gap-2">
                                    <input type="number" step="0.01" min="0" id="e_hpp" name="hpp" required class="input w-36 text-right" @readonly(!$canEditPrice)>
                                    @unless($canEditPrice)
                                        <span class="text-slate-500">Hanya user tertentu yang boleh mengubah HPP, harga, dan harga grosir.</span>
                                    @endunless
                                </div>

                                <label for="e_harga">Harga</label>
                                <input type="number" step="0.01" min="0" id="e_harga" name="harga" required class="input w-36 text-right" @readonly(!$canEditPrice)>

                                <label for="e_harga2">Harga Grosir</label>
                                <input type="number" step="0.01" min="0" id="e_harga2" name="harga2" required class="input w-36 text-right" @readonly(!$canEditPrice)>

                                <label for="e_kategori">Kategori</label>
                                <select id="e_kategori" name="kategori" required class="input w-40">
                                    @foreach(config('perdana.kategori') as $nilai => $label)
                                        <option value="{{ $nilai }}">{{ $label }}</option>
                                    @endforeach
                                </select>

                                <span>Stok</span>
                                <span><strong id="e_stok_teks"></strong> <span class="text-slate-500">(tidak bisa diubah dari sini)</span></span>

                                <span></span>
                                <span class="flex flex-wrap gap-1.5">
                                    <button type="submit" class="btn btn-primary">Update</button>
                                    <button type="button" class="btn btn-danger" onclick="hapusProduk()">Hapus</button>
                                    <button type="button" class="btn" onclick="tutupEdit()">Tutup</button>
                                </span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@if($userAdmin)
    @section('scripts')
    <script>
        // Menyalin nilai baris ke form edit dan mengirim permintaan hapus ke route yang sesuai.
        let kodeAktif = '';
        let barisAktif = null;

        function bukaTambah() {
            const panel = document.getElementById('form-tambah');
            if (!panel) return;
            panel.classList.remove('hidden');
            panel.classList.add('flex');
            document.getElementById('kode').focus();
        }

        function tutupTambah() {
            const panel = document.getElementById('form-tambah');
            if (!panel) return;
            panel.classList.add('hidden');
            panel.classList.remove('flex');
        }

        function isiFormEdit(baris) {
            const d = baris.dataset;
            kodeAktif = d.kode;
            barisAktif = baris;

            const panel = document.getElementById('form-edit');
            if (!panel) return;

            document.getElementById('edit-kode').textContent = d.kode;
            document.getElementById('e_nama').value = d.nama ?? '';
            document.getElementById('e_desk').value = d.desk ?? '';
            document.getElementById('e_hpp').value = d.hpp ?? '0';
            document.getElementById('e_harga').value = d.harga ?? '0';
            document.getElementById('e_harga2').value = d.harga2 ?? '0';
            document.getElementById('e_kategori').value = d.kategori ?? '1';
            document.getElementById('e_stok_lama').value = d.stok ?? '0';
            document.getElementById('e_stok_teks').textContent = d.stok ?? '0';

            const form = document.getElementById('form-update');
            form.action = '{{ url('/produk') }}/' + encodeURIComponent(d.kode);

            panel.classList.remove('hidden');
            panel.classList.add('flex');
            document.getElementById('e_nama').focus();
        }

        function tutupEdit() {
            const panel = document.getElementById('form-edit');
            if (!panel) return;

            panel.classList.add('hidden');
            panel.classList.remove('flex');
            if (barisAktif) barisAktif.focus();
        }

        // Klik area gelap di luar kotak dan tombol Escape menutup popup.
        function pasangPenutupPopup() {
            const panel = document.getElementById('form-edit');
            const tambah = document.getElementById('form-tambah');

            if (panel) {
                panel.addEventListener('click', function (event) {
                    if (event.target === panel) tutupEdit();
                });
            }

            if (tambah) {
                tambah.addEventListener('click', function (event) {
                    if (event.target === tambah) tutupTambah();
                });
            }

            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;
                if (panel && !panel.classList.contains('hidden')) tutupEdit();
                if (tambah && !tambah.classList.contains('hidden')) tutupTambah();
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', pasangPenutupPopup);
        } else {
            pasangPenutupPopup();
        }

        function hapusProduk() {
            if (!kodeAktif) return;
            if (!confirm('Produk ' + kodeAktif + ' akan dihapus?')) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ url('/produk') }}/' + encodeURIComponent(kodeAktif) + '/hapus';

            const token = document.querySelector('#form-update input[name="_token"]')?.value;
            if (token) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = '_token';
                input.value = token;
                form.appendChild(input);
            }

            document.body.appendChild(form);
            form.submit();
        }
    </script>
    @endsection
@endif
