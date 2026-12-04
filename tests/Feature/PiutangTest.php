<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\SkemaPerdana;
use Tests\TestCase;

class PiutangTest extends TestCase
{
    use SkemaPerdana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatSkema();
        DB::table('member')->insert(['nama' => 'BUDI', 'utang' => 5000, 'status' => 1]);
    }

    public function test_bayar_piutang_mengurangi_utang_dan_mencatat_mutasi(): void
    {
        $res = $this->withSession(['USERNAME' => 'admin', 'TYPE' => 'admin'])
            ->post('/piutang/bayar', ['mbid' => 1, 'jmlbyr' => 2000, 'via' => 'tunai', 'ket' => '']);

        $res->assertRedirect(route('piutang.index'));
        $res->assertSessionHasNoErrors();

        $this->assertSame(3000.0, (float) DB::table('member')->where('mbid', 1)->value('utang'));

        $mutasi = DB::table('mutasipiutang')->first();
        $this->assertSame(2000.0, (float) $mutasi->bayar);
        $this->assertSame(3000.0, (float) $mutasi->sisa);
    }

    public function test_bayar_melebihi_utang_ditolak(): void
    {
        $this->withSession(['USERNAME' => 'admin', 'TYPE' => 'admin'])
            ->post('/piutang/bayar', ['mbid' => 1, 'jmlbyr' => 9000, 'via' => 'tunai'])
            ->assertSessionHasErrors('jmlbyr');

        $this->assertSame(5000.0, (float) DB::table('member')->where('mbid', 1)->value('utang'));
        $this->assertSame(0, DB::table('mutasipiutang')->count());
    }
}
