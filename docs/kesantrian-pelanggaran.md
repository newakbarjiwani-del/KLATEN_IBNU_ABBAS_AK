# Dokumentasi Pelanggaran & Remisi Kesantrian

Dokumen ini menjelaskan konsep baru input **pelanggaran** dan **remisi**, tabel yang dipakai, tampilan UI, serta kontrak API/WS untuk mobile atau klien lain.

Akses back office: akun `admkes` (Kesantrian).

---

## Ringkasan konsep

| Jenis | Arti | Master pelanggaran | Skor | Label di daftar/rincian |
|---|---|---|---|---|
| **Pelanggaran** | Menambah skor negatif santri | Wajib pilih dari `akademik_ref_langgar` | Diambil dari master (`skor`) → disimpan di `skor_kredit` | Nama jenis pelanggaran |
| **Remisi** | Mengurangi skor berjalan (keringanan) | **Tidak wajib / tidak dipakai** | Diisi manual → disimpan di `skor_debet` (≥ 0) | Teks **Remisi** |

Rumus skor berjalan:

```text
total_skor = total_pelanggaran − total_remisi
          = sum(skor_kredit) − sum(skor_debet)
```

Catatan penting:

- Nilai remisi **selalu non-negatif** (`skor_debet ≥ 0`). Bukan angka minus.
- Remisi **tidak** diikat ke satu baris pelanggaran tertentu.
- Baris remisi baru: `id_pelanggaran = null`, `id_remisi = null`.
- Data remisi lama yang sempat menyimpan `id_remisi` ke master tetap dihitung sebagai remisi; di UI portal ditampilkan sebagai **Remisi**, bukan nama pelanggaran.

---

## Menu di back office

| Menu | URL | Fungsi |
|---|---|---|
| Master Pelanggaran | `/kesantrian/master-pelanggaran` | CRUD referensi jenis + skor (+ import Excel) |
| Input Pelanggaran | `/kesantrian/input-pelanggaran` | Input pelanggaran atau remisi per santri |
| Data Pelanggaran | `/kesantrian/data-pelanggaran` | Rekap per NIS + tahun akademik, modal rincian |

### Form Input Pelanggaran

Field bersama: Jenis, Tahun akademik, Tanggal, NIS/Nama, Keterangan (opsional).

| Jika jenis | Field tambahan |
|---|---|
| Pelanggaran | Pilih pelanggaran (wajib). Skor otomatis dari master (readonly). |
| Remisi | Pilihan pelanggaran disembunyikan. Skor diisi manual (wajib). |

Setelah simpan, riwayat santri menampilkan kolom **Pelanggaran / Remisi**, skor pelanggaran, skor remisi, dan keterangan.

### Rincian (Data Pelanggaran)

Modal menampilkan:

- Total Pelanggaran (`sum skor_kredit`)
- Total Remisi (`sum skor_debet`)
- Total Skor Berjalan (`pelanggaran − remisi`)
- Tabel catatan per tanggal

---

## Tabel database

### `akademik_ref_langgar` (master)

| Kolom | Keterangan |
|---|---|
| `urut` | PK |
| `jenis_pelangaran` | Nama jenis (ejaan kolom tanpa huruf g kedua) |
| `skor` | Skor default untuk pelanggaran |
| `keterangan` | Catatan master |
| `unit` | Unit (SMP / Kuttab / dll.) |
| `deleted_at` | Soft delete |

### `akademik_pelanggaran` (catatan)

| Kolom | Pelanggaran | Remisi (baru) |
|---|---|---|
| `urut` | PK | PK |
| `NOCUST` | NIS | NIS |
| `tgl_kejadian` | Tanggal | Tanggal |
| `thn_aka` | Tahun akademik | Tahun akademik |
| `skor_kredit` | Skor dari master | `null` |
| `skor_debet` | `null` | Skor remisi (≥ 0) |
| `id_pelanggaran` | `urut` master | `null` |
| `id_remisi` | `null` | `null` |
| `keterangan` | Opsional | Opsional (disarankan diisi alasan) |

Relasi nama siswa: `NOCUST` → `scctcust.NOCUST` → `NMCUST`, kelas dari `DESC02`.

### Cara membedakan baris

```text
id_pelanggaran IS NOT NULL  →  Pelanggaran
id_pelanggaran IS NULL      →  Remisi
```

Jangan mengandalkan `id_remisi` untuk data baru (selalu `null`). Untuk data lama, `id_pelanggaran IS NULL` tetap menandai remisi meski `id_remisi` terisi.

---

## Aturan tampilan label

Portal (Laravel) memetakan label seperti ini:

| Kondisi | Label kolom “Pelanggaran / Remisi” | Skor pelanggaran | Skor remisi |
|---|---|---|---|
| `id_pelanggaran` terisi | `jenis_pelangaran` dari master | `skor_kredit` | kosong |
| `id_pelanggaran` kosong | `Remisi` | kosong | `skor_debet` |

Respons mentah WS detail masih bisa mengembalikan `jenis_pelangaran` dari join ke `id_remisi` (data lama). Klien mobile **wajib** menerapkan aturan di atas agar remisi tidak tampil sebagai nama pelanggaran.

---

## API / WS

Base URL (contoh production):

```text
http://103.23.103.43/WS_CLIENT/Klaten_IbnuAbbas/index.php?r=...
```

Auth: login `POST r=masuk`, lalu kirim token `Authorization: Bearer …` dan/atau header `X-Token`.

Source WS: `Klaten_IbnuAbbas/lib/Kesantrian.php`  
Portal memanggil lewat `App\Services\KlatenApi` bila `PORTAL_API_URL` aktif.

### Rute terkait

| Rute | Metode | Fungsi |
|---|---|---|
| `kesantrian/tahun-akademik` | GET | Daftar tahun akademik |
| `kesantrian/pelanggaran` | GET / POST | List / tambah master |
| `kesantrian/pelanggaran/ubah` | POST | Ubah master |
| `kesantrian/pelanggaran/hapus` | POST | Soft delete master |
| `kesantrian/kelas` | GET | Daftar kelas |
| `kesantrian/santri` | GET | Cari NIS/nama (`q`) |
| `kesantrian/data-pelanggaran` | GET | Rekap agregat |
| `kesantrian/data-pelanggaran/detail` | GET | Rincian per NIS |
| `kesantrian/input-pelanggaran` | POST | Simpan pelanggaran atau remisi |

---

## Simpan catatan — `POST kesantrian/input-pelanggaran`

### Body pelanggaran

```json
{
  "nocust": "2021040001",
  "tgl_kejadian": "2026-12-04",
  "jenis": "pelanggaran",
  "id_langgar": 12,
  "thn_aka": "2030/2031 - GANJIL",
  "keterangan": "telat 20 menit ke masjid dari kantin"
}
```

| Field | Wajib | Keterangan |
|---|---|---|
| `nocust` | Ya | NIS |
| `tgl_kejadian` | Ya | `YYYY-MM-DD` |
| `jenis` | Ya | `pelanggaran` |
| `id_langgar` | Ya | `urut` master aktif |
| `thn_aka` | Ya | Harus ada di `mst_thn_aka` |
| `keterangan` | Tidak | Max 255 di WS |
| `skor` | Tidak | Diabaikan; skor diambil dari master |

Hasil simpan: `skor_kredit = master.skor`, `id_pelanggaran = id_langgar`, `skor_debet = null`, `id_remisi = null`.

### Body remisi (kontrak baru)

```json
{
  "nocust": "2021040001",
  "tgl_kejadian": "2026-12-04",
  "jenis": "remisi",
  "skor": 10,
  "thn_aka": "2030/2031 - GANJIL",
  "keterangan": "keringanan setelah izin"
}
```

| Field | Wajib | Keterangan |
|---|---|---|
| `nocust` | Ya | NIS |
| `tgl_kejadian` | Ya | `YYYY-MM-DD` |
| `jenis` | Ya | `remisi` |
| `skor` | Ya | Integer ≥ 0 |
| `thn_aka` | Ya | Tahun akademik |
| `keterangan` | Tidak | Disarankan |
| `id_langgar` | **Tidak** | Jangan dikirim / diabaikan |

Hasil simpan: `skor_debet = skor`, `skor_kredit = null`, `id_pelanggaran = null`, `id_remisi = null`.

### Respons sukses

```json
{
  "sukses": true,
  "urut": 123
}
```

HTTP status: `201`.

### Error umum

| Pesan | Penyebab |
|---|---|
| `NIS, tanggal, jenis, dan tahun akademik wajib benar.` | Field wajib kosong/salah format |
| `Jenis pelanggaran wajib dipilih.` | `jenis=pelanggaran` tanpa `id_langgar` |
| `Jenis pelanggaran tidak ditemukan.` | Master tidak ada / sudah dihapus, **atau WS belum di-update** (masih memaksa `id_langgar` untuk remisi) |

Setelah folder WS di server di-update dari `Klaten_IbnuAbbas/`, remisi tanpa `id_langgar` diterima.

---

## Detail catatan — `GET kesantrian/data-pelanggaran/detail`

Query:

| Parameter | Wajib | Keterangan |
|---|---|---|
| `nis` | Ya | NIS |
| `thn_aka` | Tidak | Filter tahun akademik |
| `nama` | Tidak | Jika satu NIS punya beberapa nama |

Contoh respons:

```json
{
  "sukses": true,
  "nis": "2021040001",
  "nama": "Abdullah Al-Harazi",
  "kelas": "II",
  "total_pelanggaran": 35,
  "total_remisi": 10,
  "total_skor": 25,
  "catatan": [
    {
      "urut": 2,
      "tgl_kejadian": "2026-12-04",
      "skor_kredit": null,
      "skor_debet": 10,
      "id_pelanggaran": null,
      "id_remisi": null,
      "keterangan": "keringanan setelah izin",
      "thn_aka": "2030/2031 - GANJIL",
      "jenis_pelangaran": null
    },
    {
      "urut": 1,
      "tgl_kejadian": "2026-12-04",
      "skor_kredit": 35,
      "skor_debet": null,
      "id_pelanggaran": 12,
      "id_remisi": null,
      "keterangan": "telat 20 menit ke masjid dari kantin",
      "thn_aka": "2030/2031 - GANJIL",
      "jenis_pelangaran": "TELAT KE MASJID"
    }
  ]
}
```

Pemetaan untuk mobile (wajib):

```text
jika id_pelanggaran != null:
  label = jenis_pelangaran (fallback "Pelanggaran")
  skor_pelanggaran = skor_kredit
  skor_remisi = ""
else:
  label = "Remisi"
  skor_pelanggaran = ""
  skor_remisi = skor_debet
```

---

## Rekap daftar — `GET kesantrian/data-pelanggaran`

Query opsional: `halaman`, `jumlah`, `thn_aka`, `kelas`, `q`, `grup`.

Setiap baris agregat per `NOCUST` + `thn_aka`:

| Field | Arti |
|---|---|
| `total_pelanggaran` | `sum(skor_kredit)` |
| `total_remisi` | `sum(skor_debet)` |
| `total_skor` | `total_pelanggaran − total_remisi` |
| `total_catatan` | Jumlah baris catatan |

---

## Portal Laravel (referensi implementasi)

| Bagian | Lokasi |
|---|---|
| Form + JS jenis remisi/pelanggaran | `resources/views/kesantrian/input-pelanggaran.blade.php` |
| Validasi | `app/Http/Requests/Kesantrian/StoreInputPelanggaranRequest.php` |
| Simpan (API atau DB lokal) | `app/Http/Controllers/Kesantrian/InputPelanggaranController.php` |
| Rincian JSON | `app/Http/Controllers/Kesantrian/DataPelanggaranController.php` |
| Model catatan | `app/Models/CatatanPelanggaran.php` |
| Model master | `app/Models/ReferensiPelanggaran.php` |
| WS simpan | `Klaten_IbnuAbbas/lib/Kesantrian.php` → `simpanPelanggaran()` |
| Uji | `tests/Feature/InputPelanggaranTest.php`, `tests/Feature/DataPelanggaranTest.php` |

Portal mengirim remisi ke API **tanpa** `id_langgar`. Pelanggaran tetap mengirim `id_langgar`.

---

## Checklist update WS di server

1. Copy folder `Klaten_IbnuAbbas` (minimal `lib/Kesantrian.php`) ke path WS production.
2. Uji `POST kesantrian/input-pelanggaran` dengan body remisi tanpa `id_langgar`.
3. Pastikan baris tersimpan: `skor_debet` terisi, `id_pelanggaran` dan `id_remisi` null.
4. Buka rincian di portal: label **Remisi**, skor remisi hijau, total skor = pelanggaran − remisi.

---

## Contoh alur mobile

1. Login → simpan token.
2. Ambil tahun akademik + (opsional) master pelanggaran untuk form pelanggaran.
3. Cari santri: `GET kesantrian/santri?q=...`.
4. Simpan pelanggaran atau remisi lewat `POST kesantrian/input-pelanggaran` (kontrak di atas).
5. Tampilkan rincian: `GET kesantrian/data-pelanggaran/detail?nis=...&thn_aka=...` dengan mapping label remisi.
