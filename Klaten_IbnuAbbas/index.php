<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require __DIR__.'/lib/App.php';
require __DIR__.'/lib/Kesantrian.php';
require __DIR__.'/lib/Tahfidz.php';
require __DIR__.'/lib/Akademik.php';
require __DIR__.'/lib/TataUsaha.php';

try {
    $rute = rute();

    if ($rute === '' || $rute === 'beranda') {
        kirim([
            'sukses' => true,
            'nama' => 'Klaten Ibnu Abbas',
            'masuk' => 'POST index.php?r=masuk dengan users dan password. Simpan token, kirim header Authorization: Bearer token.',
            'rute' => [
                'saya',
                'kesantrian/tahun-akademik',
                'kesantrian/pelanggaran',
                'kesantrian/pelanggaran/ubah',
                'kesantrian/pelanggaran/hapus',
                'kesantrian/kelas',
                'kesantrian/data-pelanggaran',
                'kesantrian/data-pelanggaran/detail',
                'kesantrian/input-pelanggaran',
                'kesantrian/santri',
                'kesantrian/kategori',
                'kesantrian/kategori/ubah',
                'kesantrian/kategori/hapus',
                'kesantrian/butir',
                'kesantrian/butir/ubah',
                'kesantrian/butir/hapus',
                'kesantrian/data-raport',
                'kesantrian/data-raport-tahfidz',
                'tahfidz/data',
                'tahfidz/simpan',
                'tahfidz/setoran-lama',
                'tahfidz/laporan',
                'akademik/data-raport',
                'akademik/santri',
                'tatausaha/sync-siswa/preview',
                'tatausaha/sync-siswa/daftar',
                'tatausaha/sync-siswa',
            ],
        ]);
    }

    if ($rute === 'masuk') {
        masuk();
    }

    $akun = akunDariToken();

    if ($rute === 'saya') {
        saya($akun);
    }

    if (str_starts_with($rute, 'kesantrian/')) {
        kesantrian($akun, $rute);
    }

    if (str_starts_with($rute, 'tahfidz/')) {
        tahfidz($akun, $rute);
    }

    if (str_starts_with($rute, 'akademik/')) {
        akademik($akun, $rute);
    }

    if (str_starts_with($rute, 'tatausaha/')) {
        tataUsaha($akun, $rute);
    }

    gagal(404, 'Rute tidak dikenal.');
} catch (PDOException) {
    gagal(503, 'Tidak dapat terhubung ke database.');
} catch (Throwable) {
    gagal(500, 'Permintaan gagal diproses.');
}
