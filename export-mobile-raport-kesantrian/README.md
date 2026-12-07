# Export desain Raport Kesantrian (siap pindah ke mobile)

Folder ini berisi semua yang dibutuhkan untuk meniru unduhan raport kesantrian V1 & V2 di project mobile.

## Isi folder

```text
export-mobile-raport-kesantrian/
├── README.md
├── docs/
│   └── raport-kesantrian-unduh.md          # kontrak data + rencana API/WS PDF
├── payload/
│   └── RaportKesantrianCetakBuilder.php    # source payload JSON (Laravel)
├── assets/
│   ├── raport-kesantrian-kop.png           # kop V1
│   ├── raport-kesantrian-stempel.png       # stempel Mengetahui V1
│   ├── raport-kesantrian-ttd.png           # fallback TTD Syahidati
│   └── kesantrian-putri.png                # logo watermark tengah
└── design/
    ├── v1/
    │   └── raport-kesantrian-cetak.blade.php
    ├── v2/
    │   └── raport-kesantrian-cetak-tripoli.blade.php
    └── partials/
        ├── raport-cetak-latar.blade.php    # watermark diagonal + logo
        ├── raport-cetak-bagian.blade.php   # tabel kategori/nilai
        └── raport-cetak-kaki.blade.php     # kaki biru nomor halaman
```

## Mana yang desain final sistem

| Versi | File desain |
|---|---|
| V1 Unduh | `design/v1/raport-kesantrian-cetak.blade.php` + `partials/*` + aset kop/stempel |
| V2 Unduh V2 | `design/v2/raport-kesantrian-cetak-tripoli.blade.php` + `partials/*` |

Watermark ada di `design/partials/raport-cetak-latar.blade.php`.  
Stempel V1 ada di `assets/raport-kesantrian-stempel.png` (sudah berisi tulisan Mengetahui + stempel + nama).

## Cara pakai di mobile

1. Salin seluruh folder ini ke project mobile.
2. Untuk preview/HTML: render Blade/HTML dari `design/` dengan data dari API `cetak-data`.
3. Untuk PDF: generate di server dari payload builder, jangan andalkan HTML Blade mentah di device.
4. Path `@include('kesantrian.partials....')` di Blade Laravel perlu disesuaikan di project mobile (partial ada di `design/partials/`).

## Endpoint data (dari back office)

```http
GET /kesantrian/data-raport-kesantrian/{urut}/cetak-data?versi=v1|v2&unit=...
```

Detail kontrak: `docs/raport-kesantrian-unduh.md`.

## Tidak ikut di folder ini

- `tamplateRaportKesTripoli.html` (referensi visual lama, bukan runtime)
- Controller/route Laravel
- Database / auth
