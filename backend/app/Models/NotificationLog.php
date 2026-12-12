<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationLog extends Model
{
    public const CHANNEL_EMAIL = 'email';

    public const CHANNEL_WHATSAPP = 'whatsapp';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'user_id',
        'room_occupancy_id',
        'rental_application_id',
        'payment_id',
        'event_type',
        'channel',
        'recipient',
        'recipient_name',
        'subject',
        'message',
        'payload',
        'status',
        'error_message',
        'external_id',
        'attempts',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roomOccupancy(): BelongsTo
    {
        return $this->belongsTo(RoomOccupancy::class);
    }

    public function rentalApplication(): BelongsTo
    {
        return $this->belongsTo(RentalApplication::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'room_occupancy_id' => $this->room_occupancy_id,
            'rental_application_id' => $this->rental_application_id,
            'payment_id' => $this->payment_id,
            'event_type' => $this->event_type,
            'event_label' => self::eventLabel($this->event_type),
            'channel' => $this->channel,
            'recipient' => $this->recipient,
            'recipient_name' => $this->recipient_name,
            'subject' => $this->subject,
            'message' => $this->message,
            'status' => $this->status,
            'error_message' => $this->error_message,
            'external_id' => $this->external_id,
            'attempts' => (int) $this->attempts,
            'can_retry' => $this->status === self::STATUS_FAILED,
            'sent_at' => optional($this->sent_at)->toIso8601String(),
            'created_at' => optional($this->created_at)->toIso8601String(),
            'updated_at' => optional($this->updated_at)->toIso8601String(),
        ];
    }

    public static function eventLabel(string $eventType): string
    {
        return match ($eventType) {
            NotificationSetting::EVENT_LEASE_REMINDER => 'Pengingat Jatuh Tempo',
            NotificationSetting::EVENT_APPLICATION_APPROVED => 'Pengajuan Disetujui',
            NotificationSetting::EVENT_APPLICATION_REJECTED => 'Pengajuan Ditolak',
            NotificationSetting::EVENT_PAYMENT_PAID => 'Pembayaran Lunas',
            NotificationSetting::EVENT_NEW_APPLICATION_OWNER => 'Pengajuan Baru (Owner)',
            NotificationSetting::EVENT_TEST_MESSAGE => 'Pesan Tes',
            default => $eventType,
        };
    }
}
