<?php

namespace App\TataUsaha;

class SiswaInfo
{
    /**
     * @var array<string, string>
     */
    public const KOLOM = [
        'CUSTID' => 'ID',
        'NOCUST' => 'NIS',
        'NMCUST' => 'Nama',
        'NUM2ND' => 'Nomor kedua',
        'STCUST' => 'Status',
        'CODE01' => 'Kode 01',
        'DESC01' => 'Uraian 01',
        'CODE02' => 'Unit',
        'DESC02' => 'Kelas',
        'CODE03' => 'Kode 03',
        'DESC03' => 'Kelompok',
        'CODE04' => 'Kode 04',
        'DESC04' => 'Uraian 04',
        'CODE05' => 'Kode 05',
        'DESC05' => 'Uraian 05',
        'TOTPAY' => 'Total pembayaran',
        'GENUS' => 'Genus',
    ];

    public static function teks(string $kolom, mixed $nilai): string
    {
        if ($kolom === 'STCUST') {
            return self::status($nilai);
        }

        if ($kolom === 'CODE02') {
            return self::unit($nilai);
        }

        $teks = trim((string) $nilai);

        return $teks === '' ? '-' : $teks;
    }

    public static function status(mixed $nilai): string
    {
        return match (trim((string) $nilai)) {
            '1' => 'Aktif',
            '0' => 'Nonaktif',
            default => '-',
        };
    }

    public static function unit(mixed $nilai): string
    {
        $teks = trim((string) $nilai);

        if ($teks === '') {
            return '-';
        }

        if (strcasecmp($teks, 'TDK TERPAKAI') === 0) {
            return 'Tidak terpakai';
        }

        return $teks;
    }
}
