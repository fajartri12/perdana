<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\SkemaPerdana;
use Tests\TestCase;

class MutasiStokTest extends TestCase
{
    use SkemaPerdana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatSkema();
        DB::table('produk')->insert([
            'kode' => 'A01', 'nama' => 'Sabun', 'harga' => 5000, 'harga2' => 4500, 'hpp' => 3000, 'stok' => 8,
        ]);

        DB::table('mutasistok')->insert([
            ['tanggal' => now()->subYears(3), 'kode' => 'A01', 'tipe' => 1, 'ket' => 'LAMA', 'masuk' => 0, 'keluar' => 1, 'sisa' => 99, 'opr' => 'x'],
            ['tanggal' => now(), 'kode' => 'A01', 'tipe' => 1, 'ket' => 'HARI INI', 'masuk' => 0, 'keluar' => 2, 'sisa' => 8, 'opr' => 'x'],
        ]);
    }

    private function masuk(): void
    {
        $this->withSession(['USERNAME' => 'kasir', 'TYPE' => 'admin']);
    }

    public function test_default_periode_hanya_menampilkan_data_hari_ini(): void
    {
        $this->masuk();

        $res = $this->get('/mutasi/stok');
        $res->assertOk();

        $rows = $res->viewData('mutasi');
        $this->assertSame(1, $rows->total());
        $this->assertSame('HARI INI', $rows->first()->ket);
    }

    public function test_filter_7_hari_menampilkan_data_lama_dan_baru(): void
    {
        $this->masuk();

        $res = $this->get('/mutasi/stok?awal='.now()->subYears(5)->toDateString().'&akhir='.now()->toDateString());
        $rows = $res->viewData('mutasi');

        $this->assertSame(2, $rows->total());
    }

    public function test_data_terbaru_berada_di_urutan_pertama(): void
    {
        $this->masuk();

        $res = $this->get('/mutasi/stok?awal='.now()->subYears(5)->toDateString().'&akhir='.now()->toDateString());
        $rows = $res->viewData('mutasi');

        $this->assertSame('HARI INI', $rows->first()->ket);
    }
}
