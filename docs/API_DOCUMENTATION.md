# Dokumentasi REST API KosHandayani

## Tujuan

Dokumentasi ini menjelaskan kontrak REST API KosHandayani berdasarkan route, middleware, validasi, controller, dan service yang digunakan aplikasi saat ini. Swagger UI disediakan agar struktur request dan response dapat dibaca serta diuji tanpa mengubah proses bisnis aplikasi.

Dokumentasi mencakup 59 endpoint aplikasi. Dua route internal milik L5-Swagger, yaitu halaman Swagger UI dan OAuth callback, tidak dihitung sebagai endpoint bisnis.

## Teknologi

- Laravel 12.62.0
- Laravel Sanctum 4.3
- `darkaonline/l5-swagger` 11.1.0
- OpenAPI 3.0
- Swagger UI
- PHP 8.2 atau versi yang kompatibel dengan proyek

## Menjalankan Swagger

Jalankan backend dari folder `backend`:

```bash
php artisan serve
```

Dokumentasi dapat dibuat ulang dengan:

```bash
php artisan l5-swagger:generate
```

Swagger UI tersedia pada:

```text
http://localhost:8000/api/documentation
```

Dokumen OpenAPI hasil generate tersimpan di `backend/storage/api-docs/api-docs.json`.

## Menggunakan Authorize

Endpoint protected memakai token Laravel Sanctum. Lakukan login melalui `POST /api/login`, salin nilai `token` dari response, kemudian tekan tombol **Authorize** pada Swagger UI. Masukkan nilai token saja. Swagger UI akan menambahkan skema `Bearer` pada header `Authorization` secara otomatis.

Token tenant hanya dapat digunakan pada endpoint tenant. Token owner hanya dapat digunakan pada endpoint owner. Endpoint dengan signed URL memerlukan parameter `expires` dan `signature` yang dibuat aplikasi; token Sanctum tidak menggantikan signed URL tersebut.

## Mencoba Endpoint

1. Buka kategori endpoint pada Swagger UI.
2. Pilih operasi yang akan diuji.
3. Tekan **Try it out**.
4. Isi parameter, request body, atau unggah file sesuai schema.
5. Untuk endpoint protected, lakukan Authorize terlebih dahulu.
6. Tekan **Execute** dan periksa status HTTP serta response body.

Webhook Midtrans tidak dianjurkan untuk dicoba secara manual karena memerlukan signature resmi. Endpoint penghapusan, update, pembayaran, pengajuan, dan unggahan file dapat mengubah data. Gunakan data pengujian saat menjalankannya dari Swagger UI.

## Struktur dan Hak Akses

- **Public**: dapat dipanggil tanpa login.
- **Signed Public**: tidak memerlukan token Sanctum, tetapi URL wajib memiliki tanda tangan Laravel yang masih berlaku.
- **Authenticated**: memerlukan token Sanctum dan dapat dipakai oleh pengguna login sesuai validasi endpoint.
- **Penyewa**: memerlukan token Sanctum milik tenant.
- **Pemilik**: memerlukan token Sanctum milik owner.
- **Local/Testing**: endpoint pemilik yang hanya didaftarkan saat environment `local` atau `testing`.

Kategori Swagger terdiri dari Authentication, Email Verification, Password Reset, Branches, Rooms, Profile, Rental Applications, Payments, Owner Dashboard, Expenses, Reports, Signed Files, Midtrans Webhook, dan Development.

## Kode Response HTTP

| Kode | Arti |
|---|---|
| 200 | Permintaan berhasil. |
| 201 | Data atau transaksi berhasil dibuat. |
| 302 | Pengguna diarahkan ke halaman lain, misalnya setelah verifikasi email. |
| 401 | Token atau signature pembayaran tidak valid. |
| 403 | Pengguna tidak mempunyai hak akses, email belum terverifikasi, atau signed URL tidak berlaku. |
| 404 | Data yang diminta tidak ditemukan. |
| 422 | Data tidak memenuhi validasi atau kondisi bisnis belum memungkinkan operasi. |
| 429 | Batas jumlah permintaan terlampaui. |

## Ringkasan Endpoint

| Method | Endpoint | Modul | Hak Akses | Fungsi |
|---|---|---|---|---|
| POST | `/api/register` | Authentication | Public | Mendaftarkan akun penyewa dan mengirim email verifikasi. |
| POST | `/api/login` | Authentication | Public | Mengautentikasi pengguna dan menerbitkan token Sanctum. |
| POST | `/api/forgot-password` | Password Reset | Public | Mengirim tautan reset tanpa membocorkan keberadaan email. |
| POST | `/api/reset-password` | Password Reset | Public | Memperbarui kata sandi menggunakan token reset. |
| POST | `/api/logout` | Authentication | Authenticated | Mencabut token aktif. |
| GET | `/api/me` | Authentication | Authenticated | Mengambil identitas pengguna aktif. |
| PUT | `/api/change-password` | Authentication | Authenticated | Mengubah kata sandi setelah verifikasi kata sandi lama. |
| POST | `/api/email/resend-verification` | Email Verification | Authenticated | Mengirim ulang email verifikasi. |
| GET | `/api/email/verification-status` | Email Verification | Authenticated | Memeriksa status verifikasi email. |
| GET | `/api/email/verify/{id}/{hash}` | Email Verification | Signed Public | Memverifikasi email melalui signed URL. |
| GET | `/api/branches` | Branches | Public | Mengambil informasi cabang untuk beranda. |
| GET | `/api/rooms` | Rooms | Public | Mencari dan memfilter katalog kamar. |
| GET | `/api/rooms/{room}` | Rooms | Public | Mengambil detail kamar, fasilitas, cabang, dan gambar. |
| GET | `/api/profile` | Profile | Penyewa | Mengambil profil penyewa. |
| POST | `/api/profile` | Profile | Penyewa | Memperbarui profil melalui multipart POST. |
| PUT | `/api/profile` | Profile | Penyewa | Memperbarui profil melalui PUT. |
| POST | `/api/profile/update` | Profile | Penyewa | Route kompatibilitas pembaruan profil. |
| POST | `/api/rental-applications` | Rental Applications | Penyewa | Membuat pengajuan sewa beserta KTP dan KK. |
| GET | `/api/my-rental-applications` | Rental Applications | Penyewa | Mengambil seluruh pengajuan milik penyewa. |
| GET | `/api/my-rental-applications/{id}` | Rental Applications | Penyewa | Mengambil detail pengajuan milik penyewa. |
| POST | `/api/my-rental-applications/{id}/cancel` | Rental Applications | Penyewa | Membatalkan pengajuan yang masih menunggu. |
| GET | `/api/rental-documents/{application}/{type}` | Signed Files | Signed Public | Membuka KTP atau KK melalui signed URL. |
| POST | `/api/payments/create` | Payments | Penyewa | Membuat transaksi Midtrans untuk pembayaran awal. |
| GET | `/api/payments/renewal-context` | Payments | Penyewa | Mengambil okupansi dan estimasi perpanjangan. |
| POST | `/api/payments/renewal/create` | Payments | Penyewa | Membuat transaksi pembayaran perpanjangan. |
| POST | `/api/payments/sync-status` | Payments | Penyewa | Menyinkronkan status order milik penyewa dengan Midtrans. |
| GET | `/api/my-payments` | Payments | Penyewa | Mengambil tagihan dan riwayat pembayaran penyewa. |
| GET | `/api/payments/{id}` | Payments | Penyewa | Mengambil detail pembayaran milik penyewa. |
| GET | `/api/payments/{payment}/receipt` | Payments | Penyewa | Mengunduh bukti pembayaran berhasil dalam PDF. |
| POST | `/api/payments/notification` | Midtrans Webhook | Public/Midtrans | Memproses notifikasi pembayaran dengan verifikasi signature. |
| GET | `/api/owner/branches` | Branches | Pemilik | Mengambil daftar cabang dan statistik kamar. |
| GET | `/api/owner/branches/{branch}` | Branches | Pemilik | Mengambil detail satu cabang. |
| PUT | `/api/owner/branches/{branch}` | Branches | Pemilik | Memperbarui informasi cabang. |
| POST | `/api/owner/branches/{branch}` | Branches | Pemilik | Route multipart kompatibilitas update cabang. |
| GET | `/api/owner/rental-applications` | Rental Applications | Pemilik | Mengambil seluruh pengajuan sewa. |
| GET | `/api/owner/rental-applications/{id}` | Rental Applications | Pemilik | Mengambil detail pengajuan untuk pemeriksaan. |
| PUT | `/api/owner/rental-applications/{id}` | Rental Applications | Pemilik | Menyetujui atau menolak pengajuan. |
| GET | `/api/owner/dashboard` | Owner Dashboard | Pemilik | Mengambil ringkasan operasional dan keuangan. |
| GET | `/api/owner/rooms-overview` | Owner Dashboard | Pemilik | Mengambil pemantauan kamar dan okupansi. |
| GET | `/api/owner/application-monitoring` | Owner Dashboard | Pemilik | Mengambil statistik status pengajuan. |
| GET | `/api/owner/payments` | Owner Dashboard | Pemilik | Mengambil ringkasan pemasukan dan riwayat pembayaran. |
| GET | `/api/owner/tenants` | Owner Dashboard | Pemilik | Mengambil daftar penyewa aktif. |
| GET | `/api/owner/expenses` | Expenses | Pemilik | Mengambil pengeluaran dan ringkasannya. |
| POST | `/api/owner/expenses` | Expenses | Pemilik | Menambahkan pengeluaran dan bukti opsional. |
| GET | `/api/owner/expenses/{expense}` | Expenses | Pemilik | Mengambil detail pengeluaran. |
| PUT | `/api/owner/expenses/{expense}` | Expenses | Pemilik | Memperbarui pengeluaran dan bukti. |
| DELETE | `/api/owner/expenses/{expense}` | Expenses | Pemilik | Menghapus catatan pengeluaran. |
| GET | `/api/expense-receipts/{expense}` | Signed Files | Signed Public | Membuka bukti pengeluaran melalui signed URL. |
| GET | `/api/owner/reports` | Reports | Pemilik | Mengambil laporan pemasukan, pengeluaran, laba, dan okupansi. |
| GET | `/api/owner/reports/export-pdf` | Reports | Pemilik | Mengunduh laporan keuangan dalam PDF. |
| GET | `/api/owner/reports/export-excel` | Reports | Pemilik | Mengunduh laporan keuangan dalam Excel (`.xlsx`). |
| POST | `/api/rooms` | Rooms | Pemilik | Menambahkan kamar, fasilitas, dan gambar. |
| PUT | `/api/rooms/{room}` | Rooms | Pemilik | Memperbarui data kamar. |
| POST | `/api/rooms/{room}` | Rooms | Pemilik | Route multipart kompatibilitas update kamar. |
| DELETE | `/api/rooms/{room}` | Rooms | Pemilik | Menghapus kamar jika aturan integritas mengizinkan. |
| GET | `/api/debug/email-verification/{userId}` | Development | Pemilik, Local/Testing | Mengambil informasi debug verifikasi email. |
| GET | `/api/debug/email-preview/verification` | Development | Pemilik, Local/Testing | Menampilkan pratinjau email verifikasi. |
| GET | `/api/debug/email-preview/password-reset` | Development | Pemilik, Local/Testing | Menampilkan pratinjau email reset kata sandi. |
| GET | `/api/debug/email-preview/reminder` | Development | Pemilik, Local/Testing | Menampilkan pratinjau email pengingat sewa. |
| GET | `/api/debug/email-preview/overdue` | Development | Pemilik, Local/Testing | Menampilkan pratinjau email masa sewa lewat. |

## Rekapitulasi

| Kelompok | Jumlah |
|---|---:|
| Endpoint aplikasi | 60 |
| Public biasa | 8 |
| Signed URL tanpa token | 3 |
| Protected lintas peran | 5 |
| Khusus penyewa | 15 |
| Khusus pemilik | 29 |

Kelompok public berjumlah 11 jika tiga signed URL digabungkan dengan public biasa. Endpoint Development termasuk dalam 29 endpoint pemilik karena tetap memakai Sanctum dan middleware peran owner.

