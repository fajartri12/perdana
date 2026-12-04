<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\SkemaPerdana;
use Tests\TestCase;

class HapusItemTest extends TestCase
{
    use SkemaPerdana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatSkema();
        DB::table('produk')->insert([
            'kode' => '1704190003', 'nama' => 'Barang', 'harga' => 1000, 'harga2' => 900, 'hpp' => 500, 'stok' => 10,
        ]);
    }

    public function test_hapus_item_dengan_kode_numerik(): void
    {
        $nota = 'N-HAPUS';
        DB::table('jualdtl_temp')->insert([
            'nota' => $nota, 'kode' => '1704190003', 'qty' => 1, 'harga' => 1000, 'hpp' => 500,
        ]);

        $this->withOutExceptionHandling();
        $this->withSession([
            'USERNAME' => 'kasir', 'TYPE' => 'admin',
            'nota_jual_1' => $nota, 'nota_jual_1_pemilik' => 'kasir',
        ])->delete('/penjualan/item/1704190003')
            ->assertRedirect(route('penjualan.index'));

        $this->assertSame(0, DB::table('jualdtl_temp')->where('nota', $nota)->count());
    }

    public function test_hapus_item_partai(): void
    {
        $nota = 'N-HAPUS2';
        DB::table('jualdtl_temp')->insert([
            'nota' => $nota, 'kode' => '1704190003', 'qty' => 1, 'harga' => 1000, 'hpp' => 500,
        ]);

        $this->withSession([
            'USERNAME' => 'kasir', 'TYPE' => 'admin',
            'nota_jual_2' => $nota, 'nota_jual_2_pemilik' => 'kasir',
        ])->delete('/partai/item/1704190003')
            ->assertRedirect(route('partai.index'));

        $this->assertSame(0, DB::table('jualdtl_temp')->where('nota', $nota)->count());
    }
}
