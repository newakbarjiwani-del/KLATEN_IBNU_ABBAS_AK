<?php

declare(strict_types=1);

return [
    'database' => [
        'host' => '103.23.103.39',
        'port' => 3306,
        'name' => 'klaten_ibnu_abbas_akademik',
        'user' => 'root',
        'password' => '',
    ],
    // Sumber master siswa (scctcust) — diisi di config.php, jangan di-commit.
    'sumber_siswa' => [
        'host' => '10.99.23.18',
        'port' => 3306,
        'name' => 'klaten_ibnuabbas',
        'user' => 'root',
        'password' => '',
    ],
    'token_rahasia' => 'ganti-dengan-teks-acak-yang-panjang',
    'token_jam' => 8,
];
