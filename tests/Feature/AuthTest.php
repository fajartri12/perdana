<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\SkemaPerdana;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use SkemaPerdana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatSkema();
    }

    public function test_login_md5_legacy_berhasil_dan_di_rehash(): void
    {
        DB::table('users')->insert([
            'username' => 'lama', 'password' => md5('rahasia'), 'name' => 'User Lama', 'type' => 'admin',
        ]);

        $res = $this->post('/login', ['username' => 'lama', 'password' => 'rahasia']);

        $res->assertRedirect(route('penjualan.index'));
        $this->assertSame('lama', session('USERNAME'));

        $hash = DB::table('users')->where('username', 'lama')->value('password_hash');
        $this->assertNotEmpty($hash);
        $this->assertTrue(Hash::check('rahasia', $hash));
    }

    public function test_login_bcrypt_berhasil(): void
    {
        DB::table('users')->insert([
            'username' => 'baru', 'password' => md5('salah'),
            'password_hash' => Hash::make('benar'), 'name' => 'User Baru', 'type' => 'admin',
        ]);

        $this->post('/login', ['username' => 'baru', 'password' => 'benar'])
            ->assertRedirect(route('penjualan.index'));

        $this->assertSame('baru', session('USERNAME'));
    }

    public function test_login_ditolak_bila_bcrypt_tidak_cocok(): void
    {
        DB::table('users')->insert([
            'username' => 'baru', 'password' => md5('benar'),
            'password_hash' => Hash::make('benar'), 'name' => 'User Baru', 'type' => 'admin',
        ]);

        $this->post('/login', ['username' => 'baru', 'password' => 'salah'])
            ->assertSessionHasErrors('login');

        $this->assertNull(session('USERNAME'));
    }

    public function test_password_salah_ditolak(): void
    {
        DB::table('users')->insert([
            'username' => 'lama', 'password' => md5('rahasia'), 'name' => 'User Lama', 'type' => 'admin',
        ]);

        $this->post('/login', ['username' => 'lama', 'password' => 'tebakan'])
            ->assertSessionHasErrors('login');

        $this->assertNull(session('USERNAME'));
    }

    public function test_kasir_tidak_boleh_akses_halaman_users(): void
    {
        $this->withSession(['USERNAME' => 'kasir', 'TYPE' => 'kasir'])
            ->get('/users')
            ->assertForbidden();
    }
}
