<?php

namespace App\Http\Controllers;

use App\Support\PerdanaHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request, string $mode, string $section = 'history'): View
    {
        $this->guardMode($mode);
        [$awal, $akhir] = $this->periode($request, defaultHariIni: $section === 'laporan');
        $keyword = trim((string) $request->query('keyword', ''));
        $perPage = max(1, min(100, (int) $request->query('jml', 20)));

        if ($mode === 'pembelian') {
            $transaksi = DB::table('belitrx as t')
                ->leftJoin('suplier as s', 't.supp_id', '=', 's.supp_id')
                ->whereBetween('t.tglbeli', [$awal, $akhir])
                ->when($keyword !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('t.nota', 'like', "%$keyword%")
                    ->orWhere('t.supp_id', 'like', "%$keyword%")))
                ->select(DB::raw('t.idbeli + 0 as id'), 't.tglbeli as tanggal', 't.nota', 't.supp_id as pihak', 't.opr')
                ->orderByDesc('t.idbeli')
                ->paginate($perPage)
                ->withQueryString();
            $title = $section === 'laporan' ? 'Laporan Pembelian' : 'History Pembelian';
        } else {
            $isCredit = $mode === 'credit';
            $transaksi = DB::table('jualtrx as t')
                ->leftJoin('member as m', 't.mbid', '=', 'm.mbid')
                ->when($isCredit, fn ($q) => $q->where('t.tpbyr', 1), fn ($q) => $q->where('t.tpbyr', '!=', 1))
                ->whereBetween('t.tgjual', [$awal, $akhir])
                ->when($keyword !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('t.nota', 'like', "%$keyword%")
                    ->orWhere('m.nama', 'like', "%$keyword%")))
                ->select(DB::raw('t.idjual + 0 as id'), 't.tgjual as tanggal', 't.nota', 'm.nama as pihak', 't.opr', 't.tpbyr')
                ->orderByDesc('t.idjual')
                ->paginate($perPage)
                ->withQueryString();
            $title = $section === 'laporan'
                ? ($isCredit ? 'Laporan Penjualan Credit' : 'Laporan Penjualan Cash')
                : ($isCredit ? 'History Penjualan Credit' : 'History Penjualan Cash / Partai');
        }

        [$laporanDetail, $trxMap] = $mode !== 'pembelian'
            ? $this->detailLaporan($transaksi)
            : [null, $transaksi->keyBy('id')];

        return view('transaksi.index', compact('transaksi', 'laporanDetail', 'trxMap', 'mode', 'section', 'title', 'awal', 'akhir', 'keyword', 'perPage'));
    }

    /**
     * Untuk laporan penjualan (credit/cash): ambil rincian item per produk agar
     * tabel menampilkan kolom Tanggal/No. Nota/Produk/Kulak/Jual/Laba.
     */
    private function detailLaporan($transaksi): array
    {
        $trxMap = $transaksi->keyBy(fn ($t) => (int) $t->id);
        $ids = $transaksi->map(fn ($t) => (int) $t->id)->all();

        $detail = $ids === []
            ? collect()
            : DB::table('jualdtl as d')
                ->leftJoin('produk as p', 'd.kode', '=', 'p.kode')
                ->whereIn('d.idjual', $ids)
                ->select('d.idjual as ref', 'd.kode', 'd.hpp', 'd.harga', 'd.qty', 'p.nama')
                ->orderByDesc('d.idjual')
                ->orderBy('d.kode')
                ->get();

        return [$detail, $trxMap];
    }

    /**
     * Unduh laporan periode terpilih sebagai berkas Excel (.xls).
     * `ringkas=1` = satu baris per nota (history); tanpa itu = satu baris per item (laporan).
     */
    public function export(Request $request, string $mode): Response
    {
        $this->guardMode($mode);
        [$awal, $akhir] = $this->periode($request);
        $keyword = trim((string) $request->query('keyword', ''));
        $ringkas = $request->boolean('ringkas');

        if ($mode === 'pembelian') {
            $transaksi = DB::table('belitrx as t')
                ->whereBetween('t.tglbeli', [$awal, $akhir])
                ->when($keyword !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('t.nota', 'like', "%$keyword%")
                    ->orWhere('t.supp_id', 'like', "%$keyword%")))
                ->select(DB::raw('t.idbeli + 0 as id'), 't.tglbeli as tanggal', 't.nota', 't.supp_id as pihak', 't.opr')
                ->orderByDesc('t.idbeli')
                ->get();
            $detailTable = 'belidtl';
            $fk = 'idbeli';
            $label = 'Pembelian';
        } else {
            $isCredit = $mode === 'credit';
            $transaksi = DB::table('jualtrx as t')
                ->leftJoin('member as m', 't.mbid', '=', 'm.mbid')
                ->when($isCredit, fn ($q) => $q->where('t.tpbyr', 1), fn ($q) => $q->where('t.tpbyr', '!=', 1))
                ->whereBetween('t.tgjual', [$awal, $akhir])
                ->when($keyword !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('t.nota', 'like', "%$keyword%")
                    ->orWhere('m.nama', 'like', "%$keyword%")))
                ->select(DB::raw('t.idjual + 0 as id'), 't.tgjual as tanggal', 't.nota', 'm.nama as pihak', 't.opr', 't.tpbyr')
                ->orderByDesc('t.idjual')
                ->get();
            $detailTable = 'jualdtl';
            $fk = 'idjual';
            $label = 'Penjualan '.($isCredit ? 'Credit' : 'Cash');
        }

        $ids = $transaksi->pluck('id')->all();
        $detail = $ids === []
            ? collect()
            : DB::table($detailTable.' as d')
                ->leftJoin('produk as p', 'd.kode', '=', 'p.kode')
                ->whereIn('d.'.$fk, $ids)
                ->select('d.'.$fk.' as ref', 'd.kode', 'd.hpp', 'd.harga', 'd.qty', 'p.nama')
                ->orderBy('d.'.$fk)
                ->orderBy('d.kode')
                ->get()
                ->groupBy('ref');

        $jenis = $ringkas ? 'History' : 'Laporan';
        $filename = $jenis.'_'.str_replace(' ', '_', $label).'_'
            .$awal->format('Ymd').'_'.$akhir->format('Ymd').'.xls';

        return response()
            ->view('transaksi.excel', compact('transaksi', 'detail', 'mode', 'label', 'awal', 'akhir', 'keyword', 'ringkas', 'jenis'))
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    public function show(string $mode, int $id, string $section = 'history'): View
    {
        $this->guardMode($mode);

        if ($mode === 'pembelian') {
            $transaksi = DB::table('belitrx as t')
                ->leftJoin('suplier as s', 't.supp_id', '=', 's.supp_id')
                ->where('t.idbeli', $id)
                ->select('t.idbeli as id', 't.tglbeli as tanggal', 't.nota', 't.supp_id as pihak', 't.opr')
                ->firstOrFail();
            $detail = DB::table('belidtl as d')
                ->leftJoin('produk as p', 'd.kode', '=', 'p.kode')
                ->where('d.idbeli', $id)
                ->select('d.*', 'p.nama')
                ->orderBy('d.id')
                ->get();
        } else {
            $transaksi = DB::table('jualtrx as t')
                ->leftJoin('member as m', 't.mbid', '=', 'm.mbid')
                ->where('t.idjual', $id)
                ->select('t.idjual as id', 't.tgjual as tanggal', 't.nota', 'm.nama as pihak', 't.opr', 't.tpbyr')
                ->firstOrFail();
            abort_unless(($mode === 'credit' && (int) $transaksi->tpbyr === 1)
                || ($mode === 'cash' && (int) $transaksi->tpbyr !== 1), 404);
            $detail = DB::table('jualdtl as d')
                ->leftJoin('produk as p', 'd.kode', '=', 'p.kode')
                ->where('d.idjual', $id)
                ->select('d.*', 'p.nama')
                ->orderBy('d.id')
                ->get();
        }

        $title = ($section === 'laporan' ? 'Detail Laporan ' : 'Detail History ')
            .($mode === 'credit' ? 'Penjualan Credit' : ($mode === 'cash' ? 'Penjualan Cash' : 'Pembelian'));

        // Qty/harga/HPP item hanya bisa diubah/dihapus dari History Credit (bukan halaman laporan).
        $bisaUbah = $mode === 'credit' && $section === 'history';

        return view('transaksi.detail', compact('transaksi', 'detail', 'mode', 'section', 'title', 'bisaUbah'));
    }

    /**
     * Ubah HPP, harga, dan qty beberapa item sekaligus pada nota kredit.
     * Stok, kartu stok, dan piutang ikut disesuaikan. MyISAM tanpa rollback,
     * jadi semua baris divalidasi dulu sebelum ada yang ditulis.
     */
    public function updateDetail(Request $request, string $mode, int $id): RedirectResponse
    {
        $nota = $this->notaPenjualan($mode, $id);
        abort_unless((int) $nota->tpbyr === 1, 403);

        $v = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode' => ['required', 'string'],
            'items.*.hpp' => ['required', 'numeric', 'min:0'],
            'items.*.harga' => ['required', 'numeric', 'min:0'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'aksi' => ['nullable', 'in:update,hapus'],
            'kode' => ['array'],
        ]);

        // Tombol Hapus memakai form yang sama, dibedakan lewat isian aksi + centang kode[].
        if (($v['aksi'] ?? 'update') === 'hapus') {
            $kode = array_values(array_intersect(array_keys($v['items']), $v['kode'] ?? []));

            return $this->hapusItemNota($nota, $mode, $id, $kode);
        }

        $lama = DB::table('jualdtl')->where('idjual', $id)->get()->keyBy('kode');
        $rencana = [];
        $selisihStok = [];

        foreach ($v['items'] as $baris) {
            $kode = (string) $baris['kode'];
            $item = $lama->get($kode);
            if (! $item) {
                return back()->withErrors(['detail' => "Item {$kode} tidak ditemukan pada nota ini."])->withInput();
            }

            $selisih = (float) $baris['qty'] - (float) $item->qty;
            $selisihStok[$kode] = ($selisihStok[$kode] ?? 0) + $selisih;
            $rencana[] = [
                'kode' => $kode,
                'hpp' => (float) $baris['hpp'],
                'harga' => (float) $baris['harga'],
                'qty' => (float) $baris['qty'],
                'lama' => $item,
            ];
        }

        foreach ($selisihStok as $kode => $selisih) {
            if ($selisih > 0) {
                $stok = (float) DB::table('produk')->where('kode', (string) $kode)->value('stok');
                if ($stok < $selisih) {
                    return back()->withErrors(['qty' => "Stok $kode tidak mencukupi (tersisa $stok)."])->withInput();
                }
            }
        }

        $deltaPiutang = 0.0;
        $catatan = [];

        try {
            DB::transaction(function () use ($id, $rencana, $selisihStok, $nota, &$deltaPiutang, &$catatan) {
                // Kunci nota agar edit bersamaan pada nota yang sama tidak saling menimpa.
                DB::table('jualtrx')->where('idjual', $id)->lockForUpdate()->first();

                foreach ($rencana as $r) {
                    $berubah = [];
                    if ((float) $r['lama']->hpp !== $r['hpp']) {
                        $berubah['hpp'] = $r['hpp'];
                    }
                    if ((float) $r['lama']->harga !== $r['harga']) {
                        $berubah['harga'] = $r['harga'];
                    }
                    if ((float) $r['lama']->qty !== $r['qty']) {
                        $berubah['qty'] = $r['qty'];
                    }
                    if ($berubah === []) {
                        continue;
                    }

                    DB::table('jualdtl')->where('idjual', $id)->where('kode', $r['kode'])->update($berubah);
                    $deltaPiutang += $r['qty'] * $r['harga'] - (float) $r['lama']->qty * (float) $r['lama']->harga;
                    $catatan[] = $r['kode'].' ('.
                        sprintf('%g/%g/%g ke %g/%g/%g', $r['lama']->hpp, $r['lama']->harga, $r['lama']->qty, $r['hpp'], $r['harga'], $r['qty']).')';
                }

                foreach ($selisihStok as $kode => $selisih) {
                    if ($selisih === 0.0) {
                        continue;
                    }

                    // kode produk harus string: kolom kode bertipe varchar, integer akan
                    // memaksa MariaDB meng-coerce seluruh kode ke angka (error 1292).
                    $kode = (string) $kode;
                    $stokBaru = (float) DB::table('produk')->where('kode', $kode)->lockForUpdate()->value('stok') - $selisih;
                    DB::table('produk')->where('kode', $kode)->update(['stok' => $stokBaru]);
                    DB::table('mutasistok')->insert([
                        'tanggal' => now(),
                        'kode' => $kode,
                        'tipe' => 1,
                        'ket' => "EDIT DETAIL, $id, {$nota->nota}",
                        'masuk' => 0,
                        'keluar' => $selisih,
                        'sisa' => $stokBaru,
                        'opr' => Session::get('USERNAME'),
                    ]);
                }

                if ($catatan !== []) {
                    $this->sesuaikanPiutang($nota, abs($deltaPiutang), $deltaPiutang > 0);
                    $this->catatLog("EDIT DETAIL Nota {$nota->nota}: ".implode(', ', $catatan));
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['detail' => $e->getMessage()])->withInput();
        }

        return redirect()->route('history.show', ['mode' => $mode, 'id' => $id])
            ->with('success', $catatan === [] ? 'Tidak ada perubahan.' : 'Detail nota berhasil diupdate.');
    }

    /**
     * Hapus beberapa item dari nota kredit sekaligus (endpoint DELETE).
     */
    public function destroyDetail(Request $request, string $mode, int $id): RedirectResponse
    {
        $nota = $this->notaPenjualan($mode, $id);
        abort_unless((int) $nota->tpbyr === 1, 403);

        $v = $request->validate([
            'kode' => ['required', 'array', 'min:1'],
            'kode.*' => ['required', 'string'],
        ]);

        return $this->hapusItemNota($nota, $mode, $id, $v['kode']);
    }

    /** @param  array<int, string>  $kode */
    private function hapusItemNota(object $nota, string $mode, int $id, array $kode): RedirectResponse
    {
        $kode = array_map('strval', $kode);
        $dihapus = $kode === []
            ? collect()
            : DB::table('jualdtl')->where('idjual', $id)->whereIn('kode', $kode)->get();

        if ($dihapus->isEmpty()) {
            return back()->withErrors(['detail' => 'Centang dulu item yang akan dihapus.']);
        }

        $nilai = 0.0;
        try {
            DB::transaction(function () use ($id, $dihapus, $nota, &$nilai) {
                DB::table('jualtrx')->where('idjual', $id)->lockForUpdate()->first();

                foreach ($dihapus as $item) {
                    $kodeItem = (string) $item->kode;
                    $qty = (float) $item->qty;
                    $stokBaru = (float) DB::table('produk')->where('kode', $kodeItem)->lockForUpdate()->value('stok') + $qty;

                    DB::table('jualdtl')->where('idjual', $id)->where('kode', $kodeItem)->delete();
                    DB::table('produk')->where('kode', $kodeItem)->update(['stok' => $stokBaru]);
                    DB::table('mutasistok')->insert([
                        'tanggal' => now(),
                        'kode' => $kodeItem,
                        'tipe' => 0,
                        'ket' => "HAPUS DETAIL, $id, {$nota->nota}",
                        'masuk' => $qty,
                        'keluar' => 0,
                        'sisa' => $stokBaru,
                        'opr' => Session::get('USERNAME'),
                    ]);

                    $nilai += $qty * (float) $item->harga;
                }

                $this->sesuaikanPiutang($nota, $nilai, false);
                $this->catatLog("HAPUS DETAIL Nota {$nota->nota}: ".$dihapus->pluck('kode')->implode(', '));
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['detail' => $e->getMessage()]);
        }

        return redirect()->route('history.show', ['mode' => $mode, 'id' => $id])
            ->with('success', $dihapus->count().' item berhasil dihapus.');
    }

    /** Nota penjualan yang sedang dibuka; hanya nota kredit yang boleh diubah. */
    private function notaPenjualan(string $mode, int $id): object
    {
        abort_unless($mode === 'credit', 403);

        return DB::table('jualtrx as t')
            ->leftJoin('member as m', 't.mbid', '=', 'm.mbid')
            ->where('t.idjual', $id)
            ->select('t.idjual as id', 't.nota', 't.mbid', 't.tpbyr', 'm.nama as pihak')
            ->firstOrFail();
    }

    private function catatLog(string $aksi): void
    {
        DB::table('log_aktivitas')->insert([
            'tanggal' => now(),
            'exec' => Session::get('USERNAME'),
            'aksi' => $aksi,
            'file' => 'history.php',
            'host' => request()->ip() ?? '',
        ]);
    }

    /**
     * Menyesuaikan utang member karena qty nota berubah.
     * Penambahan dicatat sebagai entri baru; pengurangan memotong entri PRC nota ini
     * supaya utang kembali ke nilai sebelum nota tersebut dibuat.
     * Dipanggil di dalam transaksi pemanggil; baris member dikunci di sini.
     */
    private function sesuaikanPiutang(object $nota, float $nilai, bool $tambah): void
    {
        if ($nilai <= 0) {
            return;
        }

        $mbid = (int) $nota->mbid;
        $utang = (float) DB::table('member')->where('mbid', $mbid)->lockForUpdate()->value('utang');

        if ($tambah) {
            DB::table('member')->where('mbid', $mbid)->update(['utang' => $utang + $nilai]);
            DB::table('mutasipiutang')->insert([
                'tanggal' => now(),
                'mbid' => $mbid,
                'ket' => "EDIT PRC, {$nota->id}, {$nota->nota} - {$nota->pihak}",
                'utang' => $nilai,
                'bayar' => 0,
                'sisa' => $utang + $nilai,
                'opr' => Session::get('USERNAME'),
            ]);

            return;
        }

        // Utang tidak boleh minus walau sisa tagihan nota ini sudah terlanjur dibayar sebagian.
        $kurang = min($nilai, $utang);
        DB::table('member')->where('mbid', $mbid)->update(['utang' => $utang - $kurang]);
        DB::table('mutasipiutang')->insert([
            'tanggal' => now(),
            'mbid' => $mbid,
            'ket' => "KOREKSI PRC, {$nota->id}, {$nota->nota} - {$nota->pihak}",
            'utang' => 0,
            'bayar' => $kurang,
            'sisa' => $utang - $kurang,
            'opr' => Session::get('USERNAME'),
        ]);
    }

    private function guardMode(string $mode): void
    {
        abort_unless(in_array($mode, ['credit', 'cash', 'pembelian'], true), 404);
    }

    private function periode(Request $request, bool $defaultHariIni = false): array
    {
        if ($defaultHariIni) {
            $awal = $this->tanggal($request->query('awal'), now());
            $akhir = $this->tanggal($request->query('akhir'), now());
        } else {
            $defaults = PerdanaHelper::defaultDateRange();
            $awal = $this->tanggal($request->query('awal'), Carbon::createFromFormat('d-m-Y', $defaults[0]));
            $akhir = $this->tanggal($request->query('akhir'), now());
        }

        return [$awal->startOfDay(), $akhir->endOfDay()];
    }

    private function tanggal(?string $value, Carbon $fallback): Carbon
    {
        try {
            return $value ? Carbon::createFromFormat('Y-m-d', $value) : $fallback->copy();
        } catch (\Throwable) {
            return $fallback->copy();
        }
    }
}
