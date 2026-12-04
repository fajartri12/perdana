<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Support\Angka;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

class ProdukController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->query('keyword', ''));
        $perPage = max(1, (int) $request->query('jml', config('perdana.per_page')));

        $produk = Produk::tampil()
            ->cari($keyword)
            ->orderBy('kode')
            ->paginate($perPage)
            ->withQueryString();

        return view('produk.index', [
            'keyword' => $keyword,
            'perPage' => $perPage,
            'produk' => $produk,
            'totHarga' => (float) (Produk::tampil()->cari($keyword)
                ->selectRaw('COALESCE(SUM(harga * stok), 0) as total')
                ->value('total') ?? 0),
            'userAdmin' => Session::get('TYPE') === 'admin',
            'privileged' => $this->bolehUbahHarga(),
            'canEditPrice' => $this->bolehUbahHarga(),
        ]);
    }

    // Admin selalu boleh mengubah harga; user lain hanya jika ada di privileged_users.
    private function bolehUbahHarga(): bool
    {
        return Session::get('TYPE') === 'admin'
            || in_array(strtolower((string) Session::get('USERNAME')), config('perdana.privileged_users'), true);
    }

    // Unduh seluruh produk yang tampil (ikut filter kata kunci) sebagai berkas Excel (.xls).
    public function export(Request $request): Response
    {
        $keyword = trim((string) $request->query('keyword', ''));

        $produk = Produk::tampil()
            ->cari($keyword)
            ->orderBy('kode')
            ->get();

        $filename = 'Data_Produk_'.now()->format('Ymd_His').'.xls';

        return response()
            ->view('produk.excel', compact('produk', 'keyword'))
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:50'],
            'desk' => ['nullable', 'string', 'max:100'],
            'hpp' => ['required', 'numeric', 'min:0'],
            'harga' => ['required', 'numeric', 'min:0'],
            'harga2' => ['required', 'numeric', 'min:0'],
            'kategori' => ['required', 'integer', 'in:'.implode(',', array_keys(config('perdana.kategori')))],
            'stok' => ['required', 'numeric', 'min:0'],
        ]);

        $kode = strtoupper(trim($validated['kode']));

        if (Produk::whereKey($kode)->exists()) {
            return back()->withErrors(['kode' => 'Kode produk sudah ada, gunakan kode lain.'])->withInput();
        }

        DB::table('produk')->insert([
            'kode' => $kode,
            'nama' => trim($validated['nama']),
            'desk' => trim((string) $validated['desk']),
            'hpp' => $validated['hpp'],
            'harga' => $validated['harga'],
            'harga2' => $validated['harga2'],
            'kategori' => $validated['kategori'],
            'stok' => $validated['stok'],
            'tampil' => 1,
        ]);

        $last = (float) DB::table('produk')->where('kode', $kode)->value('stok');
        DB::table('mutasistok')->insert([
            'tanggal' => now(),
            'kode' => $kode,
            'tipe' => 0,
            'ket' => "INPUT, $kode, {$validated['kategori']}",
            'masuk' => $validated['stok'],
            'keluar' => 0,
            'sisa' => $last,
            'opr' => Session::get('USERNAME'),
        ]);

        $this->catatLog("INPUT Produk $kode {$validated['nama']} {$validated['kategori']} {$validated['stok']} biji");

        return redirect()->route('produk.index')->with('success', 'Data produk berhasil diinput.');
    }

    public function update(Request $request, string $kode): RedirectResponse
    {
        if (Session::get('TYPE') !== 'admin') {
            abort(403);
        }

        $produk = Produk::find($kode);

        if (! $produk) {
            return back()->withErrors(['produk' => 'Produk tidak ditemukan.']);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'desk' => ['nullable', 'string', 'max:100'],
            'hpp' => ['required', 'numeric', 'min:0'],
            'harga' => ['required', 'numeric', 'min:0'],
            'harga2' => ['required', 'numeric', 'min:0'],
            'kategori' => ['required', 'integer', 'in:'.implode(',', array_keys(config('perdana.kategori')))],
            'stok' => ['required', 'numeric', 'min:0'],
        ]);

        if ((float) $validated['stok'] !== (float) $produk->stok) {
            return back()->withErrors(['stok' => 'Anda tidak diperbolehkan mengubah jumlah stok langsung.'])->withInput();
        }

        $bolehUbahHarga = $this->bolehUbahHarga();

        $ubah = [
            'nama' => trim($validated['nama']),
            'desk' => trim((string) $validated['desk']),
            'kategori' => $validated['kategori'],
        ];

        if ($bolehUbahHarga) {
            $ubah['hpp'] = $validated['hpp'];
            $ubah['harga'] = $validated['harga'];
            $ubah['harga2'] = $validated['harga2'];
        }

        DB::table('produk')->where('kode', $kode)->update($ubah);

        $pesan = $bolehUbahHarga ? $this->pesanPerubahan($produk, $validated) : '';
        $this->catatLog("Update Produk $kode$pesan");

        return redirect()->route('produk.index', ['keyword' => $request->input('keyword')])
            ->with('success', 'Data produk berhasil diupdate.');
    }

    public function destroy(Request $request, string $kode): RedirectResponse
    {
        if (Session::get('TYPE') !== 'admin' || ! Produk::whereKey($kode)->exists()) {
            return redirect()->route('produk.index')->withErrors(['produk' => 'Proses hapus gagal.']);
        }

        DB::table('produk')->where('kode', $kode)->delete();
        $this->catatLog("DELETE produk $kode");

        return redirect()->route('produk.index', ['keyword' => $request->input('keyword')])
            ->with('success', 'Data produk berhasil dihapus.');
    }

    public function hide(Request $request, string $kode): RedirectResponse
    {
        if (Session::get('TYPE') !== 'admin' || ! Produk::whereKey($kode)->exists()) {
            return redirect()->route('produk.index')->withErrors(['produk' => 'Proses sembunyikan gagal.']);
        }

        DB::table('produk')->where('kode', $kode)->update(['tampil' => 2]);
        $this->catatLog("HIDDEN produk $kode");

        return redirect()->route('produk.index', ['keyword' => $request->input('keyword')])
            ->with('success', 'Data produk disembunyikan.');
    }

    private function catatLog(string $aksi): void
    {
        DB::table('log_aktivitas')->insert([
            'tanggal' => now(),
            'exec' => Session::get('USERNAME'),
            'aksi' => $aksi,
            'file' => 'produk.php',
            'host' => request()->ip() ?? '',
        ]);
    }

    // Ringkasan perubahan, mengikuti format pesan lama di view_dtprd.
    private function pesanPerubahan(Produk $df, array $v): string
    {
        $psn = '';
        if ((float) $df->harga !== (float) $v['harga']) {
            $psn .= ' Harga '.Angka::rupiah($df->harga).' ke '.Angka::rupiah($v['harga']);
        }
        if ((float) $df->harga2 !== (float) $v['harga2']) {
            $psn .= ' Harga Grosir '.Angka::rupiah($df->harga2).' ke '.Angka::rupiah($v['harga2']);
        }
        if ((float) $df->hpp !== (float) $v['hpp']) {
            $psn .= ' Hpp '.Angka::rupiah($df->hpp).' ke '.Angka::rupiah($v['hpp']);
        }
        if ($df->nama !== trim($v['nama'])) {
            $psn .= " Nama {$df->nama} ke ".trim($v['nama']);
        }

        return $psn;
    }
}
