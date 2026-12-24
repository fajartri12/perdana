<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\SkemaPerdana;
use Tests\TestCase;

class TurnstileTest extends TestCase
{
    use SkemaPerdana;

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatSkema();

        DB::table('users')->insert([
            'username' => 'kasir', 'password' => md5('rahasia'), 'name' => 'Kasir', 'type' => 'kasir',
        ]);
    }

    private function aktifkanTurnstile(): void
    {
        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'site-key-uji',
            'services.turnstile.secret_key' => 'secret-key-uji',
        ]);
    }

    public function test_login_berhasil_saat_token_valid(): void
    {
        $this->aktifkanTurnstile();

        Http::fake([
            self::VERIFY_URL => Http::response(['success' => true]),
        ]);

        $this->post('/login', [
            'username' => 'kasir',
            'password' => 'rahasia',
            'cf-turnstile-response' => 'token-valid',
        ])->assertRedirect(route('penjualan.index'));

        $this->assertSame('kasir', session('USERNAME'));
        Http::assertSent(fn ($request) => $request->url() === self::VERIFY_URL
            && $request['response'] === 'token-valid'
            && $request['secret'] === 'secret-key-uji');
    }

    public function test_login_ditolak_saat_token_tidak_valid(): void
    {
        $this->aktifkanTurnstile();

        Http::fake([
            self::VERIFY_URL => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']]),
        ]);

        $this->post('/login', [
            'username' => 'kasir',
            'password' => 'rahasia',
            'cf-turnstile-response' => 'token-palsu',
        ])->assertSessionHasErrors('cf-turnstile-response');

        $this->assertNull(session('USERNAME'));
    }

    public function test_login_ditolak_saat_token_tidak_dikirim(): void
    {
        $this->aktifkanTurnstile();

        Http::fake();

        $this->post('/login', ['username' => 'kasir', 'password' => 'rahasia'])
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertNull(session('USERNAME'));
        Http::assertNothingSent();
    }

    public function test_tanpa_turnstile_login_tetap_berjalan(): void
    {
        // Default config: TURNSTILE_ENABLED=false.
        Http::fake();

        $this->post('/login', ['username' => 'kasir', 'password' => 'rahasia'])
            ->assertRedirect(route('penjualan.index'));

        Http::assertNothingSent();
    }

    public function test_widget_turnstile_tampil_di_halaman_login_saat_aktif(): void
    {
        $this->aktifkanTurnstile();

        $this->get('/login')
            ->assertSee('class="cf-turnstile"', false)
            ->assertSee('data-sitekey="site-key-uji"', false)
            ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
    }

    public function test_widget_turnstile_tidak_tampil_saat_nonaktif(): void
    {
        $this->get('/login')
            ->assertDontSee('cf-turnstile', false)
            ->assertDontSee('challenges.cloudflare.com/turnstile', false);
    }
}
