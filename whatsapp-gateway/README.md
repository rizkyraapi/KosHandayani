# KosHandayani WhatsApp Gateway (`whatsapp-web.js`)

Layanan microservice Node.js yang menghubungkan backend Laravel KosHandayani dengan WhatsApp melalui [`whatsapp-web.js`](https://github.com/wwebjs/whatsapp-web.js).

## Menjalankan Layanan

```bash
cd whatsapp-gateway
npm install
npm start
```

Secara default layanan berjalan di `http://127.0.0.1:3001`.

## Konfigurasi (`.env`)

- `WA_GATEWAY_PORT`: Port HTTP gateway (default `3001`)
- `WA_GATEWAY_HOST`: Host bind (default `127.0.0.1`)
- `WA_API_KEY`: Secret key yang harus sama dengan `WHATSAPP_GATEWAY_API_KEY` di `backend/.env`
- `WA_CLIENT_ID`: ID sesi LocalAuth (default `koshandayani`)
- `PUPPETEER_EXECUTABLE_PATH`: Opsional path Chrome/Chromium jika ingin menentukan manual

## Cara Menghubungkan WhatsApp

1. Jalankan `npm start`.
2. Buka halaman **Dashboard Owner → Notifikasi** (atau lihat QR Code di terminal).
3. Di HP, buka **WhatsApp → Perangkat Tertaut → Tautkan Perangkat**, lalu scan QR Code.
4. Sesi tersimpan di folder `.wwebjs_auth/`, sehingga tidak perlu scan ulang saat restart.
