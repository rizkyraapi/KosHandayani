<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class NotificationSetting extends Model
{
    public const EVENT_LEASE_REMINDER = 'lease_reminder';

    public const EVENT_APPLICATION_APPROVED = 'application_approved';

    public const EVENT_APPLICATION_REJECTED = 'application_rejected';

    public const EVENT_PAYMENT_PAID = 'payment_paid';

    public const EVENT_NEW_APPLICATION_OWNER = 'new_application_owner';

    public const EVENT_TEST_MESSAGE = 'test_message';

    protected $fillable = [
        'email_enabled',
        'whatsapp_enabled',
        'owner_whatsapp',
        'owner_email',
        'notify_lease_reminder',
        'notify_application_approved',
        'notify_application_rejected',
        'notify_payment_paid',
        'notify_new_application_owner',
        'reminder_send_delay_ms',
    ];

    protected function casts(): array
    {
        return [
            'email_enabled' => 'boolean',
            'whatsapp_enabled' => 'boolean',
            'notify_lease_reminder' => 'boolean',
            'notify_application_approved' => 'boolean',
            'notify_application_rejected' => 'boolean',
            'notify_payment_paid' => 'boolean',
            'notify_new_application_owner' => 'boolean',
            'reminder_send_delay_ms' => 'integer',
        ];
    }

    public static function current(): self
    {
        $defaults = [
            'email_enabled' => true,
            'whatsapp_enabled' => (bool) config('services.whatsapp.enabled', true),
            'owner_whatsapp' => null,
            'owner_email' => null,
            'notify_lease_reminder' => true,
            'notify_application_approved' => true,
            'notify_application_rejected' => true,
            'notify_payment_paid' => true,
            'notify_new_application_owner' => true,
            'reminder_send_delay_ms' => 1500,
        ];

        if (! Schema::hasTable('notification_settings')) {
            return new self($defaults);
        }

        $setting = self::query()->first();

        if (! $setting) {
            $owner = User::query()->where('role', 'owner')->orderBy('id')->first();
            $defaults['owner_whatsapp'] = $owner?->phone;
            $defaults['owner_email'] = $owner?->email;
            $setting = self::query()->create($defaults);
        }

        return $setting;
    }

    public function isEventEnabled(string $eventType): bool
    {
        return match ($eventType) {
            self::EVENT_LEASE_REMINDER => (bool) $this->notify_lease_reminder,
            self::EVENT_APPLICATION_APPROVED => (bool) $this->notify_application_approved,
            self::EVENT_APPLICATION_REJECTED => (bool) $this->notify_application_rejected,
            self::EVENT_PAYMENT_PAID => (bool) $this->notify_payment_paid,
            self::EVENT_NEW_APPLICATION_OWNER => (bool) $this->notify_new_application_owner,
            self::EVENT_TEST_MESSAGE => true,
            default => true,
        };
    }

    public function toSettingsArray(): array
    {
        return [
            'email_enabled' => (bool) $this->email_enabled,
            'whatsapp_enabled' => (bool) $this->whatsapp_enabled,
            'owner_whatsapp' => $this->owner_whatsapp,
            'owner_email' => $this->owner_email,
            'notify_lease_reminder' => (bool) $this->notify_lease_reminder,
            'notify_application_approved' => (bool) $this->notify_application_approved,
            'notify_application_rejected' => (bool) $this->notify_application_rejected,
            'notify_payment_paid' => (bool) $this->notify_payment_paid,
            'notify_new_application_owner' => (bool) $this->notify_new_application_owner,
            'reminder_send_delay_ms' => (int) ($this->reminder_send_delay_ms ?? 1500),
            'updated_at' => optional($this->updated_at)->toIso8601String(),
        ];
    }
}
