# ERD Konseptual KosHandayani

Dokumen ini menjelaskan ERD Konseptual KosHandayani dalam sudut pandang bisnis. Format ini disiapkan sebagai acuan pembuatan Chen Diagram, sehingga hanya menampilkan entitas bisnis utama, hubungan antar entitas, makna hubungan, dan kardinalitas.

Dokumen ini tidak menjelaskan detail teknis penyimpanan data. Detail seperti struktur tabel, aturan penyimpanan, dan nama kolom teknis berada pada dokumentasi ERD logikal/fisik dan data dictionary.

## Tujuan

ERD Konseptual digunakan untuk menggambarkan proses bisnis KosHandayani secara sederhana dan mudah dipahami. Pada Chen Diagram:

- Entitas digambar sebagai persegi panjang.
- Relasi digambar sebagai belah ketupat.
- Atribut bisnis digambar sebagai oval.
- Kardinalitas menunjukkan jumlah keterlibatan antar entitas.

## Batasan ERD Konseptual

ERD Konseptual hanya memuat entitas bisnis. Tabel teknis milik framework atau infrastruktur aplikasi tidak digambar sebagai entitas, meskipun tabel tersebut ada pada database aktif.

Entitas teknis yang tidak termasuk ERD Konseptual:

- `cache`
- `cache_locks`
- `jobs`
- `job_batches`
- `failed_jobs`
- `migrations`
- `sessions`
- `password_reset_tokens`
- `personal_access_tokens`

Fitur seperti verifikasi email, ingat saya, lupa kata sandi, bukti pembayaran PDF, ekspor PDF, dan analitik juga tidak menjadi entitas utama. Fitur-fitur tersebut merupakan mekanisme pendukung atau hasil olahan dari entitas bisnis yang sudah ada.

## Entitas Bisnis Utama

## Pengguna

Makna bisnis:
Pengguna adalah orang yang menggunakan sistem KosHandayani. Pengguna memiliki peran sebagai penyewa atau pemilik kos.

Atribut bisnis utama:

- Nama
- Email
- Kontak
- Peran
- Profil penyewa
- Status verifikasi email
- Foto profil

Peran dalam sistem:

- Penyewa memilih kamar, membuat pengajuan sewa, membayar tagihan, menerima pengingat sewa, dan memperpanjang masa sewa.
- Pemilik kos mengelola data cabang, kamar, pengajuan, pemasukan, pengeluaran, dan laporan.

## Cabang

Makna bisnis:
Cabang adalah lokasi operasional kos yang menjadi kelompok pengelolaan kamar dan pengeluaran.

Atribut bisnis utama:

- Nama cabang
- Kota
- Alamat
- Deskripsi
- Foto cover
- Tautan peta

Peran dalam sistem:

- Menjadi lokasi tempat kamar berada.
- Menjadi dasar filter informasi kamar, pengeluaran, laporan, dan analitik.
- Ditampilkan sebagai informasi cabang pada halaman publik.

## Kamar

Makna bisnis:
Kamar adalah unit hunian yang ditawarkan kepada penyewa.

Atribut bisnis utama:

- Nama kamar
- Harga sewa
- Deskripsi
- Kapasitas
- Tipe penghuni
- Status kamar
- Ketersediaan
- Foto utama

Peran dalam sistem:

- Menjadi objek yang dicari dan dipilih oleh penyewa.
- Menjadi objek yang diajukan dalam proses sewa.
- Menjadi unit yang ditempati saat masa sewa aktif.

## Fasilitas Kamar

Makna bisnis:
Fasilitas Kamar adalah informasi fasilitas yang melekat pada sebuah kamar.

Atribut bisnis utama:

- Nama fasilitas

Peran dalam sistem:

- Membantu penyewa memahami nilai dan kelengkapan kamar.
- Menjadi bagian dari informasi detail kamar.

## Foto Kamar

Makna bisnis:
Foto Kamar adalah dokumentasi visual yang memperlihatkan kondisi kamar.

Atribut bisnis utama:

- Gambar kamar
- Penanda foto utama

Peran dalam sistem:

- Membantu penyewa melihat tampilan kamar sebelum mengajukan sewa.
- Mendukung tampilan katalog dan detail kamar.

## Pengajuan Sewa

Makna bisnis:
Pengajuan Sewa adalah permintaan resmi dari penyewa untuk menyewa kamar tertentu.

Atribut bisnis utama:

- Tanggal mulai sewa
- Durasi sewa
- Dokumen pendukung
- Status pengajuan
- Catatan pemilik
- Status pembayaran
- Waktu persetujuan

Peran dalam sistem:

- Menjadi proses awal sebelum penyewa dapat menempati kamar.
- Menjadi dasar pembuatan pembayaran awal.
- Menghasilkan masa sewa setelah pengajuan disetujui dan pembayaran berhasil.

## Pembayaran

Makna bisnis:
Pembayaran adalah transaksi yang dilakukan penyewa untuk membayar sewa awal atau perpanjangan sewa.

Atribut bisnis utama:

- Jenis pembayaran
- Nominal sewa
- Diskon
- Total pembayaran
- Durasi pembayaran
- Periode pembayaran
- Metode pembayaran
- Status pembayaran
- Waktu pembayaran

Peran dalam sistem:

- Menjadi bukti transaksi sewa awal dan perpanjangan.
- Menjadi dasar pemasukan pemilik kos.
- Mengaktifkan masa sewa baru atau memperpanjang masa sewa yang sedang berjalan ketika pembayaran berhasil.

## Masa Sewa

Makna bisnis:
Masa Sewa adalah periode hunian penyewa pada kamar tertentu.

Atribut bisnis utama:

- Tanggal mulai
- Tanggal berakhir
- Status masa sewa

Peran dalam sistem:

- Menunjukkan periode tinggal penyewa.
- Menjadi dasar status okupansi kamar.
- Menjadi dasar pengingat sewa dan proses perpanjangan.

## Pengingat Sewa

Makna bisnis:
Pengingat Sewa adalah pemberitahuan kepada penyewa terkait masa akhir sewa.

Atribut bisnis utama:

- Media pengiriman
- Jenis pengingat
- Waktu pengiriman

Peran dalam sistem:

- Mengingatkan penyewa sebelum masa sewa berakhir.
- Mendukung proses perpanjangan atau penyelesaian masa sewa.

## Pengeluaran

Makna bisnis:
Pengeluaran adalah biaya operasional yang dicatat oleh pemilik kos untuk suatu cabang.

Atribut bisnis utama:

- Kategori pengeluaran
- Deskripsi
- Nominal
- Tanggal pengeluaran
- Bukti pengeluaran

Peran dalam sistem:

- Menjadi komponen biaya pada laporan keuangan.
- Mengurangi pemasukan dalam perhitungan laba bersih.
- Membantu pemilik kos memantau biaya operasional setiap cabang.

## Relasi Konseptual dan Kardinalitas

| Entitas A | Relasi Chen | Entitas B | Kardinalitas | Makna Bisnis |
| --- | --- | --- | --- | --- |
| Pengguna | membuat | Pengajuan Sewa | 1:N | Satu penyewa dapat membuat banyak pengajuan sewa. |
| Pengguna | menempati | Masa Sewa | 1:N | Satu penyewa dapat memiliki banyak riwayat masa sewa sepanjang waktu. |
| Pengguna | menerima | Pengingat Sewa | 1:N | Satu penyewa dapat menerima banyak pengingat sewa. |
| Pengguna | mencatat | Pengeluaran | 1:N | Satu pemilik kos dapat mencatat banyak pengeluaran. |
| Cabang | memiliki | Kamar | 1:N | Satu cabang dapat memiliki banyak kamar. |
| Cabang | memiliki | Pengeluaran | 1:N | Satu cabang dapat memiliki banyak catatan pengeluaran. |
| Kamar | memiliki | Fasilitas Kamar | 1:N | Satu kamar dapat memiliki banyak fasilitas. |
| Kamar | memiliki | Foto Kamar | 1:N | Satu kamar dapat memiliki banyak foto. |
| Kamar | dipilih dalam | Pengajuan Sewa | 1:N | Satu kamar dapat diajukan berkali-kali pada waktu yang berbeda. |
| Kamar | ditempati dalam | Masa Sewa | 1:N | Satu kamar dapat memiliki banyak riwayat masa sewa sepanjang waktu. |
| Pengajuan Sewa | memiliki | Pembayaran | 1:N | Satu pengajuan dapat memiliki pembayaran awal dan pembayaran perpanjangan yang masih terkait dengan pengajuan tersebut. |
| Pengajuan Sewa | menghasilkan | Masa Sewa | 1:0..1 | Pengajuan yang belum disetujui atau belum dibayar belum menghasilkan masa sewa. |
| Masa Sewa | diperpanjang melalui | Pembayaran | 1:N | Satu masa sewa dapat diperpanjang melalui beberapa pembayaran perpanjangan. |
| Masa Sewa | memiliki | Pengingat Sewa | 1:N | Satu masa sewa dapat memiliki beberapa pengingat sebelum atau saat masa sewa berakhir. |

Catatan kardinalitas:

- Tidak ada relasi M:N yang direpresentasikan langsung pada implementasi final.
- Fasilitas kamar dan foto kamar merupakan detail milik kamar, bukan master data global.
- Pembayaran selalu terkait dengan pengajuan sewa. Pembayaran perpanjangan juga terkait dengan masa sewa yang diperpanjang.

## Panduan Menggambar Chen Diagram

Entitas yang disarankan menjadi pusat diagram:

- Pengajuan Sewa
- Pembayaran
- Masa Sewa

Entitas aktor:

- Pengguna

Entitas objek:

- Cabang
- Kamar

Entitas detail:

- Fasilitas Kamar
- Foto Kamar

Entitas operasional:

- Pengingat Sewa
- Pengeluaran

Relasi utama yang sebaiknya digambar sebagai belah ketupat:

- Pengguna membuat Pengajuan Sewa
- Pengajuan Sewa memilih Kamar
- Pengajuan Sewa memiliki Pembayaran
- Pengajuan Sewa menghasilkan Masa Sewa
- Masa Sewa diperpanjang melalui Pembayaran
- Masa Sewa memiliki Pengingat Sewa
- Cabang memiliki Kamar
- Kamar memiliki Fasilitas Kamar
- Kamar memiliki Foto Kamar
- Pemilik kos mencatat Pengeluaran
- Cabang memiliki Pengeluaran

## Fitur Pendukung yang Tidak Menjadi Entitas Utama

Fitur berikut tetap penting pada aplikasi, tetapi tidak perlu digambar sebagai entitas utama pada ERD Konseptual:

- Verifikasi email, karena merupakan status dan proses keamanan akun pengguna.
- Ingat saya, karena merupakan mekanisme sesi login.
- Lupa kata sandi, karena merupakan proses pemulihan akun.
- Profil penyewa, karena merupakan kelengkapan data pada entitas Pengguna.
- Bukti pembayaran PDF, karena merupakan dokumen yang dihasilkan dari entitas Pembayaran.
- Ekspor PDF laporan, karena merupakan keluaran dari data pembayaran dan pengeluaran.
- Analitik, karena merupakan hasil perhitungan dari data cabang, kamar, masa sewa, pembayaran, dan pengeluaran.
- Midtrans, karena berperan sebagai layanan pembayaran eksternal, bukan entitas bisnis internal yang dikelola sebagai data utama.

## Narasi Konseptual

KosHandayani memiliki pengguna dengan dua peran utama, yaitu penyewa dan pemilik kos. Penyewa dapat melihat cabang dan kamar yang tersedia, kemudian membuat pengajuan sewa untuk kamar tertentu. Pengajuan sewa diproses oleh pemilik kos. Setelah pengajuan disetujui, penyewa melakukan pembayaran awal. Pembayaran yang berhasil menghasilkan masa sewa, yaitu periode penyewa menempati kamar.

Selama masa sewa berjalan, sistem dapat mengirim pengingat kepada penyewa menjelang akhir masa sewa. Jika penyewa ingin tetap tinggal, penyewa melakukan pembayaran perpanjangan. Pembayaran perpanjangan yang berhasil memperpanjang masa sewa.

Pemilik kos mengelola cabang, kamar, fasilitas kamar, dan foto kamar. Pemilik kos juga memantau pembayaran sebagai pemasukan, mencatat pengeluaran operasional pada setiap cabang, serta melihat laporan dan analitik yang dihitung dari pembayaran, pengeluaran, kamar, cabang, dan masa sewa.
