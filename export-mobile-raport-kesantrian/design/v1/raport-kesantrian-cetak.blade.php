<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Akhlak {{ trim((string) $row->NMCUST) }}</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; font-family: "Times New Roman", Times, serif; background: #d9d9d9; }
        .alat { position: sticky; top: 0; z-index: 5; display: flex; justify-content: flex-end; gap: 8px; padding: 10px 16px; background: #102433; }
        .alat button { height: 34px; padding: 0 14px; border: 0; border-radius: 2px; background: #0875ab; color: #fff; font-family: "Segoe UI", sans-serif; font-size: 13px; font-weight: 600; cursor: pointer; }
        .lembar { position: relative; width: 210mm; min-height: 297mm; margin: 12px auto; padding: 8mm 10mm 18mm; background: #fff; overflow: hidden; }
        .latar { position: absolute; inset: 0; width: 100%; height: 100%; z-index: 0; overflow: hidden; pointer-events: none; }
        .air {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 180%;
            height: 180%;
            display: flex;
            flex-direction: column;
            justify-content: space-evenly;
            align-items: center;
            transform: translate(-50%, -50%) rotate(-32deg);
        }
        .air span {
            display: block;
            width: 100%;
            color: rgba(126, 186, 220, 0.22);
            font-family: "Segoe UI", Tahoma, sans-serif;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 0.16em;
            white-space: nowrap;
            text-align: center;
        }
        .cap-tengah { position: absolute; z-index: 0; left: 50%; top: 48%; width: 280px; transform: translate(-50%, -50%); opacity: 0.05; pointer-events: none; }
        .isi { position: relative; z-index: 1; padding-bottom: 14mm; }
        .kop { display: block; width: 100%; max-width: 100%; height: auto; margin: 0 0 2mm; object-fit: fill; object-position: top center; }
        .kepala { display: grid; grid-template-columns: 78px 1fr; gap: 8px; align-items: center; width: 100%; }
        .kepala img { width: 70px; height: 70px; object-fit: contain; }
        .naskah { text-align: center; }
        .naskah strong { display: block; font-size: 14px; line-height: 1.15; letter-spacing: 0.01em; }
        .naskah p { margin: 2px 0 0; font-size: 10.5px; line-height: 1.3; }
        .naskah a { color: #1a66c2; }
        .garis-kop { height: 0; margin: 5px 0 8px; border: 0; border-top: 2.5px solid #222; }
        .judul { margin: 4px 0 10px; text-align: center; font-size: 16px; font-weight: 700; letter-spacing: 0.02em; }
        .identitas { width: auto; margin: 0 0 4px 12px; border-collapse: collapse; font-size: 13.5px; }
        .identitas th { width: 140px; padding: 1px 0; font-weight: 700; text-align: left; }
        .identitas td { padding: 1px 8px 1px 0; font-weight: 400; }
        .identitas td.titik { width: 14px; padding-right: 8px; }
        .blok-nilai { }
        .bagian { margin: 8px 0 3px; font-size: 13.5px; font-weight: 700; letter-spacing: 0.04em; }
        table.nilai { width: 100%; border-collapse: collapse; font-size: 12.5px; background: transparent; }
        table.nilai th, table.nilai td { border: 1px solid #111; padding: 3px 6px; background: transparent; }
        table.nilai th { font-weight: 700; text-align: center; }
        table.nilai td.no { width: 40px; text-align: center; }
        table.nilai td.ket { width: 32%; text-align: center; }
        .catatan-judul { margin: 16px 0 8px; text-align: center; font-size: 14px; font-weight: 700; }
        .catatan { min-height: 72px; padding: 10px 14px; border: 1px solid #111; font-size: 13px; line-height: 1.4; text-align: center; background: transparent; }
        .ttd { display: grid; grid-template-columns: 1fr 1fr; margin-top: 18px; font-size: 13.5px; text-align: center; }
        .ttd .tanggal { grid-column: 2; margin: 0 0 12px; font-weight: 700; }
        .ttd .jabatan { font-weight: 700; }
        .ttd .ruang { height: 64px; }
        .kotak-ttd { position: relative; height: 64px; margin: 2px auto 0; }
        .ttd-wali { position: absolute; left: 50%; bottom: -14px; transform: translateX(-50%); height: 100px; width: auto; max-width: 210px; object-fit: contain; z-index: 1; pointer-events: none; }
        .ttd .garis { width: 180px; margin: 0 auto; border-top: 1px solid #222; }
        .ttd .nama-ttd { margin-top: 2px; font-weight: 700; position: relative; z-index: 2; }
        .kotak-ttd + .nama-ttd { margin-top: 0; }
        .mengetahui { margin-top: 12px; text-align: center; font-size: 13.5px; }
        .mengetahui .jabatan, .mengetahui .nama-ttd { font-weight: 700; }
        .kotak-stempel { position: relative; height: 150px; margin: 6px auto 0; }
        .stempel { position: absolute; left: 50%; top: 16px; transform: translateX(-50%); width: 250px; max-width: 90%; height: auto; z-index: 1; pointer-events: none; }
        .kaki { position: absolute; z-index: 2; right: 10mm; bottom: 8mm; left: 10mm; }
        .kaki-garis { display: flex; align-items: flex-start; }
        .kaki-bar { flex: 1; height: 7px; background: linear-gradient(90deg, #b9ddf4, #8ec6ea); }
        .kaki-nomor { width: 26px; height: 22px; margin-left: 0; display: flex; align-items: center; justify-content: center; background: #79b7e2; color: #fff; font-family: "Segoe UI", sans-serif; font-size: 12px; font-weight: 700; }
        .kaki-teks { margin-top: 2px; color: #3d92c6; font-family: "Times New Roman", Times, serif; font-size: 11px; font-style: italic; }
        @media print {
            body { background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .alat { display: none; }
            .lembar {
                width: 210mm;
                min-height: 297mm;
                height: 297mm;
                margin: 0;
                padding: 8mm 10mm 18mm;
                overflow: hidden;
                page-break-after: always;
                break-after: page;
            }
            .lembar:last-of-type {
                page-break-after: auto;
                break-after: auto;
            }
            .kop {
                width: 100%;
                max-width: 100%;
                height: auto;
                object-fit: fill;
            }
            .latar {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
            }
            .kaki {
                position: absolute;
                left: 10mm;
                right: 10mm;
                bottom: 8mm;
            }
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
        $kamar = trim((string) ($row->kamar ?? ''));
        $semester = $periode['semester'];
        $tahun = $periode['tahun'];
        $kaki = collect([$nama, $nis, $kelas, $kamar, $semester, $tahun])->filter(fn (string $nilai): bool => $nilai !== '')->implode(' / ');
        $huruf = 0;
    @endphp

    <section class="lembar">
        @include('kesantrian.partials.raport-cetak-latar', ['logo' => $logo])
        <div class="isi">
        @if ($kop !== '')
            <img class="kop" src="{{ $kop }}" alt="Kop Kesantrian Putri Ibnu Abbas Klaten">
        @else
            <header class="kepala">
                @if ($logo !== '')
                    <img src="{{ $logo }}" alt="Kesantrian Putri">
                @else
                    <span></span>
                @endif
                <div class="naskah">
                    <strong>PONDOK PESANTREN TAHFIDZUL QUR'AN</strong>
                    <strong>SEKOLAH MENENGAH ATAS ISLAM TERPADU</strong>
                    <strong>IBNU ABBAS KLATEN</strong>
                    <p>Alamat : Jl. Klaten-Solo Km 04, Belangwetan, Klaten Utara, Klaten, Jawa Tengah<br>Telp 0821-3618-3960 Email: <a href="mailto:officialkesantrianputriibbas@gmail.com">officialkesantrianputriibbas@gmail.com</a></p>
                </div>
            </header>
            <hr class="garis-kop">
        @endif
        <h2 class="judul">LAPORAN AKHLAK SANTRIWATI</h2>
        <table class="identitas">
            <tr><th>Nama</th><td class="titik">:</td><td>{{ $nama }}</td></tr>
            <tr><th>No. Induk</th><td class="titik">:</td><td>{{ $nis }}</td></tr>
            <tr><th>Kelas</th><td class="titik">:</td><td>{{ $kelas }}</td></tr>
            <tr><th>TP/Semester</th><td class="titik">:</td><td>{{ $tahun }}{{ $semester !== '' ? '/'.$semester : '' }}</td></tr>
            <tr><th>Kamar</th><td class="titik">:</td><td>{{ $kamar }}</td></tr>
        </table>
        @foreach ($halamanPertama as $kelompok)
            @include('kesantrian.partials.raport-cetak-bagian', ['kelompok' => $kelompok, 'huruf' => chr(65 + $huruf), 'nilai' => $row->nilai])
            @php $huruf++; @endphp
        @endforeach
        </div>
        @include('kesantrian.partials.raport-cetak-kaki', ['kaki' => $kaki, 'nomor' => 1])
    </section>

    <section class="lembar">
        @include('kesantrian.partials.raport-cetak-latar', ['logo' => $logo])
        <div class="isi">
        @foreach ($halamanKedua as $kelompok)
            @include('kesantrian.partials.raport-cetak-bagian', ['kelompok' => $kelompok, 'huruf' => chr(65 + $huruf), 'nilai' => $row->nilai])
            @php $huruf++; @endphp
        @endforeach
        <h3 class="catatan-judul">Catatan Wali Kamar</h3>
        <div class="catatan">@if (filled($row->Catatan))“ {{ $row->Catatan }} ”@endif</div>
        <div class="ttd">
            <div></div>
            <div class="tanggal">Klaten, {{ $tanggalTtd }}</div>
            <div>
                <div class="jabatan">Orang Tua / Wali Santri</div>
                <div class="ruang"></div>
                <div class="garis"></div>
            </div>
            <div>
                <div class="jabatan">Wali Kamar</div>
                @if ($tandaTangan !== '')
                    <div class="kotak-ttd">
                        <img class="ttd-wali" src="{{ $tandaTangan }}" alt="">
                    </div>
                @else
                    <div class="ruang"></div>
                    <div class="garis"></div>
                @endif
                @if ($namaWali !== '')
                    <div class="nama-ttd">{{ $namaWali }}</div>
                @endif
            </div>
        </div>
        <div class="mengetahui">
            @if ($stempel !== '')
                <div class="kotak-stempel">
                    <img class="stempel" src="{{ $stempel }}" alt="Mengetahui, Kepala Kesantrian Putri">
                </div>
            @else
                <div>Mengetahui,</div>
                <div class="jabatan">Kepala Kesantrian Putri</div>
                <div class="nama-ttd">Dr. Hj. Elly Damaiwati, S.S., M.Pd</div>
            @endif
        </div>
        </div>
        @include('kesantrian.partials.raport-cetak-kaki', ['kaki' => $kaki, 'nomor' => 2])
    </section>
</body>
</html>
