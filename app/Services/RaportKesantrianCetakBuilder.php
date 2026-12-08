<?php

namespace App\Services;

use App\Models\SiswaAtribut;
use App\Models\SiswaAtributNilai;
use App\Models\TtdWaliKamar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RaportKesantrianCetakBuilder
{
    public const VERSI_V1 = 'v1';

    public const VERSI_V2 = 'v2';

    /**
     * Susun payload design cetak untuk HTML, JSON API, atau generator PDF.
     *
     * @param  Collection<int, object>  $kategori
     * @return array{
     *     versi: string,
     *     berkas: string,
     *     identitas: array<string, string>,
     *     periode: array{tahun: string, semester: string},
     *     tanggal_ttd: string,
     *     catatan: string,
     *     catatan_pelanggaran: string,
     *     kategori: list<array{huruf: string, nama: string, butir: list<array{no: int, nama: string, nilai: string}>}>,
     *     halaman_pertama: list<array{huruf: string, nama: string, butir: list<array{no: int, nama: string, nilai: string}>}>,
     *     halaman_kedua: list<array{huruf: string, nama: string, butir: list<array{no: int, nama: string, nilai: string}>}>,
     *     tanda_tangan: array{nama_wali: string, gambar_wali: string, stempel: string, logo: string, kop: string},
     *     layout: array<string, mixed>
     * }
     */
    public function buat(object $row, Collection $kategori, string $versi = self::VERSI_V1): array
    {
        $versi = $versi === self::VERSI_V2 ? self::VERSI_V2 : self::VERSI_V1;
        $periode = $this->pecahPeriode((string) ($row->periode ?? ''));
        $nama = trim((string) ($row->NMCUST ?? ''));
        $nis = trim((string) ($row->NOCUST ?? ''));
        $kelas = trim((string) ($row->kelas ?? ''));
        $kamar = trim((string) ($row->kamar ?? ''));
        $hujroh = trim((string) ($row->hujroh ?? ''));
        $namaWali = $this->namaWaliKamar($row);
        $wali = $namaWali !== '' ? $namaWali : trim((string) ($row->wali_hujroh ?? ''));
        $semuaKategori = $this->susunKategori($kategori, is_array($row->nilai ?? null) ? $row->nilai : []);
        $nisAman = preg_replace('/[^\p{L}\p{N}_-]+/u', '', $nis) ?: 'raport';

        if ($versi === self::VERSI_V2) {
            return [
                'versi' => self::VERSI_V2,
                'berkas' => 'rapor-kesantrian-v2-'.$nisAman.'.html',
                'identitas' => [
                    'nama' => $nama,
                    'nis' => $nis,
                    'kelas' => $kelas,
                    'semester' => $periode['semester'],
                    'hujroh' => $hujroh,
                    'wali_hujroh' => $wali,
                    'kamar' => $kamar,
                ],
                'periode' => $periode,
                'tanggal_ttd' => $this->tanggalIndonesia($row->tgl ?? null),
                'catatan' => trim((string) ($row->Catatan ?? '')),
                'catatan_pelanggaran' => $this->catatanPelanggaranSiswa($nis, trim((string) ($row->periode ?? ''))),
                'kategori' => $semuaKategori,
                'halaman_pertama' => $semuaKategori,
                'halaman_kedua' => [],
                'tanda_tangan' => [
                    'nama_wali' => $wali,
                    'gambar_wali' => $this->tandaTanganWali($wali),
                    'stempel' => '',
                    'logo' => $this->gambar('kesantrian-putri.png'),
                    'kop' => '',
                ],
                'layout' => $this->layoutV2(),
            ];
        }

        return [
            'versi' => self::VERSI_V1,
            'berkas' => 'laporan-akhlak-'.$nisAman.'.html',
            'identitas' => [
                'nama' => $nama,
                'nis' => $nis,
                'kelas' => $kelas,
                'kamar' => $kamar,
                'tp_semester' => trim($periode['tahun'].($periode['semester'] !== '' ? '/'.$periode['semester'] : '')),
                'hujroh' => $hujroh,
                'wali_hujroh' => $wali,
            ],
            'periode' => $periode,
            'tanggal_ttd' => $this->tanggalIndonesia($row->tgl ?? null),
            'catatan' => trim((string) ($row->Catatan ?? '')),
            'catatan_pelanggaran' => '',
            'kategori' => $semuaKategori,
            'halaman_pertama' => array_slice($semuaKategori, 0, 3),
            'halaman_kedua' => array_values(array_slice($semuaKategori, 3)),
            'tanda_tangan' => [
                'nama_wali' => $wali,
                'gambar_wali' => $this->tandaTanganWali($wali),
                'stempel' => $this->gambar('raport-kesantrian-stempel.png'),
                'logo' => $this->gambar('kesantrian-putri.png'),
                'kop' => $this->gambar('raport-kesantrian-kop.png'),
            ],
            'layout' => $this->layoutV1(),
        ];
    }

    /**
     * Data view Blade yang sudah dipakai unduhan HTML sekarang.
     *
     * @param  Collection<int, object>  $kategori
     * @return array<string, mixed>
     */
    public function dataView(object $row, Collection $kategori, string $versi = self::VERSI_V1): array
    {
        $payload = $this->buat($row, $kategori, $versi);
        $periode = $payload['periode'];
        $namaWali = $payload['tanda_tangan']['nama_wali'];

        if ($payload['versi'] === self::VERSI_V2) {
            return [
                'row' => $row,
                'kategori' => $kategori,
                'periode' => $periode,
                'tanggalTtd' => $payload['tanggal_ttd'],
                'logo' => $payload['tanda_tangan']['logo'],
                'namaWali' => $namaWali,
                'tandaTangan' => $payload['tanda_tangan']['gambar_wali'],
                'catatanPelanggaran' => $payload['catatan_pelanggaran'],
                'berkas' => $payload['berkas'],
            ];
        }

        return [
            'row' => $row,
            'halamanPertama' => $kategori->take(3),
            'halamanKedua' => $kategori->slice(3)->values(),
            'periode' => $periode,
            'tanggalTtd' => $payload['tanggal_ttd'],
            'logo' => $payload['tanda_tangan']['logo'],
            'kop' => $payload['tanda_tangan']['kop'],
            'stempel' => $payload['tanda_tangan']['stempel'],
            'namaWali' => $namaWali,
            'tandaTangan' => $payload['tanda_tangan']['gambar_wali'],
            'berkas' => $payload['berkas'],
        ];
    }

    /**
     * @return array{tahun: string, semester: string}
     */
    public function pecahPeriode(string $periode): array
    {
        $periode = trim($periode);

        if (preg_match('/^(\d{4})\s*\/\s*(\d{4})\s*[-–]\s*(.+)$/u', $periode, $cocok) === 1) {
            return [
                'tahun' => $cocok[1].'-'.$cocok[2],
                'semester' => mb_convert_case(mb_strtolower(trim($cocok[3])), MB_CASE_TITLE, 'UTF-8'),
            ];
        }

        return [
            'tahun' => $periode,
            'semester' => '',
        ];
    }

    public function tanggalIndonesia(mixed $value): string
    {
        if (! filled($value)) {
            return '';
        }

        $tanggal = Carbon::parse($value);
        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $tanggal->day.' '.$bulan[$tanggal->month].' '.$tanggal->year;
    }

    public function catatanPelanggaranSiswa(string $nis, string $periode): string
    {
        if ($nis === '' || ! Schema::hasTable('akademik_pelanggaran') || ! Schema::hasTable('akademik_ref_langgar')) {
            return 'Tidak ada';
        }

        try {
            $daftar = DB::table('akademik_pelanggaran as p')
                ->leftJoin('akademik_ref_langgar as r', 'r.urut', '=', 'p.id_pelanggaran')
                ->where('p.NOCUST', $nis)
                ->whereNotNull('p.id_pelanggaran')
                ->when($periode !== '', fn ($query) => $query->where('p.thn_aka', $periode))
                ->orderBy('p.tgl_kejadian')
                ->orderBy('p.urut')
                ->get([
                    'r.jenis_pelangaran',
                    'p.keterangan',
                ]);
        } catch (Throwable) {
            return 'Tidak ada';
        }

        $teks = $daftar
            ->map(function (object $item): string {
                $jenis = trim((string) ($item->jenis_pelangaran ?? ''));
                $keterangan = trim((string) ($item->keterangan ?? ''));

                return $jenis !== '' ? $jenis : $keterangan;
            })
            ->filter(fn (string $nilai): bool => $nilai !== '')
            ->unique()
            ->values();

        return $teks->isEmpty() ? 'Tidak ada' : $teks->implode('; ');
    }

    public function namaWaliKamar(object $row): string
    {
        if (! isset($row->CUSTID) || ! Schema::hasTable('siswa_atribut') || ! Schema::hasTable('siswa_atribut_nilai')) {
            return '';
        }

        $atributId = SiswaAtribut::query()->where('nama', 'Wali Hujroh')->value('id');

        if ($atributId === null) {
            return '';
        }

        return trim((string) SiswaAtributNilai::query()
            ->where('CUSTID', $row->CUSTID)
            ->where('atribut_id', $atributId)
            ->value('nilai'));
    }

    public function tandaTanganWali(string $nama): string
    {
        $kunci = TtdWaliKamar::kunci($nama);

        if ($kunci === '') {
            return '';
        }

        if (Schema::hasTable('ttd_wali_kamar')) {
            $tersimpan = TtdWaliKamar::query()->get()->first(
                fn (TtdWaliKamar $ttd): bool => TtdWaliKamar::kunci($ttd->nama) === $kunci
            );

            if ($tersimpan !== null) {
                return $this->berkasData((string) $tersimpan->berkas);
            }
        }

        if ($kunci === TtdWaliKamar::kunci('Syahidati Nur Shofi, S.Ag')) {
            return $this->gambar('raport-kesantrian-ttd.png');
        }

        return '';
    }

    public function gambar(string $berkas): string
    {
        $path = public_path($berkas);

        if (! is_file($path)) {
            return '';
        }

        $isi = file_get_contents($path);

        if ($isi === false) {
            return '';
        }

        return 'data:image/png;base64,'.base64_encode($isi);
    }

    /**
     * @param  Collection<int, object>  $kategori
     * @param  array<int|string, mixed>  $nilai
     * @return list<array{huruf: string, nama: string, butir: list<array{no: int, nama: string, nilai: string}>}>
     */
    private function susunKategori(Collection $kategori, array $nilai): array
    {
        $hasil = [];
        $huruf = 0;

        foreach ($kategori as $kelompok) {
            $butir = [];
            $items = $kelompok->items ?? collect();

            foreach ($items as $index => $item) {
                $butir[] = [
                    'no' => $index + 1,
                    'nama' => trim((string) ($item->nama ?? '')),
                    'nilai' => trim((string) ($nilai[$item->id] ?? '')),
                ];
            }

            $hasil[] = [
                'huruf' => chr(65 + $huruf),
                'nama' => trim((string) ($kelompok->nama ?? '')),
                'butir' => $butir,
            ];
            $huruf++;
        }

        return $hasil;
    }

    /**
     * @return array<string, mixed>
     */
    private function layoutV1(): array
    {
        return [
            'judul' => 'LAPORAN AKHLAK SANTRIWATI',
            'halaman' => 2,
            'halaman_1' => ['identitas', 'kategori_awal'],
            'halaman_2' => ['kategori_lanjutan', 'catatan_wali_kamar', 'ttd_orang_tua', 'ttd_wali_kamar', 'mengetahui_stempel'],
            'mengetahui' => [
                'label' => 'Mengetahui,',
                'jabatan' => 'Kepala Kesantrian Putri',
                'nama' => 'Dr. Hj. Elly Damaiwati, S.S., M.Pd',
                'stempel_file' => 'raport-kesantrian-stempel.png',
            ],
            'kaki' => true,
            'watermark' => 'Pesantren Ibnu Abbas Klaten',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function layoutV2(): array
    {
        return [
            'judul' => 'RAPOR KESANTRIAN PUTRA',
            'subjudul' => 'PPTQ IBNU ABBAS KLATEN',
            'jenjang_kop' => 'SEKOLAH MENENGAH PERTAMA ISLAM TERPADU',
            'halaman' => 2,
            'halaman_1' => ['identitas', 'semua_kategori'],
            'halaman_2' => ['catatan_pelanggaran', 'amanat_wali_hujroh', 'ttd_kepala_putra', 'ttd_wali_hujroh'],
            'mengetahui' => [
                'label' => 'Mengetahui,',
                'jabatan' => 'Kepala Kesantrian Putra',
                'nama' => 'Ust. Ashim, Lc.',
                'stempel_file' => null,
            ],
            'kontak' => [
                'telp' => '0877-7857-9794',
                'email' => 'kesekretariatanputra@gmail.com',
            ],
            'kaki' => true,
            'watermark' => 'Pesantren Ibnu Abbas Klaten',
        ];
    }

    private function berkasData(string $path): string
    {
        $isi = null;

        if (str_starts_with($path, 'ttd-wali/') && ! str_contains($path, '..') && Storage::disk('local')->exists($path)) {
            $lokal = Storage::disk('local')->get($path);
            $isi = is_string($lokal) ? $lokal : null;
        } elseif ($path !== '' && ! str_contains($path, '/') && ! str_contains($path, '\\') && ! str_contains($path, '..')) {
            $isi = app(RaportFileStorage::class)->contents(RaportFileStorage::TTD, $path);
        }

        if (! is_string($isi) || $isi === '') {
            return '';
        }

        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode($isi);
    }
}
