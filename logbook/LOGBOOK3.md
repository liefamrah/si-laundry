# Logbook 3 — Pengembangan Proyek Akhir (SI-Laundry)

| Keterangan             | Detail                                                                                                                                |
| :--------------------- | :------------------------------------------------------------------------------------------------------------------------------------ |
| **Proyek**             | Sistem Informasi Manajemen Laundry (`SI-Laundry`)                                                                                     |
| **Mata Kuliah**        | Pemrograman Berorientasi Objek (PBO)                                                                                                  |
| **Kelompok**           | Kelompok 3 — Shidiq Minwar Al-Amin (`60200125001`), Muhammad Rajilmahasin Rajab (`60200125095`), Muhammad Alief Amrah (`60200125154`) |
| **Tanggal Pengerjaan** | 30/11/2026 – 01/12/2026                                                                                                               |
| **Repositori**         | `https://github.com/liefamrah/si-laundry.git`                                                                                         |

---

## Ringkasan Aktivitas

### 1. Implementasi Fitur Pelanggan (Tahap 6)

- Membuat **3 Controller** khusus peran `customer` pada `app/Http/Controllers/Api/Customer/` dan mendaftarkannya di grup rute `role:customer` pada `routes/api.php`:
    - `Customer\DashboardController` (`GET /api/customer/dashboard`) — Menampilkan jumlah pesanan yang sedang diproses (`active_orders_count`), total keseluruhan pesanan (`total_orders_count`), serta daftar pesanan aktif (`status != 'selesai'`) lengkap dengan paket, pembayaran, dan riwayat status.
    - `Customer\OrderController` (`GET /api/customer/orders`, `GET /api/customer/orders/{order}`) — Menampilkan riwayat pesanan milik pelanggan yang sedang login (mendukung filter `?status=` dan paginasi 15 data per halaman) beserta detail tagihan, pembayaran, dan _timeline_ perubahan status (`status_logs`).
    - Menerapkan isolasi kepemilikan data melalui relasi `$request->user()->orders()->findOrFail($order)`, sehingga upaya mengakses pesanan milik pelanggan lain otomatis ditolak dengan status `404 Not Found`.
    - `Customer\ProfileController` (`GET /api/customer/profile`, `PUT /api/customer/profile`) dan `UpdateProfileRequest` — Memungkinkan pelanggan melihat dan memperbarui nama, email (tetap unik kecuali milik sendiri), nomor telepon, alamat, serta kata sandi opsional (`confirmed`) tanpa dapat mengubah `role`.

### 2. Implementasi Dasbor Admin, Dasbor Pemilik, & Laporan Pendapatan (Tahap 7)

- **Dasbor Admin (`GET /api/admin/dashboard`):**
    - Membuat `Admin\DashboardController` untuk merangkum jumlah antrian pesanan pada setiap tahap status (`menunggu`, `dicuci`, `dikeringkan`, `disetrika`, `selesai`) melalui `queue_by_status`, serta menghitung dan menampilkan daftar pesanan belum lunas (`belum_bayar` dan `sebagian`).
- **Dasbor Pemilik (`GET /api/owner/dashboard`):**
    - Membuat `Owner\DashboardController` untuk menampilkan ringkasan kinerja usaha meliputi `today_revenue`, `month_revenue`, `total_revenue`, `total_orders`, `unpaid_orders`, dan distribusi `orders_by_status`.
    - Seluruh angka pendapatan dihitung langsung dari tabel `payments` (kas masuk nyata), bukan dari `orders.total_price`, sehingga pesanan dengan status `belum_bayar` atau `sebagian` tidak menggelembungkan laporan pendapatan.
- **Monitoring Pesanan Pemilik (`GET /api/owner/orders`):**
    - Membuat `Owner\OrderController` yang menampilkan seluruh pesanan dengan dukungan filter `status`, `payment_status`, rentang tanggal `from`–`to`, serta pencarian `search` berdasarkan `invoice_number` atau nama pelanggan.
- **Laporan Pendapatan Pemilik (`GET /api/owner/reports`):**
    - Membuat `Owner\ReportController` dengan validasi rentang tanggal (`from`, `to` dengan aturan `after_or_equal:from`, default awal bulan hingga hari ini) yang menghasilkan ringkasan `total_revenue`, `payment_count`, rincian pendapatan per metode pembayaran (`revenue_by_method`), `total_orders`, total tagihan (`total_billed`), distribusi `orders_by_status`, dan daftar pesanan pada periode terkait.

---

## Lampiran Pengujian REST API & Pengujian Otomatis

| No  | Skenario Uji                                             | Method & Endpoint / Perintah             | Kode Status / Hasil | Bukti Lampiran             |
| :-: | :------------------------------------------------------- | :--------------------------------------- | :-----------------: | :------------------------- |
|  1  | Detail Pesanan & _Timeline_ Status oleh Pelanggan        | `GET /api/customer/orders/{id}`          |      `200 OK`       | `lampiran/lampiran3_1.png` |
|  2  | Dasbor Admin (Antrian per Status & Pesanan Belum Lunas)  | `GET /api/admin/dashboard`               |      `200 OK`       | `lampiran/lampiran3_2.png` |
|  3  | Laporan Pendapatan Pemilik per Rentang Tanggal           | `GET /api/owner/reports?from=...&to=...` |      `200 OK`       | `lampiran/lampiran3_3.png` |
|  4  | Eksekusi Seluruh Pengujian Otomatis (Unit & Feature API) | `php artisan test`                       |       `PASS`        | `lampiran/lampiran3_4.png` |

### Lampiran 1 — Detail Pesanan & _Timeline_ Pelanggan (`GET /api/customer/orders/{id}`)

![Detail Pesanan dan Timeline Status Pelanggan](lampiran/lampiran3_1.png)

### Lampiran 2 — Dasbor Admin (`GET /api/admin/dashboard`)

![Dasbor Antrian dan Pesanan Belum Lunas Admin](lampiran/lampiran3_2.png)

### Lampiran 3 — Laporan Pendapatan Pemilik (`GET /api/owner/reports`)

![Laporan Pendapatan Pemilik](lampiran/lampiran3_3.png)

### Lampiran 4 — Hasil Pengujian Otomatis (`php artisan test`)

![Hasil Pengujian Otomatis PHPUnit](lampiran/lampiran3_4.png)

---
