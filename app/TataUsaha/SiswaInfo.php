<?php

namespace App\TataUsaha;

use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;

class SiswaInfo
{
    /**
     * Seluruh kolom scctcust (termasuk yang hanya untuk sync / programmer).
     *
     * @var array<string, string>
     */
    public const KOLOM = [
        'CUSTID' => 'ID',
        'NOCUST' => 'NIS',
        'NMCUST' => 'Nama',
        'NUM2ND' => 'Nomor pendaftaran',
        'STCUST' => 'Status',
        'CODE01' => 'Kode 01',
        'DESC01' => 'Uraian 01',
        'CODE02' => 'Unit',
        'DESC02' => 'Kelas',
        'CODE03' => 'Kode 03',
        'DESC03' => 'Kelompok',
        'CODE04' => 'Gender',
        'DESC04' => 'Tahun masuk',
        'CODE05' => 'Kode 05',
        'DESC05' => 'Alamat',
        'TOTPAY' => 'Total pembayaran',
        'GENUS' => 'Nama ortu',
    ];

    /**
     * Kolom yang ditampilkan ke admin (tanpa detail internal programmer).
     *
     * @var array<string, string>
     */
    public const KOLOM_ADMIN = [
        'NOCUST' => 'NIS',
        'NMCUST' => 'Nama',
        'NUM2ND' => 'Nomor pendaftaran',
        'STCUST' => 'Status',
        'CODE02' => 'Unit',
        'DESC02' => 'Kelas',
        'DESC03' => 'Kelompok',
        'CODE04' => 'Gender',
        'DESC04' => 'Tahun masuk',
        'DESC05' => 'Alamat',
        'GENUS' => 'Nama ortu',
        'updated_sync' => 'Updated Sync',
    ];

    public static function teks(string $kolom, mixed $nilai): string
    {
        if ($kolom === 'STCUST') {
            return self::status($nilai);
        }

        if ($kolom === 'CODE02') {
            return self::unit($nilai);
        }

        if ($kolom === 'updated_sync') {
            return self::updatedSync($nilai);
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

    public static function updatedSync(mixed $nilai): string
    {
        if ($nilai === null || trim((string) $nilai) === '') {
            return '-';
        }

        try {
            return Carbon::parse($nilai)->timezone(config('app.timezone'))->format('d/m/Y H:i');
        } catch (InvalidFormatException) {
            return '-';
        }
    }
}
