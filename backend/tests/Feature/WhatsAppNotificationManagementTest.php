<?php

namespace Tests\Feature;

use App\Mail\LeaseReminderMail;
use App\Mail\SystemNotificationMail;
use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\Payment;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\RoomOccupancy;
use App\Models\User;
use App\Services\NotificationDispatcherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WhatsAppNotificationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.url' => 'http://127.0.0.1:3001',
            'services.whatsapp.api_key' => 'test-secret-key',
            'services.whatsapp.timeout' => 5,
        ]);

        Carbon::setTestNow('2026-06-01 08:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_lease_reminder_sends_parallel_email_and_whatsapp_with_idempotency(): void
    {
        Mail::fake();
        Http::fake([
            'http://127.0.0.1:3001/send-message' => Http::response([
                'success' => true,
                'data' => [
                    'message_id' => 'wa-msg-001',
                    'to' => '6281234567890',
                ],
            ], 200),
        ]);

        $occupancy = $this->createOccupancy(7, '1 Bulan', '081234567890');

        $this->artisan('lease:send-reminders')->assertExitCode(0);
        // Running a second time must not send duplicate email or WhatsApp
        $this->artisan('lease:send-reminders')->assertExitCode(0);

        Mail::assertSent(LeaseReminderMail::class, 1);
        Http::assertSentCount(1);

        $this->assertDatabaseHas('lease_reminders', [
            'room_occupancy_id' => $occupancy->id,
            'channel' => 'email',
            'reminder_type' => 'H-7',
        ]);
        $this->assertDatabaseHas('lease_reminders', [
            'room_occupancy_id' => $occupancy->id,
            'channel' => 'whatsapp',
            'reminder_type' => 'H-7',
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'room_occupancy_id' => $occupancy->id,
            'event_type' => NotificationSetting::EVENT_LEASE_REMINDER,
            'channel' => 'whatsapp',
            'recipient' => '6281234567890',
            'status' => 'sent',
            'external_id' => 'wa-msg-001',
        ]);
    }

    public function test_email_succeeds_even_when_whatsapp_fails_and_owner_can_retry_log(): void
    {
        Mail::fake();
        Http::fake([
            'http://127.0.0.1:3001/send-message' => Http::sequence()
                ->push(['success' => false, 'message' => 'WhatsApp belum terhubung'], 503)
                ->push([
                    'success' => true,
                    'data' => [
                        'message_id' => 'wa-msg-retry-01',
                        'to' => '6281299998888',
                    ],
                ], 200),
        ]);

        $owner = User::factory()->create(['role' => 'owner', 'email' => 'owner@example.com']);
        $occupancy = $this->createOccupancy(1, '3 Bulan', '081299998888');

        $this->artisan('lease:send-reminders')->assertExitCode(0);

        Mail::assertSent(LeaseReminderMail::class, 1);

        $failedLog = NotificationLog::query()
            ->where('channel', 'whatsapp')
            ->where('status', 'failed')
            ->firstOrFail();

        $this->assertSame('6281299998888', $failedLog->recipient);
        $this->assertDatabaseMissing('lease_reminders', [
            'room_occupancy_id' => $occupancy->id,
            'channel' => 'whatsapp',
            'reminder_type' => 'H-1',
        ]);

        Sanctum::actingAs($owner);

        $response = $this->postJson("/api/owner/notifications/logs/{$failedLog->id}/retry");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'sent')
            ->assertJsonPath('data.attempts', 2);

        $this->assertDatabaseHas('lease_reminders', [
            'room_occupancy_id' => $occupancy->id,
            'channel' => 'whatsapp',
            'reminder_type' => 'H-1',
        ]);
    }

    public function test_application_decision_and_payment_paid_dispatch_parallel_notifications(): void
    {
        Mail::fake();
        Http::fake([
            'http://127.0.0.1:3001/send-message' => Http::response([
                'success' => true,
                'data' => [
                    'message_id' => 'wa-event-01',
                    'to' => '6281355556666',
                ],
            ], 200),
        ]);

        $owner = User::factory()->create([
            'role' => 'owner',
            'email' => 'owner@example.com',
            'phone' => '081122334455',
        ]);
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'name' => 'Siti Penyewa',
            'email' => 'siti@example.com',
            'phone' => '081355556666',
        ]);
        $room = Room::create([
            'room_name' => 'Kamar Melati 01',
            'branch' => 'Cabang Utama',
            'gender_type' => 'female',
            'room_status' => 'available',
            'price' => 850000,
            'max_guest' => 1,
            'is_available' => true,
        ]);
        $application = RentalApplication::create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'move_in_date' => '2026-06-05',
            'duration' => '3 Bulan',
            'status' => 'pending',
            'payment_status' => 'pending',
        ]);

        Sanctum::actingAs($owner);

        $this->putJson("/api/owner/rental-applications/{$application->id}", [
            'status' => 'approved',
            'owner_notes' => 'Dokumen valid, silakan lanjutkan pembayaran.',
        ])->assertOk();

        Mail::assertSent(SystemNotificationMail::class, 1);
        $this->assertDatabaseHas('notification_logs', [
            'event_type' => NotificationSetting::EVENT_APPLICATION_APPROVED,
            'channel' => 'whatsapp',
            'recipient' => '6281355556666',
            'status' => 'sent',
        ]);

        $payment = Payment::create([
            'rental_application_id' => $application->id,
            'payment_category' => Payment::CATEGORY_INITIAL_RENT,
            'order_id' => 'KH-TEST-001',
            'subtotal_amount' => 2550000,
            'discount_amount' => 100000,
            'duration_months' => 3,
            'monthly_price' => 850000,
            'period_start' => '2026-06-05',
            'period_end' => '2026-09-05',
            'gross_amount' => 2450000,
            'transaction_status' => 'settlement',
            'paid_at' => now(),
        ]);

        app(NotificationDispatcherService::class)->notifyPaymentPaid($payment);

        $this->assertDatabaseHas('notification_logs', [
            'event_type' => NotificationSetting::EVENT_PAYMENT_PAID,
            'channel' => 'email',
            'recipient' => 'siti@example.com',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'event_type' => NotificationSetting::EVENT_PAYMENT_PAID,
            'channel' => 'whatsapp',
            'recipient' => '6281355556666',
            'status' => 'sent',
        ]);
    }

    public function test_owner_can_manage_notification_settings_test_whatsapp_and_filter_logs(): void
    {
        Http::fake([
            'http://127.0.0.1:3001/status' => Http::response([
                'success' => true,
                'data' => [
                    'status' => 'ready',
                    'connected' => true,
                    'qr_data_url' => null,
                    'connected_user' => [
                        'pushname' => 'Admin KosHandayani',
                        'number' => '628111222333',
                    ],
                ],
            ], 200),
            'http://127.0.0.1:3001/send-message' => Http::response([
                'success' => true,
                'data' => [
                    'message_id' => 'wa-test-999',
                    'to' => '6281234567890',
                ],
            ], 200),
        ]);

        $owner = User::factory()->create(['role' => 'owner', 'email' => 'owner@example.com']);
        $tenant = User::factory()->create(['role' => 'tenant', 'email' => 'tenant@example.com']);

        Sanctum::actingAs($tenant);
        $this->getJson('/api/owner/notifications/overview')->assertForbidden();

        Sanctum::actingAs($owner);

        $this->getJson('/api/owner/notifications/overview')
            ->assertOk()
            ->assertJsonPath('data.whatsapp.connected', true)
            ->assertJsonPath('data.whatsapp.connected_user.pushname', 'Admin KosHandayani');

        $this->putJson('/api/owner/notifications/settings', [
            'email_enabled' => true,
            'whatsapp_enabled' => true,
            'owner_whatsapp' => '081234567890',
            'owner_email' => 'owner@example.com',
            'notify_lease_reminder' => true,
            'notify_application_approved' => true,
            'notify_application_rejected' => false,
            'notify_payment_paid' => true,
            'notify_new_application_owner' => true,
            'reminder_send_delay_ms' => 1000,
        ])->assertOk()
            ->assertJsonPath('data.notify_application_rejected', false)
            ->assertJsonPath('data.owner_whatsapp', '081234567890');

        $this->postJson('/api/owner/notifications/whatsapp/test', [
            'phone' => '081234567890',
            'message' => 'Tes koneksi WA KosHandayani',
        ])->assertOk()
            ->assertJsonPath('data.channel', 'whatsapp')
            ->assertJsonPath('data.status', 'sent');

        $this->getJson('/api/owner/notifications/logs?channel=whatsapp&status=sent')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    private function createOccupancy(int $daysLeft, string $duration, string $phone): RoomOccupancy
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'name' => 'Budi Penyewa',
            'email' => 'budi-'.abs($daysLeft).'@example.com',
            'phone' => $phone,
        ]);
        $room = Room::create([
            'room_name' => 'Kamar Kenanga',
            'branch' => 'Cabang Utama',
            'gender_type' => 'mixed',
            'room_status' => 'occupied',
            'price' => 600000,
            'max_guest' => 1,
            'is_available' => false,
        ]);
        $application = RentalApplication::create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'move_in_date' => '2026-03-01',
            'duration' => $duration,
            'status' => 'approved',
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        return RoomOccupancy::create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_application_id' => $application->id,
            'start_date' => '2026-03-01',
            'end_date' => Carbon::today()->addDays($daysLeft)->toDateString(),
            'status' => 'active',
        ]);
    }
}
