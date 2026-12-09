# Design Unduhan Raport Kesantrian (V1 & V2) + API/WS PDF

Dokumen ini merangkum design dua jenis unduhan raport kesantrian yang sudah ada di back office, serta kontrak data/API agar aplikasi mobile bisa mengunduh berkas PDF lewat API/WS.

## Ringkasan

| Versi | Tombol UI | Layout | Endpoint HTML saat ini |
|---|---|---|---|
| **V1** | Unduh | Laporan Akhlak Santriwati (Putri) | `GET /kesantrian/data-raport-kesantrian/{urut}/unduh` |
| **V2** | Unduh V2 | Rapor Kesantrian Putra (Tripoli) | `GET /kesantrian/data-raport-kesantrian/{urut}/unduh-v2` |

Saat ini kedua endpoint mengembalikan **HTML siap cetak** (`Content-Disposition: attachment`). Mobile sebaiknya memakai **payload JSON design** dulu, lalu server menghasilkan PDF dari payload yang sama.

Source of truth payload:

- Class: `App\Services\RaportKesantrianCetakBuilder`
- Method: `buat($row, $kategori, $versi)` → array JSON-serializable
- Method: `dataView(...)` → data Blade unduhan HTML

## Sumber data

| Field | Sumber |
|---|---|
| NIS, nama, kelas | `akademik_raport_kesantrian` + `scctcust` |
| Periode / semester | `r.periode` (contoh `2025/2026 - GENAP`) |
| Tanggal TTD | `r.tgl` → teks Indonesia (`20 Juni 2026`) |
| Nilai butir | `akademik_nilai_raport_kesantrian` |
| Kategori/butir | `KategoriRaportKesantrian::untuk($unit)` |
| Kamar / Hujroh / Wali Hujroh | `siswa_atribut` + `siswa_atribut_nilai` (jenis teks) |
| TTD wali | `ttd_wali_kamar` (cocok nama Wali Hujroh), fallback `public/raport-kesantrian-ttd.png` hanya untuk Syahidati — detail mobile: [`kesantrian-ttd-wali-kamar.md`](kesantrian-ttd-wali-kamar.md) |
| Stempel Putri (V1) | `public/raport-kesantrian-stempel.png` (sudah berisi Mengetahui + stempel + nama) |
| Catatan / amanat | `r.Catatan` |
| Catatan pelanggaran (V2) | `akademik_pelanggaran` + `akademik_ref_langgar`, filter `NOCUST` + `thn_aka = periode`, hanya baris `id_pelanggaran` (bukan remisi). Kosong → `Tidak ada` |

## Design layout V1 (Putri)

Judul: **LAPORAN AKHLAK SANTRIWATI**

### Halaman 1

1. Kop Putri (`raport-kesantrian-kop.png`) atau teks fallback
2. Identitas: Nama, No. Induk, Kelas, TP/Semester, Kamar
3. Kategori index 0–2 (huruf A–C) + tabel No / Kegiatan / Keterangan

### Halaman 2

1. Kategori sisanya (D, E, …)
2. Catatan Wali Kamar (`Catatan`)
3. TTD: Orang Tua / Wali Santri (kosong) + Wali Kamar (gambar + nama)
4. Mengetahui + stempel Kepala Kesantrian Putri
5. Watermark teks diagonal + logo pusat transparan
6. Kaki biru nomor halaman

Blade: `resources/views/kesantrian/raport-kesantrian-cetak.blade.php`

## Design layout V2 (Tripoli / Putra)

Judul: **RAPOR KESANTRIAN PUTRA**  
Subjudul: PPTQ IBNU ABBAS KLATEN  
Kop teks: SMPIT + kontak putra

### Halaman 1

1. Identitas: Nama, Kelas, Semester, Hujroh, Wali Hujroh
2. Semua kategori (A, B, C, …) dalam satu halaman

### Halaman 2

1. CATATAN PELANGGARAN (dari data pelanggaran siswa)
2. AMANAT WALI HUJROH (`Catatan`)
3. Kiri: Mengetahui + Kepala Kesantrian Putra + `Ust. Ashim, Lc.`
4. Kanan: tanggal + Wali Hujroh + TTD/nama
5. Watermark + kaki

Blade: `resources/views/kesantrian/raport-kesantrian-cetak-tripoli.blade.php`  
Referensi visual lama: `tamplateRaportKesTripoli.html` (hasil pdf2html, jangan dipakai runtime)

## Bentuk payload JSON (kontrak mobile)

```json
{
  "sukses": true,
  "data": {
    "versi": "v2",
    "berkas": "rapor-kesantrian-v2-2021040001.html",
    "identitas": {
      "nama": "Abdullah Al-Harazi",
      "nis": "2021040001",
      "kelas": "8 A1",
      "semester": "Genap",
      "hujroh": "TRIPOLI",
      "wali_hujroh": "Ust. Nur Kholis Ridho",
      "kamar": "Kamar-B"
    },
    "periode": { "tahun": "2025-2026", "semester": "Genap" },
    "tanggal_ttd": "20 Juni 2026",
    "catatan": "Tetap semangat rendah hati.",
    "catatan_pelanggaran": "Tidak ada",
    "kategori": [
      {
        "huruf": "A",
        "nama": "Ibadah",
        "butir": [
          { "no": 1, "nama": "Sholat Dhuha", "nilai": "A" }
        ]
      }
    ],
    "halaman_pertama": [],
    "halaman_kedua": [],
    "tanda_tangan": {
      "nama_wali": "Ust. Nur Kholis Ridho",
      "gambar_wali": "data:image/png;base64,...",
      "stempel": "",
      "logo": "data:image/png;base64,...",
      "kop": ""
    },
    "layout": {
      "judul": "RAPOR KESANTRIAN PUTRA",
      "halaman": 2,
      "mengetahui": {
        "label": "Mengetahui,",
        "jabatan": "Kepala Kesantrian Putra",
        "nama": "Ust. Ashim, Lc."
      }
    }
  }
}
```

Catatan:

- `tanda_tangan.*.gambar_*` berupa data URI base64 agar mobile/PDF generator tidak perlu akses file lokal.
- Khusus TTD wali kamar (`gambar_wali`): lihat checklist mobile di [`kesantrian-ttd-wali-kamar.md`](kesantrian-ttd-wali-kamar.md).
- Untuk V1, `halaman_pertama` = 3 kategori pertama, `halaman_kedua` = sisanya.
- Untuk V2, semua kategori ada di `kategori` / `halaman_pertama`.

## Endpoint yang sudah / akan dipakai

### A. Back office Laravel (sudah ada)

```http
GET /kesantrian/data-raport-kesantrian/{urut}/unduh?unit=KUTTAB
GET /kesantrian/data-raport-kesantrian/{urut}/unduh-v2?unit=KUTTAB
```

Auth: session login portal + akses `admkes`.

### B. Payload JSON design (Laravel) — sudah ada

```http
GET /kesantrian/data-raport-kesantrian/{urut}/cetak-data?versi=v1|v2&unit=KUTTAB
```

Auth: session login portal + akses `admkes` (sama seperti unduh HTML).

Response: objek di atas (`sukses` + `data`). Endpoint ini yang dipakai mobile untuk preview atau sebagai input generator PDF.

### C. WS native (rencana mobile) — `Klaten_IbnuAbbas`

Samakan gaya rute yang sudah ada (`?r=kesantrian/...` + token).

#### 1) Ambil design JSON

```http
GET {PORTAL_API_URL}/?r=kesantrian/raport-kesantrian/cetak-data
  &urut=120
  &versi=v2
```

Response sama dengan kontrak payload.

#### 2) Unduh PDF

```http
GET {PORTAL_API_URL}/?r=kesantrian/raport-kesantrian/unduh-pdf
  &urut=120
  &versi=v1|v2
```

Response sukses:

- `Content-Type: application/pdf`
- `Content-Disposition: attachment; filename="rapor-kesantrian-v2-{NIS}.pdf"`
- body binary PDF

Response gagal JSON:

```json
{ "sukses": false, "pesan": "Raport tidak ditemukan." }
```

## Alur mobile yang disarankan

```text
Mobile login → token WS
  → pilih raport (urut)
  → GET cetak-data?versi=v2   (opsional: preview di app)
  → GET unduh-pdf?versi=v2    (simpan/buka PDF)
```

Jangan render PDF di device dari HTML Blade. Gunakan payload JSON yang sama, PDF digenerate di server.

## Rencana implementasi PDF di server

1. Pakai `RaportKesantrianCetakBuilder::buat()` sebagai input tunggal.
2. Pilih library PDF (butuh persetujuan dependency), misalnya Dompdf / Browsershot / Snappy.
3. Render dari Blade yang sudah ada **atau** dari template PDF khusus yang membaca payload JSON.
4. Jangan set `Content-Length` manual jika middleware/injection bisa menambah body (pernah memotong stempel HTML).
5. Batasi akses: token valid + unit akun cocok dengan siswa raport.

## File terkait

| File | Peran |
|---|---|
| `app/Services/RaportKesantrianCetakBuilder.php` | Source design/payload |
| `app/Http/Controllers/Kesantrian/DataRaportKesantrianController.php` | Unduh HTML + JSON data |
| `resources/views/kesantrian/raport-kesantrian-cetak.blade.php` | Template V1 |
| `resources/views/kesantrian/raport-kesantrian-cetak-tripoli.blade.php` | Template V2 |
| `public/raport-kesantrian-*.png` | Aset V1 |
| `tamplateRaportKesTripoli.html` | Referensi visual saja |

## Belum termasuk di tahap ini

- Generate binary PDF (butuh library + approval dependency)
- Endpoint WS PDF di `Klaten_IbnuAbbas` (desain kontrak sudah di atas)
- Auth khusus orang tua/siswa (saat ini scope admin kesantrian)
