# Performance Testing Aplikasi KosHandayani

## 1. Tujuan Pengujian

Performance testing dilakukan untuk mengukur kemampuan aplikasi KosHandayani dalam melayani beberapa pengguna secara bersamaan pada lingkungan lokal. Pengujian berfokus pada response time, throughput, failure rate, total request, serta kestabilan aplikasi ketika menerima beban akses yang meningkat secara bertahap.

Pengujian ini tidak bertujuan mencari titik kerusakan maksimum sistem. Metode yang digunakan adalah load testing, yaitu pengujian pada beban penggunaan yang masih realistis untuk simulasi akses aplikasi.

## 2. Jenis Pengujian

Jenis pengujian yang digunakan adalah load testing. Virtual user dibuat secara bertahap, kemudian menjalankan aktivitas yang menyerupai perilaku pengguna nyata, seperti membuka homepage, melihat daftar kamar, membuka detail kamar, mengakses dashboard tenant, serta mengakses dashboard owner.

Stress test dan spike test tidak digunakan karena keduanya memiliki tujuan yang berbeda. Stress test digunakan untuk mencari batas kegagalan sistem, sedangkan spike test digunakan untuk menguji lonjakan mendadak. Pengujian KosHandayani pada tahap ini difokuskan pada kestabilan aplikasi pada beban lokal yang terukur.

## 3. Lingkungan Pengujian

Pengujian dilakukan pada local environment dengan frontend dan backend berjalan pada perangkat yang sama.

| Komponen | Keterangan |
| --- | --- |
| Frontend | Next.js |
| Backend | Laravel API |
| Database | MariaDB/MySQL |
| Authentication | Laravel Sanctum |
| Tool performance testing | Locust 2.43.4 |
| Frontend host | `http://127.0.0.1:3000` |
| API host | `http://127.0.0.1:8000/api` |
| Sistem operasi | Microsoft Windows 11 Home Single Language 64-bit |
| Processor | AMD Ryzen 5 5500U with Radeon Graphics, 6 core, 12 logical processor |
| RAM | sekitar 16 GB |
| PHP | 8.2.12 |
| Node.js | 22.19.0 |
| Python | 3.12.5 |
| Database server | MariaDB 10.4.32 |

Karena pengujian dilakukan pada local environment, hasilnya perlu dibaca sebagai gambaran performa pada perangkat pengujian, bukan sebagai angka final untuk server production.

## 4. Artefak Sumber Hasil Pengujian

Dokumen ini menggunakan artefak berikut sebagai sumber hasil pengujian.

| Artefak | Lokasi |
| --- | --- |
| Script Locust | `performance-testing/locustfile.py` |
| Statistik endpoint v2 | `performance-testing/csv/koshandayani-final-v2_stats.csv` |
| Riwayat statistik v2 | `performance-testing/csv/koshandayani-final-v2_stats_history.csv` |
| Failure v2 | `performance-testing/csv/koshandayani-final-v2_failures.csv` |
| Exception v2 | `performance-testing/csv/koshandayani-final-v2_exceptions.csv` |
| HTML report | `performance-testing/reports/koshandayani-final.html` |

CSV tanpa penanda `v2` tidak digunakan sebagai acuan utama karena hasil pengujian yang dipakai pada dokumentasi final adalah pengujian v2.

Folder `performance-testing/screenshots/` disediakan untuk menyimpan screenshot dashboard Locust. Pada audit dokumentasi ini, folder tersebut belum berisi file gambar selain `.gitkeep`, sehingga tidak ada angka atau tampilan screenshot yang dikutip sebagai sumber hasil.

## 5. Konfigurasi Pengujian

Konfigurasi pengujian berdasarkan `locustfile.py` dan `koshandayani-final-v2_stats_history.csv` adalah sebagai berikut.

| Parameter | Nilai |
| --- | ---: |
| Maksimum virtual user | 50 |
| Spawn rate | 5 user/detik |
| Fase aktif pengujian | sekitar 623 detik atau 10 menit 23 detik |
| Wait time antar task | 2-6 detik |
| Public user | Bobot `75` |
| Tenant user | `fixed_count = 5` |
| Owner user | `fixed_count = 2` pada pengujian dengan akun owner tersedia |
| Autentikasi tenant | Login satu kali pada `on_start()` |
| Autentikasi owner | Login satu kali pada `on_start()` |
| Logout tenant dan owner | Satu kali pada `on_stop()` |

Durasi aktif dihitung dari periode ketika `User Count` lebih dari 0 pada file `koshandayani-final-v2_stats_history.csv`, yaitu 01:04:01 sampai 01:14:24 pada 3 Juli 2026. Jika dashboard Locust tetap terbuka setelah pengujian selesai, file history dapat terus bertambah dengan baris idle `User Count = 0`; baris tersebut tidak digunakan sebagai durasi load testing utama.

Pada pengujian v2, login tidak dipanggil pada setiap task. Token Sanctum disimpan dan digunakan kembali selama virtual user aktif. Pola ini digunakan agar simulasi menyerupai perilaku pengguna nyata dan tidak memicu rate limiter login secara tidak wajar.

## 6. Skenario Pengujian

Skenario disusun berdasarkan route dan endpoint yang benar-benar ada pada aplikasi KosHandayani.

| Kelompok user | Aktivitas | Endpoint utama |
| --- | --- | --- |
| Public | Membuka homepage | `GET /`, `GET /api/branches`, `GET /api/rooms?limit=24` |
| Public | Melihat daftar kamar | `GET /rooms`, `GET /api/branches`, `GET /api/rooms` |
| Public | Membuka detail kamar | `GET /room/{id}`, `GET /api/rooms/{id}`, `GET /api/rooms` untuk rekomendasi terkait |
| Public | Membuka informasi cabang | `GET /api/branches` |
| Tenant | Membuka dashboard | `GET /tenant/dashboard`, `GET /api/my-rental-applications`, `GET /api/my-payments` |
| Tenant | Membuka riwayat | `GET /tenant/riwayat`, `GET /api/my-payments`, `GET /api/my-rental-applications` |
| Tenant | Membuka tagihan | `GET /tenant/tagihan`, `GET /api/my-payments` |
| Tenant | Melihat kamar tersedia | `GET /rooms`, `GET /api/rooms?room_status=available` |
| Owner | Membuka dashboard | `GET /owner/dashboard`, `GET /api/owner/dashboard` |
| Owner | Membuka pemasukan | `GET /owner/payments`, `GET /api/owner/payments` |
| Owner | Membuka pengeluaran | `GET /owner/expenses`, `GET /api/owner/expenses` |
| Owner | Membuka cabang | `GET /owner/branches`, `GET /api/owner/branches` |

Skenario tidak mencakup pembayaran Midtrans, webhook, upload file, export PDF, receipt PDF, reset password, atau pengiriman email.

## 7. Endpoint yang Diuji

Endpoint berikut tercatat pada `koshandayani-final-v2_stats.csv`.

| Method | Nama request | Req | Fail | Avg (ms) | Median (ms) | 95%ile (ms) | RPS |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: |
| `POST` | `AUTH on_start /login owner` | 2 | 0 | 3116.77 | 1447.23 | 4800 | 0.003 |
| `POST` | `AUTH on_start /login tenant` | 5 | 0 | 4216.86 | 4100.00 | 6500 | 0.008 |
| `POST` | `AUTH on_stop /logout owner` | 2 | 0 | 22664.58 | 22463.95 | 23000 | 0.003 |
| `POST` | `AUTH on_stop /logout tenant` | 5 | 0 | 21141.62 | 21000.00 | 22000 | 0.008 |
| `GET` | `OWNER API /owner/branches` | 9 | 0 | 19790.43 | 20000.00 | 21000 | 0.014 |
| `GET` | `OWNER API /owner/dashboard` | 21 | 0 | 19999.24 | 20000.00 | 21000 | 0.034 |
| `GET` | `OWNER API /owner/expenses` | 10 | 0 | 20202.65 | 20000.00 | 21000 | 0.016 |
| `GET` | `OWNER API /owner/payments` | 10 | 0 | 17799.25 | 19000.00 | 21000 | 0.016 |
| `GET` | `OWNER Frontend /owner/branches` | 9 | 0 | 145.03 | 130.00 | 270 | 0.014 |
| `GET` | `OWNER Frontend /owner/dashboard` | 21 | 0 | 161.19 | 150.00 | 260 | 0.034 |
| `GET` | `OWNER Frontend /owner/expenses` | 12 | 0 | 156.99 | 140.00 | 290 | 0.019 |
| `GET` | `OWNER Frontend /owner/payments` | 10 | 0 | 176.31 | 150.00 | 410 | 0.016 |
| `GET` | `PUBLIC API /branches` | 439 | 0 | 19413.20 | 20000.00 | 21000 | 0.704 |
| `GET` | `PUBLIC API /rooms` | 169 | 0 | 20164.15 | 20000.00 | 22000 | 0.271 |
| `GET` | `PUBLIC API /rooms filtered` | 65 | 0 | 20224.81 | 20000.00 | 21000 | 0.104 |
| `GET` | `PUBLIC API /rooms related` | 139 | 0 | 20169.21 | 20000.00 | 21000 | 0.223 |
| `GET` | `PUBLIC API /rooms seed ids` | 5 | 0 | 8486.95 | 8700.00 | 12000 | 0.008 |
| `GET` | `PUBLIC API /rooms/[id]` | 139 | 0 | 20017.21 | 20000.00 | 21000 | 0.223 |
| `GET` | `PUBLIC API /rooms?limit=24` | 192 | 0 | 20088.16 | 20000.00 | 21000 | 0.308 |
| `GET` | `PUBLIC Frontend /` | 204 | 0 | 190.76 | 140.00 | 570 | 0.327 |
| `GET` | `PUBLIC Frontend /room/[id]` | 149 | 0 | 173.94 | 130.00 | 400 | 0.239 |
| `GET` | `PUBLIC Frontend /rooms` | 184 | 0 | 216.64 | 150.00 | 540 | 0.295 |
| `GET` | `TENANT API /my-payments` | 55 | 0 | 19964.31 | 20000.00 | 21000 | 0.088 |
| `GET` | `TENANT API /my-rental-applications` | 46 | 0 | 19393.26 | 20000.00 | 21000 | 0.074 |
| `GET` | `TENANT API /rooms available` | 25 | 0 | 20316.51 | 20000.00 | 21000 | 0.040 |
| `GET` | `TENANT API /rooms available catalog` | 8 | 0 | 19643.18 | 20000.00 | 21000 | 0.013 |
| `GET` | `TENANT Frontend /rooms` | 8 | 0 | 159.90 | 150.00 | 250 | 0.013 |
| `GET` | `TENANT Frontend /tenant/dashboard` | 29 | 0 | 233.57 | 160.00 | 720 | 0.047 |
| `GET` | `TENANT Frontend /tenant/riwayat` | 20 | 0 | 152.95 | 140.00 | 300 | 0.032 |
| `GET` | `TENANT Frontend /tenant/tagihan` | 10 | 0 | 171.22 | 150.00 | 280 | 0.016 |
| `-` | `Aggregated` | 2002 | 0 | 13320.45 | 19000.00 | 21000 | 3.213 |

## 8. Endpoint yang Tidak Diuji

Endpoint berikut tidak digunakan karena dapat mengubah data, bergantung pada layanan eksternal, menghasilkan file berat, atau tidak merepresentasikan aktivitas baca rutin.

| Kelompok | Endpoint | Alasan |
| --- | --- | --- |
| Pembayaran | `POST /api/payments/create`, `POST /api/payments/renewal/create`, `POST /api/payments/sync-status`, `POST /api/payments/notification` | Dapat memengaruhi flow Midtrans, settlement, renewal, dan status pembayaran. |
| Email | `POST /api/forgot-password`, `POST /api/reset-password`, `POST /api/email/resend-verification`, `GET /api/email/verify/{id}/{hash}` | Bergantung pada token atau pengiriman email. |
| Upload | Endpoint profile, rental application, room image, expense receipt, dan branch cover image | Mengubah file dan data aplikasi. |
| PDF | `GET /api/owner/reports/export-pdf`, `GET /api/payments/{payment}/receipt` | Menghasilkan file berat dan tidak mewakili akses rutin. |
| Mutasi owner | Tambah, edit, hapus kamar; edit cabang; tambah, edit, hapus pengeluaran; approval pengajuan | Mengubah data bisnis. |
| Mutasi tenant | Register, ajukan sewa, batalkan pengajuan, update profil, change password | Mengubah data tenant atau lifecycle sewa. |

## 9. Hasil Performance Testing v2

Ringkasan hasil berdasarkan baris `Aggregated` pada `koshandayani-final-v2_stats.csv`.

| Parameter | Nilai |
| --- | ---: |
| Total request | 2002 |
| Total failure | 0 |
| Failure rate | 0% |
| Average response time | 13320.45 ms |
| Median response time | 19000 ms |
| Minimum response time | 101.19 ms |
| Maximum response time | 22865.21 ms |
| 90th percentile | 21000 ms |
| 95th percentile | 21000 ms |
| 99th percentile | 22000 ms |
| Throughput rata-rata | 3.21 requests/second |
| Average content size | 13346.80 bytes |

Ringkasan berdasarkan kelompok request:

| Kelompok | Request | Failure | Avg tertimbang (ms) | Median tertimbang (ms) |
| --- | ---: | ---: | ---: | ---: |
| Authentication | 14 | 0 | 12739.65 | 12380.17 |
| Owner API | 50 | 0 | 19562.34 | 19800.00 |
| Owner Frontend | 52 | 0 | 160.33 | 144.23 |
| Public API | 1148 | 0 | 19799.67 | 19950.78 |
| Public Frontend | 537 | 0 | 194.96 | 140.65 |
| Tenant API | 134 | 0 | 19814.81 | 20000.00 |
| Tenant Frontend | 67 | 0 | 191.40 | 151.34 |

File `koshandayani-final-v2_failures.csv` dan `koshandayani-final-v2_exceptions.csv` tidak berisi data kegagalan. Dengan demikian, selama pengujian v2 tidak tercatat failure maupun exception dari sisi Locust.

## 10. Analisis Hasil

Hasil pengujian menunjukkan bahwa aplikasi dapat menyelesaikan 2002 request dengan failure rate 0%. Tidak ditemukan HTTP 429, HTTP 500, atau exception Locust pada artefak v2. Hal ini menunjukkan bahwa skenario pengujian tidak lagi membebani endpoint login secara berulang dan tidak memicu rate limiter Laravel seperti pada pengujian sebelumnya.

Perbedaan yang paling terlihat terdapat pada response time frontend dan API. Request frontend memiliki rata-rata tertimbang sekitar 191.85 ms, sedangkan request API memiliki rata-rata tertimbang sekitar 19792.29 ms. Perbedaan ini perlu ditafsirkan dengan hati-hati karena Locust tidak menjalankan JavaScript browser. Saat Locust mengakses route frontend seperti `/` atau `/rooms`, yang diukur adalah waktu response HTML dari Next.js. Sementara itu, request API diukur secara langsung ke Laravel API.

Endpoint API seperti `/api/rooms`, `/api/branches`, `/api/my-payments`, dan endpoint owner menunjukkan response time sekitar 18-21 detik pada local environment. Karena failure rate tetap 0%, kondisi ini lebih tepat dibaca sebagai indikasi bottleneck performa pada proses API lokal di bawah beban, bukan sebagai error fungsional aplikasi.

Throughput rata-rata tercatat 3.21 requests/second. Nilai ini dipengaruhi oleh response time API yang tinggi serta `wait_time` antar aktivitas user sebesar 2-6 detik. Wait time tersebut merupakan jeda perilaku pengguna dan tidak dihitung sebagai response time request.

## 11. Kesimpulan

Berdasarkan load testing v2 dengan maksimum 50 virtual user selama fase aktif sekitar 10 menit 23 detik, aplikasi KosHandayani berhasil memproses 2002 request dengan failure rate 0%. Tidak terdapat failure maupun exception pada artefak CSV v2.

Dari sisi kestabilan request, aplikasi berjalan stabil pada skenario yang diuji. Namun, response time API pada local environment masih tinggi, khususnya pada endpoint yang membaca data kamar, cabang, pembayaran tenant, dan dashboard owner. Temuan ini dapat dijadikan dasar evaluasi performa backend pada tahap optimasi berikutnya, terutama jika aplikasi akan diuji pada environment yang lebih mendekati production.

Secara keseluruhan, hasil pengujian v2 valid untuk dijadikan lampiran laporan karena seluruh endpoint yang diuji benar-benar ada pada aplikasi, skenario tidak mengubah data bisnis, autentikasi dilakukan dengan pola yang menyerupai pengguna nyata, dan artefak pengujian tersimpan di repository pada folder `performance-testing/`.
