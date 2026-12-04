<?php

/**
 * Konversi tabel transaksi MyISAM -> InnoDB supaya DB::transaction bisa rollback.
 * Jalankan sekali: php scripts/konversi_innodb.php
 */

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$dir = $root.'/storage/backup';
if (! is_dir($dir)) {
    mkdir($dir, 0775, true);
}

$file = $dir.'/perdana_'.date('Ymd_His').'.sql';
$dump = "-- Backup Perdana sebelum konversi InnoDB\n";

foreach (DB::select('SHOW FULL TABLES') as $row) {
    $arr = (array) $row;
    $table = array_values($arr)[0];
    if (array_values($arr)[1] !== 'BASE TABLE') {
        continue;
    }

    $create = (array) DB::selectOne('SHOW CREATE TABLE `'.$table.'`');
    $dump .= "\nDROP TABLE IF EXISTS `$table`;\n".array_values($create)[1].";\n";

    foreach (DB::table($table)->cursor() as $r) {
        $vals = array_map(fn ($v) => $v === null ? 'NULL' : DB::getPdo()->quote((string) $v), (array) $r);
        $dump .= 'INSERT INTO `'.$table.'` VALUES ('.implode(',', $vals).");\n";
    }
}

file_put_contents($file, $dump);
echo "Backup: $file\n";

foreach (DB::select('SHOW TABLE STATUS') as $t) {
    if (strcasecmp($t->Engine, 'InnoDB') === 0) {
        continue;
    }
    DB::statement('ALTER TABLE `'.$t->Name.'` ENGINE=InnoDB');
    echo "InnoDB: {$t->Name}\n";
}

echo "\nSelesai.\n";
