<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PerdanaHelper
{
    public static function generateNota(): string
    {
        $charset = '23456789ABCDEFGHJKMNPQRSTVWXYZ';
        $rand = '';
        $len = strlen($charset);
        for ($i = 0; $i < 6; $i++) {
            $rand .= $charset[random_int(0, $len - 1)];
        }

        return date('Ydm-H').$rand;
    }

    public static function defaultDateRange(): array
    {
        $minDates = array_filter([
            DB::table('jualtrx')->min('tgjual'),
            DB::table('belitrx')->min('tglbeli'),
            DB::table('mutasistok')->min('tanggal'),
            DB::table('mutasipiutang')->min('tanggal'),
        ]);

        $min = ! empty($minDates) ? min($minDates) : now()->subMonth()->toDateTimeString();
        $tglAwal = Carbon::parse($min)->format('d-m-Y');
        $tglAkhir = date('d-m-Y');

        return [$tglAwal, $tglAkhir];
    }

    public static function parseDate(string $d, bool $endOfDay = false): Carbon
    {
        $d = trim($d);
        try {
            $c = Carbon::createFromFormat('d-m-Y', $d);
        } catch (\Throwable) {
            try {
                $c = Carbon::parse($d);
            } catch (\Throwable) {
                $c = now();
            }
        }

        return $endOfDay ? $c->endOfDay() : $c->startOfDay();
    }
}
