<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Services\NotificationDispatcherService;
use App\Services\WhatsAppGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

class OwnerNotificationController extends Controller
{
    public function __construct(
        private readonly WhatsAppGatewayService $whatsapp,
        private readonly NotificationDispatcherService $dispatcher,
    ) {}

    public function overview(Request $request): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        $settings = NotificationSetting::current();
        $gatewayStatus = $this->whatsapp->getStatus();

        $totalSent = NotificationLog::query()->where('status', NotificationLog::STATUS_SENT)->count();
        $totalFailed = NotificationLog::query()->where('status', NotificationLog::STATUS_FAILED)->count();
        $whatsappSent = NotificationLog::query()
            ->where('channel', NotificationLog::CHANNEL_WHATSAPP)
            ->where('status', NotificationLog::STATUS_SENT)
            ->count();
        $emailSent = NotificationLog::query()
            ->where('channel', NotificationLog::CHANNEL_EMAIL)
            ->where('status', NotificationLog::STATUS_SENT)
            ->count();
        $sentToday = NotificationLog::query()
            ->where('status', NotificationLog::STATUS_SENT)
            ->whereDate('created_at', today())
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => [
                    'total_sent' => $totalSent,
                    'total_failed' => $totalFailed,
                    'whatsapp_sent' => $whatsappSent,
                    'email_sent' => $emailSent,
                    'sent_today' => $sentToday,
                ],
                'settings' => $settings->toSettingsArray(),
                'whatsapp' => $gatewayStatus,
            ],
        ]);
    }

    public function whatsappStatus(Request $request): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        return response()->json([
            'success' => true,
            'data' => $this->whatsapp->getStatus(),
        ]);
    }

    public function whatsappReconnect(Request $request): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        $result = $this->whatsapp->reconnect();

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => $this->whatsapp->getStatus(),
        ], $result['success'] ? 200 : 503);
    }

    public function whatsappLogout(Request $request): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        $result = $this->whatsapp->logout();

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => $this->whatsapp->getStatus(),
        ], $result['success'] ? 200 : 503);
    }

    public function whatsappTest(Request $request): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        $validator = Validator::make($request->all(), [
            'phone' => ['required', 'string', 'max:30', 'regex:/^(\+62|62|0)8[0-9]{8,13}$/'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon masukkan nomor WhatsApp Indonesia yang valid (contoh: 081234567890).',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $log = $this->dispatcher->sendTestWhatsApp(
            phone: $validated['phone'],
            customMessage: $validated['message'] ?? null,
            actor: $request->user(),
        );

        $isSuccess = $log->status === NotificationLog::STATUS_SENT;

        return response()->json([
            'success' => $isSuccess,
            'message' => $isSuccess
                ? 'Pesan tes WhatsApp berhasil dikirim.'
                : ($log->error_message ?: 'Pesan tes WhatsApp gagal dikirim.'),
            'data' => $log->toApiArray(),
        ], $isSuccess ? 200 : 502);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        $validator = Validator::make($request->all(), [
            'email_enabled' => ['required', 'boolean'],
            'whatsapp_enabled' => ['required', 'boolean'],
            'owner_whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^(\+62|62|0)8[0-9]{8,13}$/'],
            'owner_email' => ['nullable', 'email', 'max:255'],
            'notify_lease_reminder' => ['required', 'boolean'],
            'notify_application_approved' => ['required', 'boolean'],
            'notify_application_rejected' => ['required', 'boolean'],
            'notify_payment_paid' => ['required', 'boolean'],
            'notify_new_application_owner' => ['required', 'boolean'],
            'reminder_send_delay_ms' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon periksa kembali pengaturan notifikasi.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $settings = NotificationSetting::current();
        $settings->fill([
            'email_enabled' => (bool) $validated['email_enabled'],
            'whatsapp_enabled' => (bool) $validated['whatsapp_enabled'],
            'owner_whatsapp' => $validated['owner_whatsapp'] ?: null,
            'owner_email' => $validated['owner_email'] ?: null,
            'notify_lease_reminder' => (bool) $validated['notify_lease_reminder'],
            'notify_application_approved' => (bool) $validated['notify_application_approved'],
            'notify_application_rejected' => (bool) $validated['notify_application_rejected'],
            'notify_payment_paid' => (bool) $validated['notify_payment_paid'],
            'notify_new_application_owner' => (bool) $validated['notify_new_application_owner'],
            'reminder_send_delay_ms' => isset($validated['reminder_send_delay_ms'])
                ? (int) $validated['reminder_send_delay_ms']
                : $settings->reminder_send_delay_ms,
        ]);
        $settings->save();

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan notifikasi berhasil disimpan.',
            'data' => $settings->fresh()->toSettingsArray(),
        ]);
    }

    public function logs(Request $request): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        $channel = $request->query('channel');
        $status = $request->query('status');
        $eventType = $request->query('event_type');
        $search = trim((string) $request->query('search', ''));
        $limit = min(100, max(10, (int) $request->query('limit', 50)));

        $query = NotificationLog::query()->latest('id');

        if (in_array($channel, [NotificationLog::CHANNEL_EMAIL, NotificationLog::CHANNEL_WHATSAPP], true)) {
            $query->where('channel', $channel);
        }

        if (in_array($status, [NotificationLog::STATUS_SENT, NotificationLog::STATUS_FAILED, NotificationLog::STATUS_SKIPPED], true)) {
            $query->where('status', $status);
        }

        if (filled($eventType) && $eventType !== 'all') {
            $query->where('event_type', $eventType);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('recipient', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $logs = $query
            ->limit($limit)
            ->get()
            ->map(fn (NotificationLog $log) => $log->toApiArray())
            ->values();

        return response()->json([
            'success' => true,
            'data' => $logs,
        ]);
    }

    public function retryLog(Request $request, int $logId): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        $log = NotificationLog::query()->findOrFail($logId);

        if ($log->status !== NotificationLog::STATUS_FAILED) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya notifikasi berstatus gagal yang dapat dikirim ulang.',
            ], 422);
        }

        $updated = $this->dispatcher->retryLog($log);
        $isSuccess = $updated->status === NotificationLog::STATUS_SENT;

        return response()->json([
            'success' => $isSuccess,
            'message' => $isSuccess
                ? 'Notifikasi berhasil dikirim ulang.'
                : ($updated->error_message ?: 'Pengiriman ulang masih gagal.'),
            'data' => $updated->toApiArray(),
        ], $isSuccess ? 200 : 502);
    }

    public function runLeaseReminders(Request $request): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        $exitCode = Artisan::call('lease:send-reminders');
        $output = trim(Artisan::output());

        return response()->json([
            'success' => $exitCode === 0,
            'message' => $output !== '' ? $output : 'Pemeriksaan pengingat jatuh tempo selesai dijalankan.',
            'data' => [
                'exit_code' => $exitCode,
                'output' => $output,
            ],
        ], $exitCode === 0 ? 200 : 500);
    }

    private function ensureOwner(Request $request): ?JsonResponse
    {
        if ($request->user()?->role === 'owner') {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => 'Anda tidak memiliki akses untuk melakukan ini.',
        ], 403);
    }
}
