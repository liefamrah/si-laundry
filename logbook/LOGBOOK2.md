# Logbook 2 — Pengembangan Proyek Akhir (SI-Laundry)

| Keterangan | Detail |
| :--- | :--- |
| **Proyek** | Sistem Informasi Manajemen Laundry (`SI-Laundry`) |
| **Mata Kuliah** | Pemrograman Berorientasi Objek (PBO) |
| **Kelompok** | Kelompok 3 — Shidiq Minwar Al-Amin (`60200125001`), Muhammad Rajilmahasin Rajab (`60200125095`), Muhammad Alief Amrah (`60200125154`) |
| **Tanggal Pengerjaan** | 27/11/2026 – 30/11/2026 |
| **Repositori** | `https://github.com/liefamrah/si-laundry.git` |

---

## Ringkasan Aktivitas

### 1. Penyesuaian Arsitektur REST API OOP & Penyelesaian Tahap Persiapan (Tahap 0)
- Menyusun ulang fokus proyek (`syslaundry`) sebagai *backend* **REST API murni berbasis OOP** (tanpa Blade/Breeze) agar seluruh komunikasi berjalan melalui JSON dan teruji langsung lewat Thunder Client / Postman.
- Melakukan *commit* inisialisasi dan struktur database pada repositori:
  - `c5ec4e9` — `initialization`
  - `97ddb9b` — `initializinf database`
- Melengkapi seluruh **5 Model Eloquent** (`User`, `Package`, `Order`, `Payment`, `OrderStatusLog`) dengan `$fillable`, `$casts` numerik & tanggal, relasi antar-entitas (*association*), serta method domain `Order::nextStatus()`.
- Memasang lapisan API **Laravel Sanctum** (`php artisan install:api`), menambahkan trait `HasApiTokens` pada model `User`, membuat `RoleMiddleware` untuk pembatasan akses berbasis peran (`owner`, `admin`, `customer`), mengatur rendering error JSON otomatis untuk seluruh rute `/api/*` pada `bootstrap/app.php`, serta menyiapkan `DatabaseSeeder` idempoten untuk 3 akun uji (`owner@laundry.test`, `admin@laundry.test`, `customer@laundry.test`).

### 2. Implementasi Autentikasi REST API (Tahap 1)
- Membuat *Form Request* `RegisterRequest` dan `LoginRequest` (menerapkan *inheritance* dari `FormRequest` untuk validasi terpusat).
- Membuat `Api\AuthController` dengan 4 endpoint utama:
  - `POST /api/register` — Pendaftaran pelanggan baru (role otomatis `customer`) dan penerbitan token *Bearer*.
  - `POST /api/login` — Verifikasi kredensial dan pembuatan *Personal Access Token* Sanctum.
  - `GET /api/me` — Mengambil data profil pengguna yang sedang login.
  - `POST /api/logout` — Menghapus token aktif pengguna.
- Menguji dan memverifikasi alur autentikasi serta penolakan akses tanpa token (`401 Unauthorized`).

### 3. Implementasi Manajemen Paket Layanan & Akun Pengguna (Tahap 2 & Tahap 3)
- **Manajemen Paket (`Owner` & Publik Terautentikasi):**
  - Membuat `Owner\PackageController` (`GET/POST /api/owner/packages`, `GET/PUT/DELETE /api/owner/packages/{package}`), `Api\PackageController` (`GET /api/packages` khusus paket aktif), `StorePackageRequest`, `UpdatePackageRequest`, dan `PackageResource`.
  - Menerapkan aturan bisnis: paket yang sudah digunakan pada pesanan tidak dapat dihapus (`422 Unprocessable Entity`) dan hanya dapat dinonaktifkan melalui `is_active`.
- **Manajemen Akun Admin & Pelanggan:**
  - Membuat `UserResource` untuk standarisasi output JSON pengguna.
  - Membuat `Owner\StaffController` (`GET/POST /api/owner/staff`, `PUT/DELETE /api/owner/staff/{staff}`) dengan pembatasan scope `role = admin` serta proteksi penghapusan jika admin sudah memiliki riwayat transaksi (`422`).
  - Membuat `Admin\CustomerController` (`GET/POST /api/admin/customers`, `GET/PUT /api/admin/customers/{customer}`) dengan fitur pencarian `?search=` dan pembatasan scope `role = customer`.

### 4. Implementasi Pembuatan Pesanan & Penerapan OOP *Pricing* (Tahap 4)
- Menerapkan **Interface dan Polymorphism** pada `app/Services/Pricing/` untuk perhitungan biaya laundry berdasarkan `pricing_type`:
  - `PriceCalculator` (*interface* dengan kontrak `calculate(int $unitPrice, float $quantity): int`).
  - `PerKgCalculator` — Mengalikan harga per kg dengan berat (`round($unitPrice * $quantity)`).
  - `PerItemCalculator` — Mengalikan harga satuan dengan jumlah item.
  - `FlatCalculator` — Mengembalikan harga paket tetap (`$unitPrice`) dengan `quantity = 1`.
- Menerapkan **Abstraction dan Encapsulation** pada `app/Services/OrderService.php` (`create()`) yang menangani:
  - *Snapshot* `unit_price` dari paket saat transaksi dibuat agar perubahan harga paket di kemudian hari tidak mengubah pesanan lama.
  - Pembuatan nomor invoice unik harian otomatis (`LDR-YYYYMMDD-001`) di dalam `DB::transaction()`.
  - Penghitungan `estimated_done_at` berdasarkan `duration_hours` paket.
  - Pencatatan otomatis riwayat status awal `'menunggu'` ke tabel `order_status_logs`.
- Membuat `StoreOrderRequest`, `OrderResource`, dan `Admin\OrderController` (`GET/POST /api/admin/orders`, `GET /api/admin/orders/{order}`).

### 5. Implementasi Pembaruan Status Berurutan & Pencatatan Pembayaran (Tahap 5)
- **Pembaruan Status (`PATCH /api/admin/orders/{order}/status`):**
  - Menambahkan `OrderService::advanceStatus()` dan `Admin\OrderController::updateStatus()` untuk memajukan status pesanan secara berurutan (`menunggu` -> `dicuci` -> `dikeringkan` -> `disetrika` -> `selesai`).
  - Setiap perubahan status dicatat otomatis pada `order_status_logs`; upaya mengubah status setelah `'selesai'` ditolak dengan status `422 Unprocessable Entity`.
- **Pencatatan Pembayaran (`POST /api/admin/orders/{order}/payments`):**
  - Menambahkan `OrderService::recordPayment()`, `Admin\PaymentController`, `StorePaymentRequest`, dan `PaymentResource`.
  - Mendukung pembayaran bertahap (`sebagian`) maupun pelunasan (`lunas`), otomatis memperbarui `orders.payment_status`, serta menolak nominal yang melebihi sisa tagihan dengan status `422` (`"Jumlah pembayaran melebihi sisa tagihan."`).

---

## Lampiran Pengujian REST API (Thunder Client)

| No | Skenario Uji | Method & Endpoint | Kode Status | Bukti Lampiran |
| :-: | :--- | :--- | :-: | :--- |
| 1 | Login Pemilik (`owner@laundry.test`) dan penerbitan token *Bearer* Sanctum | `POST /api/login` | `200 OK` | `lampiran/lampiran2_1.png` |
| 2 | Tambah Paket Layanan `Kiloan Reguler` (`per_kg`) oleh Pemilik | `POST /api/owner/packages` | `201 Created` | `lampiran/lampiran2_2.png` |

### Lampiran 1 — Login Pemilik (`POST /api/login`)
![Login Pemilik di Thunder Client](lampiran/lampiran2_1.png)

### Lampiran 2 — Tambah Paket Layanan (`POST /api/owner/packages`)
![Tambah Paket Kiloan Reguler di Thunder Client](lampiran/lampiran2_2.png)

---
