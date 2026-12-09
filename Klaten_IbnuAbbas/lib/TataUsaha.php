<?php

declare(strict_types=1);

const KOLOM_SCCTCUST = [
    'CUSTID',
    'NOCUST',
    'NMCUST',
    'NUM2ND',
    'STCUST',
    'CODE01',
    'DESC01',
    'CODE02',
    'DESC02',
    'CODE03',
    'DESC03',
    'CODE04',
    'DESC04',
    'CODE05',
    'DESC05',
    'TOTPAY',
    'GENUS',
];

const SYNC_PER_HALAMAN = 50;
const SYNC_BATCH = 100;

function tataUsaha(array $akun, string $rute): void
{
    wajib($akun, 'admtu');

    match ($rute) {
        'tatausaha/sync-siswa/preview' => previewSyncSiswa(),
        'tatausaha/sync-siswa/daftar' => daftarSyncSiswa(),
        'tatausaha/sync-siswa' => syncSiswa(),
        default => gagal(404, 'Rute tata usaha tidak dikenal.'),
    };
}

function dbSumberSiswa(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $database = konfigurasi()['sumber_siswa'] ?? null;

    if (! is_array($database)) {
        gagal(503, 'Konfigurasi sumber siswa belum diisi di config.php.');
    }

    $host = trim((string) ($database['host'] ?? ''));
    $name = trim((string) ($database['name'] ?? ''));
    $user = trim((string) ($database['user'] ?? ''));

    if ($host === '' || $name === '' || $user === '') {
        gagal(503, 'Host, nama database, dan user sumber siswa wajib diisi.');
    }

    try {
        $pdo = new PDO(
            sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $host,
                (int) ($database['port'] ?? 3306),
                $name,
            ),
            $user,
            (string) ($database['password'] ?? ''),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 10,
            ],
        );
    } catch (PDOException) {
        gagal(503, 'Tidak dapat terhubung ke database sumber siswa.');
    }

    return $pdo;
}

/**
 * @return list<array<string, mixed>>
 */
function bacaScctcustSumber(): array
{
    $sumber = dbSumberSiswa();
    $daftarKolom = implode(', ', KOLOM_SCCTCUST);

    try {
        $baris = $sumber->query('select '.$daftarKolom.' from scctcust')->fetchAll();
    } catch (PDOException) {
        gagal(503, 'Gagal membaca tabel scctcust di database sumber.');
    }

    return is_array($baris) ? $baris : [];
}

/**
 * @return array<int, array<string, mixed>>
 */
function indeksScctcustLokal(): array
{
    $daftarKolom = implode(', ', KOLOM_SCCTCUST);

    try {
        $baris = db()->query('select '.$daftarKolom.' from scctcust')->fetchAll();
    } catch (PDOException) {
        gagal(503, 'Gagal membaca tabel scctcust di database akademik.');
    }

    $indeks = [];

    foreach (is_array($baris) ? $baris : [] as $item) {
        if (! is_array($item)) {
            continue;
        }

        $custid = (int) ($item['CUSTID'] ?? 0);

        if ($custid > 0) {
            $indeks[$custid] = $item;
        }
    }

    return $indeks;
}

function nilaiSiswaSama(mixed $a, mixed $b): bool
{
    $a = $a === null ? '' : trim((string) $a);
    $b = $b === null ? '' : trim((string) $b);

    return $a === $b;
}

/**
 * @param  array<string, mixed>  $baris
 */
function tandaSiswa(array $baris): string
{
    $bagian = [];

    foreach (KOLOM_SCCTCUST as $kolom) {
        if ($kolom === 'CUSTID') {
            continue;
        }

        $bagian[] = trim((string) ($baris[$kolom] ?? ''));
    }

    return implode("\0", $bagian);
}

/**
 * @param  array<string, mixed>  $sumber
 * @param  array<string, mixed>  $lokal
 * @return list<array{kolom: string, lama: string, baru: string}>
 */
function bedaKolomSiswa(array $sumber, array $lokal): array
{
    $beda = [];

    foreach (KOLOM_SCCTCUST as $kolom) {
        if ($kolom === 'CUSTID') {
            continue;
        }

        $lama = $lokal[$kolom] ?? null;
        $baru = $sumber[$kolom] ?? null;

        if (nilaiSiswaSama($lama, $baru)) {
            continue;
        }

        $beda[] = [
            'kolom' => $kolom,
            'lama' => $lama === null ? '' : trim((string) $lama),
            'baru' => $baru === null ? '' : trim((string) $baru),
        ];
    }

    return $beda;
}

/**
 * @param  array<string, mixed>  $baris
 * @return array<string, int|string>
 */
function lengkapBarisSiswa(array $baris): array
{
    $lengkap = [];

    foreach (KOLOM_SCCTCUST as $kolom) {
        if ($kolom === 'CUSTID') {
            $lengkap[$kolom] = (int) ($baris[$kolom] ?? 0);
            continue;
        }

        $nilai = $baris[$kolom] ?? null;
        $lengkap[$kolom] = $nilai === null ? '' : trim((string) $nilai);
    }

    return $lengkap;
}

/**
 * @param  list<array<string, mixed>>  $sumber
 * @param  array<int, array<string, mixed>>  $lokal
 * @return array{
 *   dibaca: int,
 *   baru: int,
 *   berubah: int,
 *   sama: int,
 *   hanya_lokal: int,
 *   data_baru: list<array<string, mixed>>,
 *   data_berubah: list<array<string, mixed>>,
 *   data_sama: list<array<string, mixed>>,
 *   data_hanya_lokal: list<array<string, mixed>>
 * }
 */
function bandingkanScctcust(array $sumber, array $lokal): array
{
    $baru = [];
    $berubah = [];
    $sama = [];
    $terlihat = [];

    foreach ($sumber as $item) {
        if (! is_array($item)) {
            continue;
        }

        $custid = (int) ($item['CUSTID'] ?? 0);

        if ($custid < 1) {
            continue;
        }

        $terlihat[$custid] = true;

        if (! array_key_exists($custid, $lokal)) {
            $baru[] = lengkapBarisSiswa($item);
            continue;
        }

        if (tandaSiswa($item) === tandaSiswa($lokal[$custid])) {
            $sama[] = lengkapBarisSiswa($item);
            continue;
        }

        $berubah[] = lengkapBarisSiswa($item) + [
            'perubahan' => bedaKolomSiswa($item, $lokal[$custid]),
        ];
    }

    $hanyaLokal = [];

    foreach ($lokal as $custid => $item) {
        if (isset($terlihat[$custid])) {
            continue;
        }

        $hanyaLokal[] = lengkapBarisSiswa($item);
    }

    return [
        'dibaca' => count($baru) + count($berubah) + count($sama),
        'baru' => count($baru),
        'berubah' => count($berubah),
        'sama' => count($sama),
        'hanya_lokal' => count($hanyaLokal),
        'data_baru' => $baru,
        'data_berubah' => $berubah,
        'data_sama' => $sama,
        'data_hanya_lokal' => $hanyaLokal,
    ];
}

/**
 * @param  list<array<string, mixed>>  $baris
 * @return array{data: list<array<string, mixed>>, total: int, halaman: int, jumlah: int, total_halaman: int}
 */
function potongHalamanSync(array $baris, int $halaman, int $jumlah): array
{
    $total = count($baris);
    $jumlah = max(1, min(200, $jumlah));
    $totalHalaman = max(1, (int) ceil($total / $jumlah));
    $halaman = max(1, min($halaman, $totalHalaman));
    $lewati = ($halaman - 1) * $jumlah;

    return [
        'data' => array_values(array_slice($baris, $lewati, $jumlah)),
        'total' => $total,
        'halaman' => $halaman,
        'jumlah' => $jumlah,
        'total_halaman' => $totalHalaman,
    ];
}

function previewSyncSiswa(): never
{
    if (! in_array(metode(), ['GET', 'POST'], true)) {
        gagal(405, 'Preview sync memakai GET atau POST.');
    }

    @set_time_limit(180);

    $banding = bandingkanScctcust(bacaScctcustSumber(), indeksScctcustLokal());
    $jumlah = SYNC_PER_HALAMAN;
    $sama = potongHalamanSync($banding['data_sama'], 1, $jumlah);
    $lokal = potongHalamanSync($banding['data_hanya_lokal'], 1, $jumlah);

    kirim([
        'sukses' => true,
        'dibaca' => $banding['dibaca'],
        'baru' => $banding['baru'],
        'berubah' => $banding['berubah'],
        'sama' => $banding['sama'],
        'hanya_lokal' => $banding['hanya_lokal'],
        'per_halaman' => $jumlah,
        // Baru/berubah biasanya sedikit: kirim lengkap.
        'data_baru' => $banding['data_baru'],
        'data_berubah' => $banding['data_berubah'],
        // Sama/hanya lokal: halaman pertama saja (semua kolom).
        'data_sama' => $sama['data'],
        'data_hanya_lokal' => $lokal['data'],
        'sama_halaman' => $sama['halaman'],
        'sama_total_halaman' => $sama['total_halaman'],
        'hanya_lokal_halaman' => $lokal['halaman'],
        'hanya_lokal_total_halaman' => $lokal['total_halaman'],
    ]);
}

function daftarSyncSiswa(): never
{
    if (! in_array(metode(), ['GET', 'POST'], true)) {
        gagal(405, 'Daftar sync memakai GET atau POST.');
    }

    @set_time_limit(180);

    $jenis = teks(ambil('jenis'), 20);
    $halaman = angka(ambil('halaman', 1), 1, 100000);
    $jumlah = angka(ambil('jumlah', SYNC_PER_HALAMAN), 1, 200);

    if (! in_array($jenis, ['sama', 'hanya_lokal'], true)) {
        gagal(422, 'Jenis daftar sync tidak valid.');
    }

    $banding = bandingkanScctcust(bacaScctcustSumber(), indeksScctcustLokal());
    $sama = potongHalamanSync(
        $banding['data_sama'],
        $jenis === 'sama' ? $halaman : 1,
        $jumlah,
    );
    $lokal = potongHalamanSync(
        $banding['data_hanya_lokal'],
        $jenis === 'hanya_lokal' ? $halaman : 1,
        $jumlah,
    );

    kirim([
        'sukses' => true,
        'jenis' => $jenis,
        'dibaca' => $banding['dibaca'],
        'baru' => $banding['baru'],
        'berubah' => $banding['berubah'],
        'sama' => $banding['sama'],
        'hanya_lokal' => $banding['hanya_lokal'],
        'per_halaman' => $jumlah,
        'data_baru' => $banding['data_baru'],
        'data_berubah' => $banding['data_berubah'],
        'data_sama' => $sama['data'],
        'data_hanya_lokal' => $lokal['data'],
        'sama_halaman' => $sama['halaman'],
        'sama_total_halaman' => $sama['total_halaman'],
        'hanya_lokal_halaman' => $lokal['halaman'],
        'hanya_lokal_total_halaman' => $lokal['total_halaman'],
    ]);
}

function syncSiswa(): never
{
    if (metode() !== 'POST') {
        gagal(405, 'Sinkronisasi memakai POST.');
    }

    @set_time_limit(180);

    $sumber = bacaScctcustSumber();
    $lokal = indeksScctcustLokal();
    $ditambah = 0;
    $diperbarui = 0;
    $sama = 0;
    $daftarKolom = implode(', ', KOLOM_SCCTCUST).', updated_sync';
    $setUpdate = [];

    foreach (KOLOM_SCCTCUST as $kolom) {
        if ($kolom === 'CUSTID') {
            continue;
        }

        $setUpdate[] = $kolom.' = values('.$kolom.')';
    }

    $setUpdate[] = 'updated_sync = NOW()';
    $updateSql = implode(', ', $setUpdate);
    $batch = [];

    $flush = function () use (&$batch, $daftarKolom, $updateSql): void {
        if ($batch === []) {
            return;
        }

        $jumlahKolom = count(KOLOM_SCCTCUST);
        $satu = '('.implode(', ', array_fill(0, $jumlahKolom, '?')).', NOW())';
        $sql = 'insert into scctcust ('.$daftarKolom.') values '
            .implode(', ', array_fill(0, count($batch) / $jumlahKolom, $satu))
            .' on duplicate key update '.$updateSql;
        db()->prepare($sql)->execute($batch);
        $batch = [];
    };

    db()->beginTransaction();

    try {
        foreach ($sumber as $item) {
            if (! is_array($item)) {
                continue;
            }

            $custid = (int) ($item['CUSTID'] ?? 0);

            if ($custid < 1) {
                continue;
            }

            if (! array_key_exists($custid, $lokal)) {
                $ditambah++;
            } elseif (tandaSiswa($item) === tandaSiswa($lokal[$custid])) {
                $sama++;

                continue;
            } else {
                $diperbarui++;
            }

            foreach (KOLOM_SCCTCUST as $kolom) {
                $batch[] = $item[$kolom] ?? null;
            }

            if (count($batch) >= SYNC_BATCH * count(KOLOM_SCCTCUST)) {
                $flush();
            }
        }

        $flush();
        db()->commit();
    } catch (PDOException) {
        db()->rollBack();
        gagal(503, 'Gagal menyimpan data siswa ke database akademik.');
    }

    $idSumber = [];

    foreach ($sumber as $baris) {
        if (! is_array($baris)) {
            continue;
        }

        $id = (int) ($baris['CUSTID'] ?? 0);

        if ($id > 0) {
            $idSumber[$id] = true;
        }
    }

    $hanyaLokal = 0;

    foreach ($lokal as $custid => $item) {
        if (! isset($idSumber[$custid])) {
            $hanyaLokal++;
        }
    }

    kirim([
        'sukses' => true,
        'dibaca' => $ditambah + $diperbarui + $sama,
        'ditambah' => $ditambah,
        'diperbarui' => $diperbarui,
        'sama' => $sama,
        'hanya_lokal' => $hanyaLokal,
    ]);
}
