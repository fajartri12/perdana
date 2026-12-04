<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Services\KeranjangService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

class PenjualanController extends Controller
{
    public function __construct(private readonly KeranjangService $keranjang) {}

    /**
     * Form transaksi. Mode 1 = Penjualan (credit), 2 = Partai (cash).
     * Keduanya memakai keranjang jualdtl_temp yang sama, dipisah lewat nomor nota.
     */
    public function index(Request $request, int $mode = 1): View
    {
        $this->guardMode($mode);

        $nota = $this->keranjang->aktif("nota_jual_$mode", 'jualdtl_temp');

        $items = DB::table('jualdtl_temp as j')
            ->leftJoin('produk as p', 'j.kode', '=', 'p.kode')
            ->where('j.nota', $nota)
            ->select('j.kode', 'j.hpp', 'j.harga', 'j.qty', 'p.nama')
            ->orderBy('j.id')
            ->get();

        return view('penjualan.index', [
            'mode' => $mode,
            'nota' => $nota,
            'items' => $items,
            'total' => $items->sum(fn ($i) => (float) $i->qty * (float) $i->harga),
            'members' => DB::table('member')
                ->where('status', $mode === 2 ? 2 : 1)
                ->orderBy('nama')
                ->get(['mbid', 'nama', 'utang']),
            'produk' => Produk::tampil()->orderBy('nama')->get(['kode', 'nama', 'harga', 'harga2', 'hpp', 'stok']),
        ]);
    }

    /** Cari produk untuk dialog pemilihan (AJAX). */
    public function cariProduk(Request $request, int $mode)
    {
        $this->guardMode($mode);
        $key = trim((string) $request->query('key', ''));

        $produk = Produk::query()
            ->when($key !== '', function ($q) use ($key) {
                $q->where(fn ($q) => $q->where('kode', 'like', "%$key%")->orWhere('nama', 'like', "%$key%"));
            })
            ->orderBy('nama')
            ->limit(15)
            ->get(['kode', 'nama', 'harga', 'harga2', 'hpp', 'stok']);

        return response()->json($produk);
    }

    /** Tambah/kurangi item di keranjang. */
    public function addItem(Request $request, int $mode): RedirectResponse
    {
        $this->guardMode($mode);

        $v = $request->validate([
            'kode' => ['required', 'string'],
            'qty' => ['required', 'numeric', 'min:1'],
        ]);

        $nota = (string) Session::get("nota_jual_$mode", '');
        if (! $this->keranjang->milikSesi("nota_jual_$mode", $nota)) {
            return back()->withErrors(['nota' => 'Nomor nota tidak valid untuk sesi ini, muat ulang halaman.']);
        }

        $produk = DB::table('produk')->where('kode', $v['kode'])->first();
        if (! $produk) {
            return back()->withErrors(['kode' => 'Produk tidak ditemukan.']);
        }

        $qtyInput = (float) $v['qty'];
        $harga = $mode === 2 && $qtyInput >= 5 ? (float) $produk->harga2 : (float) $produk->harga;
        $hpp = (float) $produk->hpp;
        $existing = DB::table('jualdtl_temp')->where('nota', $nota)->where('kode', $v['kode'])->first();
        $qtyBaru = $qtyInput + ($existing ? (float) $existing->qty : 0);

        if ($mode === 2) {
            $harga = $qtyBaru >= 5 ? (float) $produk->harga2 : (float) $produk->harga;
        }

        if ((float) $produk->stok < $qtyBaru) {
            return back()->withErrors(['qty' => "Stok {$v['kode']} tidak mencukupi (tersisa {$produk->stok})."]);
        }

        if ($existing) {
            DB::table('jualdtl_temp')->where('id', $existing->id)
                ->update(['qty' => $qtyBaru, 'harga' => $harga, 'hpp' => $hpp]);
        } else {
            DB::table('jualdtl_temp')->insert([
                'nota' => $nota,
                'kode' => $v['kode'],
                'hpp' => $hpp,
                'harga' => $harga,
                'qty' => $qtyInput,
            ]);
        }

        $this->catatLog('INPUT '.($mode === 2 ? 'PARTAI' : 'JUAL')." Produk {$v['kode']} {$hpp} {$harga} {$qtyInput}");

        return redirect()->route($mode === 2 ? 'partai.index' : 'penjualan.index')
            ->with('success', 'Item ditambahkan ke keranjang.');
    }

    public function removeItem(Request $request, string $kode, int $mode = 1): RedirectResponse
    {
        $this->guardMode($mode);
        $nota = (string) Session::get("nota_jual_$mode", '');

        if ($nota !== '' && $this->keranjang->milikSesi("nota_jual_$mode", $nota)) {
            DB::table('jualdtl_temp')->where('nota', $nota)->where('kode', $kode)->delete();
            $this->catatLog("DELETE detail jual $kode");
        }

        return redirect()->route($mode === 2 ? 'partai.index' : 'penjualan.index')
            ->with('success', 'Item dihapus dari keranjang.');
    }

    /**
     * Simpan transaksi. Meniru simpanjual/simpanjual2 di aplikasi lama:
     * jualtrx -> jualdtl + mutasistok + stok -= qty -> (kredit) piutang -> hapus temp.
     */
    public function store(Request $request, int $mode): RedirectResponse
    {
        $this->guardMode($mode);

        $v = $request->validate([
            'member_mode' => ['required', 'in:baru,daftar'],
            'nama_member' => ['nullable', 'string', 'max:50'],
            'mbid' => ['nullable', 'integer'],
        ]);

        $nota = (string) Session::get("nota_jual_$mode", '');
        if (! $this->keranjang->milikSesi("nota_jual_$mode", $nota)) {
            return back()->withErrors(['items' => 'Keranjang tidak valid untuk sesi ini, muat ulang halaman.']);
        }

        $namaMember = '';
        if ($v['member_mode'] === 'baru') {
            $namaMember = strtoupper(trim((string) ($v['nama_member'] ?? '')));
            if ($namaMember === '') {
                return back()->withErrors(['nama_member' => 'Nama member harus diisi.']);
            }
        } elseif (empty($v['mbid'])) {
            return back()->withErrors(['mbid' => 'Silahkan pilih member dari daftar.']);
        }

        $status = $mode === 2 ? 2 : 1;
        $mbid = $this->resolveMember($v['member_mode'], $status, $namaMember, $v['mbid'] ?? null);
        $namaMember = (string) DB::table('member')->where('mbid', $mbid)->value('nama');

        $tpbyr = $mode === 2 ? 2 : (int) $request->input('tpbyr', 1);
        $opr = Session::get('USERNAME');

        try {
            $idJual = DB::transaction(function () use ($nota, $mbid, $opr, $tpbyr, $namaMember) {
                // Kunci baris keranjang agar dua request simpan tidak memproses nota yang sama.
                $items = DB::table('jualdtl_temp as j')
                    ->leftJoin('produk as p', 'j.kode', '=', 'p.kode')
                    ->where('j.nota', $nota)
                    ->orderBy('j.id')
                    ->select('j.*', 'p.nama', 'p.stok')
                    ->lockForUpdate()
                    ->get();

                if ($items->isEmpty()) {
                    throw new \RuntimeException("Tidak ada antrian untuk No. Nota: $nota");
                }

                foreach ($items as $it) {
                    if (! $it->nama) {
                        throw new \RuntimeException("Produk {$it->kode} tidak lagi terdaftar.");
                    }
                    if ((float) $it->stok < (float) $it->qty) {
                        throw new \RuntimeException("Stok {$it->kode} tidak mencukupi.");
                    }
                }

                $total = $items->sum(fn ($i) => (float) $i->qty * (float) $i->harga);

                $idJual = DB::table('jualtrx')->insertGetId([
                    'tgjual' => now(),
                    'nota' => $nota,
                    'mbid' => $mbid,
                    'opr' => $opr,
                    'tpbyr' => $tpbyr,
                ], 'idjual');

                foreach ($items as $it) {
                    DB::table('jualdtl')->insert([
                        'idjual' => $idJual,
                        'kode' => $it->kode,
                        'hpp' => $it->hpp,
                        'harga' => $it->harga,
                        'qty' => $it->qty,
                    ]);

                    $stokAwal = (float) DB::table('produk')->where('kode', $it->kode)->value('stok');
                    DB::table('mutasistok')->insert([
                        'tanggal' => now(),
                        'kode' => $it->kode,
                        'tipe' => 1,
                        'ket' => "PRC, $idJual, $nota - $namaMember",
                        'masuk' => 0,
                        'keluar' => $it->qty,
                        'sisa' => $stokAwal - (float) $it->qty,
                        'opr' => $opr,
                    ]);
                    DB::table('produk')->where('kode', $it->kode)->decrement('stok', (float) $it->qty);
                }

                if ($tpbyr === 1 && $total > 0) {
                    $utang = (float) DB::table('member')->where('mbid', $mbid)->value('utang');
                    DB::table('mutasipiutang')->insert([
                        'tanggal' => now(),
                        'mbid' => $mbid,
                        'ket' => "PRC, $idJual, $nota - $namaMember",
                        'utang' => $total,
                        'bayar' => 0,
                        'sisa' => $utang + $total,
                        'opr' => $opr,
                    ]);
                    DB::table('member')->where('mbid', $mbid)->increment('utang', $total);
                }

                DB::table('jualdtl_temp')->where('nota', $nota)->delete();

                return $idJual;
            });
        } catch (\RuntimeException $e) {
            return redirect()->route($mode === 2 ? 'partai.index' : 'penjualan.index')
                ->withErrors(['items' => $e->getMessage()]);
        }

        Session::forget(["nota_jual_$mode", KeranjangService::keyPemilik("nota_jual_$mode")]);

        return redirect()->route($mode === 2 ? 'partai.index' : 'penjualan.index')
            ->with('success', "Transaksi $nota berhasil disimpan (No. $idJual).");
    }

    private function resolveMember(string $mode, int $status, string $nama, ?int $mbid): int
    {
        if ($mode === 'daftar' && $mbid) {
            return $mbid;
        }

        $found = DB::table('member')->where('nama', $nama)->where('status', $status)->first();
        if ($found) {
            return (int) $found->mbid;
        }

        return (int) DB::table('member')->insertGetId(['nama' => $nama, 'status' => $status], 'mbid');
    }

    private function guardMode(int $mode): void
    {
        abort_unless(in_array($mode, [1, 2], true), 404);
    }

    private function catatLog(string $aksi): void
    {
        DB::table('log_aktivitas')->insert([
            'tanggal' => now(),
            'exec' => Session::get('USERNAME'),
            'aksi' => $aksi,
            'file' => 'penjualan',
            'host' => request()->ip() ?? '',
        ]);
    }
}
