<?php

namespace App\Services;

use App\Support\PerdanaHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Siklus hidup keranjang sementara (tabel *_temp).
 *
 * Baris temp tidak punya kolom pemilik, jadi keranjang dikunci pada nomor nota
 * di session. Pemilik nota disimpan di key sejajar ({$sessionKey}_pemilik) dan
 * memakai username login, supaya id sesi yang berubah (regenerasi) tidak
 * membuat keranjang sendiri dianggap asing.
 */
class KeranjangService
{
    public static function keyPemilik(string $sessionKey): string
    {
        return $sessionKey.'_pemilik';
    }

    /**
     * Nomor nota aktif untuk $sessionKey. Nota sesi dipertahankan walaupun
     * keranjang masih kosong, dan diganti bila belum ada / milik pengguna lain.
     */
    public function aktif(string $sessionKey, string $tabel, string $kolomNota = 'nota'): string
    {
        $nota = (string) session()->get($sessionKey, '');

        if (session()->get(self::keyPemilik($sessionKey)) !== $this->pemilik()) {
            $nota = $this->notaUnik($tabel, $kolomNota);
            session()->put($sessionKey, $nota);
            session()->put(self::keyPemilik($sessionKey), $this->pemilik());
        }

        return $nota;
    }

    /** Pengguna sesi ini masih pemilik keranjang bernota $nota? */
    public function milikSesi(string $sessionKey, string $nota): bool
    {
        if ($nota === '' || (string) session()->get($sessionKey, '') !== $nota) {
            return false;
        }

        return session()->get(self::keyPemilik($sessionKey)) === $this->pemilik();
    }

    private function pemilik(): string
    {
        return (string) Session::get('USERNAME', '');
    }

    private function notaUnik(string $tabel, string $kolomNota): string
    {
        do {
            $nota = PerdanaHelper::generateNota();
        } while (DB::table($tabel)->where($kolomNota, $nota)->exists());

        return $nota;
    }
}
