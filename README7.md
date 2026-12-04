# SIM Parkir — Paket 7: Perbaikan navbar + Logo dan favicon

## 1. Navbar tidak sejajar (diperbaiki)

Penyebabnya wadah menu dipaksa selebar penuh sehingga turun ke baris kedua. Navbar sekarang memakai struktur
`navbar-expand-lg` bawaan Bootstrap: logo, kapsul menu, dan tombol Login berada satu baris dan rata tengah secara vertikal.
Di layar kecil menu tetap terlipat di balik tombol hamburger.

## 2. Logo dan favicon di Pengaturan (khusus Super Admin)

Menu **Pengaturan**, kartu **Logo dan favicon**:

| | Logo | Favicon |
|---|---|---|
| Format | PNG, JPG, WebP | PNG, ICO |
| Ukuran file | maks. **1 MB** | maks. **512 KB** |
| Dimensi | min. **128 x 128 px**; disarankan 512 x 512 px (persegi) atau logo memanjang dengan tinggi min. 128 px | harus **persegi**, min. **32 x 32 px**; disarankan 512 x 512 px |

Pemberitahuan ukuran tampil di bawah kolom unggah. File juga **diperiksa langsung di browser sebelum diunggah**
(ukuran, dimensi, persegi atau tidak) dengan pratinjau, dan diperiksa lagi di server dengan pesan galat berbahasa Indonesia.

Fitur lain: saklar "Tampilkan nama aplikasi di samping logo" (untuk logo yang sudah memuat tulisan), dan kotak centang
untuk menghapus logo atau favicon (kembali ke lambang "P" bawaan). Mengganti file otomatis menghapus file lama.
Setiap perubahan tercatat di Log aktivitas.

Logo tampil di: navbar landing page, sidebar dashboard, dan halaman login. Favicon tampil di semua halaman.
Logo **tidak** dipasang di struk thermal karena gambar memperlambat cetak dan hasilnya kurang tajam pada printer 58/80 mm.

SVG sengaja tidak diizinkan: SVG bisa memuat skrip, jadi unggahan SVG berisiko bila dibuka langsung dari alamat file.

## Langkah pemasangan

1. Salin isi paket ke proyek (timpa file bernama sama). File baru: `app/Support/Branding.php`, `partials/brand.blade.php`.
2. Buat tautan penyimpanan publik (sekali saja):
   ```powershell
   php artisan storage:link
   ```
   Jika gagal di Windows (butuh izin administrator), pakai junction (tanpa admin):
   ```powershell
   cmd /c mklink /J public\storage storage\app\public
   ```
3. `php artisan view:clear`, lalu Ctrl+F5.
4. Opsional: batas unggah PHP bawaan XAMPP sudah cukup (upload_max_filesize 2 MB). Jika Anda menurunkannya di bawah 1 MB,
   logo akan ditolak dengan pesan "melebihi batas server".

## File yang menimpa

`public/css/parkir.css` (dari paket 6, ditambah gaya logo), `partials/head.blade.php` (favicon, dengan ikon "P" bawaan bila belum ada),
`partials/sidebar.blade.php`, `layouts/landing.blade.php`, `auth/login.blade.php`, `settings/edit.blade.php`,
`SettingController.php`, `SettingRequest.php`.
