<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_upload_profile_photo(): void
    {
        Storage::fake('public');
        $photoPath = tempnam(sys_get_temp_dir(), 'profile-photo-');

        file_put_contents(
            $photoPath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=')
        );

        $user = User::factory()->create([
            'role' => 'tenant',
            'phone' => null,
            'job' => null,
            'address' => null,
            'profile_photo' => null,
        ]);

        $response = $this
            ->actingAs($user)
            ->post('/api/profile', [
                '_method' => 'PUT',
                'full_name' => 'Tenant Test',
                'whatsapp' => '08123456789',
                'gender' => 'male',
                'pekerjaan' => 'Mahasiswa',
                'address' => 'Jl. Test',
                'profile_photo' => new UploadedFile($photoPath, 'avatar.png', 'image/png', null, true),
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.full_name', 'Tenant Test')
            ->assertJsonPath('data.gender', 'male')
            ->assertJsonPath('data.profile_photo_url', fn ($url) => is_string($url) && str_contains($url, '/storage/profile_photos/'));

        $user->refresh();

        $this->assertNotNull($user->profile_photo);
        $this->assertSame('male', $user->gender);
        Storage::disk('public')->assertExists($user->profile_photo);
    }

    public function test_tenant_can_update_email_and_triggers_reverification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => 'tenant',
            'email' => 'typo-email@example.com',
            'email_verified_at' => now(),
            'phone' => '081234567890',
            'job' => 'Mahasiswa',
            'address' => 'Jl. Mawar',
        ]);

        $response = $this
            ->actingAs($user)
            ->post('/api/profile', [
                '_method' => 'PUT',
                'full_name' => 'Rizky Tenant',
                'email' => 'correct-email@example.com',
                'whatsapp' => '081234567890',
                'gender' => 'female',
                'pekerjaan' => 'Mahasiswa',
                'address' => 'Jl. Mawar',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('email_changed', true)
            ->assertJsonPath('data.email', 'correct-email@example.com')
            ->assertJsonPath('data.email_verified', false)
            ->assertJsonPath('data.gender', 'female');

        $user->refresh();
        $this->assertSame('correct-email@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_tenant_cannot_change_email_to_existing_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create([
            'role' => 'tenant',
            'email' => 'mine@example.com',
        ]);

        $this
            ->actingAs($user)
            ->postJson('/api/profile', [
                '_method' => 'PUT',
                'full_name' => 'Tenant',
                'email' => 'taken@example.com',
                'whatsapp' => '081234567890',
                'pekerjaan' => 'Mahasiswa',
                'address' => 'Jl. Melati',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_public_rooms_index_prioritizes_available_rooms_first(): void
    {
        $occupiedRoom = Room::create([
            'room_name' => 'Kamar Terisi Baru',
            'branch' => 'Cabang A',
            'gender_type' => 'mixed',
            'room_status' => 'occupied',
            'price' => 500000,
            'max_guest' => 1,
            'is_available' => false,
        ]);
        $availableRoom = Room::create([
            'room_name' => 'Kamar Tersedia Lama',
            'branch' => 'Cabang A',
            'gender_type' => 'male',
            'room_status' => 'available',
            'price' => 700000,
            'max_guest' => 1,
            'is_available' => true,
        ]);
        // Make occupied room have a higher ID than available room to verify availability beats ID desc
        $newerOccupied = Room::create([
            'room_name' => 'Kamar Terisi Paling Baru',
            'branch' => 'Cabang A',
            'gender_type' => 'female',
            'room_status' => 'occupied',
            'price' => 400000,
            'max_guest' => 1,
            'is_available' => false,
        ]);

        $response = $this->getJson('/api/rooms')->assertOk();
        $ids = collect($response->json())->pluck('id')->all();

        $this->assertSame($availableRoom->id, $ids[0]);
        $this->assertContains($occupiedRoom->id, array_slice($ids, 1));
        $this->assertContains($newerOccupied->id, array_slice($ids, 1));
    }
}
