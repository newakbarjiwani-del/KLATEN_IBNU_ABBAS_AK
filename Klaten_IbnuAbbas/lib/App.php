<?php

declare(strict_types=1);

const AKSES = [
    1 => ['kel' => 'admkes', 'nama' => 'Kesantrian'],
    2 => ['kel' => 'admtah', 'nama' => 'Tahfidz'],
    3 => ['kel' => 'admaka', 'nama' => 'Raport Akademik'],
    4 => ['kel' => 'admtu', 'nama' => 'Tata Usaha'],
];

const UNIT = ['KUTTAB', 'KMI', 'SMP', 'SMA', "MA'HAD ALY"];

function konfigurasi(): array
{
    static $config = null;

    if ($config === null) {
        $path = dirname(__DIR__).'/config.php';

        if (! is_file($path)) {
            gagal(500, 'Salin config.sample.php menjadi config.php, lalu isi koneksi database.');
        }

        $config = require $path;
    }

    return $config;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $database = konfigurasi()['database'];
    $pdo = new PDO(
        sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $database['host'],
            (int) $database['port'],
            $database['name'],
        ),
        (string) $database['user'],
        (string) $database['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ],
    );

    return $pdo;
}

function kirim(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);

    exit;
}

function gagal(int $status, string $pesan): never
{
    kirim(['sukses' => false, 'pesan' => $pesan], $status);
}

function rute(): string
{
    $rute = trim((string) ($_GET['r'] ?? ''), '/');

    if ($rute === '') {
        $path = (string) ($_SERVER['PATH_INFO'] ?? '');
        $rute = trim($path, '/');
    }

    return $rute;
}

function metode(): string
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

function masukan(): array
{
    static $data = null;

    if ($data !== null) {
        return $data;
    }

    $json = json_decode((string) file_get_contents('php://input'), true);
    $data = is_array($json) ? $json : [];

    foreach ($_POST as $kunci => $nilai) {
        if (! array_key_exists($kunci, $data)) {
            $data[$kunci] = $nilai;
        }
    }

    return $data;
}

function ambil(string $kunci, mixed $bawaan = ''): mixed
{
    $data = masukan();

    if (array_key_exists($kunci, $data)) {
        return $data[$kunci];
    }

    return $_GET[$kunci] ?? $bawaan;
}

function teks(mixed $nilai, int $batas): string
{
    $nilai = trim((string) $nilai);

    if (mb_strlen($nilai) > $batas) {
        return mb_substr($nilai, 0, $batas);
    }

    return $nilai;
}

function angka(mixed $nilai, int $minimal, int $maksimal): int
{
    $angka = (int) $nilai;

    return max($minimal, min($maksimal, $angka));
}

function seperti(string $nilai): string
{
    return '%'.addcslashes($nilai, '%_\\').'%';
}

function halaman(): array
{
    $halaman = angka(ambil('halaman', 1), 1, 100000);
    $jumlah = angka(ambil('jumlah', 50), 1, 100);

    return [$halaman, $jumlah, ($halaman - 1) * $jumlah];
}

function bungkus(array $baris, int $total, int $halaman, int $jumlah): array
{
    return [
        'sukses' => true,
        'total' => $total,
        'halaman' => $halaman,
        'jumlah' => $jumlah,
        'data' => $baris,
    ];
}

function kanonikUnit(string $unit): ?string
{
    $unit = strtoupper(trim(str_replace(['’', '`', '´'], "'", $unit)));
    $unit = preg_replace('/\s+/', ' ', $unit) ?? $unit;
    $padat = str_replace([' ', "'"], '', $unit);
    $alias = [
        'KUTTAB' => 'KUTTAB',
        'KMI' => 'KMI',
        'SMP' => 'SMP',
        'SMA' => 'SMA',
        "MA'HAD ALY" => "MA'HAD ALY",
        'MAHAD ALY' => "MA'HAD ALY",
        'MAHADALY' => "MA'HAD ALY",
    ];

    return $alias[$unit] ?? $alias[$padat] ?? null;
}

function kodeUnit(string $unit): array
{
    if ($unit === "MA'HAD ALY") {
        return ["MA'HAD ALY", 'MAHAD ALY', 'MAHADALY'];
    }

    return [$unit];
}

function joinSatuSantri(string $tabel): string
{
    return ' left join scctcust c on c.CUSTID = (select min(x.CUSTID) from scctcust x where x.NOCUST = '.$tabel.'.NOCUST)';
}

function idAkses(array $akun): array
{
    $ids = [];
    $mentah = trim((string) ($akun['akses'] ?? ''));

    if ($mentah !== '') {
        foreach (explode(',', $mentah) as $bagian) {
            $id = (int) trim($bagian);

            if (isset(AKSES[$id]) && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
    }

    if ($ids !== []) {
        return $ids;
    }

    $kel = str_replace(' ', '', trim((string) ($akun['kel'] ?? '')));

    foreach (AKSES as $id => $akses) {
        if ($akses['kel'] === $kel) {
            return [$id];
        }
    }

    return [];
}

function boleh(array $akun, string $kel): bool
{
    foreach (idAkses($akun) as $id) {
        if (AKSES[$id]['kel'] === $kel) {
            return true;
        }
    }

    return false;
}

function tokenBuat(string $users): string
{
    $config = konfigurasi();
    $muatan = rtrim(strtr(base64_encode(json_encode([
        'users' => $users,
        'exp' => time() + ((int) ($config['token_jam'] ?? 8) * 3600),
    ], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    $tanda = hash_hmac('sha256', $muatan, (string) $config['token_rahasia']);

    return $muatan.'.'.$tanda;
}

function tokenBaca(string $token): ?array
{
    $pecahan = explode('.', $token, 2);

    if (count($pecahan) !== 2) {
        return null;
    }

    $tanda = hash_hmac('sha256', $pecahan[0], (string) konfigurasi()['token_rahasia']);

    if (! hash_equals($tanda, $pecahan[1])) {
        return null;
    }

    $json = base64_decode(strtr($pecahan[0], '-_', '+/'), true);
    $muatan = is_string($json) ? json_decode($json, true) : null;

    if (! is_array($muatan) || (int) ($muatan['exp'] ?? 0) < time()) {
        return null;
    }

    return $muatan;
}

function sandiCocok(string $polos, mixed $tersimpan): bool
{
    $tersimpan = (string) $tersimpan;

    if ($tersimpan === '') {
        return false;
    }

    if (str_starts_with($tersimpan, '$2y$') || str_starts_with($tersimpan, '$2a$') || str_starts_with($tersimpan, '$argon')) {
        return password_verify($polos, $tersimpan);
    }

    if (preg_match('/^[0-9a-fA-F]{40}$/', $tersimpan) === 1) {
        return hash_equals(strtolower($tersimpan), sha1($polos));
    }

    return strlen($tersimpan) === strlen($polos) && hash_equals($tersimpan, $polos);
}

function tokenPermintaan(): string
{
    $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');

    if (str_starts_with($header, 'Bearer ')) {
        return trim(substr($header, 7));
    }

    $cadangan = trim((string) ($_SERVER['HTTP_X_TOKEN'] ?? ''));

    if ($cadangan !== '') {
        return $cadangan;
    }

    if (! function_exists('getallheaders')) {
        return '';
    }

    $semua = getallheaders();

    if (! is_array($semua)) {
        return '';
    }

    foreach ($semua as $nama => $nilai) {
        $nilai = trim((string) $nilai);

        if (strcasecmp((string) $nama, 'Authorization') === 0 && str_starts_with($nilai, 'Bearer ')) {
            return trim(substr($nilai, 7));
        }

        if (strcasecmp((string) $nama, 'X-Token') === 0 && $nilai !== '') {
            return $nilai;
        }
    }

    return '';
}

function akunDariToken(): array
{
    $token = tokenPermintaan();

    if ($token === '') {
        gagal(401, 'Token tidak ada. Masuk dulu lewat r=masuk.');
    }

    $muatan = tokenBaca($token);

    if ($muatan === null) {
        gagal(401, 'Token tidak berlaku.');
    }

    $pernyataan = db()->prepare('select users, ket, kel, unit, akses from cyber_key where users = ? limit 1');
    $pernyataan->execute([$muatan['users']]);
    $akun = $pernyataan->fetch();

    if ($akun === false || idAkses($akun) === []) {
        gagal(401, 'Akun tidak memiliki akses.');
    }

    return $akun;
}

function wajib(array $akun, string $kel): void
{
    if (! boleh($akun, $kel)) {
        gagal(403, 'Akun ini tidak punya akses untuk proses tersebut.');
    }
}

function unitAkun(array $akun): ?string
{
    return kanonikUnit((string) ($akun['unit'] ?? ''));
}

function tahunDikenal(string $nilai): string
{
    $nilai = trim($nilai);

    if ($nilai === '' || mb_strlen($nilai) > 30) {
        return '';
    }

    $pernyataan = db()->prepare('select thn_aka from mst_thn_aka where thn_aka = ? limit 1');
    $pernyataan->execute([$nilai]);

    return $pernyataan->fetch() === false ? '' : $nilai;
}

function masuk(): never
{
    if (metode() !== 'POST') {
        gagal(405, 'Masuk memakai POST.');
    }

    $users = teks(ambil('users'), 15);
    $sandi = (string) ambil('password');

    if ($users === '' || $sandi === '') {
        gagal(422, 'Username dan password wajib diisi.');
    }

    $pernyataan = db()->prepare('select users, password, kunci, ket, kel, unit, akses from cyber_key where users = ? limit 1');
    $pernyataan->execute([$users]);
    $akun = $pernyataan->fetch();
    $cocok = $akun !== false && sandiCocok($sandi, $akun['password']);

    if (! $cocok && $akun !== false) {
        $kunci = trim((string) $akun['kunci']);
        $cocok = $kunci !== '' && strlen($kunci) === strlen($sandi) && hash_equals($kunci, $sandi);
    }

    if (! $cocok || idAkses($akun) === []) {
        gagal(401, 'Username atau password salah.');
    }

    $akses = [];

    foreach (idAkses($akun) as $id) {
        $akses[] = ['id' => $id, 'kel' => AKSES[$id]['kel'], 'nama' => AKSES[$id]['nama']];
    }

    kirim([
        'sukses' => true,
        'token' => tokenBuat((string) $akun['users']),
        'users' => $akun['users'],
        'nama' => trim((string) $akun['ket']) !== '' ? trim((string) $akun['ket']) : $akun['users'],
        'unit' => trim((string) $akun['unit']),
        'akses' => $akses,
    ]);
}

function saya(array $akun): never
{
    $akses = [];

    foreach (idAkses($akun) as $id) {
        $akses[] = ['id' => $id, 'kel' => AKSES[$id]['kel'], 'nama' => AKSES[$id]['nama']];
    }

    kirim([
        'sukses' => true,
        'users' => $akun['users'],
        'nama' => trim((string) $akun['ket']) !== '' ? trim((string) $akun['ket']) : $akun['users'],
        'unit' => trim((string) $akun['unit']),
        'akses' => $akses,
    ]);
}
