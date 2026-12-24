<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;

/**
 * Validasi token Cloudflare Turnstile (siteverify).
 *
 * Dipasangkan dengan rule `required` saat Turnstile aktif agar field yang
 * tidak dikirim juga ditolak (mencegah bypass dengan menghapus field).
 */
class Turnstile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $siteKey = (string) config('services.turnstile.site_key', '');
        $secret = (string) config('services.turnstile.secret_key', '');

        // Turnstile tidak aktif: biarkan validasi lolos (mis. di lokal/test).
        if (! config('services.turnstile.enabled') || $siteKey === '' || $secret === '') {
            return;
        }

        if (! is_string($value) || trim($value) === '') {
            $fail('Verifikasi keamanan belum diselesaikan. Silakan centang kotak Turnstile.');

            return;
        }

        try {
            $response = Http::asForm()->timeout(10)->post(
                'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                [
                    'secret' => $secret,
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]
            );
        } catch (\Throwable) {
            $fail('Verifikasi keamanan sedang tidak tersedia. Silakan coba lagi.');

            return;
        }

        if (! $response->successful() || $response->json('success') !== true) {
            $fail('Verifikasi keamanan gagal. Silakan coba lagi.');
        }
    }
}
