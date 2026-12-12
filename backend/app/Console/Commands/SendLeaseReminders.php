<?php

namespace App\Console\Commands;

use App\Models\LeaseReminder;
use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\RoomOccupancy;
use App\Services\NotificationDispatcherService;
use App\Services\WhatsAppGatewayService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SendLeaseReminders extends Command
{
    protected $signature = 'lease:send-reminders';

    protected $description = 'Send email and WhatsApp reminders for active room occupancy lease end dates.';

    public function __construct(
        private readonly NotificationDispatcherService $dispatcher,
        private readonly WhatsAppGatewayService $whatsapp,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if (! Schema::hasTable('lease_reminders')) {
            $this->warn('Table lease_reminders does not exist.');
            Log::warning('Lease reminder command skipped because lease_reminders table does not exist');

            return self::FAILURE;
        }

        $settings = NotificationSetting::current();

        if (! $settings->notify_lease_reminder) {
            $this->info('Lease reminders skipped because notify_lease_reminder is disabled.');

            return self::SUCCESS;
        }

        $today = Carbon::today();
        $emailSentCount = 0;
        $waSentCount = 0;
        $skippedCount = 0;
        $failedCount = 0;
        $delayMs = app()->runningUnitTests() ? 0 : max(0, (int) $settings->reminder_send_delay_ms);

        RoomOccupancy::with(['user', 'room.branch', 'rentalApplication'])
            ->where('status', 'active')
            ->whereNotNull('end_date')
            ->orderBy('end_date')
            ->chunkById(100, function ($occupancies) use (
                $today,
                $settings,
                $delayMs,
                &$emailSentCount,
                &$waSentCount,
                &$skippedCount,
                &$failedCount
            ): void {
                foreach ($occupancies as $occupancy) {
                    $reminderType = $this->determineReminderType($occupancy, $today);

                    if (! $reminderType) {
                        $skippedCount++;

                        continue;
                    }

                    $shouldSendEmail = (bool) $settings->email_enabled
                        && filled($occupancy->user?->email)
                        && ! $this->alreadySent($occupancy->id, $reminderType, NotificationLog::CHANNEL_EMAIL);

                    $shouldSendWhatsApp = (bool) $settings->whatsapp_enabled
                        && $this->whatsapp->isEnabled()
                        && filled($occupancy->user?->phone)
                        && ! $this->alreadySent($occupancy->id, $reminderType, NotificationLog::CHANNEL_WHATSAPP);

                    if (! $shouldSendEmail && ! $shouldSendWhatsApp) {
                        $skippedCount++;

                        continue;
                    }

                    $payload = $this->buildReminderPayload($occupancy, $reminderType, $today);
                    $dispatchResult = $this->dispatcher->dispatchLeaseReminder(
                        occupancy: $occupancy,
                        reminderType: $reminderType,
                        subject: $payload['subject'],
                        plainBody: $payload['body'],
                        emailDetails: $payload['emailDetails'],
                        whatsappMessage: $payload['whatsappMessage'],
                        sendEmail: $shouldSendEmail,
                        sendWhatsApp: $shouldSendWhatsApp,
                    );

                    if ($dispatchResult['email'] === 'sent') {
                        $emailSentCount++;
                    } elseif ($dispatchResult['email'] === 'failed') {
                        $failedCount++;
                    }

                    if ($dispatchResult['whatsapp'] === 'sent') {
                        $waSentCount++;
                        if ($delayMs > 0) {
                            usleep($delayMs * 1000);
                        }
                    } elseif ($dispatchResult['whatsapp'] === 'failed') {
                        $failedCount++;
                    }
                }
            });

        $totalSent = $emailSentCount + $waSentCount;
        $this->info("Lease reminders sent: {$totalSent} (Email: {$emailSentCount}, WhatsApp: {$waSentCount}). Skipped: {$skippedCount}. Failed: {$failedCount}.");

        // Parallel delivery: if at least one channel succeeded, don't fail the entire command solely because another channel is offline.
        if ($failedCount > 0 && $totalSent === 0) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function determineReminderType(RoomOccupancy $occupancy, Carbon $today): ?string
    {
        if (! $occupancy->end_date) {
            return null;
        }

        $daysLeft = (int) $today->diffInDays($occupancy->end_date->copy()->startOfDay(), false);

        if ($daysLeft < 0) {
            return 'OVERDUE_D'.abs($daysLeft);
        }

        $durationMonths = $this->getDurationInMonths((string) $occupancy->rentalApplication?->duration);
        $allowedReminderDays = $durationMonths === 1
            ? [7, 1, 0]
            : [30, 7, 1, 0];

        if (! in_array($daysLeft, $allowedReminderDays, true)) {
            return null;
        }

        return 'H-'.$daysLeft;
    }

    private function alreadySent(int $roomOccupancyId, string $reminderType, string $channel): bool
    {
        return LeaseReminder::query()
            ->where('room_occupancy_id', $roomOccupancyId)
            ->where('reminder_type', $reminderType)
            ->where('channel', $channel)
            ->exists();
    }

    /**
     * @return array{subject: string, body: string, emailDetails: array<string, mixed>, whatsappMessage: string}
     */
    private function buildReminderPayload(RoomOccupancy $occupancy, string $reminderType, Carbon $today): array
    {
        $user = $occupancy->user;
        $locale = 'id';
        $isOverdue = str_starts_with($reminderType, 'OVERDUE');
        $endDate = $occupancy->end_date?->copy()->locale($locale);
        $daysDiff = $endDate ? (int) $today->diffInDays($endDate->copy()->startOfDay(), false) : 0;
        $daysLeft = max(0, $daysDiff);
        $overdueDays = $isOverdue ? abs($daysDiff) : null;
        $tenantName = $user?->name ?? 'Penyewa';
        $roomName = $occupancy->room?->room_name ?? 'Kamar';
        $branchName = $occupancy->room?->branch?->branch_name
            ?? $occupancy->room?->branch
            ?? 'Cabang KosHandayani';
        $formattedEndDate = $endDate?->translatedFormat('d F Y') ?? '-';
        $subject = $this->resolveReminderSubject($reminderType);
        $reminderMessage = $this->resolveReminderMessage($reminderType, $daysLeft, $overdueDays);
        $actionUrl = $this->leaseActionUrl($occupancy);
        $body = $this->buildPlainTextBody(
            tenantName: $tenantName,
            roomName: $roomName,
            branchName: $branchName,
            endDate: $formattedEndDate,
            reminderMessage: $reminderMessage,
            actionUrl: $actionUrl,
            daysLeft: $daysLeft,
            overdueDays: $overdueDays,
        );
        $whatsappMessage = $this->buildWhatsAppBody(
            tenantName: $tenantName,
            roomName: $roomName,
            branchName: $branchName,
            endDate: $formattedEndDate,
            reminderMessage: $reminderMessage,
            actionUrl: $actionUrl,
            daysLeft: $daysLeft,
            overdueDays: $overdueDays,
            isOverdue: $isOverdue,
        );

        return [
            'subject' => $subject,
            'body' => $body,
            'emailDetails' => [
                'title' => $subject,
                'preheader' => $reminderMessage,
                'eyebrow' => $isOverdue ? 'Masa Sewa Berakhir' : 'Pengingat Sewa',
                'tenantName' => $tenantName,
                'roomName' => $roomName,
                'branchName' => $branchName,
                'endDate' => $formattedEndDate,
                'daysLeft' => $isOverdue ? null : $daysLeft,
                'overdueDays' => $overdueDays,
                'actionUrl' => $actionUrl,
                'reminderMessage' => $reminderMessage,
                'tone' => $isOverdue ? 'overdue' : 'upcoming',
            ],
            'whatsappMessage' => $whatsappMessage,
        ];
    }

    private function getDurationInMonths(string $duration): int
    {
        preg_match('/\d+/', $duration, $matches);

        return max(1, (int) ($matches[0] ?? 1));
    }

    private function resolveReminderSubject(string $reminderType): string
    {
        if ($reminderType === 'H-0') {
            return 'Masa Sewa Anda Berakhir Hari Ini';
        }

        if (str_starts_with($reminderType, 'OVERDUE')) {
            return 'Masa Sewa Telah Berakhir';
        }

        return 'Pengingat Masa Sewa Akan Berakhir';
    }

    private function resolveReminderMessage(string $reminderType, int $daysLeft, ?int $overdueDays): string
    {
        if ($reminderType === 'H-0') {
            return 'masa sewa Anda berakhir hari ini. Silakan lakukan perpanjangan jika ingin tetap menempati kamar.';
        }

        if ($overdueDays !== null) {
            return 'masa sewa Anda telah berakhir. Silakan lakukan perpanjangan atau hubungi pengelola.';
        }

        return "masa sewa Anda akan berakhir dalam {$daysLeft} hari.";
    }

    private function leaseActionUrl(RoomOccupancy $occupancy): string
    {
        return rtrim((string) config('app.frontend_url'), '/').'/tenant/perpanjang-sewa';
    }

    private function buildPlainTextBody(
        string $tenantName,
        string $roomName,
        string $branchName,
        string $endDate,
        string $reminderMessage,
        string $actionUrl,
        int $daysLeft,
        ?int $overdueDays,
    ): string {
        $lines = [
            "Halo {$tenantName},",
            '',
            ucfirst($reminderMessage),
            '',
            "Nama kamar: {$roomName}",
            "Cabang: {$branchName}",
            "Tanggal berakhir: {$endDate}",
        ];

        if ($overdueDays !== null) {
            $lines[] = "Keterlambatan: {$overdueDays} hari";
        } else {
            $lines[] = "Sisa waktu: {$daysLeft} hari";
        }

        $lines[] = '';
        $lines[] = "Perpanjang sewa: {$actionUrl}";
        $lines[] = '';
        $lines[] = 'KosHandayani';

        return implode("\n", $lines);
    }

    private function buildWhatsAppBody(
        string $tenantName,
        string $roomName,
        string $branchName,
        string $endDate,
        string $reminderMessage,
        string $actionUrl,
        int $daysLeft,
        ?int $overdueDays,
        bool $isOverdue,
    ): string {
        $heading = $isOverdue ? 'Masa Sewa Berakhir' : 'Pengingat Jatuh Tempo Sewa';
        $statusLine = $overdueDays !== null
            ? "• Keterlambatan: *{$overdueDays} hari*"
            : "• Sisa waktu: *{$daysLeft} hari*";

        return implode("\n", [
            "*[KosHandayani - {$heading}]*",
            '',
            "Halo *{$tenantName}*,",
            ucfirst($reminderMessage),
            '',
            "• Kamar: *{$roomName}*",
            "• Cabang: *{$branchName}*",
            "• Tanggal berakhir: *{$endDate}*",
            $statusLine,
            '',
            "Perpanjang sewa online: {$actionUrl}",
        ]);
    }
}
