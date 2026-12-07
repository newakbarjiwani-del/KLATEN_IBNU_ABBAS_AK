<?php

declare(strict_types=1);

function kesantrian(array $akun, string $rute): void
{
    wajib($akun, 'admkes');

    match ($rute) {
        'kesantrian/tahun-akademik' => tahunAkademik(),
        'kesantrian/pelanggaran' => masterPelanggaran($akun),
        'kesantrian/pelanggaran/ubah' => ubahPelanggaran($akun),
        'kesantrian/pelanggaran/hapus' => hapusPelanggaran($akun),
        'kesantrian/kelas' => daftarKelas(),
        'kesantrian/data-pelanggaran' => dataPelanggaran(),
        'kesantrian/data-pelanggaran/detail' => detailPelanggaran(),
        'kesantrian/input-pelanggaran' => simpanPelanggaran(),
        'kesantrian/santri' => cariSantri(),
        'kesantrian/kategori' => kategori($akun),
        'kesantrian/kategori/ubah' => ubahKategori($akun),
        'kesantrian/kategori/hapus' => hapusKategori($akun),
        'kesantrian/butir' => simpanButir($akun),
        'kesantrian/butir/ubah' => ubahButir($akun),
        'kesantrian/butir/hapus' => hapusButir($akun),
        'kesantrian/data-raport' => dataRaportKesantrian($akun),
        'kesantrian/data-raport-tahfidz' => dataRaportBerkas('akademik_rapot_tahfidzh'),
        default => gagal(404, 'Rute kesantrian tidak dikenal.'),
    };
}

function tahunAkademik(): never
{
    if (metode() === 'GET') {
        $baris = db()->query('select urut, thn_aka from mst_thn_aka order by thn_aka desc')->fetchAll();
        kirim(['sukses' => true, 'data' => $baris]);
    }

    if (metode() !== 'POST') {
        gagal(405, 'Metode tidak didukung.');
    }

    $tahun = (int) ambil('tahun');
    $semester = strtoupper(teks(ambil('semester'), 6));

    if ($tahun < 1990 || $tahun > 2098 || ! in_array($semester, ['GANJIL', 'GENAP'], true)) {
        gagal(422, 'Tahun 1990-2098 dan semester GANJIL atau GENAP.');
    }

    $label = $tahun.'/'.($tahun + 1).' - '.$semester;
    $cek = db()->prepare('select thn_aka from mst_thn_aka where thn_aka = ? limit 1');
    $cek->execute([$label]);

    if ($cek->fetch() !== false) {
        gagal(422, 'Tahun akademik sudah ada.');
    }

    db()->prepare('insert into mst_thn_aka (thn_aka) values (?)')->execute([$label]);
    kirim(['sukses' => true, 'thn_aka' => $label], 201);
}

function unitDiminta(array $akun): ?string
{
    $terkunci = unitAkun($akun);

    if ($terkunci !== null) {
        return $terkunci;
    }

    $unit = kanonikUnit(teks(ambil('unit'), 30));

    return $unit;
}

function masterPelanggaran(array $akun): never
{
    if (metode() === 'GET') {
        $sql = 'select urut, jenis_pelangaran, skor, keterangan, unit from akademik_ref_langgar where deleted_at is null';
        $parameter = [];
        $unit = unitDiminta($akun);

        if ($unit !== null) {
            $sql .= ' and unit = ?';
            $parameter[] = $unit;
        }

        $sql .= ' order by unit, jenis_pelangaran';
        $pernyataan = db()->prepare($sql);
        $pernyataan->execute($parameter);
        kirim(['sukses' => true, 'data' => $pernyataan->fetchAll()]);
    }

    if (metode() !== 'POST') {
        gagal(405, 'Metode tidak didukung.');
    }

    $nama = teks(ambil('nama'), 150);
    $skor = angka(ambil('skor'), 0, 100000);
    $unit = unitDiminta($akun) ?? kanonikUnit(teks(ambil('unit'), 30));

    if ($nama === '' || $unit === null) {
        gagal(422, 'Nama dan unit wajib diisi.');
    }

    db()->prepare('insert into akademik_ref_langgar (jenis_pelangaran, skor, keterangan, unit) values (?, ?, ?, ?)')
        ->execute([$nama, $skor, teks(ambil('keterangan'), 255), $unit]);

    kirim(['sukses' => true, 'urut' => (int) db()->lastInsertId()], 201);
}

function ubahPelanggaran(array $akun): never
{
    $baris = pelanggaranMilik(angka(ambil('urut'), 0, 999999999), $akun);
    $nama = teks(ambil('nama', $baris['jenis_pelangaran']), 150);

    if ($nama === '') {
        gagal(422, 'Nama pelanggaran wajib diisi.');
    }

    $unit = (string) $baris['unit'];

    if (unitAkun($akun) === null) {
        $diminta = kanonikUnit(teks(ambil('unit', ''), 30));

        if ($diminta !== null) {
            $unit = $diminta;
        }
    }

    db()->prepare('update akademik_ref_langgar set jenis_pelangaran = ?, skor = ?, keterangan = ?, unit = ? where urut = ?')
        ->execute([$nama, angka(ambil('skor', $baris['skor']), 0, 100000), teks(ambil('keterangan', $baris['keterangan']), 255), $unit, $baris['urut']]);

    kirim(['sukses' => true]);
}

function hapusPelanggaran(array $akun): never
{
    $baris = pelanggaranMilik(angka(ambil('urut'), 0, 999999999), $akun);
    db()->prepare('update akademik_ref_langgar set deleted_at = now() where urut = ?')->execute([$baris['urut']]);
    kirim(['sukses' => true]);
}

function pelanggaranMilik(int $urut, array $akun): array
{
    $pernyataan = db()->prepare('select urut, jenis_pelangaran, skor, keterangan, unit from akademik_ref_langgar where urut = ? and deleted_at is null limit 1');
    $pernyataan->execute([$urut]);
    $baris = $pernyataan->fetch();

    if ($baris === false) {
        gagal(404, 'Pelanggaran tidak ditemukan.');
    }

    $terkunci = unitAkun($akun);

    if ($terkunci !== null && $baris['unit'] !== $terkunci) {
        gagal(403, 'Pelanggaran ini milik unit lain.');
    }

    return $baris;
}

function dataPelanggaran(): never
{
    [$halaman, $jumlah, $lewati] = halaman();
    $where = [];
    $parameter = [];
    $tahun = tahunDikenal(teks(ambil('thn_aka'), 30));
    $kelas = teks(ambil('kelas'), 50);
    $cari = teks(ambil('q'), 70);

    if ($tahun !== '') {
        $where[] = 'p.thn_aka = ?';
        $parameter[] = $tahun;
    }

    if ($kelas !== '') {
        $where[] = 'c.DESC02 = ?';
        $parameter[] = $kelas;
    }

    if ($cari !== '') {
        $where[] = '(p.NOCUST like ? or c.NMCUST like ?)';
        $parameter[] = seperti($cari);
        $parameter[] = seperti($cari);
    }

    $syarat = $where === [] ? '' : ' where '.implode(' and ', $where);
    $dari = ' from akademik_pelanggaran p left join (
        select NOCUST, min(NMCUST) as NMCUST, min(DESC02) as DESC02
        from scctcust group by NOCUST having count(distinct trim(NMCUST)) = 1
    ) c on c.NOCUST = p.NOCUST'.$syarat;
    $grup = ' group by p.NOCUST, c.NMCUST, c.DESC02, p.thn_aka';
    $hitung = db()->prepare('select count(*) as total from (select p.NOCUST'.$dari.$grup.') x');
    $hitung->execute($parameter);
    $total = (int) $hitung->fetch()['total'];
    $urutan = [
        'NOCUST' => 'p.NOCUST',
        'NMCUST' => 'c.NMCUST',
        'kelas' => 'c.DESC02',
        'total_pelanggaran' => 'total_pelanggaran',
        'total_remisi' => 'total_remisi',
        'total_skor' => 'total_skor',
        'thn_aka' => 'p.thn_aka',
    ];
    $grupDiminta = (string) ambil('grup', '');
    $order = array_key_exists($grupDiminta, $urutan)
        ? $urutan[$grupDiminta].' asc'
        : 'total_skor desc, c.NMCUST';
    $pernyataan = db()->prepare('select p.NOCUST, c.NMCUST, c.DESC02 as kelas, p.thn_aka,
        coalesce(sum(p.skor_kredit), 0) as total_pelanggaran,
        coalesce(sum(p.skor_debet), 0) as total_remisi,
        coalesce(sum(p.skor_kredit), 0) - coalesce(sum(p.skor_debet), 0) as total_skor,
        count(p.urut) as total_catatan'.$dari.$grup.' order by '.$order.' limit '.$jumlah.' offset '.$lewati);
    $pernyataan->execute($parameter);
    kirim(bungkus($pernyataan->fetchAll(), $total, $halaman, $jumlah));
}

function detailPelanggaran(): never
{
    $nis = teks(ambil('nis'), 15);
    $nama = teks(ambil('nama'), 70);
    $tahun = teks(ambil('thn_aka'), 30);

    if ($nis === '') {
        gagal(422, 'NIS wajib diisi.');
    }

    $namaTersimpan = db()->prepare('select distinct trim(NMCUST) as nama from scctcust where NOCUST = ? and trim(NMCUST) <> ""');
    $namaTersimpan->execute([$nis]);
    $daftar = array_column($namaTersimpan->fetchAll(), 'nama');
    $namaDipakai = '';

    if ($nama !== '' && in_array($nama, $daftar, true)) {
        $namaDipakai = $nama;
    } elseif ($nama === '' && count($daftar) === 1) {
        $namaDipakai = $daftar[0];
    }

    $sql = 'select p.urut, p.tgl_kejadian, p.skor_kredit, p.skor_debet, p.id_pelanggaran, p.id_remisi, p.keterangan, p.thn_aka, r.jenis_pelangaran
        from akademik_pelanggaran p
        left join akademik_ref_langgar r on r.urut = p.id_pelanggaran or r.urut = p.id_remisi
        where p.NOCUST = ?';
    $parameter = [$nis];

    if ($tahun !== '') {
        $sql .= ' and p.thn_aka = ?';
        $parameter[] = $tahun;
    }

    $sql .= ' order by p.tgl_kejadian desc, p.urut desc';
    $pernyataan = db()->prepare($sql);
    $pernyataan->execute($parameter);
    $catatan = $pernyataan->fetchAll();
    $pelanggaran = 0;
    $remisi = 0;

    foreach ($catatan as $baris) {
        $pelanggaran += (int) $baris['skor_kredit'];
        $remisi += (int) $baris['skor_debet'];
    }

    $kelas = '';

    if ($namaDipakai !== '') {
        $kelasSantri = db()->prepare('select DESC02 from scctcust where NOCUST = ? and trim(NMCUST) = ? order by CUSTID limit 1');
        $kelasSantri->execute([$nis, $namaDipakai]);
        $barisKelas = $kelasSantri->fetch();
        $kelas = is_array($barisKelas) ? trim((string) ($barisKelas['DESC02'] ?? '')) : '';
    }

    kirim([
        'sukses' => true,
        'nis' => $nis,
        'nama' => $namaDipakai !== '' ? $namaDipakai : '-',
        'kelas' => $kelas,
        'total_pelanggaran' => $pelanggaran,
        'total_remisi' => $remisi,
        'total_skor' => $pelanggaran - $remisi,
        'catatan' => $catatan,
    ]);
}

function simpanPelanggaran(): never
{
    if (metode() !== 'POST') {
        gagal(405, 'Simpan memakai POST.');
    }

    $nis = teks(ambil('nocust'), 15);
    $tanggal = teks(ambil('tgl_kejadian'), 10);
    $jenis = teks(ambil('jenis'), 20);
    $id = angka(ambil('id_langgar'), 0, 999999999);
    $tahun = tahunDikenal(teks(ambil('thn_aka'), 30));

    if ($nis === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || ! in_array($jenis, ['pelanggaran', 'remisi'], true) || $tahun === '') {
        gagal(422, 'NIS, tanggal, jenis, dan tahun akademik wajib benar.');
    }

    $skor = 0;
    $idPelanggaran = null;

    if ($jenis === 'pelanggaran') {
        if ($id < 1) {
            gagal(422, 'Jenis pelanggaran wajib dipilih.');
        }

        $referensi = db()->prepare('select urut, skor from akademik_ref_langgar where urut = ? and deleted_at is null limit 1');
        $referensi->execute([$id]);
        $master = $referensi->fetch();

        if ($master === false) {
            gagal(422, 'Jenis pelanggaran tidak ditemukan.');
        }

        $skor = (int) $master['skor'];
        $idPelanggaran = (int) $master['urut'];
    } else {
        $skor = angka(ambil('skor'), 0, 100000);
    }

    db()->prepare('insert into akademik_pelanggaran (NOCUST, tgl_kejadian, skor_debet, skor_kredit, id_pelanggaran, id_remisi, keterangan, thn_aka) values (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([
            $nis,
            $tanggal,
            $jenis === 'remisi' ? $skor : null,
            $jenis === 'pelanggaran' ? $skor : null,
            $idPelanggaran,
            null,
            teks(ambil('keterangan'), 255),
            $tahun,
        ]);

    kirim(['sukses' => true, 'urut' => (int) db()->lastInsertId()], 201);
}

function daftarKelas(): never
{
    $baris = db()->query("select distinct trim(DESC02) as kelas from scctcust where trim(coalesce(DESC02, '')) <> '' order by kelas")->fetchAll();
    kirim(['sukses' => true, 'data' => array_values(array_filter(array_column($baris, 'kelas'), fn (mixed $kelas): bool => $kelas !== ''))]);
}

function cariSantri(): never
{
    $cari = teks(ambil('q'), 70);

    if ($cari === '') {
        kirim(['sukses' => true, 'data' => []]);
    }

    $pernyataan = db()->prepare('select NOCUST, NMCUST, DESC02 from scctcust where NOCUST like ? or NMCUST like ? order by NMCUST limit 20');
    $pernyataan->execute([seperti($cari), seperti($cari)]);
    kirim(['sukses' => true, 'data' => $pernyataan->fetchAll()]);
}

function kategori(array $akun): never
{
    if (metode() === 'GET') {
        $unit = unitDiminta($akun);
        $sql = 'select k.id, k.unit, k.nama, k.urut, i.id as butir_id, i.nama as butir, i.urut as butir_urut
            from akademik_ref_raport_kategori k
            left join akademik_ref_raport_item i on i.kategori_id = k.id and i.deleted_at is null
            where k.deleted_at is null';
        $parameter = [];

        if ($unit !== null) {
            $sql .= ' and k.unit = ?';
            $parameter[] = $unit;
        }

        $sql .= ' order by k.unit, k.urut, i.urut';
        $pernyataan = db()->prepare($sql);
        $pernyataan->execute($parameter);
        kirim(['sukses' => true, 'data' => $pernyataan->fetchAll()]);
    }

    if (metode() !== 'POST') {
        gagal(405, 'Metode tidak didukung.');
    }

    $unit = unitDiminta($akun) ?? kanonikUnit(teks(ambil('unit'), 30));
    $nama = teks(ambil('nama'), 100);

    if ($unit === null || $nama === '') {
        gagal(422, 'Unit dan nama kategori wajib diisi.');
    }

    $ada = db()->prepare('select id from akademik_ref_raport_kategori where unit = ? and nama = ? and deleted_at is null limit 1');
    $ada->execute([$unit, $nama]);

    if ($ada->fetch() !== false) {
        gagal(422, 'Kategori dengan nama itu sudah ada di unit ini.');
    }

    $minta = ambil('urut', '');
    $nomor = ($minta === '' || $minta === null) ? 0 : angka($minta, 1, 999);

    if ($nomor === 0) {
        $urutan = db()->prepare('select coalesce(max(urut), 0) + 1 as urut from akademik_ref_raport_kategori where unit = ?');
        $urutan->execute([$unit]);
        $nomor = (int) $urutan->fetch()['urut'];
    }

    db()->prepare('insert into akademik_ref_raport_kategori (unit, nama, urut) values (?, ?, ?)')
        ->execute([$unit, $nama, $nomor]);
    kirim(['sukses' => true, 'urut' => (int) db()->lastInsertId()], 201);
}

function ubahKategori(array $akun): never
{
    $baris = kategoriMilik(angka(ambil('urut'), 0, 999999999), $akun);
    $nama = teks(ambil('nama'), 100);

    if ($nama === '') {
        gagal(422, 'Nama kategori wajib diisi.');
    }

    $minta = ambil('urutan', null);
    $urut = ($minta === '' || $minta === null) ? (int) $baris['urut'] : angka($minta, 1, 999);
    db()->prepare('update akademik_ref_raport_kategori set nama = ?, urut = ? where id = ?')->execute([$nama, $urut, $baris['id']]);
    kirim(['sukses' => true]);
}

function hapusKategori(array $akun): never
{
    $baris = kategoriMilik(angka(ambil('urut'), 0, 999999999), $akun);
    db()->prepare('update akademik_ref_raport_item set deleted_at = now() where kategori_id = ? and deleted_at is null')->execute([$baris['id']]);
    db()->prepare('update akademik_ref_raport_kategori set deleted_at = now() where id = ?')->execute([$baris['id']]);
    kirim(['sukses' => true]);
}

function kategoriMilik(int $urut, array $akun): array
{
    $pernyataan = db()->prepare('select id, unit, nama, urut from akademik_ref_raport_kategori where id = ? and deleted_at is null limit 1');
    $pernyataan->execute([$urut]);
    $baris = $pernyataan->fetch();

    if ($baris === false) {
        gagal(404, 'Kategori tidak ditemukan.');
    }

    $terkunci = unitAkun($akun);

    if ($terkunci !== null && $baris['unit'] !== $terkunci) {
        gagal(403, 'Kategori ini milik unit lain.');
    }

    return $baris;
}

function simpanButir(array $akun): never
{
    if (metode() !== 'POST') {
        gagal(405, 'Simpan memakai POST.');
    }

    $kategori = kategoriMilik(angka(ambil('kategori_id'), 0, 999999999), $akun);
    $nama = teks(ambil('nama'), 100);

    if ($nama === '') {
        gagal(422, 'Nama butir wajib diisi.');
    }

    $minta = ambil('urut', '');
    $nomor = ($minta === '' || $minta === null) ? 0 : angka($minta, 1, 999);

    if ($nomor === 0) {
        $urutan = db()->prepare('select coalesce(max(urut), 0) + 1 as urut from akademik_ref_raport_item where kategori_id = ?');
        $urutan->execute([$kategori['id']]);
        $nomor = (int) $urutan->fetch()['urut'];
    }

    db()->prepare('insert into akademik_ref_raport_item (kategori_id, nama, urut) values (?, ?, ?)')
        ->execute([$kategori['id'], $nama, $nomor]);
    kirim(['sukses' => true, 'urut' => (int) db()->lastInsertId()], 201);
}

function ubahButir(array $akun): never
{
    $butir = butirMilik(angka(ambil('urut'), 0, 999999999), $akun);
    $nama = teks(ambil('nama'), 100);

    if ($nama === '') {
        gagal(422, 'Nama butir wajib diisi.');
    }

    $minta = ambil('urutan', null);
    $urut = ($minta === '' || $minta === null) ? (int) $butir['urut'] : angka($minta, 1, 999);
    db()->prepare('update akademik_ref_raport_item set nama = ?, urut = ? where id = ?')->execute([$nama, $urut, $butir['id']]);
    kirim(['sukses' => true]);
}

function hapusButir(array $akun): never
{
    $butir = butirMilik(angka(ambil('urut'), 0, 999999999), $akun);
    db()->prepare('update akademik_ref_raport_item set deleted_at = now() where id = ?')->execute([$butir['id']]);
    kirim(['sukses' => true]);
}

function butirMilik(int $urut, array $akun): array
{
    $pernyataan = db()->prepare('select i.id, i.nama, i.urut, k.unit from akademik_ref_raport_item i join akademik_ref_raport_kategori k on k.id = i.kategori_id where i.id = ? and i.deleted_at is null limit 1');
    $pernyataan->execute([$urut]);
    $baris = $pernyataan->fetch();

    if ($baris === false) {
        gagal(404, 'Butir tidak ditemukan.');
    }

    $terkunci = unitAkun($akun);

    if ($terkunci !== null && $baris['unit'] !== $terkunci) {
        gagal(403, 'Butir ini milik unit lain.');
    }

    return $baris;
}

function dataRaportKesantrian(array $akun): never
{
    [$halaman, $jumlah, $lewati] = halaman();
    $where = ['1 = 1'];
    $parameter = [];
    $tahun = tahunDikenal(teks(ambil('thn_aka'), 30));
    $cari = teks(ambil('q'), 70);
    $unit = unitAkun($akun);

    if ($tahun !== '') {
        $where[] = 'r.periode = ?';
        $parameter[] = $tahun;
    }

    if ($cari !== '') {
        $where[] = '(r.NOCUST like ? or c.NMCUST like ?)';
        $parameter[] = seperti($cari);
        $parameter[] = seperti($cari);
    }

    if ($unit !== null) {
        $kode = kodeUnit($unit);
        $where[] = 'exists (select 1 from scctcust u where u.NOCUST = r.NOCUST and upper(trim(u.CODE02)) in ('.implode(',', array_fill(0, count($kode), '?')).'))';
        array_push($parameter, ...$kode);
    }

    $dari = ' from akademik_raport_kesantrian r'.joinSatuSantri('r').' where '.implode(' and ', $where);
    $hitung = db()->prepare('select count(*) as total'.$dari);
    $hitung->execute($parameter);
    $total = (int) $hitung->fetch()['total'];
    $pernyataan = db()->prepare('select r.urut, r.NOCUST, c.NMCUST, c.DESC02 as kelas, r.periode, r.tgl'.$dari.' order by r.urut desc limit '.$jumlah.' offset '.$lewati);
    $pernyataan->execute($parameter);
    kirim(bungkus($pernyataan->fetchAll(), $total, $halaman, $jumlah));
}

function dataRaportBerkas(string $tabel): never
{
    if (! in_array($tabel, ['akademik_rapot', 'akademik_rapot_tahfidzh'], true)) {
        gagal(404, 'Tabel raport tidak dikenal.');
    }

    [$halaman, $jumlah, $lewati] = halaman();
    $where = ['1 = 1'];
    $parameter = [];
    $tahun = tahunDikenal(teks(ambil('thn_aka'), 30));
    $cari = teks(ambil('q'), 70);

    if ($tahun !== '') {
        $where[] = 'r.THN_AKA = ?';
        $parameter[] = $tahun;
    }

    if ($cari !== '') {
        $where[] = '(r.NOCUST like ? or c.NMCUST like ?)';
        $parameter[] = seperti($cari);
        $parameter[] = seperti($cari);
    }

    $dari = ' from '.$tabel.' r'.joinSatuSantri('r').' where '.implode(' and ', $where);
    $hitung = db()->prepare('select count(*) as total'.$dari);
    $hitung->execute($parameter);
    $total = (int) $hitung->fetch()['total'];
    $pernyataan = db()->prepare('select r.urut, r.NOCUST, c.NMCUST, r.THN_AKA, r.UJIAN, r.FILE_RAPOT'.$dari.' order by r.urut desc limit '.$jumlah.' offset '.$lewati);
    $pernyataan->execute($parameter);
    kirim(bungkus($pernyataan->fetchAll(), $total, $halaman, $jumlah));
}
