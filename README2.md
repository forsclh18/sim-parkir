# SIM Parkir — Bagian 2: Logika Bisnis, Controller, Route, Hak Akses

## File dalam paket (salin ke proyek, struktur folder sama)

| File | Fungsi |
|---|---|
| `app/Support/Plate.php` | Normalisasi plat (`b 1234 xyz` → `B1234XYZ`) |
| `app/Services/FareCalculator.php` | Kalkulasi durasi (Carbon) & tarif otomatis |
| `app/Http/Controllers/LandingController.php` | Landing, JSON slot, cek tiket publik |
| `app/Http/Controllers/ParkingTransactionController.php` | Masuk, keluar, tiket hilang, struk, pembatalan |
| `app/Http/Middleware/EnsureUserHasRole.php` | Middleware `role:...` + cek akun aktif |
| `app/Http/Requests/*` | `StoreEntry`, `StoreExit`, `CancelTicket`, `CheckTicket` |
| `app/Policies/*` | `UserPolicy`, `ParkingTicketPolicy` |
| `app/Providers/AppServiceProvider.php` | Gate, rate limiter `ticket-check`, pagination Bootstrap 5 |
| `routes/web.php` | Rute publik + terproteksi per role |
| `tests/Unit/FareCalculatorTest.php` | Uji kalkulasi tarif |

## Langkah wajib setelah menyalin

### 1. Daftarkan alias middleware di `bootstrap/app.php`

```php
use App\Http\Middleware\EnsureUserHasRole;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'role' => EnsureUserHasRole::class,
    ]);
})
```

### 2. Sesuaikan `app/Http/Controllers/Auth/LoginController.php` (hasil `php artisan ui bootstrap --auth`)

```php
use App\Models\ActivityLog;
use Illuminate\Http\Request;

protected $redirectTo = '/dashboard';

// Akun nonaktif tidak bisa login
protected function credentials(Request $request): array
{
    return array_merge($request->only($this->username(), 'password'), ['is_active' => true]);
}

// Catat login ke activity log
protected function authenticated(Request $request, $user)
{
    ActivityLog::record('login', "{$user->name} login", $user);
}
```

Juga: hapus rute `/home` bawaan dan `HomeController` (sudah digantikan `routes/web.php` ini).

### 3. Jalankan uji

```bash
php artisan test --filter=FareCalculatorTest
```

## Aturan tarif (FareCalculator)

1. Durasi dibulatkan ke atas per menit.
2. Durasi ≤ `grace_period_minutes` → gratis.
3. `flat`: `base_fare` sekali per masuk.
4. `hourly`: `base_fare` (jam pertama) + `hourly_fare` × jam berikutnya; jam yang sudah dimulai dihitung penuh.
5. `max_daily_fare` membatasi tiap blok 24 jam (blok penuh dan sisanya).
6. Tiket hilang: ditambah `lost_ticket_penalty`.

Contoh Mobil (5.000 / 3.000, maks 30.000): 61 mnt = 8.000 · 3 jam = 11.000 · 10 jam = 30.000 · 25 jam = 35.000.

## Alur & jaminan konkurensi

- **Masuk:** lock `vehicle_types` (nomor tiket urut aman) → cek plat belum punya tiket aktif → lock & pilih area
  (otomatis area terlonggar bila tidak dipilih) → `occupied_spots + 1` → buat tiket → log. Semua dalam satu transaksi.
- **Keluar:** lock tiket (cegah proses ganda) → hitung biaya saat itu → tolak bila bayar kurang → simpan
  pembayaran/kembalian → `occupied_spots − 1` → log.
- **Tiket hilang:** di halaman keluar cari lewat plat nomor, centang “tiket hilang” (`?lost=1`) → denda ditambahkan,
  status `lost`.
- **Batal (Super Admin):** wajib alasan ≥ 10 karakter. Tiket aktif → slot dikembalikan; tiket selesai/hilang →
  slot tidak berubah (kendaraan sudah keluar). Tercatat di log dengan status sebelumnya.

## Hal yang perlu Anda ketahui

- Tarif dihitung dengan tarif **saat ini** pada jenis kendaraan; mengubah tarif memengaruhi tiket yang masih aktif.
- Biaya di layar bisa bergeser bila melewati batas jam sebelum tombol bayar ditekan; server selalu menghitung ulang
  dan menolak jika nominal kurang (pesan berisi total terbaru).
- Error `ticket` (tiket sudah diproses) dan `amount_paid` ditampilkan lewat `$errors` di view (Bagian 3).
- Cek tiket publik: plat selalu disamarkan, dibatasi 10 permintaan/menit/IP, tiket `cancelled` dianggap tidak ditemukan.
  JS wajib mengirim header `Accept: application/json` dan token CSRF.
- Route `/dashboard` masih sementara (redirect ke daftar transaksi) sampai `DashboardController` di Bagian 4.
- View yang dirujuk controller (dibuat di Bagian 3): `landing.index`, `transactions.index|entry|exit`,
  `receipts.entry|exit`.
