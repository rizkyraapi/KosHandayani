<?php

namespace App\Services;

use App\Mail\LeaseReminderMail;
use App\Mail\SystemNotificationMail;
use App\Models\LeaseReminder;
use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\Payment;
use App\Models\RentalApplication;
use App\Models\RoomOccupancy;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class NotificationDispatcherService
{
    public function __construct(
        private readonly WhatsAppGatewayService $whatsapp,
    ) {}

    /**
     * Dispatch lease reminder in parallel to Email and WhatsApp (respecting per-channel idempotency).
     *
     * @param  array<string, mixed>  $emailDetails
     * @return array{email: string, whatsapp: string}
     */
    public function dispatchLeaseReminder(
        RoomOccupancy $occupancy,
        string $reminderType,
        string $subject,
        string $plainBody,
        array $emailDetails,
        string $whatsappMessage,
        bool $sendEmail,
        bool $sendWhatsApp,
    ): array {
        $result = [
            'email' => 'skipped',
            'whatsapp' => 'skipped',
        ];
        $user = $occupancy->user;

        if ($sendEmail && filled($user?->email)) {
            $emailLog = $this->sendEmailChannel(
                eventType: NotificationSetting::EVENT_LEASE_REMINDER,
                recipientEmail: (string) $user->email,
                recipientName: $user->name,
                subject: $subject,
                body: $plainBody,
                mailClass: LeaseReminderMail::class,
                details: array_merge($emailDetails, ['reminder_type' => $reminderType]),
                context: [
                    'user_id' => $occupancy->user_id,
                    'room_occupancy_id' => $occupancy->id,
                    'rental_application_id' => $occupancy->rental_application_id,
                ],
            );

            if ($emailLog->status === NotificationLog::STATUS_SENT) {
                $this->recordLeaseReminder($occupancy, $reminderType, NotificationLog::CHANNEL_EMAIL);
                $result['email'] = 'sent';
            } else {
                $result['email'] = 'failed';
            }
        }

        if ($sendWhatsApp && filled($user?->phone)) {
            $waLog = $this->sendWhatsAppChannel(
                eventType: NotificationSetting::EVENT_LEASE_REMINDER,
                recipientPhone: (string) $user->phone,
                recipientName: $user->name,
                subject: $subject,
                message: $whatsappMessage,
                payload: ['reminder_type' => $reminderType],
                context: [
                    'user_id' => $occupancy->user_id,
                    'room_occupancy_id' => $occupancy->id,
                    'rental_application_id' => $occupancy->rental_application_id,
                ],
            );

            if ($waLog->status === NotificationLog::STATUS_SENT) {
                $this->recordLeaseReminder($occupancy, $reminderType, NotificationLog::CHANNEL_WHATSAPP);
                $result['whatsapp'] = 'sent';
            } else {
                $result['whatsapp'] = 'failed';
            }
        }

        return $result;
    }

    public function notifyApplicationApproved(RentalApplication $application): void
    {
        $settings = NotificationSetting::current();
        if (! $settings->isEventEnabled(NotificationSetting::EVENT_APPLICATION_APPROVED)) {
            return;
        }

        $application->loadMissing(['user', 'room.branch']);
        $tenant = $application->user;
        if (! $tenant) {
            return;
        }

        $roomName = $application->room?->room_name ?? 'Kamar';
        $branchName = $application->room?->branch?->branch_name ?? 'KosHandayani';
        $moveInDate = $application->move_in_date
            ? Carbon::parse($application->move_in_date)->locale('id')->translatedFormat('d F Y')
            : '-';
        $actionUrl = $this->frontendUrl('/tenant/rental-applications/'.$application->id);
        $subject = 'Pengajuan Sewa Anda Disetujui';
        $introMessage = 'kabar baik! Pengajuan sewa kamar Anda telah disetujui oleh pemilik kos. Silakan lanjutkan pembayaran untuk mengaktifkan masa sewa Anda.';
        $items = [
            ['label' => 'Kamar', 'value' => $roomName],
            ['label' => 'Cabang', 'value' => $branchName],
            ['label' => 'Tanggal Masuk', 'value' => $moveInDate],
            ['label' => 'Durasi Sewa', 'value' => (string) ($application->duration ?: '-')],
        ];
        $highlight = $application->owner_notes
            ? 'Catatan Pemilik: '.$application->owner_notes
            : 'Status pembayaran saat ini: Menunggu Pembayaran.';
        $plainBody = $this->formatPlainText(
            recipientName: $tenant->name,
            intro: ucfirst($introMessage),
            items: $items,
            highlight: $highlight,
            actionLabel: 'Lanjutkan Pembayaran',
            actionUrl: $actionUrl,
        );
        $waMessage = $this->formatWhatsAppMessage(
            heading: 'Pengajuan Sewa Disetujui',
            recipientName: $tenant->name,
            intro: ucfirst($introMessage),
            items: $items,
            highlight: $highlight,
            actionLabel: 'Lanjutkan pembayaran',
            actionUrl: $actionUrl,
        );

        $this->dispatchParallel(
            settings: $settings,
            eventType: NotificationSetting::EVENT_APPLICATION_APPROVED,
            recipientEmail: $tenant->email,
            recipientPhone: $tenant->phone,
            recipientName: $tenant->name,
            subject: $subject,
            plainBody: $plainBody,
            emailDetails: [
                'title' => $subject,
                'preheader' => 'Pengajuan sewa kamar Anda telah disetujui.',
                'eyebrow' => 'Pengajuan Sewa',
                'recipientName' => $tenant->name,
                'introMessage' => $introMessage,
                'items' => $items,
                'highlight' => $highlight,
                'highlightTone' => 'info',
                'actionUrl' => $actionUrl,
                'actionLabel' => 'Bayar Sekarang',
                'footnote' => 'Kamar akan dialokasikan secara penuh setelah pembayaran berhasil diverifikasi.',
            ],
            whatsappMessage: $waMessage,
            context: [
                'user_id' => $tenant->id,
                'rental_application_id' => $application->id,
            ],
        );
    }

    public function notifyApplicationRejected(RentalApplication $application): void
    {
        $settings = NotificationSetting::current();
        if (! $settings->isEventEnabled(NotificationSetting::EVENT_APPLICATION_REJECTED)) {
            return;
        }

        $application->loadMissing(['user', 'room.branch']);
        $tenant = $application->user;
        if (! $tenant) {
            return;
        }

        $roomName = $application->room?->room_name ?? 'Kamar';
        $branchName = $application->room?->branch?->branch_name ?? 'KosHandayani';
        $actionUrl = $this->frontendUrl('/rooms');
        $subject = 'Pembaruan Status Pengajuan Sewa Anda';
        $introMessage = 'mohon maaf, pengajuan sewa kamar Anda belum dapat disetujui saat ini.';
        $items = [
            ['label' => 'Kamar', 'value' => $roomName],
            ['label' => 'Cabang', 'value' => $branchName],
            ['label' => 'Status', 'value' => 'Ditolak'],
            ['label' => 'Durasi', 'value' => (string) ($application->duration ?: '-')],
        ];
        $highlight = $application->owner_notes
            ? 'Alasan / Catatan Pemilik: '.$application->owner_notes
            : 'Anda dapat melihat pilihan kamar lain yang tersedia atau menghubungi pengelola kos.';
        $plainBody = $this->formatPlainText(
            recipientName: $tenant->name,
            intro: ucfirst($introMessage),
            items: $items,
            highlight: $highlight,
            actionLabel: 'Lihat Kamar Tersedia',
            actionUrl: $actionUrl,
        );
        $waMessage = $this->formatWhatsAppMessage(
            heading: 'Pengajuan Sewa Ditolak',
            recipientName: $tenant->name,
            intro: ucfirst($introMessage),
            items: $items,
            highlight: $highlight,
            actionLabel: 'Lihat kamar lainnya',
            actionUrl: $actionUrl,
        );

        $this->dispatchParallel(
            settings: $settings,
            eventType: NotificationSetting::EVENT_APPLICATION_REJECTED,
            recipientEmail: $tenant->email,
            recipientPhone: $tenant->phone,
            recipientName: $tenant->name,
            subject: $subject,
            plainBody: $plainBody,
            emailDetails: [
                'title' => $subject,
                'preheader' => 'Status pengajuan sewa kamar Anda telah diperbarui.',
                'eyebrow' => 'Pengajuan Sewa',
                'recipientName' => $tenant->name,
                'introMessage' => $introMessage,
                'items' => $items,
                'highlight' => $highlight,
                'highlightTone' => 'danger',
                'actionUrl' => $actionUrl,
                'actionLabel' => 'Lihat Kamar Lainnya',
                'footnote' => 'Terima kasih telah mengajukan sewa di KosHandayani.',
            ],
            whatsappMessage: $waMessage,
            context: [
                'user_id' => $tenant->id,
                'rental_application_id' => $application->id,
            ],
        );
    }

    public function notifyPaymentPaid(Payment $payment): void
    {
        $settings = NotificationSetting::current();
        if (! $settings->isEventEnabled(NotificationSetting::EVENT_PAYMENT_PAID)) {
            return;
        }

        $payment->loadMissing(['rentalApplication.user', 'rentalApplication.room.branch', 'roomOccupancy']);
        $application = $payment->rentalApplication;
        $tenant = $application?->user;
        if (! $tenant) {
            return;
        }

        $isRenewal = $payment->payment_category === Payment::CATEGORY_RENEWAL;
        $roomName = $application?->room?->room_name ?? 'Kamar';
        $branchName = $application?->room?->branch?->branch_name ?? 'KosHandayani';
        $amount = 'Rp '.number_format((int) $payment->gross_amount, 0, ',', '.');
        $periodEnd = $payment->period_end
            ? Carbon::parse($payment->period_end)->locale('id')->translatedFormat('d F Y')
            : ($payment->roomOccupancy?->end_date
                ? Carbon::parse($payment->roomOccupancy->end_date)->locale('id')->translatedFormat('d F Y')
                : '-');
        $actionUrl = $this->frontendUrl('/tenant/riwayat');
        $subject = $isRenewal
            ? 'Pembayaran Perpanjangan Sewa Berhasil'
            : 'Pembayaran Sewa Awal Berhasil';
        $introMessage = $isRenewal
            ? 'pembayaran perpanjangan sewa Anda telah lunas. Masa sewa kamar Anda berhasil diperpanjang.'
            : 'pembayaran sewa awal Anda telah lunas. Masa hunian kamar Anda kini sudah aktif.';
        $items = [
            ['label' => 'Nomor Pesanan', 'value' => (string) ($payment->order_id ?: '-')],
            ['label' => 'Total Dibayar', 'value' => $amount],
            ['label' => 'Kamar & Cabang', 'value' => "{$roomName} ({$branchName})"],
            ['label' => 'Aktif Hingga', 'value' => $periodEnd],
        ];
        $highlight = 'Kwitansi pembayaran dapat diunduh kapan saja melalui menu Riwayat di aplikasi KosHandayani.';
        $plainBody = $this->formatPlainText(
            recipientName: $tenant->name,
            intro: ucfirst($introMessage),
            items: $items,
            highlight: $highlight,
            actionLabel: 'Lihat Riwayat & Kwitansi',
            actionUrl: $actionUrl,
        );
        $waMessage = $this->formatWhatsAppMessage(
            heading: $isRenewal ? 'Perpanjangan Sewa Lunas' : 'Pembayaran Sewa Lunas',
            recipientName: $tenant->name,
            intro: ucfirst($introMessage),
            items: $items,
            highlight: $highlight,
            actionLabel: 'Unduh kwitansi',
            actionUrl: $actionUrl,
        );

        $this->dispatchParallel(
            settings: $settings,
            eventType: NotificationSetting::EVENT_PAYMENT_PAID,
            recipientEmail: $tenant->email,
            recipientPhone: $tenant->phone,
            recipientName: $tenant->name,
            subject: $subject,
            plainBody: $plainBody,
            emailDetails: [
                'title' => $subject,
                'preheader' => "Pembayaran {$amount} telah dikonfirmasi lunas.",
                'eyebrow' => $isRenewal ? 'Perpanjangan Sewa' : 'Pembayaran Lunas',
                'recipientName' => $tenant->name,
                'introMessage' => $introMessage,
                'items' => $items,
                'highlight' => $highlight,
                'highlightTone' => 'info',
                'actionUrl' => $actionUrl,
                'actionLabel' => 'Lihat Kwitansi',
                'footnote' => 'Terima kasih telah melakukan pembayaran tepat waktu di KosHandayani.',
            ],
            whatsappMessage: $waMessage,
            context: [
                'user_id' => $tenant->id,
                'room_occupancy_id' => $payment->room_occupancy_id ?? $application?->roomOccupancy?->id,
                'rental_application_id' => $payment->rental_application_id,
                'payment_id' => $payment->id,
            ],
        );
    }

    public function notifyNewApplicationToOwner(RentalApplication $application): void
    {
        $settings = NotificationSetting::current();
        if (! $settings->isEventEnabled(NotificationSetting::EVENT_NEW_APPLICATION_OWNER)) {
            return;
        }

        $application->loadMissing(['user', 'room.branch']);
        $owner = User::query()->where('role', 'owner')->orderBy('id')->first();
        $ownerEmail = $settings->owner_email ?: $owner?->email;
        $ownerPhone = $settings->owner_whatsapp ?: $owner?->phone;
        $ownerName = $owner?->name ?: 'Pemilik KosHandayani';

        if (! $ownerEmail && ! $ownerPhone) {
            return;
        }

        $tenantName = $application->user?->name ?? 'Calon Penyewa';
        $roomName = $application->room?->room_name ?? 'Kamar';
        $branchName = $application->room?->branch?->branch_name ?? 'KosHandayani';
        $moveInDate = $application->move_in_date
            ? Carbon::parse($application->move_in_date)->locale('id')->translatedFormat('d F Y')
            : '-';
        $actionUrl = $this->frontendUrl('/owner/rental-applications/'.$application->id);
        $subject = "Pengajuan Sewa Baru: {$tenantName} ({$roomName})";
        $introMessage = 'ada pengajuan sewa kamar baru yang menunggu peninjauan dokumen dan persetujuan Anda.';
        $items = [
            ['label' => 'Calon Penyewa', 'value' => $tenantName],
            ['label' => 'Kamar & Cabang', 'value' => "{$roomName} ({$branchName})"],
            ['label' => 'Rencana Masuk', 'value' => $moveInDate],
            ['label' => 'Durasi Sewa', 'value' => (string) ($application->duration ?: '-')],
        ];
        $highlight = 'Silakan tinjau kelengkapan dokumen KTP & KK lalu setujui atau tolak pengajuan ini melalui Dashboard Pemilik.';
        $plainBody = $this->formatPlainText(
            recipientName: $ownerName,
            intro: ucfirst($introMessage),
            items: $items,
            highlight: $highlight,
            actionLabel: 'Tinjau Pengajuan',
            actionUrl: $actionUrl,
        );
        $waMessage = $this->formatWhatsAppMessage(
            heading: 'Pengajuan Sewa Baru Masuk',
            recipientName: $ownerName,
            intro: ucfirst($introMessage),
            items: $items,
            highlight: $highlight,
            actionLabel: 'Tinjau di dashboard',
            actionUrl: $actionUrl,
        );

        $this->dispatchParallel(
            settings: $settings,
            eventType: NotificationSetting::EVENT_NEW_APPLICATION_OWNER,
            recipientEmail: $ownerEmail,
            recipientPhone: $ownerPhone,
            recipientName: $ownerName,
            subject: $subject,
            plainBody: $plainBody,
            emailDetails: [
                'title' => 'Pengajuan Sewa Baru Masuk',
                'preheader' => "{$tenantName} mengajukan sewa untuk {$roomName}.",
                'eyebrow' => 'Notifikasi Pemilik',
                'recipientName' => $ownerName,
                'introMessage' => $introMessage,
                'items' => $items,
                'highlight' => $highlight,
                'highlightTone' => 'warning',
                'actionUrl' => $actionUrl,
                'actionLabel' => 'Tinjau Pengajuan',
                'footnote' => 'Anda menerima pesan ini karena notifikasi pengajuan baru untuk pemilik sedang aktif.',
            ],
            whatsappMessage: $waMessage,
            context: [
                'user_id' => $owner?->id,
                'rental_application_id' => $application->id,
            ],
        );
    }

    public function sendTestWhatsApp(string $phone, ?string $customMessage = null, ?User $actor = null): NotificationLog
    {
        $timestamp = now()->timezone('Asia/Jakarta')->format('d/m/Y H:i');
        $message = trim((string) $customMessage) !== ''
            ? trim((string) $customMessage)
            : "*[KosHandayani - Pesan Tes]*\n\nHalo! Ini adalah pesan pengujian dari integrasi WhatsApp Gateway KosHandayani pada {$timestamp} WIB.\n\nJika pesan ini diterima, saluran notifikasi WhatsApp sudah aktif dan siap digunakan.";

        return $this->sendWhatsAppChannel(
            eventType: NotificationSetting::EVENT_TEST_MESSAGE,
            recipientPhone: $phone,
            recipientName: $actor?->name ?: 'Pengujian Owner',
            subject: 'Pesan Tes WhatsApp',
            message: $message,
            payload: ['test' => true],
            context: ['user_id' => $actor?->id],
        );
    }

    public function retryLog(NotificationLog $log): NotificationLog
    {
        $log->attempts = ((int) $log->attempts) + 1;

        if ($log->channel === NotificationLog::CHANNEL_WHATSAPP) {
            $result = $this->whatsapp->sendMessage($log->recipient, $log->message);

            if ($result['success']) {
                $log->status = NotificationLog::STATUS_SENT;
                $log->error_message = null;
                $log->external_id = $result['message_id'];
                $log->sent_at = now();
            } else {
                $log->status = NotificationLog::STATUS_FAILED;
                $log->error_message = $result['error'];
            }

            $log->save();
            $this->syncRetriedLeaseReminder($log);

            return $log->fresh();
        }

        if ($log->channel === NotificationLog::CHANNEL_EMAIL) {
            try {
                $payload = is_array($log->payload) ? $log->payload : [];
                $mailClass = $payload['mail_class'] ?? SystemNotificationMail::class;
                $details = is_array($payload['details'] ?? null) ? $payload['details'] : [];
                $subject = $log->subject ?: 'Notifikasi KosHandayani';

                $mailable = $mailClass === LeaseReminderMail::class
                    ? new LeaseReminderMail($subject, $log->message, $details)
                    : new SystemNotificationMail($subject, $log->message, $details);

                Mail::to($log->recipient)->send($mailable);

                $log->status = NotificationLog::STATUS_SENT;
                $log->error_message = null;
                $log->sent_at = now();
            } catch (Throwable $exception) {
                $log->status = NotificationLog::STATUS_FAILED;
                $log->error_message = $exception->getMessage();
            }

            $log->save();
            $this->syncRetriedLeaseReminder($log);

            return $log->fresh();
        }

        return $log;
    }

    /**
     * @param  array<string, mixed>  $emailDetails
     * @param  array<string, mixed>  $context
     */
    private function dispatchParallel(
        NotificationSetting $settings,
        string $eventType,
        ?string $recipientEmail,
        ?string $recipientPhone,
        ?string $recipientName,
        string $subject,
        string $plainBody,
        array $emailDetails,
        string $whatsappMessage,
        array $context = [],
    ): void {
        if ($settings->email_enabled && filled($recipientEmail)) {
            $this->sendEmailChannel(
                eventType: $eventType,
                recipientEmail: (string) $recipientEmail,
                recipientName: $recipientName,
                subject: $subject,
                body: $plainBody,
                mailClass: SystemNotificationMail::class,
                details: $emailDetails,
                context: $context,
            );
        }

        if ($settings->whatsapp_enabled && $this->whatsapp->isEnabled() && filled($recipientPhone)) {
            $this->sendWhatsAppChannel(
                eventType: $eventType,
                recipientPhone: (string) $recipientPhone,
                recipientName: $recipientName,
                subject: $subject,
                message: $whatsappMessage,
                payload: [],
                context: $context,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  array<string, mixed>  $context
     */
    private function sendEmailChannel(
        string $eventType,
        string $recipientEmail,
        ?string $recipientName,
        string $subject,
        string $body,
        string $mailClass,
        array $details,
        array $context = [],
    ): NotificationLog {
        $status = NotificationLog::STATUS_SENT;
        $errorMessage = null;
        $sentAt = now();

        try {
            $mailable = $mailClass === LeaseReminderMail::class
                ? new LeaseReminderMail($subject, $body, $details)
                : new SystemNotificationMail($subject, $body, $details);

            Mail::to($recipientEmail)->send($mailable);
        } catch (Throwable $exception) {
            $status = NotificationLog::STATUS_FAILED;
            $errorMessage = $exception->getMessage();
            $sentAt = null;

            Log::error('Email notification dispatch failed', [
                'event_type' => $eventType,
                'recipient' => $recipientEmail,
                'message' => $exception->getMessage(),
            ]);
        }

        return $this->storeLog([
            'user_id' => $context['user_id'] ?? null,
            'room_occupancy_id' => $context['room_occupancy_id'] ?? null,
            'rental_application_id' => $context['rental_application_id'] ?? null,
            'payment_id' => $context['payment_id'] ?? null,
            'event_type' => $eventType,
            'channel' => NotificationLog::CHANNEL_EMAIL,
            'recipient' => $recipientEmail,
            'recipient_name' => $recipientName,
            'subject' => $subject,
            'message' => $body,
            'payload' => [
                'mail_class' => $mailClass,
                'details' => $details,
            ],
            'status' => $status,
            'error_message' => $errorMessage,
            'sent_at' => $sentAt,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $context
     */
    private function sendWhatsAppChannel(
        string $eventType,
        string $recipientPhone,
        ?string $recipientName,
        string $subject,
        string $message,
        array $payload = [],
        array $context = [],
    ): NotificationLog {
        $result = $this->whatsapp->sendMessage($recipientPhone, $message);
        $isSuccess = (bool) $result['success'];

        if (! $isSuccess) {
            Log::warning('WhatsApp notification dispatch failed', [
                'event_type' => $eventType,
                'recipient' => $result['to'],
                'error' => $result['error'],
            ]);
        }

        return $this->storeLog([
            'user_id' => $context['user_id'] ?? null,
            'room_occupancy_id' => $context['room_occupancy_id'] ?? null,
            'rental_application_id' => $context['rental_application_id'] ?? null,
            'payment_id' => $context['payment_id'] ?? null,
            'event_type' => $eventType,
            'channel' => NotificationLog::CHANNEL_WHATSAPP,
            'recipient' => $result['to'],
            'recipient_name' => $recipientName,
            'subject' => $subject,
            'message' => $message,
            'payload' => $payload,
            'status' => $isSuccess ? NotificationLog::STATUS_SENT : NotificationLog::STATUS_FAILED,
            'error_message' => $result['error'],
            'external_id' => $result['message_id'],
            'sent_at' => $isSuccess ? now() : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function storeLog(array $attributes): NotificationLog
    {
        if (! Schema::hasTable('notification_logs')) {
            return new NotificationLog($attributes);
        }

        return NotificationLog::query()->create($attributes);
    }

    private function recordLeaseReminder(RoomOccupancy $occupancy, string $reminderType, string $channel): void
    {
        if (! Schema::hasTable('lease_reminders')) {
            return;
        }

        LeaseReminder::query()->firstOrCreate(
            [
                'room_occupancy_id' => $occupancy->id,
                'reminder_type' => $reminderType,
                'channel' => $channel,
            ],
            [
                'user_id' => $occupancy->user_id,
                'sent_at' => now(),
            ],
        );
    }

    private function syncRetriedLeaseReminder(NotificationLog $log): void
    {
        if (
            $log->status !== NotificationLog::STATUS_SENT
            || $log->event_type !== NotificationSetting::EVENT_LEASE_REMINDER
            || ! $log->room_occupancy_id
        ) {
            return;
        }

        $payload = is_array($log->payload) ? $log->payload : [];
        $reminderType = $payload['reminder_type'] ?? ($payload['details']['reminder_type'] ?? null);

        if (! is_string($reminderType) || $reminderType === '') {
            return;
        }

        if (! Schema::hasTable('lease_reminders')) {
            return;
        }

        LeaseReminder::query()->firstOrCreate(
            [
                'room_occupancy_id' => $log->room_occupancy_id,
                'reminder_type' => $reminderType,
                'channel' => $log->channel,
            ],
            [
                'user_id' => $log->user_id ?? $log->roomOccupancy?->user_id,
                'sent_at' => $log->sent_at ?? now(),
            ],
        );
    }

    private function frontendUrl(string $path): string
    {
        return rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/').$path;
    }

    /**
     * @param  array<int, array{label: string, value: string}>  $items
     */
    private function formatPlainText(
        string $recipientName,
        string $intro,
        array $items,
        string $highlight,
        string $actionLabel,
        string $actionUrl,
    ): string {
        $lines = [
            "Halo {$recipientName},",
            '',
            $intro,
            '',
        ];

        foreach ($items as $item) {
            $lines[] = "{$item['label']}: {$item['value']}";
        }

        $lines[] = '';
        $lines[] = $highlight;
        $lines[] = '';
        $lines[] = "{$actionLabel}: {$actionUrl}";
        $lines[] = '';
        $lines[] = 'KosHandayani';

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, array{label: string, value: string}>  $items
     */
    private function formatWhatsAppMessage(
        string $heading,
        string $recipientName,
        string $intro,
        array $items,
        string $highlight,
        string $actionLabel,
        string $actionUrl,
    ): string {
        $lines = [
            "*[KosHandayani - {$heading}]*",
            '',
            "Halo *{$recipientName}*,",
            $intro,
            '',
        ];

        foreach ($items as $item) {
            $lines[] = "• {$item['label']}: *{$item['value']}*";
        }

        $lines[] = '';
        $lines[] = $highlight;
        $lines[] = '';
        $lines[] = "{$actionLabel}: {$actionUrl}";

        return implode("\n", $lines);
    }
}
