<?php

namespace App\Support;

final class Angka
{
    // Ribuan bertitik seperti number_format($n, 0, '', '.') di sistem lama.
    public static function rupiah(float|int|string|null $nilai): string
    {
        return number_format((float) $nilai, 0, '', '.');
    }
}
