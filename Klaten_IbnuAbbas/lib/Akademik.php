<?php

declare(strict_types=1);

function akademik(array $akun, string $rute): void
{
    wajib($akun, 'admaka');

    match ($rute) {
        'akademik/data-raport' => dataRaportBerkas('akademik_rapot'),
        'akademik/santri' => cariSantri(),
        default => gagal(404, 'Rute akademik tidak dikenal.'),
    };
}
