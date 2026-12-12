# Panduan Deploy KosHandayani (Gratis Selamanya: Vercel + Oracle Cloud Always Free)

Panduan ini menjelaskan langkah demi langkah untuk menghosting seluruh komponen KosHandayani agar dapat diakses dosen secara utuh 24/7:
- **Frontend (Next.js)** → **Vercel** (Gratis)
- **Backend (Laravel) + MySQL + Scheduler + WhatsApp Web JS (`whatsapp-gateway`) + HTTPS Otomatis (Caddy)** → **Oracle Cloud Always Free VPS** (Gratis selamanya)

---

## Tahap 1 — Buat Akun & VM di Oracle Cloud Always Free

1. Daftar di [cloud.oracle.com](https://www.oracle.com/cloud/free/) (pilih Home Region terdekat, misalnya **Singapore** atau **Tokyo**; jika Singapore penuh untuk ARM, region **Japan East (Tokyo)** / **Osaka** / **Korea** biasanya lebih longgar).
   - Gunakan jaringan internet normal (bukan VPN) dan kartu debit/kredit Visa/Mastercard untuk verifikasi (tidak ada biaya bulanan pada resource berlabel **Always Free**).
2. Setelah masuk Console Oracle Cloud, buka **Compute → Instances → Create Instance**:
   - **Name**: `koshandayani-server`
   - **Image**: **Ubuntu 24.04 Minimal / Standard**
   - **Shape** *(pilih yang berlabel Always Free)*:
     - **Utama (Disarankan)**: **Ampere ARM (`VM.Standard.A1.Flex`)** — pilih **2 OCPU & 12 GB RAM** (atau 1 OCPU & 6 GB RAM). Sangat lega untuk Laravel + MySQL + Chromium WhatsApp!
     - *Catatan*: `backend/Dockerfile` dan `whatsapp-gateway/Dockerfile` di repo ini sudah dikonfigurasi agar berjalan mulus di **ARM64 (Ampere)** maupun **AMD64**.
   - **SSH Keys**: Pilih **Generate a key pair for me** lalu klik **Save Private Key** (simpan file `.key` dengan aman).
   - **Boot Volume**: Default 50 GB (Always Free hingga 200 GB).
3. Klik **Create**, lalu catat **Public IP Address** VM kamu (contoh: `129.150.45.12`).

---

## Tahap 2 — Buka Port HTTP (80) & HTTPS (443) di Oracle Cloud

Oracle Cloud memblokir port 80 & 443 secara default di **dua tempat** (VCN Security List & Firewall Ubuntu). Buka keduanya:

### A. Di Dashboard Oracle Cloud (Security List)
1. Pada halaman detail Instance, klik nama **Subnet** → klik **Default Security List**.
2. Klik **Add Ingress Rules**, tambahkan 2 rule:
   - **Rule 1 (HTTP)**: Source CIDR `0.0.0.0/0`, IP Protocol `TCP`, Destination Port Range `80`
   - **Rule 2 (HTTPS)**: Source CIDR `0.0.0.0/0`, IP Protocol `TCP`, Destination Port Range `443`

### B. Di dalam VM Ubuntu (SSH)
Masuk ke VPS lewat terminal/PowerShell:
```bash
ssh -i path/ke/private.key ubuntu@IP_PUBLIC_VPS
```

Lalu buka port 80 & 443 di firewall Ubuntu (`iptables`) dan install Docker:
```bash
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 443 -j ACCEPT
sudo netfilter-persistent save

# Install Docker & Docker Compose
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER
newgrp docker
```

---

## Tahap 3 — Tentukan Domain HTTPS Gratis (Tanpa Beli Domain)

Karena Frontend di Vercel memakai `https://`, Backend API di Oracle Cloud **wajib** memakai `https://`.
Caddy otomatis membuat sertifikat SSL Let's Encrypt gratis begitu domain diarahkan ke IP VPS kamu.

Pilih salah satu:
- **Cara Tercepat (0 konfigurasi DNS)**: Pakai **`sslip.io`**. Ganti titik IP VPS dengan tanda strip `-`, lalu tambah `.sslip.io`.
  - Contoh IP `129.150.45.12` → `API_DOMAIN=129-150-45-12.sslip.io`
  - URL Backend otomatis menjadi: `https://129-150-45-12.sslip.io`
- **Cara Lebih Rapi (Gratis)**: Daftar di [duckdns.org](https://www.duckdns.org), buat subdomain `koshandayani-api.duckdns.org` dan arahkan ke IP VPS kamu.

---

## Tahap 4 — Deploy Backend, MySQL, Scheduler & WhatsApp Gateway di VPS

Di dalam SSH VPS Ubuntu:

```bash
git clone <URL_REPO_GITHUB_KOSHANDAYANI> KosHandayani
cd KosHandayani

cp .env.oci.example .env.oci
```

Generate `APP_KEY` baru untuk produksi:
```bash
docker run --rm php:8.3-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

Edit `.env.oci` memakai `nano .env.oci`:
- Isi `API_DOMAIN` (contoh `129-150-45-12.sslip.io`)
- Isi `FRONTEND_URL` (sementara `https://koshandayani.vercel.app`, nanti sesuaikan jika URL Vercel berbeda)
- Isi `APP_KEY`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan `WA_API_KEY`.

Jalankan seluruh stack (pertama kali build sekitar 3–5 menit):
```bash
docker compose -f docker-compose.oci.yml --env-file .env.oci up -d --build
```

Cek status semua container:
```bash
docker compose -f docker-compose.oci.yml --env-file .env.oci ps
docker compose -f docker-compose.oci.yml --env-file .env.oci logs -f caddy backend
```

Uji endpoint publik HTTPS dari browser:
- `https://<API_DOMAIN>/up` → harus muncul halaman status OK
- `https://<API_DOMAIN>/api/rooms` → harus mengembalikan JSON daftar kamar

> **Tips**: Setelah data awal/seeder berhasil masuk, ubah `RUN_SEEDERS=false` di `.env.oci` lalu jalankan ulang `docker compose -f docker-compose.oci.yml --env-file .env.oci up -d`.

---

## Tahap 5 — Deploy Frontend Next.js ke Vercel (Gratis)

1. Push repo KosHandayani ke GitHub (jika belum).
2. Buka [vercel.com](https://vercel.com) → **Add New Project** → pilih repo GitHub KosHandayani.
3. Atur konfigurasi build:
   - **Framework Preset**: `Next.js`
   - **Root Directory**: klik **Edit** lalu pilih **`frontend`**
4. Tambahkan **Environment Variables**:
   - `NEXT_PUBLIC_API_BASE_URL` = `https://<API_DOMAIN>/api` *(contoh: `https://129-150-45-12.sslip.io/api`)*
   - `NEXT_PUBLIC_MIDTRANS_CLIENT_KEY` = `Mid-client-...` *(sama dengan di backend)*
5. Klik **Deploy** dan tunggu hingga selesai (~1–2 menit).
6. Salin URL produksi Vercel kamu (misal `https://kos-handayani-xyz.vercel.app`).
7. Kembali ke VPS, update `FRONTEND_URL` di `.env.oci` sesuai URL Vercel tersebut, lalu restart backend agar CORS & link email verifikasi sinkron:
   ```bash
   nano .env.oci
   docker compose -f docker-compose.oci.yml --env-file .env.oci up -d backend scheduler
   ```

---

## Tahap 6 — Konfigurasi Akhir (Midtrans Webhook & Scan QR WhatsApp)

### 1. Midtrans Payment Notification URL (Sandbox)
Masuk ke [dashboard.sandbox.midtrans.com](https://dashboard.sandbox.midtrans.com) → **Settings → Configuration**:
- **Payment Notification URL**: `https://<API_DOMAIN>/api/payments/notification`
- **Finish Redirect URL**: `https://<URL_VERCEL>/tenant/dashboard`

### 2. Hubungkan WhatsApp Web JS
1. Buka URL Vercel kamu → login sebagai **Owner**.
2. Buka menu **Notifikasi** (`/owner/notifications`).
3. Tunggu QR Code muncul, lalu scan dari HP (**WhatsApp → Perangkat Tertaut → Tautkan Perangkat**).
4. Setelah status **Terhubung**, kirim **Pesan Tes WhatsApp** untuk memastikan notifikasi aktif.

---

## Checklist Verifikasi Sebelum Demo ke Dosen
- [ ] Register akun penyewa baru → email verifikasi Gmail masuk & link verifikasi sukses membuka `/email-verification/success`.
- [ ] Lengkapi profil + upload foto profil → foto tampil normal.
- [ ] Ajukan sewa + upload KTP/KK → Owner terima notifikasi WA & Email, lalu bisa preview KTP/KK.
- [ ] Owner setujui pengajuan → Penyewa terima notifikasi WA & Email.
- [ ] Penyewa bayar via Midtrans Sandbox Simulator → webhook otomatis menandai lunas, mengaktifkan hunian, dan mengirim notifikasi lunas.
- [ ] Penyewa unduh Kwitansi PDF & coba Perpanjangan Sewa.
- [ ] Owner unduh Laporan PDF & cek log di `/owner/notifications`.
