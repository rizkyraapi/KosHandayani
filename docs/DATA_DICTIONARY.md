# Data Dictionary KosHandayani

Dokumen ini disinkronkan dengan schema database MySQL aktif, lalu dicocokkan dengan migration, model, controller, request validation, dan seeder terbaru. Tabel dibagi menjadi tabel domain bisnis dan tabel pendukung Laravel.

Keterangan:

- Nullable `Ya` berarti kolom boleh kosong.
- Default ditulis sesuai migration final.
- Constraint memuat PK, FK, unique, index, enum/rule penting, dan cascade/restrict/null-on-delete.
- Timestamps Laravel (`created_at`, `updated_at`) nullable secara skema, tetapi biasanya diisi otomatis oleh Eloquent.

## Ringkasan Tabel

Tabel domain bisnis:

- users
- branches
- rooms
- room_facilities
- room_images
- rental_applications
- payments
- room_occupancies
- lease_reminders
- expenses

Tabel pendukung Laravel/auth/queue/cache:

- migrations
- password_reset_tokens
- sessions
- personal_access_tokens
- cache
- cache_locks
- jobs
- job_batches
- failed_jobs

---

## users

Deskripsi: akun owner dan tenant. Tenant dapat register mandiri, owner berasal dari seeder/manual.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | Identitas user. |
| name | varchar | Tidak | - | - | Nama lengkap. |
| email | varchar | Tidak | - | unique | Email login dan verifikasi. |
| email_verified_at | timestamp | Ya | null | - | Waktu email berhasil diverifikasi. |
| password | varchar | Tidak | - | hashed oleh aplikasi | Kata sandi terenkripsi. |
| role | enum(`tenant`,`owner`) | Ya | tenant | nilai aplikasi: `tenant`, `owner` | Menentukan akses fitur. |
| phone | varchar(20) | Ya | null | format WhatsApp Indonesia pada validation | Nomor WhatsApp. |
| job | varchar(100) | Ya | null | - | Pekerjaan tenant. |
| address | text | Ya | null | - | Alamat tenant. |
| profile_photo | varchar | Ya | null | file public `profile_photos` | Path foto profil. |
| profile_completed | boolean | Ya | 0 | cast boolean | Syarat tenant dapat mengajukan sewa. |
| remember_token | varchar | Ya | null | bawaan Laravel | Dipakai fitur Remember Me. |
| created_at | timestamp | Ya | null | - | Waktu dibuat. |
| updated_at | timestamp | Ya | null | - | Waktu diperbarui. |

Relasi:

- `users.id` -> `rental_applications.user_id` (1:N, cascade delete).
- `users.id` -> `room_occupancies.user_id` (1:N, cascade delete).
- `users.id` -> `lease_reminders.user_id` (1:N, cascade delete).
- `users.id` -> `expenses.created_by` (1:N, set null on delete).

---

## password_reset_tokens

Deskripsi: token reset kata sandi standar Laravel Password Broker.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| email | varchar | Tidak | - | PK | Email pemilik token reset. |
| token | varchar | Tidak | - | - | Token hash reset password. |
| created_at | timestamp | Ya | null | - | Waktu token dibuat; expiry mengikuti config Laravel. |

Relasi: tidak memakai FK eksplisit ke `users.email`.

---

## sessions

Deskripsi: tabel session Laravel jika driver database digunakan.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | varchar | Tidak | - | PK | ID session. |
| user_id | bigint unsigned | Ya | null | index, tanpa FK eksplisit | User pemilik session jika login. |
| ip_address | varchar(45) | Ya | null | - | IP client. |
| user_agent | text | Ya | null | - | User agent client. |
| payload | longtext | Tidak | - | - | Data session terenkripsi/ter-serialize. |
| last_activity | integer | Tidak | - | index | Waktu aktivitas terakhir. |

---

## personal_access_tokens

Deskripsi: token Sanctum untuk login API. Digunakan untuk login lama, Remember Me, dan logout.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID token. |
| tokenable_type | varchar | Tidak | - | morph index | Model pemilik token. |
| tokenable_id | bigint unsigned | Tidak | - | morph index | ID pemilik token. |
| name | text | Tidak | - | - | Nama token, `auth_token`. |
| token | varchar(64) | Tidak | - | unique | Hash token. |
| abilities | text | Ya | null | - | Ability Sanctum. |
| last_used_at | timestamp | Ya | null | - | Terakhir dipakai. |
| expires_at | timestamp | Ya | null | index | Expiry token: 120 menit normal, 30 hari Remember Me. |
| created_at | timestamp | Ya | null | - | Waktu dibuat. |
| updated_at | timestamp | Ya | null | - | Waktu diperbarui. |

---

## branches

Deskripsi: cabang/lokasi kos. Data tampil di homepage, daftar kamar, filter owner, dan Manajemen Cabang.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID cabang. |
| branch_name | varchar | Tidak | - | - | Nama cabang. |
| city | varchar | Ya | null | - | Kota cabang. |
| address | text | Ya | null | - | Alamat cabang. |
| description | text | Ya | null | - | Deskripsi untuk informasi cabang/public homepage. |
| cover_image | varchar | Ya | null | file public `branches` | Foto/cover cabang. |
| maps_url | varchar(2048) | Ya | null | validation URL | Link Google Maps/lokasi cabang. |
| created_at | timestamp | Ya | null | - | Waktu dibuat. |
| updated_at | timestamp | Ya | null | - | Waktu diperbarui. |

Relasi:

- `branches.id` -> `rooms.branch_id` (1:N, null on delete).
- `branches.id` -> `expenses.branch_id` (1:N, cascade delete).

---

## rooms

Deskripsi: kamar kos yang ditampilkan ke publik dan dikelola owner.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID kamar. |
| room_name | varchar | Ya | null | - | Nama/nomor kamar. |
| branch_id | bigint unsigned | Ya | null | FK -> branches.id, null on delete | Cabang utama kamar. Required di form owner. |
| price | integer | Tidak | - | min 0 pada validation | Harga sewa bulanan. |
| description | text | Ya | null | - | Deskripsi kamar. |
| thumbnail | varchar | Ya | null | file public `rooms` | Foto utama kamar. |
| max_guest | integer | Ya | 1 | validation min 1 max 20 | Kapasitas penghuni. |
| is_available | boolean | Tidak | 1 | cast boolean | Penanda tersedia; mengikuti `room_status === available`. |
| created_at | timestamp | Ya | null | - | Waktu dibuat. |
| updated_at | timestamp | Ya | null | - | Waktu diperbarui. |
| room_status | enum(`available`,`occupied`,`maintenance`) | Ya | available | `available`, `occupied`, `maintenance` | Status operasional kamar. |
| gender_type | enum(`male`,`female`,`mixed`) | Ya | mixed | `male`, `female`, `mixed` | Tipe penghuni. |

Relasi:

- Room belongs to Branch.
- Room has many RoomFacility.
- Room has many RoomImage.
- Room has many RentalApplication.
- Room has many RoomOccupancy.

Rule bisnis:

- Owner wajib mengunggah 4-10 foto saat membuat kamar.
- Kamar tidak dapat dihapus jika sudah memiliki pengajuan atau hunian.
- `room_type` sudah dihapus dan tidak dipakai.
- Kolom legacy `rooms.branch` tidak ada pada schema database aktif; relasi cabang menggunakan `branch_id`.

---

## room_facilities

Deskripsi: daftar fasilitas per kamar.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID fasilitas. |
| room_id | bigint unsigned | Tidak | - | FK -> rooms.id, cascade delete | Kamar pemilik fasilitas. |
| facility_name | varchar | Tidak | - | max 255 pada validation | Nama fasilitas. |
| created_at | timestamp | Ya | null | - | Waktu dibuat. |
| updated_at | timestamp | Ya | null | - | Waktu diperbarui. |

---

## room_images

Deskripsi: foto detail kamar.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID gambar. |
| room_id | bigint unsigned | Tidak | - | FK -> rooms.id, cascade delete | Kamar pemilik gambar. |
| image_url | varchar | Tidak | - | file public `rooms` | Path file gambar. |
| is_primary | boolean | Ya | 0 | cast boolean | Penanda foto utama. |
| created_at | timestamp | Ya | null | - | Waktu dibuat. |
| updated_at | timestamp | Ya | null | - | Waktu diperbarui. |

---

## rental_applications

Deskripsi: pengajuan sewa dari tenant untuk satu kamar.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID pengajuan. |
| user_id | bigint unsigned | Tidak | - | FK -> users.id, cascade delete | Tenant pembuat pengajuan. |
| room_id | bigint unsigned | Ya | null | FK -> rooms.id, null on delete | Kamar yang diajukan. |
| move_in_date | date | Ya | null | required pada create | Tanggal mulai sewa yang diajukan. |
| duration | varchar | Ya | null | `1 Bulan`, `3 Bulan`, `6 Bulan`, `12 Bulan` | Durasi sewa awal. |
| ktp_file | varchar | Ya | null | file private `rental_documents` | Dokumen KTP. |
| kk_file | varchar | Ya | null | file private `rental_documents` | Dokumen KK. |
| status | enum(`pending`,`approved`,`rejected`,`cancelled`) | Tidak | pending | `pending`, `approved`, `rejected`, `cancelled` | Status review pengajuan. |
| owner_notes | text | Ya | null | - | Catatan owner. |
| created_at | timestamp | Ya | null | index dengan user_id | Waktu dibuat. |
| updated_at | timestamp | Ya | null | - | Waktu diperbarui. |
| payment_status | enum(`pending`,`unpaid`,`paid`,`failed`) | Ya | pending | aplikasi: `pending`, `unpaid`, `paid`, `failed` | Status pembayaran awal. |
| approved_at | timestamp | Ya | null | - | Waktu disetujui. |
| paid_at | timestamp | Ya | null | - | Waktu pembayaran awal berhasil. |

Relasi:

- RentalApplication belongs to User.
- RentalApplication belongs to Room.
- RentalApplication has one initial Payment (`payment_category = initial_rent`).
- RentalApplication has many Payment.
- RentalApplication has one RoomOccupancy.

Index penting:

- `rental_applications_user_created_index` (`user_id`, `created_at`).
- `rental_applications_room_lifecycle_index` (`room_id`, `status`, `payment_status`).

Rule bisnis:

- Tenant harus profil lengkap dan email terverifikasi untuk membuat pengajuan.
- Tenant tidak boleh membuat pengajuan aktif ganda untuk kamar yang sama.
- Tenant hanya bisa membatalkan pengajuan saat `status = pending`.

---

## payments

Deskripsi: transaksi pembayaran tenant untuk sewa awal dan perpanjangan.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID pembayaran. |
| rental_application_id | bigint unsigned | Tidak | - | FK -> rental_applications.id, cascade delete; index | Pengajuan asal pembayaran. |
| payment_category | varchar(20) | Ya | initial_rent | `initial_rent`, `renewal`; index gabungan | Jenis pembayaran. |
| room_occupancy_id | bigint unsigned | Ya | null | FK -> room_occupancies.id, null on delete; index gabungan | Diisi untuk renewal. |
| subtotal_amount | bigint unsigned | Tidak | 0 | - | Total sebelum diskon. |
| discount_amount | bigint unsigned | Tidak | 0 | - | Diskon berdasarkan durasi. |
| duration_months | unsigned smallint | Ya | null | pilihan aplikasi: 1, 3, 6, 12 | Durasi pembayaran. |
| monthly_price | bigint unsigned | Ya | null | - | Harga bulanan snapshot saat transaksi dibuat. |
| period_start | date | Ya | null | - | Awal periode dibayar. |
| period_end | date | Ya | null | - | Akhir periode dibayar. |
| order_id | varchar(100) | Ya | null | unique | Kode order Midtrans/KosHandayani. |
| transaction_id | varchar(100) | Ya | null | - | ID transaksi Midtrans. |
| gross_amount | decimal(12,2) | Tidak | - | diverifikasi saat webhook/sync | Total setelah diskon. |
| payment_type | varchar(50) | Ya | null | - | Metode pembayaran dari Midtrans. |
| transaction_status | varchar(50) | Ya | null | `pending`, `settlement`, `capture`, `expire`, `cancel`, `deny` | Status transaksi dari Midtrans. |
| snap_token | text | Ya | null | - | Token Snap Midtrans. |
| paid_at | timestamp | Ya | null | - | Waktu pembayaran sukses. |
| settlement_time | timestamp | Ya | null | - | Waktu settlement dari Midtrans. |
| raw_response | longtext | Ya | null | - | Payload/status mentah dari Midtrans jika tersimpan. |
| created_at | timestamp | Ya | null | - | Waktu dibuat. |
| updated_at | timestamp | Ya | null | - | Waktu diperbarui. |

Index penting:

- `fk_payment_rental` (`rental_application_id`).
- `order_id` unique (`order_id`).
- `payments_category_status_index` (`payment_category`, `transaction_status`).
- `payments_occupancy_category_index` (`room_occupancy_id`, `payment_category`).
- `payments_application_category_status_index` (`rental_application_id`, `payment_category`, `transaction_status`).

Rule bisnis:

- Unique lama pada `rental_application_id` sudah dihapus agar satu pengajuan bisa punya pembayaran awal dan beberapa renewal.
- Pembayaran sukses adalah `settlement` atau `capture`.
- Receipt PDF hanya dapat diunduh tenant pemilik pembayaran sukses.
- Webhook Midtrans memvalidasi signature dan gross amount.
- Payment renewal memperpanjang `room_occupancies.end_date`.

---

## room_occupancies

Deskripsi: catatan hunian kamar setelah pembayaran awal berhasil.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID hunian. |
| user_id | bigint unsigned | Tidak | - | FK -> users.id, cascade delete; index dengan status | Tenant penghuni. |
| room_id | bigint unsigned | Tidak | - | FK -> rooms.id, cascade delete; index dengan status | Kamar dihuni. |
| rental_application_id | bigint unsigned | Tidak | - | FK -> rental_applications.id, cascade delete, unique | Pengajuan asal hunian. |
| start_date | date | Tidak | - | - | Tanggal mulai hunian. |
| end_date | date | Tidak | - | index dengan status | Tanggal akhir hunian; diperpanjang oleh renewal. |
| status | enum(`active`,`completed`,`terminated`) | Ya | active | aplikasi memakai `active` | Status hunian. |
| created_at | timestamp | Ya | null | - | Waktu dibuat. |
| updated_at | timestamp | Ya | null | - | Waktu diperbarui. |

Index penting:

- `rental_application_id` non-unique (`rental_application_id`).
- `room_occupancies_rental_application_unique` (`rental_application_id`) unique.
- `room_occupancies_user_status_index` (`user_id`, `status`).
- `room_occupancies_room_status_index` (`room_id`, `status`).
- `room_occupancies_status_end_date_index` (`status`, `end_date`).

---

## lease_reminders

Deskripsi: log pengingat masa sewa agar email reminder tidak terkirim berulang untuk tipe yang sama.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID reminder. |
| room_occupancy_id | bigint unsigned | Tidak | - | FK -> room_occupancies.id, cascade delete | Hunian yang diingatkan. |
| user_id | bigint unsigned | Tidak | - | FK -> users.id, cascade delete | Penerima email. |
| channel | enum(`email`,`whatsapp`,`push`) | Ya | email | unique gabungan | Kanal reminder. |
| reminder_type | varchar(32) | Tidak | - | unique gabungan | `H-30`, `H-7`, `H-1`, `H-0`, atau `OVERDUE_D{n}`. |
| sent_at | timestamp | Ya | null | - | Waktu email dikirim. |
| created_at | timestamp | Ya | current timestamp | - | Waktu dibuat. |
| updated_at | timestamp | Ya | current timestamp | on update current timestamp | Waktu diperbarui. |

Index/unique:

- `unique_reminder` (`room_occupancy_id`, `reminder_type`, `channel`) unique.
- `fk_lease_reminders_user` (`user_id`).

---

## expenses

Deskripsi: pengeluaran operasional cabang untuk laporan owner.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID pengeluaran. |
| branch_id | bigint unsigned | Tidak | - | FK -> branches.id, cascade delete; index dengan expense_date | Cabang terkait. |
| category | varchar(50) | Tidak | - | kategori aplikasi; index dengan expense_date | Jenis pengeluaran. |
| description | text | Ya | null | max 2000 pada validation | Deskripsi pengeluaran. |
| amount | bigint unsigned | Tidak | - | validation gt 0 | Nominal pengeluaran. |
| receipt_path | varchar | Ya | null | file private `expenses/receipts` | Bukti pengeluaran. |
| expense_date | date | Tidak | - | index | Tanggal pengeluaran. |
| created_by | bigint unsigned | Ya | null | FK -> users.id, set null on delete | Owner pencatat. |
| created_at | timestamp | Ya | current timestamp | - | Waktu dibuat. |
| updated_at | timestamp | Ya | current timestamp | on update current timestamp | Waktu diperbarui. |
| deleted_at | timestamp | Ya | null | soft delete | Waktu soft delete. |

Kategori aplikasi:

- Perawatan
- Utilitas
- Internet
- Kebersihan
- Keamanan
- Perlengkapan
- Pajak
- Lainnya

Index:

- `expenses_branch_id_foreign` (`branch_id`).
- `expenses_created_by_foreign` (`created_by`).
- `expenses_expense_date_branch_id_index` (`expense_date`, `branch_id`).
- `expenses_category_expense_date_index` (`category`, `expense_date`).

---

## migrations

Deskripsi: tabel Laravel untuk mencatat migration yang sudah dijalankan pada database aktif.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | int unsigned | Tidak | auto increment | PK | ID catatan migration. |
| migration | varchar | Tidak | - | - | Nama file migration. |
| batch | integer | Tidak | - | - | Nomor batch eksekusi migration. |

Relasi: tidak memiliki FK ke tabel lain.

---

## cache

Deskripsi: cache Laravel.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| key | varchar | Tidak | - | PK | Kunci cache. |
| value | mediumtext | Tidak | - | - | Isi cache. |
| expiration | integer | Tidak | - | index | Waktu kedaluwarsa. |

---

## cache_locks

Deskripsi: lock cache Laravel.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| key | varchar | Tidak | - | PK | Kunci lock. |
| owner | varchar | Tidak | - | - | Pemilik lock. |
| expiration | integer | Tidak | - | index | Waktu kedaluwarsa. |

---

## jobs

Deskripsi: queue job Laravel.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID job. |
| queue | varchar | Tidak | - | index | Nama queue. |
| payload | longtext | Tidak | - | - | Payload job. |
| attempts | unsigned tinyint | Tidak | - | - | Jumlah percobaan. |
| reserved_at | unsigned integer | Ya | null | - | Waktu job diambil worker. |
| available_at | unsigned integer | Tidak | - | - | Waktu job tersedia. |
| created_at | unsigned integer | Tidak | - | - | Waktu dibuat. |

---

## job_batches

Deskripsi: batch queue Laravel.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | varchar | Tidak | - | PK | ID batch. |
| name | varchar | Tidak | - | - | Nama batch. |
| total_jobs | integer | Tidak | - | - | Total job. |
| pending_jobs | integer | Tidak | - | - | Job tersisa. |
| failed_jobs | integer | Tidak | - | - | Job gagal. |
| failed_job_ids | longtext | Tidak | - | - | Daftar ID job gagal. |
| options | mediumtext | Ya | null | - | Opsi batch. |
| cancelled_at | integer | Ya | null | - | Waktu dibatalkan. |
| created_at | integer | Tidak | - | - | Waktu dibuat. |
| finished_at | integer | Ya | null | - | Waktu selesai. |

---

## failed_jobs

Deskripsi: log job Laravel yang gagal.

| Kolom | Tipe Data | Nullable | Default | Constraint | Keterangan Bisnis |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | Tidak | auto increment | PK | ID failed job. |
| uuid | varchar | Tidak | - | unique | UUID job. |
| connection | text | Tidak | - | - | Koneksi queue. |
| queue | text | Tidak | - | - | Nama queue. |
| payload | longtext | Tidak | - | - | Payload job. |
| exception | longtext | Tidak | - | - | Detail exception. |
| failed_at | timestamp | Tidak | current timestamp | - | Waktu gagal. |
