# Dokumentasi Data Tahfidz untuk Aplikasi Mobile

Dokumen ini menjelaskan **apa yang ditampilkan di sistem Tahfidz**, **field-nya apa**, dan **dari tabel mana**. Fokus untuk layar mobile.

Menu aktif di back office:

1. Data Tahfidz
2. Upload Tahfidz (input admin, biasanya tidak untuk orang tua/siswa)
3. Laporan Capaian

Menu **Setoran (OLD)** sudah disembunyikan di UI, tapi tabel arsipnya masih ada di database.

---

## Tabel utama

| Tabel | Peran | Dipakai layar |
|---|---|---|
| `akademik_upload_tahfidz` | Data tahfidz per siswa per bulan (sumber utama) | Data Tahfidz, Laporan Capaian, Upload |
| `scctcust` | Master siswa (NIS → nama) | Semua layar yang menampilkan Nama |
| `oldakademik_setoran` | Arsip setoran lama (surat/ayat) | Setoran OLD (tersembunyi di UI) |
| `akademik_setoran` | Tabel lama (legacy, tidak dipakai menu aktif) | — |
| `akademik_murajaah` | Tabel lama murojaah (legacy) | — |

Relasi nama siswa:

```text
akademik_upload_tahfidz.NOCUST  →  scctcust.NOCUST  →  scctcust.NMCUST
```

---

## 1) Data Tahfidz (daftar utama)

**Layar:** `/tahfidz/data-setoran`  
**Tabel sumber:** `akademik_upload_tahfidz` + `scctcust`

### Filter yang dipakai

| Filter | Parameter | Keterangan |
|---|---|---|
| Periode | `periode` | Format **YYYYMM** tanpa dash, contoh Oktober 2024 = `202410` |
| Tanggal upload | `dari`, `sampai` | Dari kolom `tgl` |
| Cari | `q` | NIS (`NOCUST`) atau nama (`NMCUST`) |

### Kolom yang ditampilkan

| Label UI | Field DB | Tabel |
|---|---|---|
| Periode | `periode` | `akademik_upload_tahfidz` |
| NIS | `NOCUST` | `akademik_upload_tahfidz` |
| Nama | `NMCUST` | `scctcust` |
| Juz di hapal | `juzzdihapal` | `akademik_upload_tahfidz` |
| Juz posisi | `juzzposisi` | `akademik_upload_tahfidz` |
| Juz total | `juzztotal` | `akademik_upload_tahfidz` |
| Ziadah | `ziadah` | `akademik_upload_tahfidz` |
| Murojaah | `murojaah` | `akademik_upload_tahfidz` |
| Tuhfah | `tuhfah` | `akademik_upload_tahfidz` |
| Jazari | `jazari` | `akademik_upload_tahfidz` |
| Status ujian | `statusujian` | `akademik_upload_tahfidz` |
| Prestasi | `prestasi` | `akademik_upload_tahfidz` |
| Jumlah pertemuan | `jumlahpertemuan` | `akademik_upload_tahfidz` |
| Total kehadiran | `totalkehadiran` | `akademik_upload_tahfidz` |
| Tanggal | `tgl` | `akademik_upload_tahfidz` |

Primary key baris: `urut`.

### Contoh baris untuk mobile

```json
{
  "urut": 12,
  "periode": "202410",
  "periode_label": "Oktober 2024",
  "nis": "1301154344",
  "nama": "Ahmad",
  "juzzdihapal": "30",
  "juzzposisi": "5",
  "juzztotal": "5",
  "ziadah": "0.5",
  "murojaah": "1-2",
  "tuhfah": "lancar",
  "jazari": "dasar",
  "statusujian": "lulus",
  "prestasi": "5 juz",
  "jumlahpertemuan": "8",
  "totalkehadiran": "7",
  "tgl": "2024-10-01"
}
```

---

## 2) Laporan Capaian

**Layar:** `/tahfidz/laporan-capaian`  
**Tabel sumber:** sama, `akademik_upload_tahfidz` + `scctcust`

Bedanya dengan Data Tahfidz:

- Filter utama = **satu atau banyak bulan** (`bulan[]` / `periode` YYYYMM)
- Kolom tampil: Bulan + NIS + Nama + kolom nilai (tanpa kolom Tanggal di tabel capaian)
- Bisa cetak PDF HTML

### Kolom tampilan capaian

| Label UI | Field |
|---|---|
| Bulan | `periode` |
| NIS | `NOCUST` |
| Nama | `NMCUST` |
| Juz di hapal … Total kehadiran | sama seperti kolom nilai Data Tahfidz |

Saran layar mobile:

1. Pilih bulan (bisa multi)
2. Opsional cari NIS/nama
3. Tampilkan daftar capaian
4. Detail satu siswa = baris yang sama

---

## 3) Upload Tahfidz (khusus admin)

**Layar:** `/tahfidz/upload-tahfidz`  
**Menulis ke:** `akademik_upload_tahfidz`

Kolom unggah Excel/CSV (tanpa NIS di template nilai, NIS ikut dari file):

| Header file | Field DB |
|---|---|
| NIS | `NOCUST` |
| Juz di hapal | `juzzdihapal` |
| Juz posisi | `juzzposisi` |
| Juz total | `juzztotal` |
| Ziadah | `ziadah` |
| Murojaah | `murojaah` |
| Tuhfah | `tuhfah` |
| Jazari | `jazari` |
| Status ujian | `statusujian` |
| Prestasi | `prestasi` |
| Jumlah pertemuan | `jumlahpertemuan` |
| Total kehadiran | `totalkehadiran` |

Saat simpan, sistem juga mengisi:

- `periode` = input form (YYYYMM)
- `tgl` = tanggal hari unggah

Mobile orang tua/siswa biasanya **tidak** perlu fitur upload ini.

---

## Struktur tabel `akademik_upload_tahfidz`

| Kolom | Tipe (approx) | Wajib untuk mobile |
|---|---|---|
| `urut` | int PK | ID baris |
| `tgl` | date | Tanggal data |
| `periode` | varchar(10) | Bulan `YYYYMM` |
| `NOCUST` | varchar(15) | NIS |
| `juzzdihapal` | varchar | Juz dihapal |
| `juzzposisi` | varchar | Posisi juz |
| `juzztotal` | varchar | Total juz |
| `ziadah` | varchar | Ziadah |
| `murojaah` | varchar | Murojaah |
| `tuhfah` | varchar | Tuhfah |
| `jazari` | varchar | Jazari |
| `statusujian` | varchar | Status ujian |
| `prestasi` | varchar | Prestasi |
| `jumlahpertemuan` | varchar | Jumlah pertemuan |
| `totalkehadiran` | varchar | Total kehadiran |

Catatan: banyak kolom nilai bertipe string di DB live, bukan angka murni.

---

## Master siswa (`scctcust`) yang relevan

| Kolom | Dipakai untuk |
|---|---|
| `NOCUST` | NIS (join) |
| `NMCUST` | Nama tampilan |
| `CODE02` | Unit/jenjang (kalau nanti filter unit) |
| `DESC02` | Kelas (opsional ditampilkan di mobile) |
| `DESC03` | Kelompok (opsional) |

Saat ini layar Tahfidz aktif menampilkan **NIS + Nama**, belum menampilkan kelas di tabel utama.

---

## Arsip Setoran OLD (tidak aktif di menu)

**Tabel:** `oldakademik_setoran` (+ nama dari `scctcust`)

| Label | Field |
|---|---|
| Tanggal | `tgl` |
| NIS | `NOCUST` |
| Nama | `NMCUST` |
| Surat | `surat` |
| Ayat | `ayat` |
| Ayat akhir | `ayat_akhir` |
| Nilai | `nilai` |
| Tahun akademik | `thn_aka` |
| Juz | `juzz` |
| Halaman | `halaman` |
| Lembar | `lembar` |
| Periode | `periode` |
| Lulus | `lulus` |

Jangan jadikan sumber utama mobile kecuali diminta khusus “riwayat lama”.

---

## API/WS yang sudah ada di `Klaten_IbnuAbbas`

Base: `PORTAL_API_URL` + `?r=...` + token login.

| Rute WS | Method | Isi |
|---|---|---|
| `tahfidz/data` | GET | List data tahfidz (paginated) dari `akademik_upload_tahfidz` |
| `tahfidz/laporan` | GET | Capaian per bulan (`bulan` / `periode`) |
| `tahfidz/simpan` | POST | Simpan upload (admin) |
| `tahfidz/setoran-lama` | GET | Arsip `oldakademik_setoran` |

### Query `tahfidz/data`

- `periode` = `YYYYMM` (opsional)
- `q` = NIS/nama (opsional)
- `halaman`, `jumlah` = pagination

Field response baris:  
`urut, tgl, periode, NOCUST, NMCUST, juzzdihapal, juzzposisi, juzztotal, ziadah, murojaah, tuhfah, jazari, statusujian, prestasi, jumlahpertemuan, totalkehadiran`

### Query `tahfidz/laporan`

- `bulan` = daftar periode `YYYYMM` (bisa banyak)
- Jika kosong: mengembalikan daftar periode yang tersedia + `data: []`

---

## Rekomendasi tampilan mobile

### A. Untuk orang tua / siswa

1. **Ringkasan bulan ini**  
   Ambil 1 baris terbaru `akademik_upload_tahfidz` untuk NIS login.
2. **Riwayat bulanan**  
   List periode + nilai utama: Juz dihapal, Ziadah, Murojaah, Status ujian, Prestasi, Kehadiran.
3. **Detail bulan**  
   Tampilkan semua kolom nilai di atas.

### B. Field prioritas di kartu ringkas

| Prioritas | Field | Alasan |
|---|---|---|
| Tinggi | `periode`, `juzzdihapal`, `juzztotal`, `statusujian`, `prestasi` | Inti capaian |
| Sedang | `ziadah`, `murojaah`, `jumlahpertemuan`, `totalkehadiran` | Progress & kehadiran |
| Rendah | `tuhfah`, `jazari`, `juzzposisi`, `tgl` | Detail tambahan |

### C. Format periode ke label Indonesia

`202410` → `Oktober 2024`  
(pola: 4 digit tahun + 2 digit bulan, **tanpa** dash)

---

## Yang tidak perlu ditampilkan di mobile (default)

- Tombol/form Upload Tahfidz
- Setoran OLD
- Kolom teknis `urut` (boleh dipakai sebagai ID internal saja)
- Tabel legacy `akademik_setoran` / `akademik_murajaah`

---

## File kode terkait

| File | Peran |
|---|---|
| `app/Tahfidz/TahfidzMenu.php` | Menu aktif |
| `app/Http/Controllers/Tahfidz/HafalanController.php` | Query + kolom tampilan |
| `resources/views/tahfidz/hafalan.blade.php` | UI Data Tahfidz |
| `resources/views/tahfidz/laporan-capaian.blade.php` | UI Laporan Capaian |
| `Klaten_IbnuAbbas/lib/Tahfidz.php` | WS native untuk mobile/API |
