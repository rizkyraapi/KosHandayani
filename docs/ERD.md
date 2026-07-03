# ERD KosHandayani

Dokumen ini adalah ERD teknis lengkap yang disinkronkan dengan schema database MySQL aktif `koshandayani` melalui `INFORMATION_SCHEMA`, lalu dicocokkan dengan migration, model Eloquent, route API, controller, service analytics, validation, dan seeder terbaru.

Jika ada perbedaan antara migration dan database aktif, dokumen ini memakai database aktif sebagai acuan final.

## 1. Ringkasan Database Aktif

Jumlah tabel final pada database MySQL aktif: 19.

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

Tabel pendukung Laravel:

- migrations
- password_reset_tokens
- sessions
- personal_access_tokens
- cache
- cache_locks
- jobs
- job_batches
- failed_jobs

Fitur final yang tercermin di ERD:

- Multi cabang.
- Manajemen informasi cabang.
- Branch cover image dan maps URL.
- Kamar, fasilitas kamar, dan foto kamar.
- Register, login, Remember Me, email verification, forgot password.
- Profile tenant dan foto profil.
- Pengajuan sewa dengan dokumen KTP/KK private.
- Pembayaran awal melalui Midtrans.
- Pembayaran perpanjangan sewa.
- Room occupancy lifecycle.
- Lease reminder scheduler.
- Expense dengan receipt private dan soft delete.
- Receipt PDF tenant.
- Report PDF owner.
- Owner analytics dan filter multi cabang.

## 2. Entitas Teknis Berdasarkan Database Aktif

## users

Menyimpan akun tenant dan owner.

Kolom:

- id bigint unsigned PK auto increment, not null
- name varchar(255), not null
- email varchar(255), not null, unique
- email_verified_at timestamp nullable default null
- password varchar(255), not null
- role enum(`tenant`, `owner`) nullable default `tenant`
- phone varchar(20) nullable default null
- job varchar(100) nullable default null
- address text nullable default null
- profile_photo varchar(255) nullable default null
- profile_completed tinyint(1) nullable default `0`
- remember_token varchar(100) nullable default null
- created_at timestamp nullable default null
- updated_at timestamp nullable default null

Relasi:

- User has many RentalApplication.
- User has many RoomOccupancy.
- User has many LeaseReminder.
- User has many Expense sebagai `createdExpenses`, dengan FK nullable dan `SET NULL` saat user dihapus.
- User has many Sanctum personal access tokens melalui trait `HasApiTokens`.

## branches

Menyimpan cabang atau lokasi kos.

Kolom:

- id bigint unsigned PK auto increment, not null
- branch_name varchar(255), not null
- city varchar(255) nullable default null
- address text nullable default null
- description text nullable default null
- cover_image varchar(255) nullable default null
- maps_url varchar(2048) nullable default null
- created_at timestamp nullable default null
- updated_at timestamp nullable default null

Relasi:

- Branch has many Room melalui `rooms.branch_id`, nullable, `SET NULL` saat branch dihapus.
- Branch has many Expense melalui `expenses.branch_id`, not null, `CASCADE` saat branch dihapus.

Catatan:

- Public endpoint `/api/branches` membaca cabang.
- Owner endpoint `/api/owner/branches` membaca dan mengubah informasi cabang.
- `cover_image` disimpan di disk `public` folder `branches`.

## rooms

Menyimpan data kamar.

Kolom:

- id bigint unsigned PK auto increment, not null
- room_name varchar(255) nullable default null
- branch_id bigint unsigned nullable FK -> branches.id, `SET NULL` saat branch dihapus
- price int, not null
- description text nullable default null
- thumbnail varchar(255) nullable default null
- max_guest int nullable default `1`
- is_available tinyint(1), not null default `1`
- created_at timestamp nullable default null
- updated_at timestamp nullable default null
- room_status enum(`available`, `occupied`, `maintenance`) nullable default `available`
- gender_type enum(`male`, `female`, `mixed`) nullable default `mixed`

Relasi:

- Room belongs to Branch.
- Room has many RoomFacility.
- Room has many RoomImage.
- Room has many RentalApplication.
- Room has many RoomOccupancy.

Catatan:

- `room_type` sudah tidak ada.
- Kolom legacy `rooms.branch` tidak ada pada schema database aktif.
- Source of truth cabang adalah `branch_id`.

## room_facilities

Menyimpan fasilitas kamar.

Kolom:

- id bigint unsigned PK auto increment, not null
- room_id bigint unsigned FK -> rooms.id, not null, cascade delete
- facility_name varchar(255), not null
- created_at timestamp nullable default null
- updated_at timestamp nullable default null

Relasi:

- RoomFacility belongs to Room.

## room_images

Menyimpan foto kamar.

Kolom:

- id bigint unsigned PK auto increment, not null
- room_id bigint unsigned FK -> rooms.id, not null, cascade delete
- image_url varchar(255), not null
- is_primary tinyint(1) nullable default `0`
- created_at timestamp nullable default null
- updated_at timestamp nullable default null

Relasi:

- RoomImage belongs to Room.

Catatan:

- Foto kamar disimpan di disk `public` folder `rooms`.
- Owner wajib menjaga 4 sampai 10 foto per kamar melalui validation aplikasi.

## rental_applications

Menyimpan pengajuan sewa tenant.

Kolom:

- id bigint unsigned PK auto increment, not null
- user_id bigint unsigned FK -> users.id, not null, cascade delete
- room_id bigint unsigned nullable FK -> rooms.id, `SET NULL` saat room dihapus
- move_in_date date nullable default null
- duration varchar(255) nullable default null
- ktp_file varchar(255) nullable default null
- kk_file varchar(255) nullable default null
- status enum(`pending`, `approved`, `rejected`, `cancelled`), not null default `pending`
- owner_notes text nullable default null
- created_at timestamp nullable default null
- updated_at timestamp nullable default null
- payment_status enum(`pending`, `unpaid`, `paid`, `failed`) nullable default `pending`
- approved_at timestamp nullable default null
- paid_at timestamp nullable default null

Relasi:

- RentalApplication belongs to User.
- RentalApplication belongs to Room.
- RentalApplication has one Payment initial via `payment_category = initial_rent`.
- RentalApplication has many Payment.
- RentalApplication has many renewal Payment via `payment_category = renewal`.
- RentalApplication has one RoomOccupancy.

Index aktif:

- `rental_applications_user_id_foreign` (`user_id`)
- `rental_applications_room_id_foreign` (`room_id`)
- `rental_applications_user_created_index` (`user_id`, `created_at`)
- `rental_applications_room_lifecycle_index` (`room_id`, `status`, `payment_status`)

Catatan:

- KTP/KK disimpan di disk `local` folder `rental_documents`.
- Akses dokumen memakai temporary signed URL.
- Tenant hanya dapat membatalkan pengajuan saat `status = pending`.

## payments

Menyimpan transaksi pembayaran tenant.

Kolom:

- id bigint unsigned PK auto increment, not null
- rental_application_id bigint unsigned FK -> rental_applications.id, not null, cascade delete
- payment_category varchar(20) nullable default `initial_rent`
- room_occupancy_id bigint unsigned nullable FK -> room_occupancies.id, `SET NULL` saat occupancy dihapus
- subtotal_amount bigint unsigned, not null default `0`
- discount_amount bigint unsigned, not null default `0`
- duration_months smallint unsigned nullable default null
- monthly_price bigint unsigned nullable default null
- period_start date nullable default null
- period_end date nullable default null
- order_id varchar(100) nullable default null, unique
- transaction_id varchar(100) nullable default null
- gross_amount decimal(12,2), not null
- payment_type varchar(50) nullable default null
- transaction_status varchar(50) nullable default null
- snap_token text nullable default null
- paid_at timestamp nullable default null
- settlement_time timestamp nullable default null
- raw_response longtext nullable default null
- created_at timestamp nullable default null
- updated_at timestamp nullable default null

Relasi:

- Payment belongs to RentalApplication.
- Payment belongs to RoomOccupancy.

Index aktif:

- `fk_payment_rental` (`rental_application_id`)
- `order_id` unique (`order_id`)
- `payments_category_status_index` (`payment_category`, `transaction_status`)
- `payments_occupancy_category_index` (`room_occupancy_id`, `payment_category`)
- `payments_application_category_status_index` (`rental_application_id`, `payment_category`, `transaction_status`)

Catatan:

- Unique lama pada `rental_application_id` sudah tidak ada di database aktif.
- Pembayaran awal membuat occupancy ketika sukses.
- Pembayaran renewal memperpanjang occupancy ketika sukses.
- Receipt PDF dibuat dari view `payments.receipt` dan hanya untuk payment milik tenant login dengan status `settlement` atau `capture`.

## room_occupancies

Menyimpan masa hunian tenant.

Kolom:

- id bigint unsigned PK auto increment, not null
- user_id bigint unsigned FK -> users.id, not null, cascade delete
- room_id bigint unsigned FK -> rooms.id, not null, cascade delete
- rental_application_id bigint unsigned FK -> rental_applications.id, not null, cascade delete, unique
- start_date date, not null
- end_date date, not null
- status enum(`active`, `completed`, `terminated`) nullable default `active`
- created_at timestamp nullable default null
- updated_at timestamp nullable default null

Relasi:

- RoomOccupancy belongs to User.
- RoomOccupancy belongs to Room.
- RoomOccupancy belongs to RentalApplication.
- RoomOccupancy has many Payment.
- RoomOccupancy has many LeaseReminder.

Index aktif:

- `rental_application_id` non-unique (`rental_application_id`)
- `room_occupancies_rental_application_unique` unique (`rental_application_id`)
- `room_occupancies_user_status_index` (`user_id`, `status`)
- `room_occupancies_room_status_index` (`room_id`, `status`)
- `room_occupancies_status_end_date_index` (`status`, `end_date`)

## lease_reminders

Menyimpan log pengingat sewa.

Kolom:

- id bigint unsigned PK auto increment, not null
- room_occupancy_id bigint unsigned FK -> room_occupancies.id, not null, cascade delete
- user_id bigint unsigned FK -> users.id, not null, cascade delete
- channel enum(`email`, `whatsapp`, `push`) nullable default `email`
- reminder_type varchar(32), not null
- sent_at timestamp nullable default null
- created_at timestamp nullable default current timestamp
- updated_at timestamp nullable default current timestamp on update current timestamp

Relasi:

- LeaseReminder belongs to RoomOccupancy.
- LeaseReminder belongs to User.

Index/unique aktif:

- `unique_reminder` unique (`room_occupancy_id`, `reminder_type`, `channel`)
- `fk_lease_reminders_user` (`user_id`)

Catatan:

- Command `lease:send-reminders` membuat reminder tipe `H-30`, `H-7`, `H-1`, `H-0`, atau `OVERDUE_D{n}`.

## expenses

Menyimpan pengeluaran operasional cabang.

Kolom:

- id bigint unsigned PK auto increment, not null
- branch_id bigint unsigned FK -> branches.id, not null, cascade delete
- category varchar(50), not null
- description text nullable default null
- amount bigint unsigned, not null
- receipt_path varchar(255) nullable default null
- expense_date date, not null
- created_by bigint unsigned nullable FK -> users.id, `SET NULL` saat user dihapus
- created_at timestamp nullable default current timestamp
- updated_at timestamp nullable default current timestamp on update current timestamp
- deleted_at timestamp nullable default null

Relasi:

- Expense belongs to Branch.
- Expense belongs to User sebagai `creator`, tetapi `created_by` nullable di database aktif.

Index aktif:

- `expenses_branch_id_foreign` (`branch_id`)
- `expenses_created_by_foreign` (`created_by`)
- `expenses_expense_date_branch_id_index` (`expense_date`, `branch_id`)
- `expenses_category_expense_date_index` (`category`, `expense_date`)

Catatan:

- Expense memakai soft delete.
- Receipt pengeluaran disimpan di disk `local` folder `expenses/receipts`.
- Akses receipt menggunakan signed URL private.

## migrations

Mencatat migration Laravel yang sudah dijalankan.

Kolom:

- id int unsigned PK auto increment, not null
- migration varchar(255), not null
- batch int, not null

Tidak memiliki FK.

## password_reset_tokens

Menyimpan token reset password standar Laravel.

Kolom:

- email varchar(255) PK, not null
- token varchar(255), not null
- created_at timestamp nullable default null

Tidak memiliki FK eksplisit ke `users.email`.

## sessions

Menyimpan session jika Laravel database session digunakan.

Kolom:

- id varchar(255) PK, not null
- user_id bigint unsigned nullable index, tanpa FK eksplisit
- ip_address varchar(45) nullable default null
- user_agent text nullable default null
- payload longtext, not null
- last_activity int, not null, index

## personal_access_tokens

Menyimpan token Sanctum untuk API auth.

Kolom:

- id bigint unsigned PK auto increment, not null
- tokenable_type varchar(255), not null
- tokenable_id bigint unsigned, not null
- name text, not null
- token varchar(64), not null, unique
- abilities text nullable default null
- last_used_at timestamp nullable default null
- expires_at timestamp nullable default null, index
- created_at timestamp nullable default null
- updated_at timestamp nullable default null

Digunakan oleh login/register/logout, Remember Me, dan invalidasi token saat change/reset password.

## cache

Menyimpan cache Laravel.

Kolom:

- key varchar(255) PK, not null
- value mediumtext, not null
- expiration int, not null, index

## cache_locks

Menyimpan lock cache Laravel.

Kolom:

- key varchar(255) PK, not null
- owner varchar(255), not null
- expiration int, not null, index

## jobs

Menyimpan queue job Laravel.

Kolom:

- id bigint unsigned PK auto increment, not null
- queue varchar(255), not null, index
- payload longtext, not null
- attempts tinyint unsigned, not null
- reserved_at int unsigned nullable default null
- available_at int unsigned, not null
- created_at int unsigned, not null

## job_batches

Menyimpan batch job Laravel.

Kolom:

- id varchar(255) PK, not null
- name varchar(255), not null
- total_jobs int, not null
- pending_jobs int, not null
- failed_jobs int, not null
- failed_job_ids longtext, not null
- options mediumtext nullable default null
- cancelled_at int nullable default null
- created_at int, not null
- finished_at int nullable default null

## failed_jobs

Menyimpan job Laravel yang gagal.

Kolom:

- id bigint unsigned PK auto increment, not null
- uuid varchar(255), not null, unique
- connection text, not null
- queue text, not null
- payload longtext, not null
- exception longtext, not null
- failed_at timestamp, not null default current timestamp

## 3. Relasi dan Kardinalitas Berdasarkan Foreign Key Aktif

| Dari | Ke | Kardinalitas | FK Aktif | Nullable FK | Delete Rule Aktif |
| --- | --- | --- | --- | --- | --- |
| users | rental_applications | 1:N | rental_applications.user_id | Tidak | CASCADE |
| users | room_occupancies | 1:N | room_occupancies.user_id | Tidak | CASCADE |
| users | lease_reminders | 1:N | lease_reminders.user_id | Tidak | CASCADE |
| users | expenses | 0..1:N | expenses.created_by | Ya | SET NULL |
| branches | rooms | 0..1:N | rooms.branch_id | Ya | SET NULL |
| branches | expenses | 1:N | expenses.branch_id | Tidak | CASCADE |
| rooms | room_facilities | 1:N | room_facilities.room_id | Tidak | CASCADE |
| rooms | room_images | 1:N | room_images.room_id | Tidak | CASCADE |
| rooms | rental_applications | 0..1:N | rental_applications.room_id | Ya | SET NULL |
| rooms | room_occupancies | 1:N | room_occupancies.room_id | Tidak | CASCADE |
| rental_applications | payments | 1:N | payments.rental_application_id | Tidak | CASCADE |
| rental_applications | room_occupancies | 1:0..1 | room_occupancies.rental_application_id | Tidak | CASCADE + UNIQUE |
| room_occupancies | payments | 0..1:N | payments.room_occupancy_id | Ya | SET NULL |
| room_occupancies | lease_reminders | 1:N | lease_reminders.room_occupancy_id | Tidak | CASCADE |

## 4. ERD Crow's Foot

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

    users {
        bigint id PK
        string email UK
        enum role
        boolean profile_completed
        string remember_token
    }

    branches {
        bigint id PK
        string branch_name
        string cover_image
        string maps_url
    }

    rooms {
        bigint id PK
        bigint branch_id FK
        string room_name
        int price
        enum gender_type
        enum room_status
    }

    rental_applications {
        bigint id PK
        bigint user_id FK
        bigint room_id FK
        enum status
        enum payment_status
    }

    payments {
        bigint id PK
        bigint rental_application_id FK
        bigint room_occupancy_id FK
        string payment_category
        string order_id UK
        decimal gross_amount
        string transaction_status
    }

    room_occupancies {
        bigint id PK
        bigint user_id FK
        bigint room_id FK
        bigint rental_application_id FK_UK
        date start_date
        date end_date
    }

    expenses {
        bigint id PK
        bigint branch_id FK
        bigint created_by FK
        string category
        bigint amount
        timestamp deleted_at
    }
```

## 5. Catatan Perbedaan Migration vs Schema Database Aktif

Database aktif menjadi acuan final dokumentasi. Perbedaan penting yang ditemukan:

- Database aktif memiliki tabel `migrations`; dokumentasi sekarang memasukkannya sebagai entity teknis.
- Database aktif tidak memiliki kolom legacy `rooms.branch`; dokumentasi sekarang hanya memakai `rooms.branch_id`.
- `expenses.branch_id` pada database aktif memakai `CASCADE`, bukan restrict.
- `expenses.created_by` pada database aktif nullable dan memakai `SET NULL`, bukan restrict.
- `payments.gross_amount` pada database aktif bertipe `decimal(12,2)`, bukan integer.
- `payments.raw_response` ada pada database aktif dan sudah dicatat.
- `room_occupancies.end_date` pada database aktif not null.
- `lease_reminders.channel` pada database aktif enum nullable default `email`.

## 6. Risiko Orphan dan Proteksi

- Room delete diblokir aplikasi jika sudah memiliki pengajuan/hunian.
- Branch delete tidak tersedia dari aplikasi, tetapi FK database aktif akan menghapus expenses dan mengosongkan `rooms.branch_id` jika delete branch terjadi langsung di database.
- Expense delete adalah soft delete dari aplikasi.
- Payment tidak dihapus dari aplikasi.
- Rental application tidak dihapus; tenant membatalkan dengan status `cancelled`.
- Signed URL mencegah akses langsung dokumen sensitif tanpa izin.

## 7. Checklist Sinkronisasi

- [x] Semua 19 tabel database aktif tercatat.
- [x] Branch cover image dan maps URL tercatat.
- [x] Manajemen cabang tercatat.
- [x] Room type lama sudah dihapus dari dokumentasi teknis.
- [x] Kolom legacy `rooms.branch` tidak dicatat sebagai kolom aktif.
- [x] Payment renewal dan occupancy extension tercatat.
- [x] Receipt PDF tenant tercatat.
- [x] Expense receipt private dan soft delete tercatat.
- [x] Forgot password dan Remember Me tercatat.
- [x] Email verification tercatat.
- [x] Multi branch filter dan owner analytics tercatat sebagai fitur berbasis relasi.
