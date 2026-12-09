# Dokumentasi Tanda Tangan Wali Kamar (Cetak Raport / Mobile)

Dokumen ini menjelaskan **TTD wali kamar** untuk cetak raport kesantrian: dari mana diambil, bagaimana dicocokkan ke santri, bentuk di payload JSON, dan apa yang harus dilakukan aplikasi **mobile** agar gambar TTD muncul saat cetak/PDF.

Dokumen terkait: [`raport-kesantrian-unduh.md`](./raport-kesantrian-unduh.md).

---

## Ringkasan

| Item | Keterangan |
|---|---|
| Tujuan | Gambar TTD di kolom **Wali Kamar** / **Wali Hujroh** pada lembar cetak |
| Upload | Back office Kesantrian → menu **Data Raport Kesantrian** → blok “Tanda tangan wali kamar” |
| Penyimpanan file | Remote HTTP API (bukan `storage` lokal Laravel): `{RAPORT_STORAGE_HOST}/Klaten_IbnuAbbas/uploadttd/uploads/` |
| Metadata | Tabel `ttd_wali_kamar` (`nama`, `berkas`, soft delete) |
| Sumber nama di cetak | Data tambahan siswa atribut **Wali Hujroh** (`siswa_atribut` + `siswa_atribut_nilai`) |
| Di payload cetak | `data.tanda_tangan.gambar_wali` = data URI `data:image/...;base64,...` (bisa string kosong) |
| Fallback | Hanya nama yang dinormalisasi sama dengan `Syahidati Nur Shofi, S.Ag` → aset `raport-kesantrian-ttd.png` |

Jika mobile belum menampilkan TTD, biasanya karena **field `gambar_wali` diabaikan**, masih memakai aset lokal statis, atau mengharapkan path file lokal yang tidak ada di perangkat.

---

## Alur data (end-to-end)

```text
1) Admin unggah TTD di portal Kesantrian
   → POST file ke server uploadttd (API sama pola raport)
   → Simpan baris ttd_wali_kamar (nama + nama file)

2) Santri punya nilai atribut "Wali Hujroh" = nama wali
   (dari sync/unggah data tambahan siswa)

3) Saat cetak / cetak-data:
   RaportKesantrianCetakBuilder::tandaTanganWali(nama_wali)
   → cocokkan nama (normalisasi) ke ttd_wali_kamar
   → ambil berkas remote → encode base64 data URI
   → isi tanda_tangan.gambar_wali

4) Mobile / PDF generator:
   pakai gambar_wali langsung di <img src="..."> / Image.fromBase64
   (jangan fetch ulang path lokal)
```

---

## Tabel `ttd_wali_kamar`

| Kolom | Arti |
|---|---|
| `id` | PK |
| `nama` | Nama wali kamar (teks yang dipilih saat upload) |
| `berkas` | Nama file di remote (`ttd-wali-hujroh-xxxx.png`) **atau** path lama lokal `ttd-wali/...` |
| `deleted_at` | Soft delete |

### Normalisasi nama (wajib sama di mobile bila matching sendiri)

Fungsi di backend: `TtdWaliKamar::kunci($nama)`

```text
lowercase + trim + buang karakter non [a-z0-9]
contoh: "Ustadz Ali" → "ustadzali"
         "Ust. Ali"  → "ustali"   ← beda kunci!
```

Pencocokan **bukan** `LIKE` bebas. Nama di atribut Wali Hujroh harus selaras dengan nama yang dipilih saat upload TTD.

---

## Penyimpanan file remote

| Env / config | Default |
|---|---|
| `RAPORT_STORAGE_HOST` | `http://101.50.2.56` |
| `RAPORT_TTD_PATH` | `/Klaten_IbnuAbbas/uploadttd` |

- Upload: `POST {host}{path}/index.php` multipart field `file` + `submit=Upload`
- File tersimpan: `{host}{path}/uploads/{nama_file}`
- Folder `uploads/` di server harus **writable**
- Preview di portal HTTPS **tidak** memakai URL HTTP mentah (mixed content); dilayani lewat route Laravel proxy

Mobile **tidak perlu** mengakses folder `uploadttd` langsung jika memakai endpoint `cetak-data` (sudah dapat base64).

---

## Kontrak field di payload cetak

Endpoint Laravel:

```http
GET /kesantrian/data-raport-kesantrian/{urut}/cetak-data?versi=v1|v2&unit=KUTTAB
```

Cuplikan relevan:

```json
{
  "sukses": true,
  "data": {
    "identitas": {
      "wali_hujroh": "wali hujroh"
    },
    "tanggal_ttd": "20 Juni 2026",
    "tanda_tangan": {
      "nama_wali": "wali hujroh",
      "gambar_wali": "data:image/png;base64,iVBORw0KGgo...",
      "stempel": "data:image/png;base64,...",
      "logo": "data:image/png;base64,...",
      "kop": ""
    }
  }
}
```

### Aturan untuk mobile

| Kondisi | Perilaku UI cetak |
|---|---|
| `gambar_wali` **tidak kosong** | Tampilkan gambar TTD di area Wali Kamar / Wali Hujroh |
| `gambar_wali === ""` | Tampilkan ruang kosong + garis (siap tanda tangan basah), **jangan** pakai placeholder rusak |
| `nama_wali` tidak kosong | Tampilkan nama di bawah area TTD |
| V1 Putri | `stempel` biasanya terisi (gambar Mengetahui + stempel + nama kepala) |
| V2 Putra | `stempel` biasanya kosong; teks Mengetahui dari `layout.mengetahui` |

**Jangan** hardcode path seperti `storage/ttd-wali/...` atau URL FTP di client mobile.

---

## Letak di layout cetak

### V1 (Putri) — halaman 2

- Blok kanan: jabatan **Wali Kamar**
- Jika ada `gambar_wali`: bungkus di kotak TTD, gambar absolute agar tidak mendorong layout
- Stempel Mengetahui di bawah (pakai `stempel` bila ada)

Referensi Blade: `resources/views/kesantrian/raport-kesantrian-cetak.blade.php`  
Export mobile: `export-mobile-raport-kesantrian/design/v1/`

Cuplikan pola:

```blade
@if ($tandaTangan !== '')
    <div class="kotak-ttd">
        <img class="ttd-wali" src="{{ $tandaTangan }}" alt="">
    </div>
@else
    <div class="ruang"></div>
    <div class="garis"></div>
@endif
```

CSS penting (sudah di design V1/V2):

```css
.kotak-ttd { position: relative; height: 92px; }
.ttd-wali {
  position: absolute;
  left: 50%;
  bottom: -18px;
  transform: translateX(-50%);
  height: 118px;
  width: auto;
  max-width: 240px;
  object-fit: contain;
  z-index: 1;
  pointer-events: none;
}
```

### V2 (Putra / Tripoli) — halaman 2

- Area **Wali Hujroh** memakai `gambar_wali` yang sama
- Tidak mengandalkan stempel gambar; pakai teks `layout.mengetahui`

Referensi: `resources/views/kesantrian/raport-kesantrian-cetak-tripoli.blade.php`  
Export: `export-mobile-raport-kesantrian/design/v2/`

---

## Checklist perbaikan mobile (TTD belum muncul)

1. Pastikan response `cetak-data` berisi `data.tanda_tangan.gambar_wali` (buka di Postman / log).
2. Jika string kosong:
   - Cek di portal apakah TTD untuk nama wali itu sudah diunggah.
   - Cek nilai atribut **Wali Hujroh** santri sama (setelah normalisasi) dengan nama di `ttd_wali_kamar`.
3. Jika string terisi base64 tapi UI kosong:
   - Pastikan widget PDF/HTML memakai `src` = seluruh data URI (termasuk prefix `data:image/png;base64,`).
   - Jangan potong prefix; jangan treat sebagai path file.
4. Salin ulang folder `export-mobile-raport-kesantrian/design/` (V1/V2 + CSS `.ttd-wali`) ke project mobile.
5. Jangan mengandalkan hanya aset `assets/raport-kesantrian-ttd.png` — itu **fallback Syahidati saja**, bukan TTD semua wali.

---

## Endpoint back office terkait TTD

| Method | Route name | Fungsi |
|---|---|---|
| `POST` | `kesantrian.ttd-wali-kamar.store` | Unggah / ganti TTD |
| `DELETE` | `kesantrian.ttd-wali-kamar.destroy` | Hapus metadata TTD |
| `GET` | `kesantrian.ttd-wali-kamar.berkas` | Preview gambar (proxy HTTPS-safe) |

Auth: session portal + akses `admkes`.

Validasi unggah: `jpg,jpeg,png,webp`, maks 2 MB.

---

## Source of truth di kode

| File | Peran |
|---|---|
| `app/Services/RaportKesantrianCetakBuilder.php` | Susun payload; `tandaTanganWali()` |
| `app/Models/TtdWaliKamar.php` | Model + `kunci()` |
| `app/Http/Controllers/Kesantrian/TtdWaliKamarController.php` | CRUD + proxy berkas |
| `app/Services/RaportFileStorage.php` | Upload/baca remote `TTD` |
| `ws/Klaten_IbnuAbbas/uploadttd/index.php` | Script penerima upload di server file |
| `export-mobile-raport-kesantrian/` | Design + aset siap salin ke mobile |

---

## Catatan untuk WS native mobile

Bila mobile memakai `{PORTAL_API_URL}/?r=kesantrian/raport-kesantrian/cetak-data`, response **harus** menyertakan `tanda_tangan.gambar_wali` dengan logika yang sama seperti `RaportKesantrianCetakBuilder` (cocok nama → remote file → data URI).

Tanpa field itu, cetak mobile tidak akan punya TTD meskipun portal web sudah menampilkan tanda tangan.
