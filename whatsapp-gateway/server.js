'use strict';

require('dotenv').config();

const fs = require('fs');
const path = require('path');
const express = require('express');
const cors = require('cors');
const QRCode = require('qrcode');
const qrcodeTerminal = require('qrcode-terminal');
const { Client, LocalAuth } = require('whatsapp-web.js');

const PORT = Number(process.env.WA_GATEWAY_PORT || 3001);
const HOST = process.env.WA_GATEWAY_HOST || '127.0.0.1';
const API_KEY = process.env.WA_API_KEY || 'koshandayani-wa-local-secret';
const CLIENT_ID = process.env.WA_CLIENT_ID || 'koshandayani';
const AUTH_PATH = path.join(__dirname, '.wwebjs_auth');

const app = express();
app.use(cors());
app.use(express.json({ limit: '1mb' }));

const state = {
  status: 'initializing', // initializing | qr_ready | authenticated | ready | disconnected | error
  qr: null,
  qrDataUrl: null,
  connectedUser: null,
  lastError: null,
  startedAt: new Date().toISOString(),
  updatedAt: new Date().toISOString(),
};

let client = null;
let isReinitializing = false;
let sendQueue = Promise.resolve();

function updateState(patch) {
  Object.assign(state, patch, { updatedAt: new Date().toISOString() });
}

function detectBrowserExecutable() {
  const configured = (process.env.PUPPETEER_EXECUTABLE_PATH || '').trim();
  if (configured && fs.existsSync(configured)) {
    return configured;
  }

  const candidates = process.platform === 'win32'
    ? [
        path.join(process.env.PROGRAMFILES || 'C:\\Program Files', 'Google\\Chrome\\Application\\chrome.exe'),
        path.join(process.env['PROGRAMFILES(X86)'] || 'C:\\Program Files (x86)', 'Google\\Chrome\\Application\\chrome.exe'),
        path.join(process.env.LOCALAPPDATA || '', 'Google\\Chrome\\Application\\chrome.exe'),
        path.join(process.env.PROGRAMFILES || 'C:\\Program Files', 'Microsoft\\Edge\\Application\\msedge.exe'),
        path.join(process.env['PROGRAMFILES(X86)'] || 'C:\\Program Files (x86)', 'Microsoft\\Edge\\Application\\msedge.exe'),
      ]
    : [
        '/usr/bin/google-chrome',
        '/usr/bin/chromium',
        '/usr/bin/chromium-browser',
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
      ];

  return candidates.find((candidate) => candidate && fs.existsSync(candidate)) || undefined;
}

function normalizePhoneNumber(rawPhone) {
  const digits = String(rawPhone || '').replace(/\D+/g, '');
  if (!digits) return null;

  if (digits.startsWith('0')) {
    return `62${digits.slice(1)}`;
  }

  if (digits.startsWith('8')) {
    return `62${digits}`;
  }

  return digits;
}

function createWhatsAppClient() {
  const executablePath = detectBrowserExecutable();
  const puppeteerOptions = {
    headless: true,
    args: [
      '--no-sandbox',
      '--disable-setuid-sandbox',
      '--disable-dev-shm-usage',
      '--disable-gpu',
      '--no-first-run',
    ],
  };

  if (executablePath) {
    puppeteerOptions.executablePath = executablePath;
  }

  const instance = new Client({
    authStrategy: new LocalAuth({
      clientId: CLIENT_ID,
      dataPath: AUTH_PATH,
    }),
    puppeteer: puppeteerOptions,
  });

  instance.on('qr', async (qr) => {
    try {
      const qrDataUrl = await QRCode.toDataURL(qr, { width: 320, margin: 2 });
      updateState({
        status: 'qr_ready',
        qr,
        qrDataUrl,
        connectedUser: null,
        lastError: null,
      });
      console.log('\n[WA Gateway] Scan QR Code berikut dengan WhatsApp (atau lewat Dashboard Owner):');
      qrcodeTerminal.generate(qr, { small: true });
    } catch (error) {
      updateState({
        status: 'error',
        lastError: `Gagal membuat gambar QR: ${error.message}`,
      });
    }
  });

  instance.on('authenticated', () => {
    updateState({
      status: 'authenticated',
      qr: null,
      qrDataUrl: null,
      lastError: null,
    });
    console.log('[WA Gateway] Autentikasi berhasil, menyiapkan sesi...');
  });

  instance.on('ready', () => {
    const info = instance.info || {};
    updateState({
      status: 'ready',
      qr: null,
      qrDataUrl: null,
      connectedUser: {
        pushname: info.pushname || 'WhatsApp Terhubung',
        number: info.wid ? info.wid.user : null,
        wid: info.wid ? info.wid._serialized : null,
      },
      lastError: null,
    });
    console.log(`[WA Gateway] Siap digunakan sebagai ${state.connectedUser.pushname} (${state.connectedUser.number || '-'})`);
  });

  instance.on('auth_failure', (message) => {
    updateState({
      status: 'error',
      qr: null,
      qrDataUrl: null,
      connectedUser: null,
      lastError: `Autentikasi gagal: ${message}`,
    });
    console.error('[WA Gateway] Auth failure:', message);
  });

  instance.on('disconnected', (reason) => {
    updateState({
      status: 'disconnected',
      qr: null,
      qrDataUrl: null,
      connectedUser: null,
      lastError: `Terputus: ${reason}`,
    });
    console.warn('[WA Gateway] Terputus:', reason);
  });

  return instance;
}

async function initializeClient({ clearAuth = false } = {}) {
  if (isReinitializing) {
    return;
  }

  isReinitializing = true;
  updateState({
    status: 'initializing',
    qr: null,
    qrDataUrl: null,
    connectedUser: null,
    lastError: null,
  });

  try {
    if (client) {
      try {
        await client.destroy();
      } catch (destroyError) {
        console.warn('[WA Gateway] Warning saat destroy client:', destroyError.message);
      }
      client = null;
    }

    if (clearAuth) {
      const sessionDir = path.join(AUTH_PATH, `session-${CLIENT_ID}`);
      if (fs.existsSync(sessionDir)) {
        fs.rmSync(sessionDir, { recursive: true, force: true });
      }
    }

    client = createWhatsAppClient();
    await client.initialize();
  } catch (error) {
    updateState({
      status: 'error',
      lastError: error.message || 'Gagal menginisialisasi WhatsApp Web client.',
    });
    console.error('[WA Gateway] Inisialisasi gagal:', error);
  } finally {
    isReinitializing = false;
  }
}

function requireApiKey(req, res, next) {
  const provided = req.header('X-API-Key') || '';
  if (!API_KEY || provided !== API_KEY) {
    return res.status(401).json({
      success: false,
      message: 'API key WhatsApp Gateway tidak valid.',
    });
  }

  return next();
}

app.get('/health', (_req, res) => {
  res.json({
    success: true,
    service: 'koshandayani-whatsapp-gateway',
    status: state.status,
    connected: state.status === 'ready',
    uptime_seconds: Math.round(process.uptime()),
  });
});

app.get('/status', requireApiKey, (_req, res) => {
  res.json({
    success: true,
    data: {
      status: state.status,
      connected: state.status === 'ready',
      qr_data_url: state.qrDataUrl,
      connected_user: state.connectedUser,
      last_error: state.lastError,
      started_at: state.startedAt,
      updated_at: state.updatedAt,
    },
  });
});

app.post('/send-message', requireApiKey, async (req, res) => {
  const rawPhone = req.body?.phone;
  const message = String(req.body?.message || '').trim();

  if (!rawPhone || !message) {
    return res.status(422).json({
      success: false,
      message: 'Nomor tujuan (phone) dan isi pesan (message) wajib diisi.',
    });
  }

  if (!client || state.status !== 'ready') {
    return res.status(503).json({
      success: false,
      message: 'WhatsApp belum terhubung. Silakan scan QR terlebih dahulu di Dashboard Owner.',
      status: state.status,
    });
  }

  const normalizedPhone = normalizePhoneNumber(rawPhone);
  if (!normalizedPhone || normalizedPhone.length < 10) {
    return res.status(422).json({
      success: false,
      message: 'Format nomor WhatsApp tidak valid.',
    });
  }

  const job = sendQueue.then(async () => {
    const numberId = await client.getNumberId(normalizedPhone);
    if (!numberId) {
      const notRegisteredError = new Error(`Nomor ${normalizedPhone} tidak terdaftar di WhatsApp.`);
      notRegisteredError.statusCode = 422;
      throw notRegisteredError;
    }

    const sent = await client.sendMessage(numberId._serialized, message);
    return {
      message_id: sent?.id?._serialized || null,
      to: normalizedPhone,
      sent_at: new Date().toISOString(),
    };
  });

  sendQueue = job.catch(() => {});

  try {
    const result = await job;
    return res.json({
      success: true,
      message: 'Pesan WhatsApp berhasil dikirim.',
      data: result,
    });
  } catch (error) {
    const statusCode = error.statusCode || 500;
    console.error('[WA Gateway] Gagal kirim pesan:', error.message);
    return res.status(statusCode).json({
      success: false,
      message: error.message || 'Gagal mengirim pesan WhatsApp.',
    });
  }
});

app.post('/reconnect', requireApiKey, (_req, res) => {
  void initializeClient({ clearAuth: false });

  return res.json({
    success: true,
    message: 'Sedang menghubungkan ulang WhatsApp Gateway...',
    data: {
      status: state.status,
    },
  });
});

app.post('/logout', requireApiKey, async (_req, res) => {
  try {
    if (client && state.status === 'ready') {
      await client.logout();
    }
  } catch (error) {
    console.warn('[WA Gateway] Warning saat logout:', error.message);
  }

  void initializeClient({ clearAuth: true });

  return res.json({
    success: true,
    message: 'Sesi WhatsApp diputus. QR Code baru akan segera muncul.',
  });
});

const server = app.listen(PORT, HOST, () => {
  console.log(`[WA Gateway] Berjalan di http://${HOST}:${PORT}`);
  void initializeClient({ clearAuth: false });
});

async function shutdown(signal) {
  console.log(`\n[WA Gateway] Menerima ${signal}, menutup layanan...`);
  server.close();
  if (client) {
    try {
      await client.destroy();
    } catch (_error) {
      // ignore
    }
  }
  process.exit(0);
}

process.on('SIGINT', () => void shutdown('SIGINT'));
process.on('SIGTERM', () => void shutdown('SIGTERM'));
