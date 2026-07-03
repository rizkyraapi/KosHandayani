# Audit Endpoint Performance Testing KosHandayani

Dokumen ini mencatat endpoint yang diaudit sebelum dan sesudah penyusunan skenario Locust. Audit dilakukan terhadap route frontend Next.js, route API Laravel, flow autentikasi Sanctum, serta `performance-testing/locustfile.py` yang digunakan pada pengujian v2.

Tujuan audit adalah memastikan performance testing hanya menggunakan endpoint yang aman, tidak mengubah data bisnis, dan benar-benar ada pada aplikasi KosHandayani.

## 1. Struktur Project yang Relevan

```text
KosHandayani/
|-- backend/
|   |-- app/
|   |-- database/
|   |-- routes/api.php
|   \-- resources/views/
|-- frontend/
|   |-- app/
|   |-- components/
|   |-- lib/
|   \-- locales/
\-- performance-testing/
    |-- locustfile.py
    |-- csv/
    |-- reports/
    |-- screenshots/
    \-- docs/
```

Backend menggunakan Laravel API dengan token Sanctum. Frontend menggunakan Next.js App Router. Komunikasi frontend ke backend dilakukan melalui API Laravel pada host `http://127.0.0.1:8000/api`.

## 2. Route Frontend yang Diaudit

Route public:

- `/`
- `/rooms`
- `/room/[id]`
- `/login`
- `/register`
- `/forgot-password`
- `/reset-password`
- `/email-verification/success`

Route tenant:

- `/tenant/dashboard`
- `/tenant/rental-applications`
- `/tenant/rental-applications/[id]`
- `/tenant/tagihan`
- `/tenant/riwayat`
- `/tenant/profil`
- `/tenant/profile`
- `/tenant/perpanjang-sewa`
- `/room/[id]/apply`

Route owner:

- `/owner/dashboard`
- `/owner/branches`
- `/owner/rooms`
- `/owner/rooms/create`
- `/owner/rental-applications`
- `/owner/rental-applications/[id]`
- `/owner/tenants`
- `/owner/tenants/[id]`
- `/owner/payments`
- `/owner/expenses`
- `/owner/reports`

## 3. Route API Laravel yang Diaudit

Route public:

- `POST /api/register`
- `POST /api/login`
- `POST /api/forgot-password`
- `POST /api/reset-password`
- `GET /api/branches`
- `GET /api/rooms`
- `GET /api/rooms/{room}`
- `POST /api/payments/notification`
- `GET /api/email/verify/{id}/{hash}`
- `GET /api/rental-documents/{application}/{type}`
- `GET /api/expense-receipts/{expense}`

Route protected umum:

- `POST /api/logout`
- `GET /api/me`
- `PUT /api/change-password`
- `POST /api/email/resend-verification`
- `GET /api/email/verification-status`

Route tenant:

- `GET /api/profile`
- `POST|PUT /api/profile`
- `POST /api/profile/update`
- `POST /api/rental-applications`
- `GET /api/my-rental-applications`
- `GET /api/my-rental-applications/{id}`
- `POST /api/my-rental-applications/{id}/cancel`
- `POST /api/payments/create`
- `GET /api/payments/renewal-context`
- `POST /api/payments/renewal/create`
- `POST /api/payments/sync-status`
- `GET /api/my-payments`
- `GET /api/payments/{payment}/receipt`
- `GET /api/payments/{id}`

Route owner:

- `GET /api/owner/branches`
- `GET /api/owner/branches/{branch}`
- `PUT|POST /api/owner/branches/{branch}`
- `GET /api/owner/rental-applications`
- `GET /api/owner/rental-applications/{id}`
- `PUT /api/owner/rental-applications/{id}`
- `GET /api/owner/dashboard`
- `GET /api/owner/rooms-overview`
- `GET /api/owner/application-monitoring`
- `GET /api/owner/payments`
- `GET /api/owner/tenants`
- `GET /api/owner/expenses`
- `POST /api/owner/expenses`
- `GET /api/owner/expenses/{expense}`
- `PUT /api/owner/expenses/{expense}`
- `DELETE /api/owner/expenses/{expense}`
- `GET /api/owner/reports`
- `GET /api/owner/reports/export-pdf`
- `POST /api/rooms`
- `PUT|POST /api/rooms/{room}`
- `DELETE /api/rooms/{room}`

## 4. Authentication dan Sanctum

Autentikasi dilakukan melalui `POST /api/login`. Backend memvalidasi email dan password, lalu mengembalikan token Sanctum. Token tersebut dipakai pada header:

```text
Authorization: Bearer <token>
```

Pada `locustfile.py` terbaru, login tidak dijalankan sebagai task berulang. Tenant dan owner login satu kali saat virtual user dimulai melalui `on_start()`, menyimpan token, lalu menggunakan token yang sama selama pengujian. Logout hanya dilakukan pada `on_stop()`.

Pola tersebut digunakan agar pengujian menyerupai perilaku pengguna nyata dan tidak membuat hasil performance testing bias akibat rate limiter login.

## 5. Endpoint yang Digunakan dalam Load Test v2

Endpoint berikut digunakan karena bersifat aman untuk skenario load testing, mewakili halaman yang sering dibuka, dan tidak melakukan perubahan data bisnis.

### Public

| Endpoint | Sumber skenario | Alasan |
| --- | --- | --- |
| `GET /` | Homepage | Mewakili akses awal pengunjung. |
| `GET /rooms` | Daftar kamar | Mewakili pencarian dan eksplorasi kamar. |
| `GET /room/{id}` | Detail kamar | Mewakili halaman informasi kamar. |
| `GET /api/branches` | Homepage, daftar kamar, informasi cabang | Data cabang digunakan untuk informasi cabang dan filter. |
| `GET /api/rooms` | Homepage, daftar kamar, rekomendasi | Endpoint katalog kamar yang paling sering digunakan. |
| `GET /api/rooms/{room}` | Detail kamar | Mengambil detail kamar berdasarkan id. |

### Tenant

| Endpoint | Sumber skenario | Alasan |
| --- | --- | --- |
| `POST /api/login` | `on_start()` tenant | Login satu kali untuk memperoleh token Sanctum. |
| `POST /api/logout` | `on_stop()` tenant | Menutup sesi uji tenant. |
| `GET /tenant/dashboard` | Dashboard tenant | Mewakili halaman utama tenant. |
| `GET /tenant/riwayat` | Riwayat tenant | Mewakili riwayat pengajuan dan pembayaran. |
| `GET /tenant/tagihan` | Tagihan tenant | Mewakili pengecekan tagihan. |
| `GET /api/my-rental-applications` | Dashboard dan riwayat tenant | Data pengajuan milik tenant. |
| `GET /api/my-payments` | Dashboard, tagihan, dan riwayat tenant | Data pembayaran milik tenant. |
| `GET /api/rooms?room_status=available` | Rekomendasi kamar | Data kamar tersedia yang ditampilkan untuk tenant. |

### Owner

| Endpoint | Sumber skenario | Alasan |
| --- | --- | --- |
| `POST /api/login` | `on_start()` owner | Login satu kali untuk memperoleh token Sanctum. |
| `POST /api/logout` | `on_stop()` owner | Menutup sesi uji owner. |
| `GET /owner/dashboard` | Dashboard owner | Mewakili halaman utama owner. |
| `GET /owner/payments` | Modul Pemasukan | Mewakili halaman pemantauan pemasukan. |
| `GET /owner/expenses` | Modul Pengeluaran | Mewakili halaman pengeluaran. |
| `GET /owner/branches` | Modul Cabang | Mewakili halaman manajemen cabang. |
| `GET /api/owner/dashboard` | Dashboard analytics | Mengambil ringkasan bisnis owner. |
| `GET /api/owner/payments` | Pemasukan | Mengambil riwayat pembayaran tenant. |
| `GET /api/owner/expenses` | Pengeluaran | Mengambil data pengeluaran. |
| `GET /api/owner/branches` | Cabang | Mengambil data cabang untuk owner. |

## 6. Endpoint yang Sengaja Tidak Diuji

Endpoint berikut tidak digunakan pada load test utama karena berisiko mengubah data, memicu layanan eksternal, menghasilkan file berat, atau tidak merepresentasikan pola akses rutin.

### Mengubah data bisnis

- `POST /api/register`
- `POST|PUT /api/profile`
- `POST /api/profile/update`
- `PUT /api/change-password`
- `POST /api/rental-applications`
- `POST /api/my-rental-applications/{id}/cancel`
- `PUT /api/owner/rental-applications/{id}`
- `POST /api/owner/expenses`
- `PUT /api/owner/expenses/{expense}`
- `DELETE /api/owner/expenses/{expense}`
- `POST /api/rooms`
- `PUT|POST /api/rooms/{room}`
- `DELETE /api/rooms/{room}`
- `PUT|POST /api/owner/branches/{branch}`

### Bergantung pada Midtrans

- `POST /api/payments/notification`
- `POST /api/payments/create`
- `POST /api/payments/renewal/create`
- `POST /api/payments/sync-status`

### Bergantung pada email atau tautan khusus

- `POST /api/forgot-password`
- `POST /api/reset-password`
- `GET /api/email/verify/{id}/{hash}`
- `POST /api/email/resend-verification`
- `GET /api/rental-documents/{application}/{type}`
- `GET /api/expense-receipts/{expense}`

### Menghasilkan PDF

- `GET /api/payments/{payment}/receipt`
- `GET /api/owner/reports/export-pdf`

### Upload file

- `POST|PUT /api/profile`
- `POST /api/profile/update`
- `POST /api/rental-applications`
- `POST /api/rooms`
- `PUT|POST /api/rooms/{room}`
- `POST /api/owner/expenses`
- `PUT /api/owner/expenses/{expense}`
- `PUT|POST /api/owner/branches/{branch}`

## 7. Skenario Aktual pada `locustfile.py`

Script pengujian memakai tiga class user.

| Class | Konfigurasi | Aktivitas |
| --- | --- | --- |
| `PublicVisitor` | `weight = 75` | Homepage, daftar kamar, detail kamar, informasi cabang. |
| `TenantVisitor` | `fixed_count = 5` | Login sekali, dashboard, riwayat, tagihan, browse kamar, logout sekali. |
| `OwnerVisitor` | `fixed_count = 2` jika akun owner tersedia | Login sekali, dashboard, pemasukan, pengeluaran, cabang, logout sekali. |

Seluruh class menggunakan `wait_time = between(2, 6)` sehingga setiap virtual user memiliki jeda baca antar aktivitas. Jeda ini tidak dihitung sebagai response time request.

## 8. Ringkasan Validasi Endpoint

Berdasarkan `koshandayani-final-v2_stats.csv`:

| Parameter | Nilai |
| --- | ---: |
| Total request | 2002 |
| Failure count | 0 |
| Failure rate | 0% |
| Endpoint dengan request terbanyak | `PUBLIC API /branches` dengan 439 request |
| Request frontend rata-rata | sekitar 191.85 ms |
| Request API rata-rata | sekitar 19792.29 ms |

Tidak ditemukan HTTP 429, HTTP 500, failure, ataupun exception pada artefak v2. Dengan demikian, endpoint yang dipilih aman untuk load testing baca data pada lingkungan lokal.
