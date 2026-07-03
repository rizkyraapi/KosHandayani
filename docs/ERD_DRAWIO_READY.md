# ERD Draw.io Ready KosHandayani

Dokumen ini adalah panduan siap gambar untuk Draw.io, Mermaid, dbdiagram.io, atau alat diagram lain. Fokusnya adalah ERD Crow's Foot dan Chen Diagram.

Dokumen ini sudah disinkronkan dengan migration, model, controller, service, validation, seeder, dan fitur final KosHandayani.

## Daftar Entitas Utama Yang Harus Digambar

Entitas inti proses sewa:

- users
- branches
- rooms
- rental_applications
- payments
- room_occupancies

Alasan:

- Entitas ini membentuk alur bisnis utama dari akun, lokasi, kamar, pengajuan, pembayaran, sampai hunian.

## Daftar Entitas Pendukung

Entitas pendukung kamar:

- room_facilities
- room_images

Entitas pendukung operasional:

- lease_reminders
- expenses

Entitas framework Laravel tidak perlu digambar untuk laporan PBL bisnis:

- migrations
- personal_access_tokens
- password_reset_tokens
- sessions
- cache
- cache_locks
- jobs
- job_batches
- failed_jobs

Jika diagram ditujukan untuk audit teknis database lengkap, tabel framework dapat ditambahkan dari `docs/ERD.md`.

## Layout Rekomendasi Crow's Foot

Gunakan layout kiri ke kanan.

Area kiri:

- users
- branches

Area tengah:

- rooms
- rental_applications

Area kanan:

- payments
- room_occupancies

Area atas atau bawah rooms:

- room_facilities
- room_images

Area bawah room_occupancies:

- lease_reminders

Area bawah branches:

- expenses

Susunan visual:

```text
                         room_facilities
                              |
branches ---- rooms ---- rental_applications ---- payments
   |             |                |                    |
expenses     room_images          |                    |
                                room_occupancies ------+
                                      |
users -------------------------------+
                                      |
                                lease_reminders
```

Catatan layout:

- Letakkan `rental_applications` di tengah karena menjadi jembatan antara user, room, payment, dan occupancy.
- Letakkan `room_occupancies` dekat `payments` karena pembayaran renewal terhubung ke hunian.
- Letakkan `expenses` dekat `branches` dan `users` karena expense terjadi pada cabang dan dibuat oleh owner.
- Letakkan `room_facilities` dan `room_images` menempel pada `rooms` karena keduanya detail kamar.

## Layout Rekomendasi Chen Diagram

Gunakan nama entitas bisnis, bukan nama tabel database.

Tengah diagram:

- Pengajuan Sewa
- Pembayaran
- Hunian Kamar

Kiri diagram:

- User

Atas diagram:

- Cabang
- Kamar

Sekitar Kamar:

- Fasilitas Kamar
- Gambar Kamar

Kanan diagram:

- Pengingat Sewa

Bawah diagram:

- Pengeluaran

Relasi Chen yang perlu dibuat sebagai belah ketupat:

- membuat
- memilih
- memiliki
- dibayar melalui
- menghasilkan
- menempati
- diperpanjang melalui
- menerima
- mencatat

## Hubungan Antar Entitas Crow's Foot

| Dari | Ke | Kardinalitas | FK | Delete Rule | Label Relasi |
| ---- | -- | ------------ | -- | ----------- | ------------ |
| users | rental_applications | 1:N | rental_applications.user_id | cascade | membuat |
| users | room_occupancies | 1:N | room_occupancies.user_id | cascade | menempati |
| users | lease_reminders | 1:N | lease_reminders.user_id | cascade | menerima |
| users | expenses | 0..1:N | expenses.created_by | set null on delete | mencatat |
| branches | rooms | 0..1:N | rooms.branch_id | null on delete | memiliki |
| branches | expenses | 1:N | expenses.branch_id | cascade | memiliki |
| rooms | room_facilities | 1:N | room_facilities.room_id | cascade | memiliki |
| rooms | room_images | 1:N | room_images.room_id | cascade | memiliki |
| rooms | rental_applications | 0..1:N | rental_applications.room_id | null on delete | diajukan dalam |
| rooms | room_occupancies | 1:N | room_occupancies.room_id | cascade | dihuni dalam |
| rental_applications | payments | 1:N | payments.rental_application_id | cascade | memiliki |
| rental_applications | room_occupancies | 1:0..1 | room_occupancies.rental_application_id | cascade + unique | menghasilkan |
| room_occupancies | payments | 0..1:N | payments.room_occupancy_id | null on delete | pembayaran perpanjangan |
| room_occupancies | lease_reminders | 1:N | lease_reminders.room_occupancy_id | cascade | memiliki |

## Hubungan Antar Entitas Chen

| Entitas A | Relasi Chen | Entitas B | Kardinalitas |
| --------- | ----------- | --------- | ------------ |
| User | membuat | Pengajuan Sewa | 1:N |
| User | menempati | Hunian Kamar | 1:N |
| User | menerima | Pengingat Sewa | 1:N |
| User | mencatat | Pengeluaran | 1:N |
| Cabang | memiliki | Kamar | 1:N |
| Cabang | memiliki | Pengeluaran | 1:N |
| Kamar | memiliki | Fasilitas Kamar | 1:N |
| Kamar | memiliki | Gambar Kamar | 1:N |
| Kamar | dipilih dalam | Pengajuan Sewa | 1:N |
| Kamar | ditempati dalam | Hunian Kamar | 1:N |
| Pengajuan Sewa | dibayar melalui | Pembayaran | 1:N |
| Pengajuan Sewa | menghasilkan | Hunian Kamar | 1:0..1 |
| Hunian Kamar | diperpanjang melalui | Pembayaran | 1:N |
| Hunian Kamar | memiliki | Pengingat Sewa | 1:N |

## Entitas dan Atribut Untuk Crow's Foot

Gunakan nama tabel dan kolom penting berikut agar diagram tetap mudah dibaca.

users:

- id (PK)
- name
- email
- role
- phone
- job
- address
- profile_completed
- profile_photo
- email_verified_at
- remember_token

branches:

- id (PK)
- branch_name
- city
- address
- description
- cover_image
- maps_url

rooms:

- id (PK)
- branch_id (FK -> branches.id, nullable)
- room_name
- price
- gender_type
- description
- thumbnail
- max_guest
- room_status
- is_available

room_facilities:

- id (PK)
- room_id (FK -> rooms.id)
- facility_name

room_images:

- id (PK)
- room_id (FK -> rooms.id)
- image_url
- is_primary

rental_applications:

- id (PK)
- user_id (FK -> users.id)
- room_id (FK -> rooms.id)
- move_in_date
- duration
- ktp_file
- kk_file
- status
- owner_notes
- payment_status
- approved_at
- paid_at

payments:

- id (PK)
- rental_application_id (FK -> rental_applications.id)
- room_occupancy_id (FK -> room_occupancies.id, nullable)
- payment_category
- order_id
- transaction_id
- payment_type
- snap_token
- gross_amount
- raw_response
- subtotal_amount
- discount_amount
- monthly_price
- duration_months
- period_start
- period_end
- transaction_status
- paid_at
- settlement_time

room_occupancies:

- id (PK)
- user_id (FK -> users.id)
- room_id (FK -> rooms.id)
- rental_application_id (FK -> rental_applications.id, unique)
- start_date
- end_date
- status

lease_reminders:

- id (PK)
- room_occupancy_id (FK -> room_occupancies.id)
- user_id (FK -> users.id)
- channel
- reminder_type
- sent_at

expenses:

- id (PK)
- branch_id (FK -> branches.id)
- created_by (FK -> users.id, nullable)
- category
- description
- amount
- receipt_path
- expense_date
- deleted_at

## Entitas dan Atribut Untuk Chen Diagram

Gunakan nama bisnis dan atribut bisnis berikut.

User:

- Nama
- Email
- Nomor telepon
- Role
- Status profil

Cabang:

- Nama cabang
- Kota
- Alamat
- Deskripsi
- Foto cover
- Tautan peta

Kamar:

- Nama kamar
- Harga sewa
- Tipe penghuni
- Status kamar
- Ketersediaan

Fasilitas Kamar:

- Nama fasilitas

Gambar Kamar:

- Foto kamar
- Foto utama

Pengajuan Sewa:

- Tanggal mulai
- Durasi
- Dokumen identitas
- Status pengajuan
- Status pembayaran

Pembayaran:

- Kategori pembayaran
- Nominal
- Diskon
- Total dibayar
- Metode pembayaran
- Status transaksi
- Periode pembayaran
- Bukti pembayaran

Hunian Kamar:

- Tanggal mulai hunian
- Tanggal akhir hunian
- Status hunian

Pengingat Sewa:

- Media pengiriman
- Jenis pengingat
- Waktu pengiriman

Pengeluaran:

- Kategori
- Nominal
- Tanggal pengeluaran
- Bukti pengeluaran

## Mermaid Cepat Untuk Draw.io

```mermaid
erDiagram
    users ||--o{ rental_applications : membuat
    users ||--o{ room_occupancies : menempati
    users ||--o{ lease_reminders : menerima
    users o|--o{ expenses : mencatat_optional

    branches o|--o{ rooms : memiliki_optional
    branches ||--o{ expenses : memiliki

    rooms ||--o{ room_facilities : memiliki
    rooms ||--o{ room_images : memiliki
    rooms o|--o{ rental_applications : diajukan_optional
    rooms ||--o{ room_occupancies : dihuni

    rental_applications ||--o{ payments : memiliki
    rental_applications ||--o| room_occupancies : menghasilkan

    room_occupancies o|--o{ payments : renewal_optional
    room_occupancies ||--o{ lease_reminders : reminder
```

## Checklist Menggambar

- [ ] Gambar 10 entitas domain.
- [ ] Pisahkan entitas utama dan pendukung.
- [ ] Pakai nama tabel untuk Crow's Foot.
- [ ] Pakai nama bisnis untuk Chen Diagram.
- [ ] Tambahkan primary key dan foreign key pada Crow's Foot.
- [ ] Tambahkan atribut bisnis berbentuk oval pada Chen Diagram.
- [ ] Pastikan semua relasi 1:N dan 1:0..1 tergambar.
- [ ] Jangan masukkan tabel framework Laravel untuk laporan PBL bisnis.
- [ ] Letakkan Pengajuan Sewa, Pembayaran, dan Hunian Kamar sebagai pusat alur.
- [ ] Tambahkan cover image dan maps URL pada entitas Cabang.
- [ ] Tambahkan payment category, periode pembayaran, dan receipt PDF sebagai atribut bisnis Pembayaran.
- [ ] Tambahkan receipt pengeluaran dan soft delete sebagai catatan teknis Expense jika menggambar ERD teknis.
