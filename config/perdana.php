<?php

return [

    // Label kategori produk. Nilai mengikuti kolom produk.kategori di database lama.
    'kategori' => [
        1 => 'Perdana',
        2 => 'Gesek',
        3 => 'Kupon',
        4 => 'Masker',
    ],

    // Hanya user ini yang boleh mengubah hpp/harga/harga2 produk.
    // Aturan ini disalin dari viewdata.php (view_dtprd).
    'privileged_users' => ['leny', 'amir', 'ayni'],

    'per_page' => 20,
];
