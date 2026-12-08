<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor Kesantrian {{ trim((string) $row->NMCUST) }}</title>
    <style>
        @page { size: A4; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; font-family: "Times New Roman", Times, serif; background: #d9d9d9; }
        .alat { position: sticky; top: 0; z-index: 5; display: flex; justify-content: flex-end; gap: 8px; padding: 10px 16px; background: #102433; }
        .alat button { height: 34px; padding: 0 14px; border: 0; border-radius: 2px; background: #0875ab; color: #fff; font-family: "Segoe UI", sans-serif; font-size: 13px; font-weight: 600; cursor: pointer; }
        .lembar { position: relative; width: 210mm; min-height: 297mm; margin: 12px auto; padding: 10mm 16mm 18mm; background: #fff; overflow: visible; }
        .latar { position: absolute; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; }
        .air { position: absolute; inset: -42% -24%; display: flex; flex-direction: column; justify-content: space-evenly; transform: rotate(-32deg); }
        .air span { color: rgba(126, 186, 220, 0.42); font-family: "Segoe UI", Tahoma, sans-serif; font-size: 14px; font-weight: 600; letter-spacing: 0.2em; white-space: nowrap; }
        .cap-tengah { position: absolute; left: 50%; top: 46%; width: 340px; transform: translate(-50%, -50%); opacity: 0.08; }
        .isi { position: relative; z-index: 1; }
        .kepala { text-align: center; }
        .kepala strong { display: block; font-size: 15.5px; line-height: 1.2; }
        .kepala .jenjang { font-size: 16.5px; }
        .kepala .nama-ponpes { font-size: 17px; }
        .kepala p { margin: 4px 0 0; font-size: 11.5px; line-height: 1.35; }
        .kepala a { color: #0000ff; }
        .garis-kop { height: 0; margin: 8px 0 10px; border: 0; border-top: 2.5px solid #222; }
        .judul { margin: 10px 0 4px; text-align: center; font-size: 18px; font-weight: 700; letter-spacing: 0.02em; }
        .subjudul { margin: 0; text-align: center; font-size: 14px; font-weight: 700; }
        .tahun { margin: 4px 0 16px; text-align: center; font-size: 14px; font-weight: 700; }
        .identitas { width: auto; margin: 0 0 10px 8px; border-collapse: collapse; font-size: 15px; }
        .identitas th { width: 120px; padding: 3px 0; font-weight: 400; text-align: left; }
        .identitas td { padding: 3px 8px 3px 0; }
        .identitas td.titik { width: 14px; padding-right: 8px; }
        .bagian { margin: 14px 0 5px; font-size: 15px; font-weight: 700; letter-spacing: 0.04em; }
        table.nilai { width: 100%; border-collapse: collapse; font-size: 14px; background: transparent; }
        table.nilai th, table.nilai td { border: 1px solid #111; padding: 5px 8px; background: transparent; }
        table.nilai th { font-weight: 700; text-align: center; }
        table.nilai td.no { width: 46px; text-align: center; }
        table.nilai td.ket { width: 28%; text-align: center; }
        .blok-judul { margin: 22px 0 10px; text-align: center; font-size: 16px; font-weight: 700; letter-spacing: 0.03em; }
        .blok-isi { min-height: 90px; padding: 14px 18px; border: 1px solid #111; font-size: 14.5px; line-height: 1.55; text-align: center; }
        .ttd { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-top: 34px; font-size: 15px; text-align: center; }
        .ttd .tanggal { margin: 0 0 16px; font-weight: 700; }
        .ttd .jabatan { font-weight: 700; }
        .ttd .ruang { height: 72px; }
        .kotak-ttd { position: relative; height: 72px; margin: 4px auto 0; }
        .ttd-wali { position: absolute; left: 50%; bottom: -18px; transform: translateX(-50%); height: 118px; width: auto; max-width: 240px; object-fit: contain; z-index: 1; pointer-events: none; }
        .ttd .nama-ttd { margin-top: 4px; font-weight: 700; position: relative; z-index: 2; }
        .kotak-ttd + .nama-ttd { margin-top: 0; }
        .kaki { position: absolute; z-index: 1; right: 16mm; bottom: 9mm; left: 16mm; }
        .kaki-garis { display: flex; align-items: flex-start; }
        .kaki-bar { flex: 1; height: 8px; background: linear-gradient(90deg, #b9ddf4, #8ec6ea); }
        .kaki-nomor { width: 28px; height: 24px; display: flex; align-items: center; justify-content: center; background: #79b7e2; color: #fff; font-family: "Segoe UI", sans-serif; font-size: 13px; font-weight: 700; }
        .kaki-teks { margin-top: 2px; color: #3d92c6; font-size: 12px; font-style: italic; }
        @media print {
            body { background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .alat { display: none; }
            .lembar { width: auto; min-height: 270mm; margin: 0; page-break-after: always; }
        }
    </style>
</head>
<body>
    <div class="alat">
        <button type="button" onclick="window.print()">Cetak / simpan PDF</button>
    </div>
    @php
        $nama = trim((string) $row->NMCUST);
        $nis = trim((string) $row->NOCUST);
        $kelas = trim((string) ($row->kelas ?? ''));
        $hujroh = trim((string) ($row->hujroh ?? ''));
        $wali = trim((string) ($namaWali !== '' ? $namaWali : ($row->wali_hujroh ?? '')));
        $semester = $periode['semester'];
        $tahun = $periode['tahun'];
        $amanat = trim((string) ($row->Catatan ?? ''));
        $kaki = collect([$nama, $nis, $kelas, $hujroh, $semester, $tahun])->filter(fn (string $nilai): bool => $nilai !== '')->implode(' / ');
        $huruf = 0;
    @endphp

    <section class="lembar">
        @include('kesantrian.partials.raport-cetak-latar', ['logo' => $logo])
        <div class="isi">
            <header class="kepala">
                <strong>PONDOK PESANTREN TAHFIDZUL QUR'AN</strong>
                <strong class="jenjang">SEKOLAH MENENGAH PERTAMA ISLAM TERPADU</strong>
                <strong class="nama-ponpes">IBNU ABBAS KLATEN</strong>
                <p>Alamat : Jl. Klaten-Solo Km 04, Belangwetan, Klaten Utara, Klaten, Jawa Tengah<br>Telp 0877-7857-9794 Email: <a href="mailto:kesekretariatanputra@gmail.com">kesekretariatanputra@gmail.com</a></p>
            </header>
            <hr class="garis-kop">
            <h2 class="judul">RAPOR KESANTRIAN PUTRA</h2>
            <p class="subjudul">PPTQ IBNU ABBAS KLATEN</p>
            <p class="tahun">TAHUN PELAJARAN {{ $tahun !== '' ? $tahun : '—' }}</p>
            <table class="identitas">
                <tr><th>Nama</th><td class="titik">:</td><td>{{ $nama }}</td></tr>
                <tr><th>Kelas</th><td class="titik">:</td><td>{{ $kelas }}</td></tr>
                <tr><th>Semester</th><td class="titik">:</td><td>{{ $semester }}</td></tr>
                <tr><th>Hujroh</th><td class="titik">:</td><td>{{ $hujroh }}</td></tr>
                <tr><th>Wali Hujroh</th><td class="titik">:</td><td>{{ $wali }}</td></tr>
            </table>
            @foreach ($kategori as $kelompok)
                @include('kesantrian.partials.raport-cetak-bagian', ['kelompok' => $kelompok, 'huruf' => chr(65 + $huruf), 'nilai' => $row->nilai])
                @php $huruf++; @endphp
            @endforeach
        </div>
        @include('kesantrian.partials.raport-cetak-kaki', ['kaki' => $kaki, 'nomor' => 1])
    </section>

    <section class="lembar">
        @include('kesantrian.partials.raport-cetak-latar', ['logo' => $logo])
        <div class="isi">
            <header class="kepala">
                <strong>PONDOK PESANTREN TAHFIDZUL QUR'AN</strong>
                <strong class="jenjang">SEKOLAH MENENGAH PERTAMA ISLAM TERPADU</strong>
                <strong class="nama-ponpes">IBNU ABBAS KLATEN</strong>
                <p>Alamat : Jl. Klaten-Solo Km 04, Belangwetan, Klaten Utara, Klaten, Jawa Tengah<br>Telp 0877-7857-9794 Email: <a href="mailto:kesekretariatanputra@gmail.com">kesekretariatanputra@gmail.com</a></p>
            </header>
            <hr class="garis-kop">
            <h3 class="blok-judul">CATATAN PELANGGARAN</h3>
            <div class="blok-isi">{{ $catatanPelanggaran }}</div>
            <h3 class="blok-judul">AMANAT WALI HUJROH</h3>
            <div class="blok-isi">@if ($amanat !== ''){{ $amanat }}@endif</div>
            <div class="ttd">
                <div>
                    <div>Mengetahui,</div>
                    <div class="jabatan">Kepala Kesantrian Putra</div>
                    <div class="ruang"></div>
                    <div class="nama-ttd">Ust. Ashim, Lc.</div>
                </div>
                <div>
                    <div class="tanggal">Klaten, {{ $tanggalTtd }}</div>
                    <div class="jabatan">Wali Hujroh</div>
                    @if ($tandaTangan !== '')
                        <div class="kotak-ttd">
                            <img class="ttd-wali" src="{{ $tandaTangan }}" alt="">
                        </div>
                    @else
                        <div class="ruang"></div>
                    @endif
                    @if ($wali !== '')
                        <div class="nama-ttd">{{ $wali }}</div>
                    @endif
                </div>
            </div>
        </div>
        @include('kesantrian.partials.raport-cetak-kaki', ['kaki' => $kaki, 'nomor' => 2])
    </section>
</body>
</html>
