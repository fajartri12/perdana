<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\SkemaPerdana;
use Tests\TestCase;

class ExportLaporanTest extends TestCase
{
    use SkemaPerdana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatSkema();

        DB::table('member')->insert(['nama' => 'BUDI', 'utang' => 0, 'status' => 1]);
        DB::table('suplier')->insert(['supp_id' => 'PT ABC']);
        DB::table('produk')->insert([
            'kode' => 'A01', 'nama' => 'Sabun', 'harga' => 5000, 'harga2' => 4500, 'hpp' => 3000, 'stok' => 10,
        ]);

        $idJual = DB::table('jualtrx')->insertGetId([
            'nota' => 'N-JUAL-1', 'mbid' => 1, 'opr' => 'kasir', 'tpbyr' => 1, 'tgjual' => now(),
        ]);
        DB::table('jualdtl')->insert([
            ['idjual' => $idJual, 'kode' => 'A01', 'hpp' => 3000, 'harga' => 5000, 'qty' => 2],
            ['idjual' => $idJual, 'kode' => 'A01', 'hpp' => 3000, 'harga' => 5000, 'qty' => 3],
        ]);

        $idBeli = DB::table('belitrx')->insertGetId([
            'nota' => 'B-BELI-1', 'supp_id' => 'PT ABC', 'opr' => 'admin', 'tglbeli' => now(),
        ]);
        DB::table('belidtl')->insert([
            'idbeli' => $idBeli, 'kode' => 'A01', 'hpp' => 3000, 'harga' => 4000, 'qty' => 7,
        ]);
    }

    private function masuk(): void
    {
        $this->withSession(['USERNAME' => 'admin', 'TYPE' => 'admin']);
    }

    private function unduh(string $mode, array $query = [])
    {
        return $this->get('/laporan/'.$mode.'/export?'.http_build_query($query));
    }

    public function test_export_history_penjualan_ringkas(): void
    {
        $this->masuk();
        $res = $this->unduh('credit', ['ringkas' => 1]);

        $res->assertOk();
        $res->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->assertStringContainsString('History_Penjualan_Credit', $res->headers->get('Content-Disposition'));
        $res->assertSee('N-JUAL-1');
        $res->assertSee('BUDI');
        $res->assertSee('CREDIT');
        // 2 + 3 qty, 5 x 5000 = 25.000
        $res->assertSee('25.000');
    }

    public function test_export_history_pembelian_ringkas(): void
    {
        $this->masuk();
        $res = $this->unduh('pembelian', ['ringkas' => 1]);

        $res->assertOk();
        $this->assertStringContainsString('History_Pembelian', $res->headers->get('Content-Disposition'));
        $res->assertSee('B-BELI-1');
        $res->assertSee('PT ABC');
        $res->assertSee('TUNAI');
        $res->assertSee('28.000');
    }

    public function test_export_laporan_tetap_rinci_per_item(): void
    {
        $this->masuk();
        $res = $this->unduh('credit');

        $res->assertOk();
        $this->assertStringContainsString('Laporan_Penjualan_Credit', $res->headers->get('Content-Disposition'));
        // Rincian per item memuat HPP.
        $res->assertSee('3.000');
    }

    public function test_export_penjualan_credit_tidak_memuat_transaksi_cash(): void
    {
        DB::table('jualtrx')->insert([
            'nota' => 'N-CASH-9', 'mbid' => 1, 'opr' => 'kasir', 'tpbyr' => 2, 'tgjual' => now(),
        ]);

        $this->masuk();
        $res = $this->unduh('credit', ['ringkas' => 1]);

        $res->assertSee('N-JUAL-1');
        $res->assertDontSee('N-CASH-9');
    }

    public function test_export_history_menampilkan_nota_terbaru_di_baris_atas(): void
    {
        DB::table('jualtrx')->insert([
            'nota' => 'N-JUAL-BARU', 'mbid' => 1, 'opr' => 'kasir', 'tpbyr' => 1, 'tgjual' => now()->addMinute(),
        ]);
        DB::table('jualdtl')->insert([
            'idjual' => (int) DB::table('jualtrx')->where('nota', 'N-JUAL-BARU')->value('idjual'),
            'kode' => 'A01', 'hpp' => 3000, 'harga' => 5000, 'qty' => 1,
        ]);

        $this->masuk();
        $res = $this->unduh('credit', ['ringkas' => 1]);

        // Nota baru dibuat terakhir (id lebih besar) -> muncul sebelum nota lama.
        $posisiBaru = strpos($res->getContent(), 'N-JUAL-BARU');
        $posisiLama = strpos($res->getContent(), 'N-JUAL-1');
        $this->assertNotFalse($posisiBaru);
        $this->assertNotFalse($posisiLama);
        $this->assertLessThan($posisiLama, $posisiBaru);
    }
}
