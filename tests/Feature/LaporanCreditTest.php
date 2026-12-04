<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\SkemaPerdana;
use Tests\TestCase;

class LaporanCreditTest extends TestCase
{
    use SkemaPerdana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatSkema();

        DB::table('member')->insert(['nama' => 'BUDI', 'utang' => 0, 'status' => 1]);
        DB::table('produk')->insert([
            'kode' => 'A01', 'nama' => 'Sabun', 'harga' => 5000, 'harga2' => 4500, 'hpp' => 3000, 'stok' => 10,
        ]);

        // Transaksi kredit lama (dua tahun lalu) dan hari ini.
        foreach ([now()->subYears(2), now()] as $i => $tgl) {
            $id = DB::table('jualtrx')->insertGetId([
                'nota' => 'N-'.($i === 0 ? 'LAMA' : 'BARU'),
                'mbid' => 1, 'opr' => 'kasir', 'tpbyr' => 1, 'tgjual' => $tgl,
            ]);
            DB::table('jualdtl')->insert([
                'idjual' => $id, 'kode' => 'A01', 'hpp' => 3000, 'harga' => 5000, 'qty' => 1,
            ]);
        }
    }

    private function masuk(): void
    {
        $this->withSession(['USERNAME' => 'kasir', 'TYPE' => 'admin']);
    }

    public function test_laporan_credit_default_hanya_data_hari_ini(): void
    {
        $this->masuk();

        $res = $this->get('/laporan/credit');
        $res->assertOk();

        $transaksi = $res->viewData('transaksi');
        $this->assertSame(1, $transaksi->total());
        $this->assertSame('N-BARU', $transaksi->first()->nota);

        // Data terbaru di urutan pertama.
        $this->assertSame('N-BARU', $transaksi->first()->nota);
    }

    public function test_ubah_periode_menampilkan_semua(): void
    {
        $this->masuk();

        $res = $this->get('/laporan/credit?awal=2019-01-01&akhir='.now()->toDateString());
        $transaksi = $res->viewData('transaksi');

        $this->assertSame(2, $transaksi->total());
    }

    public function test_history_credit_tetap_rentang_penuh(): void
    {
        $this->masuk();

        $res = $this->get('/history/credit');
        $transaksi = $res->viewData('transaksi');

        $this->assertSame(2, $transaksi->total());
    }

    public function test_laporan_credit_menampilkan_rincian_kulak_jual_laba(): void
    {
        $this->masuk();

        $res = $this->get('/laporan/credit');
        $res->assertOk();

        // Header kolom sesuai permintaan (Tanggal/No. Nota/Produk/Kulak/Jual/Laba).
        $res->assertSee('<th>Produk</th>', false);
        $res->assertSee('<th class="text-right">Kulak</th>', false);
        $res->assertSee('<th class="text-right">Jual</th>', false);
        $res->assertSee('<th class="text-right">Laba</th>', false);

        // Data hari ini (qty 1): Kulak = 3.000, Jual = 5.000, Laba = 2.000.
        $res->assertSee('5.000');
        $res->assertSee('3.000');
        $res->assertSee('2.000');

        // Tabel rincian tidak memakai kolom Executor lama.
        $res->assertDontSee('<th>Executor</th>', false);

        $this->assertNotNull($res->viewData('laporanDetail'));
        $this->assertCount(1, $res->viewData('laporanDetail'));
    }

    public function test_laporan_credit_total_kulak_jual_laba_ikut_qty(): void
    {
        DB::table('produk')->insert([
            'kode' => 'A02', 'nama' => 'Shampoo', 'harga' => 10000, 'harga2' => 9000, 'hpp' => 7000, 'stok' => 5,
        ]);
        // Satu nota hari ini dengan qty 2 (hpp 7000, harga 10000).
        $id = DB::table('jualtrx')->insertGetId([
            'nota' => 'N-2QTY', 'mbid' => 1, 'opr' => 'kasir', 'tpbyr' => 1, 'tgjual' => now(),
        ]);
        DB::table('jualdtl')->insert([
            'idjual' => $id, 'kode' => 'A02', 'hpp' => 7000, 'harga' => 10000, 'qty' => 2,
        ]);

        $this->masuk();

        $res = $this->get('/laporan/credit');
        $res->assertOk();

        // qty 2: Kulak = 14.000, Jual = 20.000, Laba = 6.000.
        $res->assertSee('14.000');
        $res->assertSee('20.000');
        $res->assertSee('6.000');
    }
}
