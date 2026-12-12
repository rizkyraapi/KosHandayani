'use client';

import { useCallback, useEffect, useState } from 'react';
import {
  AlertTriangle,
  Bell,
  CheckCircle2,
  Mail,
  MessageSquare,
  Play,
  Power,
  QrCode,
  RefreshCw,
  RotateCcw,
  Save,
  Search,
  Send,
  Smartphone,
  Wifi,
  WifiOff,
} from 'lucide-react';
import {
  EmptyPanel,
  ErrorPanel,
  LoadingPanel,
  MetricCard,
  OwnerButton,
  OwnerCard,
  OwnerInput,
  OwnerPage,
  OwnerPageHeader,
  OwnerSelect,
  SectionHeader,
  StatusPill,
  type OwnerTone,
} from '@/components/owner/OwnerUi';
import {
  getOwnerNotificationLogs,
  getOwnerNotificationOverview,
  getOwnerWhatsAppStatus,
  logoutOwnerWhatsApp,
  reconnectOwnerWhatsApp,
  retryOwnerNotificationLog,
  runOwnerLeaseReminders,
  sendOwnerWhatsAppTest,
  updateOwnerNotificationSettings,
  type OwnerNotificationLog,
  type OwnerNotificationOverview,
  type OwnerNotificationSettings,
  type WhatsAppGatewayStatus,
} from '@/lib/api';

function formatDateTime(value?: string | null) {
  if (!value) return '-';
  const parsed = new Date(value);
  if (Number.isNaN(parsed.getTime())) return '-';

  return new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(parsed);
}

function getWhatsAppBadge(wa?: WhatsAppGatewayStatus | null): { label: string; tone: OwnerTone } {
  if (!wa) return { label: 'Memuat', tone: 'slate' };
  if (wa.connected || wa.status === 'ready') return { label: 'Terhubung', tone: 'green' };
  if (wa.status === 'qr_ready') return { label: 'Menunggu Scan QR', tone: 'amber' };
  if (wa.status === 'authenticated') return { label: 'Menyambungkan', tone: 'blue' };
  if (wa.status === 'initializing') return { label: 'Inisialisasi', tone: 'blue' };
  if (wa.status === 'disabled') return { label: 'Dinonaktifkan', tone: 'slate' };
  if (wa.status === 'disconnected') return { label: 'Terputus', tone: 'orange' };
  return { label: 'Offline', tone: 'red' };
}

function ToggleRow({
  label,
  description,
  checked,
  onChange,
}: {
  label: string;
  description: string;
  checked: boolean;
  onChange: (value: boolean) => void;
}) {
  return (
    <label className="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-[#e7eeff] bg-[#f9f9ff] p-4 transition hover:border-[#bccbb9]">
      <div className="min-w-0">
        <p className="text-sm font-bold text-[#111c2d]">{label}</p>
        <p className="mt-1 text-xs leading-5 text-[#3d4a3d]">{description}</p>
      </div>
      <button
        type="button"
        role="switch"
        aria-checked={checked}
        onClick={() => onChange(!checked)}
        className={`relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors ${
          checked ? 'bg-[#006e2f]' : 'bg-slate-300'
        }`}
      >
        <span
          className={`inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform ${
            checked ? 'translate-x-6' : 'translate-x-1'
          }`}
        />
      </button>
    </label>
  );
}

export default function OwnerNotificationsPage() {
  const [overview, setOverview] = useState<OwnerNotificationOverview | null>(null);
  const [settingsForm, setSettingsForm] = useState<Omit<OwnerNotificationSettings, 'updated_at'> | null>(null);
  const [logs, setLogs] = useState<OwnerNotificationLog[]>([]);
  const [loading, setLoading] = useState(true);
  const [logsLoading, setLogsLoading] = useState(false);
  const [error, setError] = useState('');

  // Action feedback banners
  const [feedback, setFeedback] = useState<{ type: 'success' | 'error'; message: string } | null>(null);
  const [savingSettings, setSavingSettings] = useState(false);
  const [runningReminders, setRunningReminders] = useState(false);
  const [waActionLoading, setWaActionLoading] = useState<'reconnect' | 'logout' | 'test' | null>(null);
  const [retryingLogId, setRetryingLogId] = useState<number | null>(null);
  const [expandedLogId, setExpandedLogId] = useState<number | null>(null);

  // Test WhatsApp form
  const [testPhone, setTestPhone] = useState('');
  const [testMessage, setTestMessage] = useState('');

  // Log filters
  const [channelFilter, setChannelFilter] = useState('all');
  const [statusFilter, setStatusFilter] = useState('all');
  const [eventFilter, setEventFilter] = useState('all');
  const [searchFilter, setSearchFilter] = useState('');

  const loadLogs = useCallback(async () => {
    try {
      setLogsLoading(true);
      const data = await getOwnerNotificationLogs({
        channel: channelFilter === 'all' ? undefined : channelFilter,
        status: statusFilter === 'all' ? undefined : statusFilter,
        event_type: eventFilter === 'all' ? undefined : eventFilter,
        search: searchFilter.trim() || undefined,
        limit: 50,
      });
      setLogs(data);
    } catch (loadError) {
      setFeedback({
        type: 'error',
        message: loadError instanceof Error ? loadError.message : 'Gagal memuat riwayat notifikasi.',
      });
    } finally {
      setLogsLoading(false);
    }
  }, [channelFilter, eventFilter, searchFilter, statusFilter]);

  const loadAll = useCallback(async () => {
    try {
      setLoading(true);
      setError('');
      const [overviewData, logRows] = await Promise.all([
        getOwnerNotificationOverview(),
        getOwnerNotificationLogs({
          channel: channelFilter === 'all' ? undefined : channelFilter,
          status: statusFilter === 'all' ? undefined : statusFilter,
          event_type: eventFilter === 'all' ? undefined : eventFilter,
          search: searchFilter.trim() || undefined,
          limit: 50,
        }),
      ]);
      setOverview(overviewData);
      setSettingsForm({
        email_enabled: overviewData.settings.email_enabled,
        whatsapp_enabled: overviewData.settings.whatsapp_enabled,
        owner_whatsapp: overviewData.settings.owner_whatsapp || '',
        owner_email: overviewData.settings.owner_email || '',
        notify_lease_reminder: overviewData.settings.notify_lease_reminder,
        notify_application_approved: overviewData.settings.notify_application_approved,
        notify_application_rejected: overviewData.settings.notify_application_rejected,
        notify_payment_paid: overviewData.settings.notify_payment_paid,
        notify_new_application_owner: overviewData.settings.notify_new_application_owner,
        reminder_send_delay_ms: overviewData.settings.reminder_send_delay_ms ?? 1500,
      });
      if (!testPhone && overviewData.settings.owner_whatsapp) {
        setTestPhone(overviewData.settings.owner_whatsapp);
      }
      setLogs(logRows);
    } catch (loadError) {
      setError(loadError instanceof Error ? loadError.message : 'Data manajemen notifikasi belum dapat dimuat.');
    } finally {
      setLoading(false);
    }
  }, [channelFilter, eventFilter, searchFilter, statusFilter, testPhone]);

  useEffect(() => {
    void loadAll();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  useEffect(() => {
    if (!loading) {
      const timer = setTimeout(() => {
        void loadLogs();
      }, 250);

      return () => clearTimeout(timer);
    }
  }, [channelFilter, statusFilter, eventFilter, searchFilter, loading, loadLogs]);

  // Auto-poll WhatsApp gateway status while waiting for QR / initialization / authentication
  const waStatusKey = overview?.whatsapp?.status;
  useEffect(() => {
    if (!waStatusKey || !['initializing', 'qr_ready', 'authenticated'].includes(waStatusKey)) {
      return;
    }

    const interval = setInterval(async () => {
      try {
        const nextWaStatus = await getOwnerWhatsAppStatus();
        setOverview((prev) => (prev ? { ...prev, whatsapp: nextWaStatus } : prev));
      } catch {
        // Ignore transient poll errors
      }
    }, 4000);

    return () => clearInterval(interval);
  }, [waStatusKey]);

  async function handleSaveSettings(event: React.FormEvent) {
    event.preventDefault();
    if (!settingsForm) return;

    try {
      setSavingSettings(true);
      setFeedback(null);
      const result = await updateOwnerNotificationSettings({
        ...settingsForm,
        owner_whatsapp: settingsForm.owner_whatsapp?.trim() || null,
        owner_email: settingsForm.owner_email?.trim() || null,
      });
      setOverview((prev) => (prev ? { ...prev, settings: result.data } : prev));
      setFeedback({ type: 'success', message: result.message });
    } catch (saveError) {
      setFeedback({
        type: 'error',
        message: saveError instanceof Error ? saveError.message : 'Gagal menyimpan pengaturan notifikasi.',
      });
    } finally {
      setSavingSettings(false);
    }
  }

  async function handleWhatsAppReconnect() {
    try {
      setWaActionLoading('reconnect');
      setFeedback(null);
      const result = await reconnectOwnerWhatsApp();
      if (result.data) {
        setOverview((prev) => (prev ? { ...prev, whatsapp: result.data! } : prev));
      }
      setFeedback({ type: 'success', message: result.message });
    } catch (actionError) {
      setFeedback({
        type: 'error',
        message: actionError instanceof Error ? actionError.message : 'Gagal menghubungi ulang WhatsApp Gateway.',
      });
    } finally {
      setWaActionLoading(null);
    }
  }

  async function handleWhatsAppLogout() {
    try {
      setWaActionLoading('logout');
      setFeedback(null);
      const result = await logoutOwnerWhatsApp();
      if (result.data) {
        setOverview((prev) => (prev ? { ...prev, whatsapp: result.data! } : prev));
      }
      setFeedback({ type: 'success', message: result.message });
    } catch (actionError) {
      setFeedback({
        type: 'error',
        message: actionError instanceof Error ? actionError.message : 'Gagal memutus sesi WhatsApp.',
      });
    } finally {
      setWaActionLoading(null);
    }
  }

  async function handleSendTest(event: React.FormEvent) {
    event.preventDefault();
    if (!testPhone.trim()) {
      setFeedback({ type: 'error', message: 'Masukkan nomor WhatsApp tujuan pengujian terlebih dahulu.' });
      return;
    }

    try {
      setWaActionLoading('test');
      setFeedback(null);
      const result = await sendOwnerWhatsAppTest({
        phone: testPhone.trim(),
        message: testMessage.trim() || undefined,
      });
      setFeedback({ type: 'success', message: result.message });
      await loadAll();
    } catch (sendError) {
      setFeedback({
        type: 'error',
        message: sendError instanceof Error ? sendError.message : 'Pesan tes WhatsApp gagal dikirim.',
      });
      await loadLogs();
    } finally {
      setWaActionLoading(null);
    }
  }

  async function handleRunLeaseReminders() {
    try {
      setRunningReminders(true);
      setFeedback(null);
      const result = await runOwnerLeaseReminders();
      setFeedback({ type: 'success', message: result.output || result.message });
      await loadAll();
    } catch (runError) {
      setFeedback({
        type: 'error',
        message: runError instanceof Error ? runError.message : 'Gagal menjalankan pengingat jatuh tempo.',
      });
    } finally {
      setRunningReminders(false);
    }
  }

  async function handleRetryLog(logId: number) {
    try {
      setRetryingLogId(logId);
      setFeedback(null);
      const result = await retryOwnerNotificationLog(logId);
      setFeedback({ type: 'success', message: result.message });
      await loadAll();
    } catch (retryError) {
      setFeedback({
        type: 'error',
        message: retryError instanceof Error ? retryError.message : 'Gagal mengirim ulang notifikasi.',
      });
      await loadLogs();
    } finally {
      setRetryingLogId(null);
    }
  }

  const wa = overview?.whatsapp;
  const waBadge = getWhatsAppBadge(wa);

  return (
    <OwnerPage>
      <OwnerPageHeader
        eyebrow="Pusat Notifikasi"
        title="Manajemen Notifikasi"
        description="Kelola koneksi WhatsApp Web JS, aktifkan pengiriman paralel bersama Gmail SMTP, atur event otomatis, dan pantau riwayat pengiriman."
        actions={(
          <>
            <OwnerButton
              variant="secondary"
              disabled={runningReminders || loading}
              onClick={() => void handleRunLeaseReminders()}
            >
              <Play size={16} />
              {runningReminders ? 'Menjalankan...' : 'Jalankan Pengingat Sewa'}
            </OwnerButton>
            <OwnerButton disabled={loading} onClick={() => void loadAll()}>
              <RefreshCw size={16} />
              Segarkan
            </OwnerButton>
          </>
        )}
      />

      {feedback && (
        <div
          role="status"
          className={`mb-6 flex items-start justify-between gap-4 rounded-2xl border px-5 py-4 text-sm font-semibold ${
            feedback.type === 'success'
              ? 'border-green-200 bg-green-50 text-green-800'
              : 'border-red-200 bg-red-50 text-red-800'
          }`}
        >
          <div className="flex items-start gap-3">
            {feedback.type === 'success' ? (
              <CheckCircle2 className="mt-0.5 shrink-0" size={18} />
            ) : (
              <AlertTriangle className="mt-0.5 shrink-0" size={18} />
            )}
            <span>{feedback.message}</span>
          </div>
          <button
            type="button"
            onClick={() => setFeedback(null)}
            className="text-xs font-bold opacity-70 hover:opacity-100"
          >
            Tutup
          </button>
        </div>
      )}

      {loading ? (
        <LoadingPanel label="Memuat status WhatsApp Gateway & pengaturan notifikasi..." />
      ) : error ? (
        <ErrorPanel message={error} onRetry={() => void loadAll()} />
      ) : (
        <div className="space-y-6">
          {/* KPI Metrics */}
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <MetricCard
              label="WhatsApp Gateway"
              value={wa?.connected ? 'Aktif' : waBadge.label}
              icon={wa?.connected ? Wifi : WifiOff}
              tone={waBadge.tone}
              hint={
                wa?.connected && wa.connected_user?.number
                  ? `${wa.connected_user.pushname || 'Terhubung'} (+${wa.connected_user.number})`
                  : wa?.reachable
                    ? 'Layanan aktif, silakan scan QR'
                    : 'Jalankan service whatsapp-gateway'
              }
            />
            <MetricCard
              label="Total Terkirim"
              value={overview?.stats.total_sent ?? 0}
              icon={Bell}
              tone="green"
              hint={`${overview?.stats.sent_today ?? 0} notifikasi terkirim hari ini`}
            />
            <MetricCard
              label="Saluran Paralel"
              value={`${overview?.stats.whatsapp_sent ?? 0} WA`}
              icon={MessageSquare}
              tone="blue"
              hint={`${overview?.stats.email_sent ?? 0} email berhasil via Gmail`}
            />
            <MetricCard
              label="Gagal Terkirim"
              value={overview?.stats.total_failed ?? 0}
              icon={AlertTriangle}
              tone={(overview?.stats.total_failed ?? 0) > 0 ? 'red' : 'slate'}
              hint="Pesan gagal dapat dikirim ulang dari log"
            />
          </div>

          {/* Main 2-Column Section */}
          <div className="grid gap-6 xl:grid-cols-12">
            {/* Left: WhatsApp Gateway Connection & QR */}
            <OwnerCard className="xl:col-span-5">
              <SectionHeader
                title="Koneksi WhatsApp Web JS"
                description="Hubungkan nomor WhatsApp admin kos dengan memindai QR Code."
                action={<StatusPill label={waBadge.label} tone={waBadge.tone} />}
              />

              <div className="space-y-5">
                {wa?.connected ? (
                  <div className="rounded-2xl border border-green-200 bg-green-50/70 p-5">
                    <div className="flex items-start gap-3">
                      <span className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-green-600 text-white">
                        <Smartphone size={20} />
                      </span>
                      <div className="min-w-0">
                        <p className="text-base font-bold text-green-950">
                          {wa.connected_user?.pushname || 'WhatsApp Siap Digunakan'}
                        </p>
                        <p className="mt-1 text-sm font-medium text-green-800">
                          Nomor terhubung: {wa.connected_user?.number ? `+${wa.connected_user.number}` : '-'}
                        </p>
                        <p className="mt-2 text-xs text-green-700">
                          Sesi tersimpan otomatis (LocalAuth). Semua event aktif akan otomatis terkirim secara paralel ke WhatsApp & Gmail.
                        </p>
                      </div>
                    </div>
                  </div>
                ) : wa?.qr_data_url ? (
                  <div className="rounded-2xl border border-amber-200 bg-amber-50/60 p-5 text-center">
                    <div className="mx-auto inline-flex rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
                      {/* eslint-disable-next-line @next/next/no-img-element */}
                      <img
                        src={wa.qr_data_url}
                        alt="QR Code WhatsApp KosHandayani"
                        className="h-56 w-56 rounded-lg object-contain"
                      />
                    </div>
                    <p className="mt-4 text-sm font-bold text-[#111c2d]">
                      Scan QR Code dari Aplikasi WhatsApp
                    </p>
                    <p className="mt-1 text-xs leading-5 text-[#3d4a3d]">
                      Buka WhatsApp di HP → <strong>Perangkat Tertaut</strong> → <strong>Tautkan Perangkat</strong> → arahkan kamera ke QR ini. Status diperbarui otomatis setiap 4 detik.
                    </p>
                  </div>
                ) : (
                  <div className="rounded-2xl border border-dashed border-[#bccbb9] bg-[#f9f9ff] p-5">
                    <div className="flex items-start gap-3">
                      <span className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#e7eeff] text-[#006e2f]">
                        <QrCode size={20} />
                      </span>
                      <div className="min-w-0 text-sm">
                        <p className="font-bold text-[#111c2d]">
                          {wa?.reachable ? 'Menyiapkan QR Code WhatsApp...' : 'Layanan WhatsApp Gateway Belum Aktif'}
                        </p>
                        <p className="mt-1 text-xs leading-5 text-[#3d4a3d]">
                          {wa?.last_error || 'Pastikan layanan whatsapp-gateway sedang berjalan.'}
                        </p>
                        {!wa?.reachable && (
                          <pre className="mt-3 overflow-x-auto rounded-xl bg-[#111c2d] px-3 py-2.5 text-xs text-green-300">
                            cd whatsapp-gateway{'\n'}npm start
                          </pre>
                        )}
                      </div>
                    </div>
                  </div>
                )}

                <div className="flex flex-wrap gap-3">
                  <OwnerButton
                    variant="secondary"
                    disabled={waActionLoading !== null}
                    onClick={() => void handleWhatsAppReconnect()}
                  >
                    <RefreshCw size={15} className={waActionLoading === 'reconnect' ? 'animate-spin' : ''} />
                    {waActionLoading === 'reconnect' ? 'Menghubungkan...' : 'Muat Ulang / Reconnect'}
                  </OwnerButton>
                  <OwnerButton
                    variant="danger"
                    disabled={waActionLoading !== null || !wa?.reachable}
                    onClick={() => void handleWhatsAppLogout()}
                  >
                    <Power size={15} />
                    {waActionLoading === 'logout' ? 'Memutus...' : 'Putuskan Sesi'}
                  </OwnerButton>
                </div>

                {/* Test WhatsApp Form */}
                <form onSubmit={(e) => void handleSendTest(e)} className="border-t border-[#e7eeff] pt-5">
                  <p className="text-sm font-bold text-[#111c2d]">Kirim Pesan Tes WhatsApp</p>
                  <p className="mt-1 text-xs text-[#3d4a3d]">
                    Uji pengiriman pesan ke nomor Anda untuk memastikan koneksi WhatsApp berjalan normal.
                  </p>
                  <div className="mt-3 space-y-3">
                    <OwnerInput
                      value={testPhone}
                      onChange={setTestPhone}
                      placeholder="Nomor WA tujuan (contoh: 081234567890)"
                      className="w-full"
                    />
                    <textarea
                      rows={3}
                      value={testMessage}
                      onChange={(event) => setTestMessage(event.currentTarget.value)}
                      placeholder="Pesan kustom (opsional, kosongkan untuk pesan tes standar KosHandayani)"
                      className="w-full rounded-xl border border-[#d8e3fb] bg-white px-4 py-3 text-sm text-[#111c2d] outline-none transition placeholder:text-[#6d7b6c] focus:border-[#006e2f] focus:ring-2 focus:ring-green-100"
                    />
                    <OwnerButton
                      type="submit"
                      disabled={waActionLoading !== null || !wa?.connected}
                    >
                      <Send size={15} />
                      {waActionLoading === 'test' ? 'Mengirim Tes...' : 'Kirim Pesan Tes'}
                    </OwnerButton>
                  </div>
                </form>
              </div>
            </OwnerCard>

            {/* Right: Notification Channel & Event Settings */}
            <OwnerCard className="xl:col-span-7">
              <SectionHeader
                title="Pengaturan Channel & Event Paralel"
                description="Pilih saluran aktif dan event yang memicu pengiriman notifikasi otomatis."
              />

              {settingsForm && (
                <form onSubmit={(e) => void handleSaveSettings(e)} className="space-y-6">
                  <div>
                    <p className="mb-3 text-xs font-bold uppercase tracking-[0.12em] text-[#006e2f]">
                      Saluran Pengiriman (Paralel)
                    </p>
                    <div className="grid gap-3 sm:grid-cols-2">
                      <ToggleRow
                        label="Email (Gmail SMTP)"
                        description="Kirim notifikasi email resmi berformat HTML ke alamat email pengguna."
                        checked={settingsForm.email_enabled}
                        onChange={(value) => setSettingsForm({ ...settingsForm, email_enabled: value })}
                      />
                      <ToggleRow
                        label="WhatsApp (whatsapp-web.js)"
                        description="Kirim notifikasi instan ke nomor WhatsApp terdaftar secara paralel."
                        checked={settingsForm.whatsapp_enabled}
                        onChange={(value) => setSettingsForm({ ...settingsForm, whatsapp_enabled: value })}
                      />
                    </div>
                  </div>

                  <div>
                    <p className="mb-3 text-xs font-bold uppercase tracking-[0.12em] text-[#006e2f]">
                      Kontak Penerima Owner & Jeda Pengiriman
                    </p>
                    <div className="grid gap-3 sm:grid-cols-3">
                      <div>
                        <label className="mb-1.5 block text-xs font-bold text-[#3d4a3d]">
                          WhatsApp Owner
                        </label>
                        <OwnerInput
                          value={settingsForm.owner_whatsapp || ''}
                          onChange={(value) => setSettingsForm({ ...settingsForm, owner_whatsapp: value })}
                          placeholder="081234567890"
                          className="w-full"
                        />
                      </div>
                      <div>
                        <label className="mb-1.5 block text-xs font-bold text-[#3d4a3d]">
                          Email Owner
                        </label>
                        <OwnerInput
                          value={settingsForm.owner_email || ''}
                          onChange={(value) => setSettingsForm({ ...settingsForm, owner_email: value })}
                          placeholder="owner@koshandayani.id"
                          className="w-full"
                        />
                      </div>
                      <div>
                        <label className="mb-1.5 block text-xs font-bold text-[#3d4a3d]">
                          Jeda WA Massal (ms)
                        </label>
                        <OwnerInput
                          value={String(settingsForm.reminder_send_delay_ms)}
                          onChange={(value) => {
                            const parsed = Number.parseInt(value.replace(/\D+/g, ''), 10);
                            setSettingsForm({
                              ...settingsForm,
                              reminder_send_delay_ms: Number.isNaN(parsed) ? 0 : Math.min(10000, parsed),
                            });
                          }}
                          placeholder="1500"
                          className="w-full"
                        />
                      </div>
                    </div>
                  </div>

                  <div>
                    <p className="mb-3 text-xs font-bold uppercase tracking-[0.12em] text-[#006e2f]">
                      Event Notifikasi Otomatis
                    </p>
                    <div className="grid gap-3">
                      <ToggleRow
                        label="Pengingat Jatuh Tempo Sewa (H-30, H-7, H-1, H-0, Overdue)"
                        description="Dikirim terjadwal setiap hari pukul 08:00 WIB kepada penyewa aktif."
                        checked={settingsForm.notify_lease_reminder}
                        onChange={(value) => setSettingsForm({ ...settingsForm, notify_lease_reminder: value })}
                      />
                      <ToggleRow
                        label="Pengajuan Sewa Disetujui"
                        description="Beri tahu penyewa segera setelah owner menyetujui pengajuan agar dapat lanjut membayar."
                        checked={settingsForm.notify_application_approved}
                        onChange={(value) => setSettingsForm({ ...settingsForm, notify_application_approved: value })}
                      />
                      <ToggleRow
                        label="Pengajuan Sewa Ditolak"
                        description="Kirim pemberitahuan penolakan beserta catatan alasan dari owner ke penyewa."
                        checked={settingsForm.notify_application_rejected}
                        onChange={(value) => setSettingsForm({ ...settingsForm, notify_application_rejected: value })}
                      />
                      <ToggleRow
                        label="Pembayaran Awal & Perpanjangan Lunas"
                        description="Kirim konfirmasi otomatis saat transaksi Midtrans berhasil (settlement/capture)."
                        checked={settingsForm.notify_payment_paid}
                        onChange={(value) => setSettingsForm({ ...settingsForm, notify_payment_paid: value })}
                      />
                      <ToggleRow
                        label="Pengajuan Sewa Baru Masuk (Notifikasi ke Owner)"
                        description="Kirim pemberitahuan ke WhatsApp & Email Owner saat ada calon penyewa mengajukan kamar."
                        checked={settingsForm.notify_new_application_owner}
                        onChange={(value) => setSettingsForm({ ...settingsForm, notify_new_application_owner: value })}
                      />
                    </div>
                  </div>

                  <div className="flex items-center justify-end border-t border-[#e7eeff] pt-4">
                    <OwnerButton type="submit" disabled={savingSettings}>
                      <Save size={16} />
                      {savingSettings ? 'Menyimpan...' : 'Simpan Pengaturan'}
                    </OwnerButton>
                  </div>
                </form>
              )}
            </OwnerCard>
          </div>

          {/* Notification Delivery Logs */}
          <OwnerCard>
            <SectionHeader
              title="Riwayat Pengiriman Notifikasi"
              description="Pantau seluruh notifikasi yang terkirim maupun gagal di saluran WhatsApp dan Email."
            />

            <div className="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <div className="relative">
                <Search className="pointer-events-none absolute left-3.5 top-3.5 text-[#6d7b6c]" size={16} />
                <OwnerInput
                  value={searchFilter}
                  onChange={setSearchFilter}
                  placeholder="Cari penerima, nomor, atau pesan..."
                  className="w-full pl-10"
                />
              </div>
              <OwnerSelect value={channelFilter} onChange={setChannelFilter} ariaLabel="Filter channel">
                <option value="all">Semua Saluran</option>
                <option value="whatsapp">WhatsApp</option>
                <option value="email">Email (Gmail)</option>
              </OwnerSelect>
              <OwnerSelect value={eventFilter} onChange={setEventFilter} ariaLabel="Filter event">
                <option value="all">Semua Event</option>
                <option value="lease_reminder">Pengingat Jatuh Tempo</option>
                <option value="application_approved">Pengajuan Disetujui</option>
                <option value="application_rejected">Pengajuan Ditolak</option>
                <option value="payment_paid">Pembayaran Lunas</option>
                <option value="new_application_owner">Pengajuan Baru (Owner)</option>
                <option value="test_message">Pesan Tes</option>
              </OwnerSelect>
              <OwnerSelect value={statusFilter} onChange={setStatusFilter} ariaLabel="Filter status">
                <option value="all">Semua Status</option>
                <option value="sent">Terkirim</option>
                <option value="failed">Gagal</option>
              </OwnerSelect>
            </div>

            {logsLoading ? (
              <div className="py-12 text-center text-sm font-semibold text-[#3d4a3d]">
                Memuat riwayat notifikasi...
              </div>
            ) : logs.length === 0 ? (
              <EmptyPanel
                title="Belum ada riwayat notifikasi"
                description="Riwayat pengiriman WhatsApp dan Email akan muncul di sini saat event terjadi atau saat Anda mengirim pesan tes."
                icon={Bell}
              />
            ) : (
              <div className="overflow-x-auto">
                <table className="w-full min-w-[760px] border-collapse text-left text-sm">
                  <thead>
                    <tr className="border-b border-[#e7eeff] text-xs font-bold uppercase tracking-[0.08em] text-[#3d4a3d]">
                      <th className="px-3 py-3">Waktu</th>
                      <th className="px-3 py-3">Penerima</th>
                      <th className="px-3 py-3">Event</th>
                      <th className="px-3 py-3">Saluran</th>
                      <th className="px-3 py-3">Status</th>
                      <th className="px-3 py-3 text-right">Aksi</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-[#eef3ff]">
                    {logs.map((log) => {
                      const isExpanded = expandedLogId === log.id;
                      const isWhatsApp = log.channel === 'whatsapp';

                      return (
                        <tr key={log.id} className="align-top transition hover:bg-[#f9f9ff]">
                          <td className="whitespace-nowrap px-3 py-3.5 text-xs text-[#3d4a3d]">
                            {formatDateTime(log.sent_at || log.created_at)}
                          </td>
                          <td className="px-3 py-3.5">
                            <p className="font-bold text-[#111c2d]">{log.recipient_name || '-'}</p>
                            <p className="text-xs text-[#3d4a3d]">{log.recipient}</p>
                            {isExpanded && (
                              <div className="mt-2.5 max-w-md rounded-xl border border-[#e7eeff] bg-white p-3 text-xs leading-5 text-[#111c2d]">
                                {log.subject && <p className="mb-1 font-bold">{log.subject}</p>}
                                <pre className="whitespace-pre-wrap font-sans text-xs text-[#3d4a3d]">{log.message}</pre>
                                {log.error_message && (
                                  <p className="mt-2 rounded-lg bg-red-50 px-2.5 py-1.5 font-semibold text-red-700">
                                    Error: {log.error_message}
                                  </p>
                                )}
                              </div>
                            )}
                          </td>
                          <td className="px-3 py-3.5 font-semibold text-[#111c2d]">
                            {log.event_label}
                            {log.attempts > 1 && (
                              <span className="ml-1.5 text-xs font-normal text-[#3d4a3d]">
                                ({log.attempts}x coba)
                              </span>
                            )}
                          </td>
                          <td className="px-3 py-3.5">
                            <span
                              className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold ${
                                isWhatsApp ? 'bg-green-50 text-green-700' : 'bg-blue-50 text-blue-700'
                              }`}
                            >
                              {isWhatsApp ? <MessageSquare size={12} /> : <Mail size={12} />}
                              {isWhatsApp ? 'WhatsApp' : 'Email'}
                            </span>
                          </td>
                          <td className="px-3 py-3.5">
                            <StatusPill
                              label={log.status === 'sent' ? 'Terkirim' : log.status === 'failed' ? 'Gagal' : 'Dilewati'}
                              tone={log.status === 'sent' ? 'green' : log.status === 'failed' ? 'red' : 'slate'}
                            />
                            {log.error_message && !isExpanded && (
                              <p className="mt-1 max-w-[220px] truncate text-xs text-red-600" title={log.error_message}>
                                {log.error_message}
                              </p>
                            )}
                          </td>
                          <td className="whitespace-nowrap px-3 py-3.5 text-right">
                            <div className="inline-flex items-center gap-2">
                              <button
                                type="button"
                                onClick={() => setExpandedLogId(isExpanded ? null : log.id)}
                                className="rounded-lg border border-[#d8e3fb] bg-white px-2.5 py-1.5 text-xs font-bold text-[#111c2d] hover:bg-[#f0f3ff]"
                              >
                                {isExpanded ? 'Tutup' : 'Detail'}
                              </button>
                              {log.can_retry && (
                                <button
                                  type="button"
                                  disabled={retryingLogId === log.id}
                                  onClick={() => void handleRetryLog(log.id)}
                                  className="inline-flex items-center gap-1 rounded-lg bg-[#006e2f] px-2.5 py-1.5 text-xs font-bold text-white hover:bg-[#005321] disabled:opacity-60"
                                >
                                  <RotateCcw size={12} className={retryingLogId === log.id ? 'animate-spin' : ''} />
                                  {retryingLogId === log.id ? 'Mengirim...' : 'Kirim Ulang'}
                                </button>
                              )}
                            </div>
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            )}
          </OwnerCard>
        </div>
      )}
    </OwnerPage>
  );
}
