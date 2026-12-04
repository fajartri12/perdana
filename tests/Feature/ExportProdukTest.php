<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\SkemaPerdana;
use Tests\TestCase;

class ExportProdukTest extends TestCase
{
    use SkemaPerdana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatSkema();

        $this->withSession(['USERNAME' => 'admin', 'TYPE' => 'admin']);

        DB::table('produk')->insert([
            'kode' => 'A01', 'nama' => 'Sabun', 'desk' => 'Sabun mandi',
            'hpp' => 3000, 'harga' => 5000, 'harga2' => 4500, 'stok' => 10, 'kategori' => 1,
        ]);
        DB::table('produk')->insert([
            'kode' => 'B02', 'nama' => 'Sampo', 'desk' => '',
            'hpp' => 2000, 'harga' => 4000, 'harga2' => 3500, 'stok' => 5, 'kategori' => 2,
        ]);
        DB::table('produk')->insert([
            'kode' => 'C03', 'nama' => 'Sembunyi', 'desk' => '',
            'hpp' => 1000, 'harga' => 2000, 'harga2' => 1500, 'stok' => 3, 'kategori' => 1, 'tampil' => 2,
        ]);
    }

    public function test_export_memuat_semua_produk_yang_tampil(): void
    {
        $res = $this->get('/produk/export');

        $res->assertOk();
        $res->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->assertStringContainsString('Data_Produk', $res->headers->get('Content-Disposition'));
        $res->assertSee('A01');
        $res->assertSee('Sabun');
        $res->assertSee('B02');
        // Produk tersembunyi tidak ikut.
        $res->assertDontSee('Sembunyi');
    }

    public function test_export_ikut_kata_kunci(): void
    {
        $res = $this->get('/produk/export?keyword=Sampo');

        $res->assertOk();
        $res->assertSee('B02');
        $res->assertDontSee('Sabun');
    }

    public function test_export_menghitung_total_nilai(): void
    {
        $res = $this->get('/produk/export');

        // A01: 10 x 5000 = 50.000; B02: 5 x 4000 = 20.000 -> 70.000
        $res->assertSee('70.000');
    }
}
