# Logbook 1 — Pengembangan Proyek Akhir (SI-Laundry)

| Keterangan | Detail |
| :--- | :--- |
| **Proyek** | Sistem Informasi Manajemen Laundry (`SI-Laundry`) |
| **Mata Kuliah** | Pemrograman Berorientasi Objek (PBO) |
| **Kelompok** | Kelompok 3 — Shidiq Minwar Al-Amin (`60200125001`), Muhammad Rajilmahasin Rajab (`60200125095`), Muhammad Alief Amrah (`60200125154`) |
| **Tanggal Pengerjaan** | 23/11/2026 – 24/11/2026 |
| **Repositori** | `https://github.com/liefamrah/si-laundry.git` |

---

## Ringkasan Aktivitas

### 1. Persiapan Lingkungan Kerja (*Environment*)
- Menyiapkan *local development environment* menggunakan **Laragon** pada Windows (`si-laundry`).
- Melakukan inisialisasi proyek **Laravel 13** (`laravel/framework ^13.17`) dengan **PHP 8.5**, Composer, Vite 8, Tailwind CSS, dan Pest untuk pengujian.
- Menginstal **Laravel Breeze** (`^2.4`) beserta Alpine.js dan `@tailwindcss/forms` sebagai fondasi fitur autentikasi (login, registrasi, reset password, dan pengelolaan profil).
- Menyesuaikan konfigurasi zona waktu aplikasi menjadi `Asia/Makassar` pada `config/app.php` agar pencatatan waktu transaksi dan log sesuai waktu lokal.

### 2. Pembuatan Repository GitHub
- Menginisialisasi Git pada direktori proyek dan menghubungkannya ke repositori remote GitHub (`https://github.com/liefamrah/si-laundry.git`) untuk kolaborasi tim dan pencatatan versi kode.
- Melakukan beberapa *commit* awal sebagai jejak progres pengembangan:
  - `95f94cb` — `inisialisasi` (struktur proyek awal Laravel)
  - `451e8a3` — `pembaruan readme.md` (dokumentasi rancangan aplikasi)
  - `e265dea` — `database config` (instalasi Breeze, konfigurasi zona waktu, migrasi, dan model)

### 3. Penyusunan Rancangan Proyek Secara Lengkap
- Menyusun dokumentasi rancangan sistem secara menyeluruh di `README.md` sebagai acuan pengembangan bersama, mencakup:
  - **Gambaran & Tujuan Aplikasi:** Digitalisasi pencatatan laundry secara terpusat dan responsif (desktop & HP).
  - **Pengguna & Hak Akses:** Pembagian peran **Pemilik**, **Admin (Pegawai)**, dan **Pelanggan** beserta batasan akses masing-masing.
  - **Rincian 3 Dasbor:** Fitur Dasbor Pemilik (ringkasan usaha, kelola paket layanan dinamis, kelola akun admin, laporan), Dasbor Admin (kelola pelanggan, buat pesanan, pembaruan status berurutan, catat pembayaran), dan Dasbor Pelanggan (pantau status cucian, riwayat, detail tagihan & *timeline*).
  - **Alur Pesanan & Aturan Bisnis:** Alur transaksi *end-to-end*, perhitungan harga (`per_kg`, `per_item`, harga tetap), *snapshot* harga pada transaksi, nomor transaksi unik otomatis, status pembayaran (`belum_bayar`, `sebagian`, `lunas`), standar keamanan, panduan UI, serta batasan ruang lingkup.

### 4. Konfigurasi Awal Database Utama
- Membuat **5 file migrasi** untuk membentuk skema database inti aplikasi:
  1. `add_role_to_users_table` — Menambahkan kolom `role` (default `customer`), `phone`, dan `address` pada tabel `users`.
  2. `create_packages_table` — Tabel `packages` (`name`, `description`, `pricing_type`, `price`, `duration_hours`, `is_active`).
  3. `create_orders_table` — Tabel `orders` (`invoice_number` unik, relasi `customer_id`, `package_id`, `created_by`, `quantity`, `unit_price`, `total_price`, `status`, `payment_status`, `estimated_done_at`, `notes`).
  4. `create_payments_table` — Tabel `payments` (`order_id`, `received_by`, `amount`, `method`, `paid_at`).
  5. `create_order_status_logs_table` — Tabel `order_status_logs` (`order_id`, `status`, `changed_by`).
- Membuat kelas **Model Eloquent** yang merepresentasikan entitas utama:
  - `Package` dan `Order` (kerangka model awal).
  - `Payment` (sudah dilengkapi `$fillable`, `$casts` untuk `paid_at`, serta relasi `order()` dan `receiver()`).
  - `OrderStatusLog` (sudah dilengkapi `$fillable`, serta relasi `order()` dan `changer()`).

---
