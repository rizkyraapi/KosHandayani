# ERD Business KosHandayani

Dokumen ini adalah versi ERD bisnis untuk laporan PBL. Isinya hanya entitas domain KosHandayani dan tidak memasukkan tabel framework Laravel seperti cache, jobs, sessions, password reset, atau personal access tokens.

Dokumen ini sudah disinkronkan dengan migration, model, controller, service analytics, route API, validation, dan seeder terbaru.

## Ringkasan

Jumlah entitas bisnis: 10

Jumlah relasi bisnis utama: 14

Entitas utama:

- User
- Branch
- Room
- Rental Application
- Payment
- Room Occupancy

Entitas pendukung bisnis:

- Room Facility
- Room Image
- Lease Reminder
- Expense

Fitur final yang tercermin pada ERD bisnis:

- Multi cabang dan Manajemen Cabang.
- Branch cover image dan maps URL.
- Kamar, fasilitas kamar, dan foto kamar.
- Register, login, Remember Me, email verification, forgot password, dan profile tenant.
- Pengajuan sewa dengan dokumen KTP/KK.
- Pembayaran awal, pembayaran perpanjangan, dan receipt PDF tenant.
- Occupancy lifecycle dan reminder masa sewa.
- Expense dengan bukti pengeluaran.
- Report PDF dan analytics owner.

## Entitas Bisnis

## User

Deskripsi:
Pengguna sistem. User dapat berperan sebagai tenant atau owner.

Peran bisnis:

- Tenant membuat pengajuan sewa, melakukan pembayaran, dan menerima pengingat masa sewa.
- Tenant dapat melengkapi profil, mengganti kata sandi, memverifikasi email, dan meminta reset kata sandi.
- Owner mengelola cabang, data kamar, melihat laporan, memproses pengajuan, memantau pemasukan, dan mencatat pengeluaran.

Relasi:

- User membuat banyak Rental Application.
- User memiliki banyak Room Occupancy.
- User menerima banyak Lease Reminder.
- User mencatat banyak Expense sebagai owner.

## Branch

Deskripsi:
Cabang atau lokasi kos.

Peran bisnis:

- Mengelompokkan kamar berdasarkan lokasi.
- Menjadi dasar pencatatan pengeluaran dan laporan per cabang.
- Menyimpan informasi publik cabang seperti kota, alamat, deskripsi, foto cover, dan tautan peta.

Relasi:

- Branch memiliki banyak Room.
- Branch memiliki banyak Expense.

## Room

Deskripsi:
Kamar kos yang ditawarkan kepada tenant.

Peran bisnis:

- Menjadi objek yang disewa tenant.
- Memiliki harga, status ketersediaan, tipe penghuni, kapasitas, fasilitas, gambar, dan cabang.
- Tidak dapat dihapus jika sudah memiliki pengajuan atau riwayat hunian.

Relasi:

- Room berada pada satu Branch.
- Room memiliki banyak Room Facility.
- Room memiliki banyak Room Image.
- Room dapat muncul pada banyak Rental Application.
- Room dapat memiliki banyak Room Occupancy sepanjang waktu.

## Room Facility

Deskripsi:
Fasilitas yang dimiliki kamar.

Peran bisnis:

- Membantu tenant memahami fasilitas kamar sebelum mengajukan sewa.

Relasi:

- Room Facility dimiliki oleh satu Room.

## Room Image

Deskripsi:
Foto kamar.

Peran bisnis:

- Menampilkan kondisi visual kamar kepada tenant.
- Satu gambar dapat ditandai sebagai gambar utama.

Relasi:

- Room Image dimiliki oleh satu Room.

## Rental Application

Deskripsi:
Pengajuan sewa kamar oleh tenant.

Peran bisnis:

- Menjadi tahap awal proses sewa.
- Berisi pilihan kamar, tanggal masuk, durasi sewa, dokumen KTP/KK, status review owner, catatan owner, dan status pembayaran.
- Dapat dibatalkan tenant selama masih menunggu ditinjau.

Relasi:

- Rental Application dibuat oleh satu User.
- Rental Application memilih satu Room.
- Rental Application memiliki banyak Payment.
- Rental Application dapat menghasilkan satu Room Occupancy setelah pembayaran berhasil.

## Payment

Deskripsi:
Pembayaran sewa awal atau pembayaran perpanjangan sewa.

Peran bisnis:

- Mencatat transaksi pembayaran tenant.
- Menyimpan status pembayaran dari Midtrans.
- Menjadi dasar pembentukan hunian atau perpanjangan masa sewa.
- Menjadi sumber bukti pembayaran PDF tenant ketika status sudah berhasil.

Relasi:

- Payment dimiliki oleh satu Rental Application.
- Payment perpanjangan dapat terhubung ke satu Room Occupancy.

Aturan bisnis:

- `initial_rent` adalah pembayaran awal pengajuan sewa.
- `renewal` adalah pembayaran perpanjangan masa sewa.
- Receipt PDF hanya tersedia untuk status `settlement` atau `capture`.

## Room Occupancy

Deskripsi:
Data hunian tenant pada kamar tertentu.

Peran bisnis:

- Menandai bahwa tenant sedang atau pernah menempati kamar.
- Menyimpan periode mulai dan akhir masa sewa.
- Menjadi dasar pengingat dan perpanjangan masa sewa.
- Masa akhir hunian diperpanjang otomatis setelah pembayaran renewal berhasil.

Relasi:

- Room Occupancy dimiliki oleh satu User.
- Room Occupancy berada pada satu Room.
- Room Occupancy berasal dari satu Rental Application.
- Room Occupancy memiliki banyak Payment perpanjangan.
- Room Occupancy memiliki banyak Lease Reminder.

## Lease Reminder

Deskripsi:
Riwayat pengingat masa sewa yang dikirim kepada tenant.

Peran bisnis:

- Mencegah tenant lupa masa akhir sewa.
- Mencatat pengingat yang sudah dikirim agar tidak terkirim berulang untuk periode yang sama.
- Mendukung pengingat H-30, H-7, H-1, H-0, dan overdue.

Relasi:

- Lease Reminder dimiliki oleh satu Room Occupancy.
- Lease Reminder dikirim kepada satu User.

## Expense

Deskripsi:
Pengeluaran operasional cabang.

Peran bisnis:

- Mencatat biaya perawatan, utilitas, internet, kebersihan, keamanan, perlengkapan, pajak, dan pengeluaran lain.
- Digunakan dalam laporan keuangan owner.
- Dapat memiliki bukti pengeluaran yang diakses secara aman.
- Menggunakan soft delete agar data historis laporan tetap aman.

Relasi:

- Expense terjadi pada satu Branch.
- Expense dicatat oleh satu User owner.

## Relasi Bisnis

| Entitas A | Relasi | Entitas B | Kardinalitas |
| --------- | ------ | --------- | ------------ |
| User | membuat | Rental Application | 1:N |
| User | memiliki histori | Room Occupancy | 1:N |
| User | menerima | Lease Reminder | 1:N |
| User | mencatat | Expense | 1:N |
| Branch | memiliki | Room | 1:N |
| Branch | memiliki | Expense | 1:N |
| Room | memiliki | Room Facility | 1:N |
| Room | memiliki | Room Image | 1:N |
| Room | diajukan dalam | Rental Application | 1:N |
| Room | dihuni dalam | Room Occupancy | 1:N |
| Rental Application | memiliki | Payment | 1:N |
| Rental Application | menghasilkan | Room Occupancy | 1:0..1 |
| Room Occupancy | memiliki pembayaran perpanjangan | Payment | 1:N |
| Room Occupancy | memiliki | Lease Reminder | 1:N |

## Crow's Foot Source Bisnis

```mermaid
erDiagram
    User ||--o{ RentalApplication : membuat
    User ||--o{ RoomOccupancy : memiliki
    User ||--o{ LeaseReminder : menerima
    User ||--o{ Expense : mencatat

    Branch ||--o{ Room : memiliki
    Branch ||--o{ Expense : memiliki

    Room ||--o{ RoomFacility : memiliki
    Room ||--o{ RoomImage : memiliki
    Room ||--o{ RentalApplication : diajukan
    Room ||--o{ RoomOccupancy : dihuni

    RentalApplication ||--o{ Payment : memiliki
    RentalApplication ||--o| RoomOccupancy : menghasilkan

    RoomOccupancy ||--o{ Payment : diperpanjang_melalui
    RoomOccupancy ||--o{ LeaseReminder : memiliki
```

## Alur Bisnis Utama

User tenant register, login, melakukan verifikasi email, dan melengkapi profil.

Jika lupa kata sandi, user dapat meminta tautan reset password melalui email.

User tenant memilih Room yang berada pada Branch tertentu.

Tenant membuat Rental Application untuk kamar tersebut.

Owner meninjau Rental Application dan menyetujui atau menolak.

Jika disetujui, tenant membuat Payment awal.

Jika Payment awal berhasil, sistem membuat Room Occupancy.

Tenant dapat mengunduh receipt PDF untuk Payment yang sudah berhasil.

Sistem mengirim Lease Reminder ketika masa sewa mendekati akhir.

Tenant dapat membuat Payment perpanjangan.

Jika Payment perpanjangan berhasil, masa akhir Room Occupancy diperpanjang.

Owner mengelola informasi Branch, mengelola Room, memantau pengajuan, memantau pemasukan, mencatat Expense untuk kebutuhan operasional Branch, melihat analytics, dan mengunduh report PDF.

## Catatan Untuk Laporan PBL

- User adalah aktor utama sistem.
- Room adalah objek yang disewakan.
- Rental Application adalah proses pengajuan.
- Payment adalah proses transaksi.
- Room Occupancy adalah hasil dari transaksi sewa yang berhasil.
- Lease Reminder mendukung keberlanjutan sewa.
- Expense mendukung laporan operasional owner.
- Branch menjadi dasar multi cabang, filter laporan, cover homepage, dan lokasi peta.
- Analytics dan Report PDF bukan tabel baru; keduanya dihitung dari User, Branch, Room, Rental Application, Payment, Room Occupancy, Lease Reminder, dan Expense.
