<?php

namespace Tests\Feature;

use App\Services\KeranjangService;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\SkemaPerdana;
use Tests\TestCase;

class PenjualanTest extends TestCase
{
    use SkemaPerdana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatSkema();

        DB::table('produk')->insert([
            ['kode' => 'A01', 'nama' => 'Sabun', 'harga' => 5000, 'harga2' => 4500, 'hpp' => 3000, 'stok' => 10],
            ['kode' => 'A02', 'nama' => 'Sikat', 'harga' => 2000, 'harga2' => 1800, 'hpp' => 1000, 'stok' => 5],
        ]);
    }

    /** Login kasir dengan keranjang bernota $nota yang dimilikinya. */
    private function sesiDenganKeranjang(string $nota, string $key = 'nota_jual_1'): void
    {
        $this->withSession([
            'USERNAME' => 'kasir', 'NAME' => 'Kasir', 'TYPE' => 'admin',
            $key => $nota,
            KeranjangService::keyPemilik($key) => 'kasir',
        ]);
    }

    private function isiKeranjang(string $nota, string $kode, float $qty, float $harga, float $hpp): void
    {
        DB::table('jualdtl_temp')->insert([
            'nota' => $nota, 'kode' => $kode, 'qty' => $qty, 'harga' => $harga, 'hpp' => $hpp,
        ]);
    }

    private function kirim(string $url, array $data = []): TestResponse
    {
        return $this->post($url, $data);
    }

    public function test_keranjang_aktif_mengunci_nota_pada_sesi(): void
    {
        $svc = app(KeranjangService::class);

        $nota = $svc->aktif('nota_jual_1', 'jualdtl_temp');
        $this->assertNotEmpty($nota);
        $this->assertSame($nota, $svc->aktif('nota_jual_1', 'jualdtl_temp'));
        $this->assertTrue($svc->milikSesi('nota_jual_1', $nota));
        $this->assertFalse($svc->milikSesi('nota_jual_1', 'nota-lain'));
    }

    public function test_keranjang_aktif_mengganti_nota_milik_sesi_lain(): void
    {
        $this->withSession(['USERNAME' => 'kasir', 'TYPE' => 'admin', 'nota_jual_1' => 'NOTA-LAMA', KeranjangService::keyPemilik('nota_jual_1') => 'sesi-lain']);
        $svc = app(KeranjangService::class);

        $nota = $svc->aktif('nota_jual_1', 'jualdtl_temp');
        $this->assertNotSame('NOTA-LAMA', $nota);
        $this->assertTrue($svc->milikSesi('nota_jual_1', $nota));
    }

    public function test_simpan_penjualan_kredit_mengurangi_stok_dan_menambah_piutang(): void
    {
        $nota = 'N-TEST-1';
        $this->isiKeranjang($nota, 'A01', 2, 5000, 3000);
        $this->isiKeranjang($nota, 'A02', 1, 2000, 1000);
        $this->sesiDenganKeranjang($nota);

        $res = $this->kirim('/penjualan/simpan', ['member_mode' => 'baru', 'nama_member' => 'bud i']);

        $res->assertRedirect(route('penjualan.index'));
        $res->assertSessionHasNoErrors();

        // Nama member ternormalisasi ke huruf besar.
        $member = DB::table('member')->where('nama', 'BUD I')->first();
        $this->assertNotNull($member);
        $this->assertSame(12000.0, (float) $member->utang);

        $this->assertSame(8.0, (float) DB::table('produk')->where('kode', 'A01')->value('stok'));
        $this->assertSame(4.0, (float) DB::table('produk')->where('kode', 'A02')->value('stok'));

        $this->assertSame(2, DB::table('jualdtl')->count());
        $this->assertSame(2, DB::table('mutasistok')->where('tipe', 1)->count());
        $this->assertSame(1, DB::table('mutasipiutang')->where('utang', 12000)->count());
        $this->assertSame(0, DB::table('jualdtl_temp')->where('nota', $nota)->count());
    }

    public function test_simpan_penjualan_tunai_tidak_menambah_piutang(): void
    {
        $nota = 'N-TEST-2';
        $this->isiKeranjang($nota, 'A02', 1, 1800, 1000);
        $this->sesiDenganKeranjang($nota, 'nota_jual_2');

        $this->kirim('/partai/simpan', ['member_mode' => 'baru', 'nama_member' => 'Toko X'])
            ->assertSessionHasNoErrors();

        $this->assertSame(0.0, (float) DB::table('member')->where('nama', 'TOKO X')->value('utang'));
        $this->assertSame(0, DB::table('mutasipiutang')->count());
    }

    public function test_simpan_ditolak_bila_stok_tidak_cukup(): void
    {
        $nota = 'N-TEST-3';
        $this->isiKeranjang($nota, 'A02', 99, 2000, 1000);
        $this->sesiDenganKeranjang($nota);

        $this->kirim('/penjualan/simpan', ['member_mode' => 'baru', 'nama_member' => 'CUKUP'])
            ->assertSessionHasErrors('items');

        $this->assertSame(0, DB::table('jualtrx')->count());
        $this->assertSame(5.0, (float) DB::table('produk')->where('kode', 'A02')->value('stok'));
        $this->assertSame(1, DB::table('jualdtl_temp')->where('nota', $nota)->count());
    }

    public function test_simpan_ditolak_bila_nota_bukan_milik_sesi(): void
    {
        $nota = 'N-ORANG-LAIN';
        $this->isiKeranjang($nota, 'A01', 1, 5000, 3000);
        $this->withSession([
            'USERNAME' => 'kasir', 'TYPE' => 'admin',
            'nota_jual_1' => $nota,
            KeranjangService::keyPemilik('nota_jual_1') => 'sesi-pemilik-lain',
        ]);

        $this->kirim('/penjualan/simpan', ['member_mode' => 'baru', 'nama_member' => 'PENYUSUP'])
            ->assertSessionHasErrors('items');

        $this->assertSame(0, DB::table('jualtrx')->count());
        $this->assertSame(10.0, (float) DB::table('produk')->where('kode', 'A01')->value('stok'));
    }

    public function test_add_item_menambah_qty_dan_menghitung_ulang_harga_partai(): void
    {
        $nota = 'N-PARTAI';
        $this->sesiDenganKeranjang($nota, 'nota_jual_2');

        $this->kirim('/partai/item', ['kode' => 'A01', 'qty' => 3])->assertSessionHasNoErrors();
        $this->kirim('/partai/item', ['kode' => 'A01', 'qty' => 2])->assertSessionHasNoErrors();

        $row = DB::table('jualdtl_temp')->where('nota', $nota)->where('kode', 'A01')->first();
        $this->assertSame(5.0, (float) $row->qty);
        $this->assertSame(4500.0, (float) $row->harga);
    }
}
