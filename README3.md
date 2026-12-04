# SIM Parkir — Bagian 3: Layout, Landing Page, Form Transaksi, Struk

## Isi paket

| File | Fungsi |
|---|---|
| `public/css/parkir.css` | Tema (rambu parkir: aspal, biru "P", kuning marka jalan) di atas Bootstrap 5 |
| `resources/js/app.js` | Memuat Bootstrap dan mengekspos `window.bootstrap` untuk Modal/Dropdown via JS |
| `layouts/app.blade.php` | Layout dashboard: sidebar dinamis per role, topbar, flash message. Juga dipakai halaman login |
| `layouts/landing.blade.php` | Layout publik: Navbar, footer |
| `layouts/receipt.blade.php` | Layout struk thermal 58/80 mm (`@media print`) |
| `partials/head, flash, sidebar` | Bagian bersama |
| `components/rupiah, status-badge` | Komponen Blade: `<x-rupiah :value="..."/>`, `<x-status-badge :status="..."/>` |
| `auth/login.blade.php` | Halaman login (menimpa bawaan `laravel/ui`) |
| `landing/index.blade.php` | Hero, tarif (kartu/tabel), slot live, cek tiket (Modal), kontak + peta |
| `transactions/index, entry, exit` | Daftar tiket (+Modal batal), form masuk, form keluar + scan QR |
| `receipts/entry, exit` | Struk masuk (QR Code) dan struk keluar |

## Langkah setelah menyalin

1. Salin isi paket ke proyek (timpa file bernama sama).
2. Pastikan `resources/sass/app.scss` dan `vite.config.js` ada (dibuat oleh `php artisan ui bootstrap --auth`).
3. Build ulang aset karena `app.js` berubah:
   ```powershell
   npm run build
   ```
   Atau saat mengembangkan: `npm run dev` (biarkan berjalan di terminal terpisah).
4. Hapus view bawaan yang tidak terpakai: `resources/views/home.blade.php`.
5. Jalankan `php artisan serve`, buka `/` (landing) dan `/login`.

## Penggunaan komponen Bootstrap 5 (contoh lokasi)

| Komponen | Dipakai di |
|---|---|
| Navbar (collapse) | `layouts/landing.blade.php` |
| Dropdown | topbar `layouts/app.blade.php` (menu user) |
| Card | semua halaman; kartu tarif memakai gaya karcis kustom |
| Tabs / Pills | tarif: pilihan tampilan Kartu atau Tabel |
| Table + responsive | `transactions/index`, tabel tarif landing |
| Form (input group, floating state, switch, btn-check) | `transactions/entry`, `exit`, `auth/login` |
| Progress | widget slot (landing, form masuk) |
| Modal | hasil cek tiket (landing), batal tiket (daftar), scan QR (keluar) |
| Alert / Badge / Pagination | flash message, status tiket, daftar tiket |

## Cara kerja yang perlu diketahui

- **Sidebar dinamis:** menu muncul sesuai Gate (`manage-master-data`, `view-reports`, `manage-settings`).
  Menu yang rutenya belum ada (Bagian 4) otomatis disembunyikan, jadi tidak ada error sebelum Bagian 4 dipasang.
- **Widget slot:** JS memanggil `/slots` tiap 10 detik (berhenti saat tab tersembunyi). Papan di hero dan daftar area
  memakai data yang sama.
- **Cek tiket:** AJAX ke `/cek-tiket` dengan CSRF dan `Accept: application/json`; pesan error 404/422/429 tampil di bawah form.
- **Scan QR:** memakai `html5-qrcode` (kamera butuh **HTTPS atau `localhost`**). Scanner USB/Bluetooth berfungsi
  sebagai keyboard: cukup fokus di kolom nomor tiket lalu scan, Enter otomatis mengirim form.
- **Cetak struk:** setelah transaksi, halaman struk terbuka dan dialog cetak muncul otomatis; tombol "Cetak ulang"
  tersedia. Lebar kertas mengikuti setting `paper_width` (58 atau 80). Untuk cetak tanpa dialog di Chrome,
  jalankan dengan flag `--kiosk-printing`.
- **Tiket hilang:** di halaman keluar, cari lewat plat nomor, aktifkan saklar "Tiket hilang"; total dihitung ulang
  lewat endpoint `transactions/{id}/calculate`.
- **Font, ikon, peta, pemindai** dimuat dari CDN (Google Fonts, jsDelivr, cdnjs, unpkg) sehingga perlu internet.
  Untuk jaringan tertutup, unduh dan simpan di `public/vendor`.

## Penyesuaian opsional

- Warna/tema: ubah variabel `--pk-*` di bagian atas `public/css/parkir.css`.
- Nama aplikasi, alamat, telepon, koordinat peta, teks kaki struk: tabel `settings` (halaman Pengaturan di Bagian 4,
  sementara bisa diubah lewat database).
