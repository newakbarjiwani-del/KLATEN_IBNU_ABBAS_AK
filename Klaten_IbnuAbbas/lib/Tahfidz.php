<?php

declare(strict_types=1);

function tahfidz(array $akun, string $rute): void
{
    wajib($akun, 'admtah');

    match ($rute) {
        'tahfidz/data' => dataTahfidz(),
        'tahfidz/simpan' => simpanTahfidz(),
        'tahfidz/setoran-lama' => setoranLama(),
        'tahfidz/laporan' => laporanCapaian(),
        default => gagal(404, 'Rute tahfidz tidak dikenal.'),
    };
}

function dataTahfidz(): never
{
    [$halaman, $jumlah, $lewati] = halaman();
    $where = ['1 = 1'];
    $parameter = [];
    $periode = teks(ambil('periode'), 10);
    $cari = teks(ambil('q'), 70);

    if ($periode !== '' && preg_match('/^\d{6}$/', $periode) === 1) {
        $where[] = 't.periode = ?';
        $parameter[] = $periode;
    }

    if ($cari !== '') {
        $where[] = '(t.NOCUST like ? or c.NMCUST like ?)';
        $parameter[] = seperti($cari);
        $parameter[] = seperti($cari);
    }

    $dari = ' from akademik_upload_tahfidz t'.joinSatuSantri('t').' where '.implode(' and ', $where);
    $hitung = db()->prepare('select count(*) as total'.$dari);
    $hitung->execute($parameter);
    $total = (int) $hitung->fetch()['total'];
    $pernyataan = db()->prepare('select t.urut, t.tgl, t.periode, t.NOCUST, c.NMCUST, t.juzzdihapal, t.juzzposisi, t.juzztotal, t.ziadah, t.murojaah, t.tuhfah, t.jazari, t.statusujian, t.prestasi, t.jumlahpertemuan, t.totalkehadiran'.$dari.' order by t.urut desc limit '.$jumlah.' offset '.$lewati);
    $pernyataan->execute($parameter);
    kirim(bungkus($pernyataan->fetchAll(), $total, $halaman, $jumlah));
}

function simpanTahfidz(): never
{
    if (metode() !== 'POST') {
        gagal(405, 'Simpan memakai POST.');
    }

    $periode = teks(ambil('periode'), 10);
    $baris = ambil('baris');

    if (preg_match('/^\d{6}$/', $periode) !== 1 || ! is_array($baris) || $baris === []) {
        gagal(422, 'Periode YYYYMM dan daftar baris wajib diisi.');
    }

    if (count($baris) > 5000) {
        gagal(422, 'Maksimal 5000 baris sekali simpan.');
    }

    $sql = 'insert into akademik_upload_tahfidz (tgl, periode, NOCUST, juzzdihapal, juzzposisi, juzztotal, ziadah, murojaah, tuhfah, jazari, statusujian, prestasi, jumlahpertemuan, totalkehadiran) values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
    $pernyataan = db()->prepare($sql);
    $tersimpan = 0;
    db()->beginTransaction();

    try {
        foreach ($baris as $item) {
            if (! is_array($item)) {
                continue;
            }

            $nis = teks($item['nis'] ?? '', 15);

            if ($nis === '') {
                continue;
            }

            $pernyataan->execute([
                date('Y-m-d'),
                $periode,
                $nis,
                teks($item['juzzdihapal'] ?? '', 20),
                teks($item['juzzposisi'] ?? '', 20),
                teks($item['juzztotal'] ?? '', 20),
                teks($item['ziadah'] ?? '', 20),
                teks($item['murojaah'] ?? '', 20),
                teks($item['tuhfah'] ?? '', 20),
                teks($item['jazari'] ?? '', 20),
                teks($item['statusujian'] ?? '', 50),
                teks($item['prestasi'] ?? '', 100),
                teks($item['jumlahpertemuan'] ?? '', 10),
                teks($item['totalkehadiran'] ?? '', 10),
            ]);
            $tersimpan++;
        }

        db()->commit();
    } catch (Throwable $exception) {
        db()->rollBack();
        gagal(500, 'Data tahfidz gagal disimpan.');
    }

    kirim(['sukses' => true, 'tersimpan' => $tersimpan], 201);
}

function setoranLama(): never
{
    [$halaman, $jumlah, $lewati] = halaman();
    $where = ['1 = 1'];
    $parameter = [];
    $tahun = tahunDikenal(teks(ambil('thn_aka'), 30));
    $cari = teks(ambil('q'), 70);

    if ($tahun !== '') {
        $where[] = 's.thn_aka = ?';
        $parameter[] = $tahun;
    }

    if ($cari !== '') {
        $where[] = '(s.NOCUST like ? or c.NMCUST like ?)';
        $parameter[] = seperti($cari);
        $parameter[] = seperti($cari);
    }

    $dari = ' from oldakademik_setoran s'.joinSatuSantri('s').' where '.implode(' and ', $where);
    $hitung = db()->prepare('select count(*) as total'.$dari);
    $hitung->execute($parameter);
    $total = (int) $hitung->fetch()['total'];
    $pernyataan = db()->prepare('select s.urut, s.tgl, s.NOCUST, c.NMCUST, s.surat, s.ayat, s.ayat_akhir, s.nilai, s.thn_aka, s.juzz, s.halaman, s.lembar, s.periode, s.lulus'.$dari.' order by s.urut desc limit '.$jumlah.' offset '.$lewati);
    $pernyataan->execute($parameter);
    kirim(bungkus($pernyataan->fetchAll(), $total, $halaman, $jumlah));
}

function laporanCapaian(): never
{
    $bulan = ambil('bulan', []);

    if (is_string($bulan)) {
        $bulan = $bulan === '' ? [] : explode(',', $bulan);
    }

    if (! is_array($bulan)) {
        gagal(422, 'Bulan tidak dikenal.');
    }

    $periode = [];

    foreach ($bulan as $nilai) {
        $nilai = preg_replace('/\D/', '', (string) $nilai) ?? '';

        if (preg_match('/^\d{6}$/', $nilai) === 1) {
            $periode[] = $nilai;
        }
    }

    $periode = array_values(array_unique($periode));

    if ($periode === []) {
        $daftar = db()->query('select distinct periode from akademik_upload_tahfidz order by periode desc')->fetchAll();
        kirim(['sukses' => true, 'periode' => array_column($daftar, 'periode'), 'data' => []]);
    }

    $tanda = implode(',', array_fill(0, count($periode), '?'));
    $pernyataan = db()->prepare('select periode, NOCUST, juzzdihapal, juzzposisi, juzztotal, ziadah, murojaah, tuhfah, jazari, statusujian, prestasi, jumlahpertemuan, totalkehadiran from akademik_upload_tahfidz where periode in ('.$tanda.') order by periode, NOCUST limit 5000');
    $pernyataan->execute($periode);
    kirim(['sukses' => true, 'periode' => $periode, 'data' => $pernyataan->fetchAll()]);
}
