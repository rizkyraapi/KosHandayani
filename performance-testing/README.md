# Performance Testing KosHandayani

Folder ini berisi artefak performance testing aplikasi KosHandayani menggunakan Locust. Pengujian yang terdokumentasi adalah load testing pada local environment dengan skenario baca data dan navigasi halaman. Script tidak membuat data sewa, tidak membuat pembayaran, tidak mengirim email, tidak mengunggah file, tidak mengunduh PDF, dan tidak menghapus data bisnis.

Dokumentasi ini disinkronkan dengan artefak pengujian yang sudah ada di repository. Untuk hasil CSV, acuan yang digunakan adalah file dengan penanda `final-v2`. File CSV tanpa `v2` tetap dibiarkan sebagai arsip, tetapi tidak digunakan sebagai sumber utama laporan.

## Struktur Folder

```text
performance-testing/
|-- locustfile.py
|-- README.md
|-- csv/
|-- reports/
|-- screenshots/
\-- docs/
    |-- AUDIT_ENDPOINTS.md
    \-- PERFORMANCE_TESTING.md
```

Keterangan folder dan file:

| Lokasi | Fungsi |
| --- | --- |
| `locustfile.py` | Script skenario load testing Locust berdasarkan route aplikasi KosHandayani. |
| `csv/` | Lokasi CSV statistik Locust. Artefak v2 menjadi acuan utama dokumentasi. |
| `reports/` | Lokasi laporan HTML Locust. |
| `screenshots/` | Folder untuk menyimpan screenshot dashboard Locust sebagai lampiran visual. Pada audit ini folder belum berisi gambar selain `.gitkeep`. |
| `docs/AUDIT_ENDPOINTS.md` | Dokumentasi audit endpoint yang aman dan tidak aman untuk pengujian. |
| `docs/PERFORMANCE_TESTING.md` | Dokumen utama performance testing untuk lampiran laporan. |

## Artefak Pengujian yang Diverifikasi

Artefak berikut tersedia di dalam folder `performance-testing/` agar hasil pengujian dapat ditelusuri, diverifikasi, dan direproduksi kembali apabila diperlukan.

| Artefak | File |
| --- | --- |
| Script Locust | `performance-testing/locustfile.py` |
| Statistik endpoint | `performance-testing/csv/koshandayani-final-v2_stats.csv` |
| Riwayat statistik | `performance-testing/csv/koshandayani-final-v2_stats_history.csv` |
| Daftar failure | `performance-testing/csv/koshandayani-final-v2_failures.csv` |
| Daftar exception | `performance-testing/csv/koshandayani-final-v2_exceptions.csv` |
| HTML report | `performance-testing/reports/koshandayani-final.html` |
| Dokumentasi pengujian | `performance-testing/docs/PERFORMANCE_TESTING.md` |
| Audit endpoint | `performance-testing/docs/AUDIT_ENDPOINTS.md` |

File `koshandayani-final-v2_failures.csv` dan `koshandayani-final-v2_exceptions.csv` tidak berisi baris error. Hal ini konsisten dengan hasil pengujian v2 yang mencatat failure count sebesar `0`.

## Ringkasan Hasil Pengujian v2

Ringkasan berikut berasal dari `koshandayani-final-v2_stats.csv` dan `koshandayani-final-v2_stats_history.csv`.

| Parameter | Nilai |
| --- | ---: |
| Maksimum virtual user | 50 |
| Fase aktif pengujian | sekitar 623 detik atau 10 menit 23 detik |
| Total request | 2002 |
| Total failure | 0 |
| Failure rate | 0% |
| Average response time | 13320.45 ms |
| Median response time | 19000 ms |
| 95th percentile | 21000 ms |
| Max response time | 22865.21 ms |
| Throughput rata-rata | 3.21 requests/second |

Durasi aktif dihitung dari baris `stats_history` ketika `User Count` lebih dari 0. Apabila dashboard Locust dibiarkan tetap berjalan setelah pengujian selesai, file `stats_history` dapat berisi baris tambahan dengan `User Count = 0`. Baris idle tersebut tidak digunakan untuk menghitung durasi pengujian utama.

Pembacaan hasil perlu memperhatikan perbedaan antara request frontend dan request API. Request frontend pada Locust hanya mengukur HTML route Next.js, bukan eksekusi JavaScript di browser. Request API dicatat secara langsung ke Laravel API sehingga waktu response API terlihat terpisah dari waktu route frontend.

## Cara Kerja Script Locust

`locustfile.py` membagi virtual user menjadi tiga tipe.

| Tipe user | Perilaku |
| --- | --- |
| `PublicVisitor` | Mengakses homepage, daftar kamar, detail kamar, dan informasi cabang tanpa login. |
| `TenantVisitor` | Login satu kali pada `on_start()`, menggunakan token yang sama selama pengujian, lalu logout pada `on_stop()`. |
| `OwnerVisitor` | Login satu kali pada `on_start()`, menggunakan token yang sama selama pengujian, lalu logout pada `on_stop()`. |

Tenant dan owner tidak melakukan login pada setiap request. Pola ini dibuat agar simulasi lebih mendekati perilaku pengguna nyata dan tidak memicu rate limiter Laravel secara tidak wajar.

## Instalasi Locust

Gunakan Python 3.10 atau versi yang lebih baru.

```powershell
cd "D:\KULIAH\SEMESTER 4\KosHandayani\performance-testing"
python -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install locust
```

Jika menggunakan Command Prompt:

```cmd
cd /d "D:\KULIAH\SEMESTER 4\KosHandayani\performance-testing"
python -m venv .venv
.\.venv\Scripts\activate.bat
pip install locust
```

## Menjalankan Aplikasi Local

Jalankan backend Laravel:

```powershell
cd "D:\KULIAH\SEMESTER 4\KosHandayani\backend"
php artisan serve --host=127.0.0.1 --port=8000
```

Jalankan frontend Next.js:

```powershell
cd "D:\KULIAH\SEMESTER 4\KosHandayani\frontend"
npm run dev
```

Host default yang digunakan:

| Komponen | Host |
| --- | --- |
| Frontend | `http://127.0.0.1:3000` |
| API | `http://127.0.0.1:8000/api` |

## Konfigurasi Akun Uji

Endpoint tenant dan owner membutuhkan token autentikasi. Script membaca akun dari environment variable.

```powershell
$env:KOSHANDAYANI_API_BASE="http://127.0.0.1:8000/api"
$env:KOSHANDAYANI_FRONTEND_HOST="http://127.0.0.1:3000"
$env:KOSHANDAYANI_TENANT_EMAIL="test@example.com"
$env:KOSHANDAYANI_TENANT_PASSWORD="password"
$env:KOSHANDAYANI_OWNER_EMAIL="owner@koshandayani.test"
$env:KOSHANDAYANI_OWNER_PASSWORD="Password123"
```

Pengaturan jumlah user per kelompok dapat disesuaikan melalui environment variable berikut.

| Variable | Default | Fungsi |
| --- | ---: | --- |
| `KOSHANDAYANI_PUBLIC_WEIGHT` | 75 | Bobot user public. |
| `KOSHANDAYANI_TENANT_FIXED_USERS` | 5 | Jumlah tetap virtual user tenant. |
| `KOSHANDAYANI_OWNER_FIXED_USERS` | 2 jika akun owner diisi, selain itu 0 | Jumlah tetap virtual user owner. |

## Menjalankan Locust dengan Web UI

```powershell
cd "D:\KULIAH\SEMESTER 4\KosHandayani\performance-testing"
.\.venv\Scripts\Activate.ps1
locust -f locustfile.py --host http://127.0.0.1:3000
```

Buka dashboard Locust pada:

```text
http://localhost:8089
```

Konfigurasi yang digunakan pada pengujian v2:

| Parameter | Nilai |
| --- | ---: |
| Number of users | 50 |
| Spawn rate | 5 user/detik |
| Durasi aktif berdasarkan history v2 | sekitar 10 menit 23 detik |
| Wait time antar task | 2-6 detik |

## Menjalankan Locust Headless

Gunakan perintah berikut jika ingin mereproduksi pengujian dengan output HTML dan CSV. Untuk menjaga artefak final, gunakan nama prefix baru jika melakukan pengujian ulang.

```powershell
locust -f locustfile.py `
  --host http://127.0.0.1:3000 `
  --users 50 `
  --spawn-rate 5 `
  --run-time 10m `
  --html reports/koshandayani-retest.html `
  --csv csv/koshandayani-retest
```

Output dari perintah tersebut:

| File | Keterangan |
| --- | --- |
| `reports/koshandayani-retest.html` | Laporan HTML hasil pengujian ulang. |
| `csv/koshandayani-retest_stats.csv` | Statistik setiap endpoint. |
| `csv/koshandayani-retest_stats_history.csv` | Perubahan statistik selama pengujian berjalan. |
| `csv/koshandayani-retest_failures.csv` | Daftar request gagal. |
| `csv/koshandayani-retest_exceptions.csv` | Daftar exception Locust. |

## Cara Mengambil Screenshot

Screenshot diambil dari Web UI Locust setelah pengujian selesai. Halaman yang disarankan untuk lampiran:

| Halaman Locust | Tujuan |
| --- | --- |
| Statistics | Menunjukkan request, failure, response time, dan RPS. |
| Charts | Menunjukkan perubahan response time dan throughput selama pengujian. |
| Failures | Menunjukkan daftar kegagalan jika ada. |
| Exceptions | Menunjukkan exception jika ada. |

Simpan screenshot ke:

```text
performance-testing/screenshots/
```

## Arti Statistik Locust

| Statistik | Arti |
| --- | --- |
| Requests | Jumlah request yang dikirim selama pengujian. |
| Fails | Jumlah request gagal. |
| Median | Nilai tengah response time. |
| 90%ile, 95%ile, 99%ile | Persentil response time. Contoh: 95%ile berarti 95% request selesai di bawah nilai tersebut. |
| Average | Rata-rata response time. |
| Min | Response time tercepat. |
| Max | Response time paling lambat. |
| Average size | Rata-rata ukuran response. |
| Current RPS | Request per second saat pengujian berjalan. |
| Current Failures/s | Jumlah kegagalan per detik. |

## Endpoint yang Sengaja Tidak Diuji

Endpoint berikut tidak dimasukkan ke load test utama karena dapat mengubah data, memanggil layanan eksternal, menghasilkan file berat, atau tidak merepresentasikan akses rutin halaman.

- Midtrans webhook.
- Pembuatan pembayaran awal.
- Pembuatan pembayaran perpanjangan.
- Sinkronisasi status pembayaran.
- Forgot password dan reset password.
- Resend email verification.
- Upload dokumen pengajuan.
- Upload foto kamar.
- Upload foto profil.
- Upload bukti pengeluaran.
- Update cabang.
- Delete room.
- Delete expense.
- Export PDF owner.
- Receipt PDF tenant.
- Signed URL dokumen dan receipt.

## Catatan Interpretasi

Pengujian ini adalah load testing. Hasilnya tidak boleh dibaca sebagai batas maksimum aplikasi karena pengujian tidak dirancang sebagai stress test atau spike test.

Pada hasil v2, failure rate tercatat 0%. Response time frontend berada pada kisaran ratusan milidetik, sedangkan endpoint API pada local environment menunjukkan response time sekitar 18-21 detik. Perbedaan ini harus dijelaskan dalam laporan karena request frontend Locust tidak menjalankan JavaScript browser, sementara request API dicatat langsung sebagai request HTTP ke backend Laravel.
