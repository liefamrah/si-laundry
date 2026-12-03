# SysLaundry — REST API Sistem Informasi Manajemen Laundry

Backend REST API berbasis **Object-Oriented Programming (OOP)** menggunakan **Laravel 13** dan **Laravel Sanctum** untuk Tugas Akhir Mata Kuliah Pemrograman Berorientasi Objek (Kelompok 3).

## Arsitektur & Konsep OOP

| Lapisan | Lokasi / Kelas | Konsep OOP |
| :--- | :--- | :--- |
| **Form Request** | `app/Http/Requests/*` | *Inheritance* (`extends FormRequest`), validasi terpusat |
| **Controller** | `app/Http/Controllers/Api/{Owner,Admin,Customer}/*` | *Inheritance* (`extends Controller`), *Dependency Injection* |
| **Service** | `app/Services/OrderService.php` | *Abstraction* & *Encapsulation* logika bisnis & transaksi DB |
| **Pricing** | `PriceCalculator` (`PerKgCalculator`, `PerItemCalculator`, `FlatCalculator`) | *Interface* & *Polymorphism* |
| **Model** | `User`, `Package`, `Order`, `Payment`, `OrderStatusLog` | *Encapsulation* (`$fillable`, `$casts`, `nextStatus()`) & *Association* (relasi) |
| **Resource** | `UserResource`, `PackageResource`, `OrderResource`, `PaymentResource` | Enkapsulasi format output JSON |
| **Middleware** | `app/Http/Middleware/RoleMiddleware.php` | Pembatas hak akses berbasis peran (`owner`, `admin`, `customer`) |

## Cara Menjalankan Proyek

1. Salin `.env.example` ke `.env`, atur koneksi MySQL (`DB_DATABASE=laundry_db`), lalu buat database `laundry_db`.
2. Jalankan instalasi dan migrasi:
   ```powershell
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```
3. Jalankan pengujian otomatis (pastikan database `laundry_db_test` tersedia):
   ```powershell
   php artisan test
   ```

## Akun Uji Default (`DatabaseSeeder`)

| Peran | Email | Password |
| :--- | :--- | :--- |
| Pemilik (`owner`) | `owner@laundry.test` | `password` |
| Admin (`admin`) | `admin@laundry.test` | `password` |
| Pelanggan (`customer`) | `customer@laundry.test` | `password` |

## Daftar Endpoint (`Base URL: http://localhost:8000/api`)

| Method | Endpoint | Peran | Fungsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/register` | Publik | Daftar pelanggan baru |
| `POST` | `/login` | Publik | Login dan dapatkan token *Bearer* |
| `POST` | `/logout` | Semua | Hapus token aktif |
| `GET` | `/me` | Semua | Data pengguna yang sedang login |
| `GET` | `/packages` | Semua | Daftar paket aktif |
| `GET` | `/owner/dashboard` | Pemilik | Ringkasan pendapatan (`payments`) & pesanan |
| `GET, POST` | `/owner/packages` | Pemilik | Daftar dan tambah paket |
| `GET, PUT, DELETE` | `/owner/packages/{id}` | Pemilik | Detail, ubah, hapus paket (ditolak `422` jika dipakai order) |
| `GET, POST` | `/owner/staff` | Pemilik | Daftar dan tambah akun admin |
| `PUT, DELETE` | `/owner/staff/{id}` | Pemilik | Ubah dan hapus akun admin |
| `GET` | `/owner/orders` | Pemilik | Semua pesanan (filter `status`, `payment_status`, `from`, `to`, `search`) |
| `GET` | `/owner/reports` | Pemilik | Laporan pendapatan per rentang tanggal (`from`, `to`) |
| `GET` | `/admin/dashboard` | Admin | Antrian per status & daftar pesanan belum lunas |
| `GET, POST` | `/admin/customers` | Admin | Daftar dan tambah pelanggan |
| `GET, PUT` | `/admin/customers/{id}` | Admin | Detail dan ubah pelanggan |
| `GET, POST` | `/admin/orders` | Admin | Daftar dan buat pesanan baru |
| `GET` | `/admin/orders/{id}` | Admin | Detail pesanan beserta riwayat status & pembayaran |
| `PATCH` | `/admin/orders/{id}/status` | Admin | Majukan status satu langkah (`menunggu` → `selesai`) |
| `POST` | `/admin/orders/{id}/payments` | Admin | Catat pembayaran (`sebagian` / `lunas`, tolak *overpayment* `422`) |
| `GET` | `/customer/dashboard` | Pelanggan | Pesanan yang sedang berjalan |
| `GET` | `/customer/orders` | Pelanggan | Riwayat pesanan milik sendiri |
| `GET` | `/customer/orders/{id}` | Pelanggan | Detail & *timeline* status (`404` jika bukan miliknya) |
| `GET, PUT` | `/customer/profile` | Pelanggan | Lihat dan ubah profil sendiri |
