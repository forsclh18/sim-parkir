# SIM Parkir — Paket 8: FAQ dan footer

Dibangun di atas paket 6 (tema) dan paket 7 (logo dan navbar). Pasang keduanya lebih dulu.

## Yang baru

**Bagian FAQ** (menu kapsul bertambah satu: Slot, Tarif, Cek tiket, **FAQ**, Kontak)
- Judul dan penjelasan di kiri, delapan pertanyaan berbentuk akordeon di kanan (pertanyaan pertama terbuka).
- Pertanyaan: cara hitung tarif, masa gratis, tiket hilang, cek biaya sementara, plat tersamarkan, kesegaran data slot,
  metode pembayaran, dan area penuh.
- Jawaban "masa gratis" mengikuti data tarif Anda (satu nilai untuk semua jenis, berbeda tiap jenis, atau tidak ada).
- Isi FAQ ada di array `$faqs` pada `landing/index.blade.php`. Ubah teksnya di situ.

**Footer baru** (mengikuti referensi: latar navy bergradasi, logo, tagline, tombol putih, kolom tautan)
- Kolom: merek + tagline + tombol "Cek Ketersediaan Slot", Navigasi, Tarif (daftar jenis kendaraan dari database),
  Bantuan (alamat, telepon, email, jam buka dari Pengaturan).
- Baris bawah: hak cipta dan tautan "Login petugas".
- Logo yang diunggah diberi latar putih tipis di footer agar tetap terbaca di latar gelap.

## Pemasangan

Salin isi paket (timpa file bernama sama), lalu `php artisan view:clear` dan Ctrl+F5.

File: `public/css/parkir.css`, `layouts/landing.blade.php`, `landing/index.blade.php`.

## Catatan isi

- Jawaban pembayaran menyebut "tunai" karena itulah satu-satunya metode di aplikasi saat ini. Ubah bila nanti ada QRIS.
- Jawaban tiket hilang tidak menyebut verifikasi identitas karena aplikasi belum mengaturnya. Tambahkan bila itu
  kebijakan lokasi Anda.
