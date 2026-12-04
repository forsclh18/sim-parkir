# SIM Parkir — Paket 6: Tema baru (indigo, putih, lavender)

Menimpa tema, landing page, dan dashboard. Tidak ada perubahan database atau route.

## File

| File | Isi |
|---|---|
| `public/css/parkir.css` | Tema lengkap (menimpa versi lama). Menimpa komponen Bootstrap, jadi **semua halaman** (daftar tiket, laporan, master data, form, modal, login) ikut berubah |
| `resources/views/partials/head.blade.php` | Font Inter; CSS diberi versi otomatis agar tidak tertahan cache |
| `resources/views/layouts/landing.blade.php` | Navbar kapsul + skrip penanda menu aktif |
| `resources/views/landing/index.blade.php` | Landing page baru |
| `resources/views/dashboard/index.blade.php`, `_areas.blade.php` | Dashboard baru |
| `app/Http/Controllers/DashboardController.php` | Menambah data: perbandingan dengan kemarin, kendaraan parkir lebih dari 12 jam, tiket hilang hari ini, sapaan sesuai jam |

Setelah menyalin: `php artisan view:clear`, lalu Ctrl+F5 di browser. Tidak perlu `npm run build` ulang.

## Menu kapsul

- Klik menu: penanda putih **bergeser dengan animasi** ke menu itu, lalu halaman menggulir ke bagiannya.
- Saat halaman digulir manual, penanda ikut pindah mengikuti bagian yang sedang dilihat (Slot, Tarif, Cek tiket, Kontak).
- Di layar kecil menu menjadi daftar vertikal; menu aktif diberi latar putih dan menu tertutup otomatis setelah dipilih.

## Yang baru di landing page

- Hero dengan gradasi berlapis (indigo, biru muda, lavender) dan kisi tipis yang memudar di tepinya.
- Kartu slot langsung dengan angka besar, status Tersedia/Penuh, dan baris per area (diperbarui tiap 10 detik).
- Tiga kartu mini (slot kosong, tarif mulai, jam buka), tabel tarif, dan **kalkulator biaya** yang memakai aturan yang sama dengan `FareCalculator` (masa gratis, tarif per jam, batas harian, flat).
- Panel gelap cek tiket dengan gradasi cahaya indigo.

## Yang baru di dashboard

- Sapaan sesuai jam, empat kartu ringkasan (dengan persentase naik/turun dari kemarin), grafik pendapatan 7 hari,
  panel "Perlu perhatian" (parkir lebih dari 12 jam, tiket hilang, kapasitas hampir penuh), tiket terbaru, dan kapasitas per area.

## Perbaikan kecil

- Bug lama di widget slot: setelah koneksi sempat putus, tampilan jam pembaruan bisa error. Sudah diperbaiki.
