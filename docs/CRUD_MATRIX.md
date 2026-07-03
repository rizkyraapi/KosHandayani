# CRUD Matrix KosHandayani

Dokumen ini disinkronkan dengan implementasi Laravel/Next.js saat ini. Matrix ini membahas hak akses pada fitur aplikasi, bukan operasi internal framework Laravel.

Keterangan:

- Create/Read/Update/Delete: aksi yang tersedia dari fitur aplikasi atau proses sistem.
- Owner: pemilik/pengelola kos.
- Tenant: penyewa.
- Public: pengguna belum login.
- Otomatis: dibuat atau diperbarui oleh sistem, bukan tombol CRUD manual.
- Terbatas: hanya data milik sendiri, data yang sudah diotorisasi, atau kondisi tertentu.

## Ringkasan Role

Tenant:

- Register, login, remember me, forgot password, email verification.
- Melengkapi profil dan mengganti kata sandi.
- Melihat cabang dan kamar publik.
- Membuat dan membatalkan pengajuan sewa miliknya saat masih menunggu ditinjau.
- Membuat pembayaran awal dan pembayaran perpanjangan.
- Mengunduh bukti pembayaran PDF jika transaksi sudah `settlement` atau `capture`.
- Melihat riwayat pengajuan, tagihan, hunian aktif, dan riwayat pembayaran miliknya.

Owner:

- Melihat dashboard, analytics, laporan, cabang, kamar, pengajuan, penyewa aktif, pemasukan, dan pengeluaran.
- Mengelola informasi cabang.
- Mengelola kamar, fasilitas kamar, dan foto kamar.
- Memproses pengajuan sewa.
- Mencatat dan mengelola pengeluaran.
- Mengunduh laporan PDF.

Public:

- Melihat cabang, daftar kamar, dan detail kamar.
- Register, login, meminta reset kata sandi, dan membuka link verifikasi/reset.
- Tidak dapat mengubah data bisnis.

## Matrix CRUD Gabungan

| Entity | Owner | Tenant | Public | Create | Read | Update | Delete |
| --- | --- | --- | --- | --- | --- | --- | --- |
| User/Auth | Terbatas | Terbatas | Terbatas | Public register membuat tenant; owner dibuat via seeder/manual | Owner membaca data tenant melalui analytics; tenant membaca akun sendiri | Tenant update profil/password; login remember me mengubah remember_token; reset password mengubah password | Tidak ada delete user dari aplikasi |
| Email Verification | Tidak langsung | Terbatas | Terbatas | Sistem membuat signed URL dan mengirim email | Status verifikasi dapat dibaca user login | Link verifikasi menandai email terverifikasi | Tidak ada delete |
| Password Reset Token | Tidak | Terbatas | Terbatas | Public forgot password membuat token lewat Password Broker | Tidak ditampilkan ke user | Reset password memakai token sekali pakai | Token dihapus/invalid oleh broker setelah dipakai atau kedaluwarsa |
| Personal Access Token | Terbatas | Terbatas | Tidak | Login/register membuat Sanctum token | User login memakai token untuk akses API | Remember me memperpanjang expired token login | Logout menghapus current token; change/reset password menghapus token lain |
| Branch | Ya | Ya | Ya | Seeder/migration membuat awal; fitur owner tidak membuat cabang baru | Public, tenant, dan owner dapat membaca cabang | Owner dapat update nama, kota, alamat, deskripsi, cover image, maps URL | Tidak ada delete cabang dari aplikasi |
| Room | Ya | Ya | Ya | Owner membuat kamar | Public/tenant/owner membaca kamar | Owner memperbarui data kamar, status, fasilitas, dan foto | Owner dapat hapus hanya jika belum punya pengajuan/hunian |
| Room Facility | Ya | Ya | Ya | Owner membuat sebagai bagian dari create/update kamar | Dibaca bersama kamar | Owner mengganti sebagai bagian dari update kamar | Owner menghapus sebagai bagian dari update kamar |
| Room Image | Ya | Ya | Ya | Owner upload 4-10 foto sebagai bagian dari kamar | Dibaca bersama kamar | Owner mengganti/menyusun ulang via update kamar | Owner hapus sebagai bagian dari update kamar; file storage ikut dihapus |
| Rental Application | Ya | Terbatas | Tidak | Tenant membuat pengajuan | Tenant membaca miliknya; owner membaca semua | Tenant dapat membatalkan saat pending; owner approve/reject dan menulis catatan | Tidak dihapus; pembatalan memakai status `cancelled` |
| Rental Document | Ya | Terbatas | Tidak | Tenant upload KTP/KK saat pengajuan | Tenant/owner membaca via temporary signed URL | Tidak ada update langsung; pengajuan baru memakai dokumen baru | Tidak ada delete langsung |
| Payment | Ya | Terbatas | Tidak | Tenant membuat pembayaran awal/perpanjangan; webhook/sync memperbarui status | Tenant membaca miliknya; owner membaca semua untuk pemasukan, dashboard, laporan | Sistem memperbarui status, paid_at, settlement_time, dan data Midtrans | Tidak ada delete payment |
| Payment Receipt PDF | Tidak | Terbatas | Tidak | PDF dibuat saat tenant mengunduh receipt | Tenant dapat mengunduh hanya untuk payment miliknya yang sukses | Tidak ada update | Tidak ada delete |
| Room Occupancy | Ya | Terbatas | Tidak | Otomatis saat pembayaran awal sukses | Owner membaca semua; tenant membaca hunian miliknya/konteks renewal | Otomatis diperpanjang saat payment renewal sukses | Tidak ada delete dari aplikasi |
| Lease Reminder | Ya | Terbatas | Tidak | Otomatis oleh command `lease:send-reminders` | Owner melihat ringkasan di analytics; tenant menerima email | Tidak ada update manual | Tidak ada delete manual |
| Expense | Ya | Tidak | Tidak | Owner membuat pengeluaran | Owner membaca/filter pengeluaran | Owner memperbarui pengeluaran dan bukti | Owner soft delete pengeluaran |
| Expense Receipt | Ya | Tidak | Tidak | Owner upload bukti pengeluaran | Owner membaca via signed URL private | Diganti saat update expense | File lama dihapus saat diganti; record expense soft delete |
| Owner Analytics | Ya | Tidak | Tidak | Dihitung dari data domain | Owner membaca dashboard, kamar, tenant, pemasukan, pengeluaran, laporan | Tidak ada update langsung | Tidak ada delete |
| Report PDF | Ya | Tidak | Tidak | PDF dibuat saat owner export | Owner mengunduh laporan PDF | Tidak ada update | Tidak ada delete |

## Catatan Hak Akses Penting

- Tenant hanya boleh mengakses data miliknya sendiri untuk profil, pengajuan, pembayaran, hunian, dokumen, dan receipt.
- Owner memiliki akses baca lintas cabang untuk operasional dan laporan, dengan filter multi cabang.
- Endpoint public hanya membaca data yang aman: cabang dan kamar.
- Dokumen KTP/KK serta bukti pengeluaran disimpan di disk `local` dan dibuka melalui signed URL sementara.
- Foto kamar, foto profil, dan cover cabang disimpan di disk `public`.
- Payment flow tidak menyediakan update manual oleh owner; perubahan status berasal dari Midtrans webhook/sync.
- Room tidak boleh dihapus jika sudah memiliki rental application atau room occupancy.
- Expense memakai soft delete sehingga data laporan historis tetap aman dari hard delete langsung.

## Entity Otomatis

- `room_occupancies` dibuat otomatis setelah pembayaran awal sukses.
- `room_occupancies.end_date` diperpanjang otomatis setelah pembayaran renewal sukses.
- `lease_reminders` dibuat otomatis oleh scheduler/command.
- `payments.transaction_status`, `transaction_id`, `payment_type`, `paid_at`, dan `settlement_time` diperbarui dari Midtrans webhook atau sync tenant.
- PDF receipt dan PDF report dibuat on demand, tidak disimpan sebagai tabel database.
