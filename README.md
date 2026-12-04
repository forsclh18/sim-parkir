# SIM Parkir — Bagian 1: Fondasi

Isi paket ini: enum, migration, model, seeder. File di sini **menimpa/menambah** proyek Laravel baru
(struktur folder sama persis dengan Laravel).

## 1. Struktur proyek target (lengkap, terisi bertahap per bagian)

```
app/
├── Enums/                    Role, TicketStatus, FareType            [Bagian 1]
├── Http/
│   ├── Controllers/
│   │   ├── LandingController.php                                     [Bagian 2]
│   │   ├── DashboardController.php                                   [Bagian 4]
│   │   ├── ParkingTransactionController.php                          [Bagian 2]
│   │   ├── VehicleTypeController.php / ParkingAreaController.php     [Bagian 4]
│   │   ├── UserController.php / SettingController.php                [Bagian 4]
│   │   ├── ReportController.php / ActivityLogController.php          [Bagian 4]
│   ├── Middleware/EnsureUserHasRole.php                              [Bagian 2]
│   └── Requests/             Form Request validasi                   [Bagian 2-4]
├── Models/                   User, VehicleType, ParkingArea,
│                             ParkingTicket, Setting, ActivityLog     [Bagian 1]
├── Policies/                 UserPolicy, ParkingTicketPolicy         [Bagian 2]
├── Services/FareCalculator.php                                       [Bagian 2]
├── Exports/                  Excel export                            [Bagian 4]
database/
├── migrations/               6 file migration                        [Bagian 1]
└── seeders/                  User, VehicleType, ParkingArea, Setting [Bagian 1]
resources/views/
├── layouts/ (app, landing), landing/, transactions/, dashboard/,
│   reports/, master/, users/, settings/, activity-logs/, receipts/   [Bagian 3-4]
routes/web.php                                                        [Bagian 2]
```

## 2. Instalasi

```bash
# 1. Buat proyek (Laravel stabil terbaru; butuh PHP sesuai syarat versi tsb)
composer create-project laravel/laravel sim-parkir
cd sim-parkir

# 2. Auth + Bootstrap 5 (laravel/ui)
composer require laravel/ui
php artisan ui bootstrap --auth
npm install && npm run build

# 3. Library pendukung (dipakai di Bagian 3-4)
composer require simplesoftwareio/simple-qrcode barryvdh/laravel-dompdf maatwebsite/excel

# 4. Salin isi paket ini ke proyek (timpa file bernama sama):
#    app/Enums/*  app/Models/*  database/migrations/*  database/seeders/*
#    HAPUS migration bawaan lain yang bentrok jika ada (users sudah ditimpa).
#    Hapus/timpa app/Models/User.php bawaan.

# 5. Konfigurasi .env
```

`.env`:
```
APP_NAME="SIM Parkir"
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sim_parkir
DB_USERNAME=root
DB_PASSWORD=

SEED_PASSWORD=GantiPasswordIni!
```

```bash
# 6. Buat database `sim_parkir` di MySQL (utf8mb4), lalu:
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Akun seeder (password = `SEED_PASSWORD`, default `password`):

| Role        | Email                   |
|-------------|-------------------------|
| Super Admin | superadmin@parkir.test  |
| Admin       | admin@parkir.test       |
| Petugas     | petugas@parkir.test     |

## 3. Penyesuaian dari spesifikasi awal (di luar yang sudah disepakati)

- `vehicle_types.code`: prefix nomor tiket (mis. `M-20261006-0001`).
- `users.is_protected` dan `softDeletes` di `users`: akun seeder tidak bisa dihapus; user yang punya riwayat tiket
  cukup di-soft-delete / dinonaktifkan (FK `restrictOnDelete` aman).
- `parking_tickets.duration_minutes`: disimpan saat keluar agar laporan tidak menghitung ulang.
- `vehicle_types.is_active` dan `parking_areas.is_active`: nonaktifkan tanpa menghapus.

## 4. Catatan desain

- `role` disimpan sebagai `string` + PHP Backed Enum; menambah role baru tidak perlu ubah skema.
- Semua relasi tiket memakai `withTrashed()` agar riwayat tetap tampil walau master data dihapus.
- `occupied_spots` dijaga lewat `DB::transaction` + `lockForUpdate()` di `ParkingTransactionController` (Bagian 2).
- `Setting::get('key', 'default')` memakai cache; otomatis dibersihkan saat setting disimpan.
- Pencatatan log: `ActivityLog::record('action', 'deskripsi', $model, ['before' => ..., 'after' => ...])`.
