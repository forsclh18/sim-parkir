# SIM Parkir — Bagian 4: Dashboard, Laporan, Master Data, Sistem

## File dalam paket

| Area | File |
|---|---|
| Dashboard | `DashboardController`, `dashboard/index` (ringkasan hari ini, grafik 7 hari, kapasitas area, tiket terbaru) |
| Master data | `VehicleTypeController`, `ParkingAreaController` + view `vehicle-types/*`, `parking-areas/*` |
| Pengguna | `UserController` + `users/*` (dibatasi `UserPolicy`: Admin hanya mengelola Petugas) |
| Profil | `ProfileController` + `profile/edit` (ganti nama dan password sendiri, semua role) |
| Laporan | `ReportController`, `ReportService`, `Exports/TransactionsExport`, `reports/index`, `reports/pdf` |
| Sistem | `SettingController`, `ActivityLogController` + `settings/edit`, `activity-logs/index` (Super Admin) |
| Pendukung | `Concerns/LogsChanges`, 7 Form Request, `routes/web.php` final |

## Yang MENIMPA file dari bagian sebelumnya

- `routes/web.php` (dari Bagian 2): sekarang berisi semua rute final.
- `resources/views/layouts/app.blade.php` (dari Bagian 3): menambah link "Profil dan password" di menu user.

## Langkah setelah menyalin

```powershell
php artisan optimize:clear
php artisan route:list --except-vendor
```

Pastikan paket sudah terpasang (dari Bagian 1): `barryvdh/laravel-dompdf`, `maatwebsite/excel`,
`simplesoftwareio/simple-qrcode`. Sidebar otomatis menampilkan menu Master data, Laporan, dan Sistem
sesuai role begitu rutenya ada.

## Hak akses

| Fitur | Super Admin | Admin | Petugas |
|---|:--:|:--:|:--:|
| Dashboard, transaksi, profil sendiri | ya | ya | ya |
| Grafik pendapatan 7 hari | ya | ya | tidak |
| Jenis kendaraan, tarif, area, laporan | ya | ya | tidak |
| Kelola pengguna | semua role | hanya Petugas | tidak |
| Pengaturan, log aktivitas, batal tiket | ya | tidak | tidak |

Akun `is_protected` (Super Admin dari seeder) tidak bisa diubah, dinonaktifkan, atau dihapus lewat menu Pengguna.
Akun sendiri diubah lewat halaman Profil.

## Laporan

- Dasar: tiket **selesai** dan **tiket hilang** menurut waktu keluar. Tiket aktif dan dibatalkan tidak dihitung.
- Periode: harian, mingguan (Senin sampai Minggu), bulanan, atau rentang tanggal.
- Filter: jenis kendaraan dan petugas (kasir yang memproses keluar).
- Halaman, PDF, dan Excel memakai `ReportService` yang sama sehingga angkanya selalu konsisten.
- PDF dibatasi 3.000 baris (ada peringatan di dokumen); gunakan Excel untuk data lengkap.
- Setiap export tercatat di log aktivitas.

## Perilaku penting

- **Hapus = soft delete** untuk jenis kendaraan, area, dan pengguna. Riwayat tiket tetap utuh.
  Hapus ditolak bila masih ada kendaraan parkir terkait (nonaktifkan sebagai gantinya).
- Nama/kode/email yang pernah dipakai data yang sudah dihapus tetap dianggap terpakai (mengikuti constraint unik database).
- **Sinkronkan** di halaman Area: menyamakan `occupied_spots` dengan jumlah tiket aktif, dipakai bila angka slot menyimpang.
- Mengubah tarif ikut berlaku untuk kendaraan yang sedang parkir (biaya dihitung saat keluar). Form memberi peringatan.
- Log aktivitas menyimpan nilai sebelum/sesudah; password tidak pernah disimpan, hanya ditandai "(diubah)".
- Grafik dashboard memuat Chart.js dari CDN jsDelivr (perlu internet).

## Daftar periksa uji manual

1. Login sebagai Super Admin, lalu tambah jenis kendaraan dan area, dan ubah satu pengaturan.
2. Login sebagai Petugas: catat masuk, lalu keluar. Cek struk dan dashboard.
3. Login sebagai Admin: buka Laporan, coba filter dan export PDF dan Excel. Pastikan Admin tidak bisa membuat Admin/Super Admin.
4. Super Admin: batalkan satu tiket, lalu cek Log aktivitas.
