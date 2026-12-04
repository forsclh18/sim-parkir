# SIM Parkir — Paket 9: Peta Google Maps

Menggantikan Leaflet/OpenStreetMap dengan Google Maps embed (iframe). Gratis, tanpa API key dan tanpa billing.
Pasang setelah paket 7 dan 8.

## Cara mengatur peta (Super Admin, menu Pengaturan, kartu Kontak dan lokasi)

1. Buka Google Maps, cari lokasi parkir.
2. Klik **Bagikan**, tab **Sematkan peta**, lalu **Salin HTML**.
3. Tempel ke kolom **Sematan Google Maps**, lalu Simpan. Aplikasi mengambil alamat peta dari kode iframe itu
   dan menolak tautan yang bukan dari Google Maps.

Jika kolom itu kosong, peta dibuat otomatis dari latitude dan longitude. Cara ini praktis, tetapi sematan resmi dari
Google lebih tepat karena bisa menampilkan nama tempat dan ulasan.

Tautan pendek (maps.app.goo.gl) tidak bisa disematkan; gunakan menu Sematkan peta.

## Pemasangan

Salin isi paket (timpa file bernama sama), lalu `php artisan view:clear` dan Ctrl+F5.
File: `landing/index.blade.php`, `settings/edit.blade.php`, `SettingRequest.php`.

## Dampak

- Landing page tidak lagi memuat JavaScript dan CSS Leaflet, jadi sedikit lebih ringan.
- Iframe dimuat malas (`loading="lazy"`), baru diambil saat pengunjung menggulir ke bagian kontak.
- Google dapat memasang cookie saat peta dimuat. Jika itu jadi soal privasi, kembali ke paket 8 (Leaflet).
