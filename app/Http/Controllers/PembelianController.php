<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Services\KeranjangService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

class PembelianController extends Controller
{
    public function __construct(private readonly KeranjangService $keranjang) {}

    public function index(): View
    {
        $nota = $this->keranjang->aktif('nota_beli', 'belidtl_temp');

        $items = DB::table('belidtl_temp as j')
            ->leftJoin('produk as p', 'j.kode', '=', 'p.kode')
            ->where('j.nota', $nota)
            ->select('j.kode', 'j.hpp', 'j.harga', 'j.qty', 'p.nama')
            ->orderBy('j.id')
            ->get();

        return view('pembelian.index', [
            'nota' => $nota,
            'items' => $items,
            'total' => $items->sum(fn ($i) => (float) $i->qty * (float) $i->harga),
            'suppliers' => DB::table('suplier')->orderBy('supp_id')->pluck('supp_id'),
            'produk' => Produk::tampil()->orderBy('nama')->get(['kode', 'nama', 'harga', 'harga2', 'hpp', 'stok']),
        ]);
    }

    public function cariProduk(Request $request)
    {
        $key = trim((string) $request->query('key', ''));

        return response()->json(
            Produk::query()
                ->when($key !== '', fn ($q) => $q->where(
                    fn ($q) => $q->where('kode', 'like', "%$key%")->orWhere('nama', 'like', "%$key%")
                ))
                ->orderBy('nama')
                ->limit(15)
                ->get(['kode', 'nama', 'harga', 'hpp', 'stok'])
        );
    }

    public function addItem(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'kode' => ['required', 'string'],
            'qty' => ['required', 'numeric', 'min:1'],
            'harga' => ['required', 'numeric', 'min:0'],
            'hpp' => ['required', 'numeric', 'min:0'],
        ]);

        $nota = (string) Session::get('nota_beli', '');
        if (! $this->keranjang->milikSesi('nota_beli', $nota)) {
            return back()->withErrors(['nota' => 'Nomor nota tidak valid untuk sesi ini, muat ulang halaman.']);
        }

        if (! DB::table('produk')->where('kode', $v['kode'])->exists()) {
            return back()->withErrors(['kode' => 'Produk tidak ditemukan.']);
        }

        $existing = DB::table('belidtl_temp')->where('nota', $nota)->where('kode', $v['kode'])->first();
        if ($existing) {
            DB::table('belidtl_temp')->where('id', $existing->id)->update([
                'qty' => (float) $existing->qty + (float) $v['qty'],
                'harga' => $v['harga'],
                'hpp' => $v['hpp'],
            ]);
        } else {
            DB::table('belidtl_temp')->insert([
                'nota' => $nota,
                'kode' => $v['kode'],
                'hpp' => $v['hpp'],
                'harga' => $v['harga'],
                'qty' => $v['qty'],
            ]);
        }

        $this->catatLog("INPUT BELI Produk {$v['kode']} {$v['hpp']} {$v['harga']} {$v['qty']}");

        return redirect()->route('pembelian.index')->with('success', 'Item ditambahkan ke keranjang.');
    }

    public function removeItem(string $kode): RedirectResponse
    {
        $nota = (string) Session::get('nota_beli', '');
        if ($this->keranjang->milikSesi('nota_beli', $nota)) {
            DB::table('belidtl_temp')->where('nota', $nota)->where('kode', $kode)->delete();
            $this->catatLog("DELETE detail beli $kode");
        }

        return redirect()->route('pembelian.index')->with('success', 'Item dihapus dari keranjang.');
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'supplier_mode' => ['required', 'in:baru,daftar'],
            'nama_supplier' => ['nullable', 'string', 'max:20'],
            'supp_id' => ['nullable', 'string', 'max:20'],
        ]);

        $nota = (string) Session::get('nota_beli', '');
        if (! $this->keranjang->milikSesi('nota_beli', $nota)) {
            return back()->withErrors(['items' => 'Keranjang tidak valid untuk sesi ini, muat ulang halaman.']);
        }

        if ($v['supplier_mode'] === 'baru') {
            $suppId = strtoupper(trim((string) ($v['nama_supplier'] ?? '')));
            if ($suppId === '') {
                return back()->withErrors(['nama_supplier' => 'Nama supplier harus diisi.']);
            }
            if (! DB::table('suplier')->where('supp_id', $suppId)->exists()) {
                DB::table('suplier')->insert(['supp_id' => $suppId]);
            }
        } else {
            $suppId = (string) ($v['supp_id'] ?? '');
            if ($suppId === '' || ! DB::table('suplier')->where('supp_id', $suppId)->exists()) {
                return back()->withErrors(['supp_id' => 'Silahkan pilih supplier dari daftar.']);
            }
        }

        $opr = Session::get('USERNAME');

        try {
            $idBeli = DB::transaction(function () use ($nota, $suppId, $opr) {
                $items = DB::table('belidtl_temp as j')
                    ->leftJoin('produk as p', 'j.kode', '=', 'p.kode')
                    ->where('j.nota', $nota)
                    ->orderBy('j.id')
                    ->select('j.*', 'p.nama')
                    ->lockForUpdate()
                    ->get();

                if ($items->isEmpty()) {
                    throw new \RuntimeException("Tidak ada antrian untuk No. Nota: $nota");
                }

                foreach ($items as $it) {
                    if (! $it->nama) {
                        throw new \RuntimeException("Produk {$it->kode} tidak lagi terdaftar.");
                    }
                }

                $idBeli = DB::table('belitrx')->insertGetId([
                    'tglbeli' => now(),
                    'nota' => $nota,
                    'supp_id' => $suppId,
                    'opr' => $opr,
                ], 'idbeli');

                foreach ($items as $it) {
                    DB::table('belidtl')->insert([
                        'idbeli' => $idBeli,
                        'kode' => $it->kode,
                        'hpp' => $it->hpp,
                        'harga' => $it->harga,
                        'qty' => $it->qty,
                    ]);

                    $stokAwal = (float) DB::table('produk')->where('kode', $it->kode)->value('stok');
                    DB::table('mutasistok')->insert([
                        'tanggal' => now(),
                        'kode' => $it->kode,
                        'tipe' => 2,
                        'ket' => "BUY, $idBeli, $nota - $suppId",
                        'masuk' => $it->qty,
                        'keluar' => 0,
                        'sisa' => $stokAwal + (float) $it->qty,
                        'opr' => $opr,
                    ]);
                    DB::table('produk')->where('kode', $it->kode)->increment('stok', (float) $it->qty);
                }

                DB::table('belidtl_temp')->where('nota', $nota)->delete();

                return $idBeli;
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('pembelian.index')->withErrors(['items' => $e->getMessage()]);
        }

        Session::forget(['nota_beli', KeranjangService::keyPemilik('nota_beli')]);

        return redirect()->route('pembelian.index')
            ->with('success', "Pembelian $nota berhasil disimpan (No. $idBeli).");
    }

    private function catatLog(string $aksi): void
    {
        DB::table('log_aktivitas')->insert([
            'tanggal' => now(),
            'exec' => Session::get('USERNAME'),
            'aksi' => $aksi,
            'file' => 'pembelian',
            'host' => request()->ip() ?? '',
        ]);
    }
}
