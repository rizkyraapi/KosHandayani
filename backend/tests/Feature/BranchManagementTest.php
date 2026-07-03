<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BranchManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_branch_endpoint_remains_backward_compatible_with_additive_fields(): void
    {
        $branch = Branch::create([
            'branch_name' => 'Cabang Public',
            'city' => 'Depok',
            'address' => 'Jl. Public No. 1',
            'description' => 'Cabang yang tampil di homepage.',
            'maps_url' => 'https://maps.google.com/?q=KosHandayani',
        ]);

        $this
            ->getJson('/api/branches')
            ->assertOk()
            ->assertJsonPath('0.id', $branch->id)
            ->assertJsonPath('0.branch_name', 'Cabang Public')
            ->assertJsonPath('0.city', 'Depok')
            ->assertJsonPath('0.address', 'Jl. Public No. 1')
            ->assertJsonPath('0.description', 'Cabang yang tampil di homepage.')
            ->assertJsonPath('0.maps_url', 'https://maps.google.com/?q=KosHandayani')
            ->assertJsonStructure([
                '*' => [
                    'id',
                    'branch_name',
                    'city',
                    'address',
                    'description',
                    'maps_url',
                    'cover_image_url',
                ],
            ]);
    }

    public function test_owner_can_update_branch_cover_and_sync_legacy_room_branch_name(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create(['role' => 'owner']);
        $branch = Branch::create([
            'branch_name' => 'Cabang Lama',
            'city' => 'Jakarta',
            'address' => 'Alamat lama',
            'description' => 'Deskripsi lama',
            'cover_image' => 'branches/old-cover.jpg',
        ]);
        Storage::disk('public')->put('branches/old-cover.jpg', 'old');
        $availableRoom = Room::create([
            'room_name' => 'Kamar Branch 1',
            'branch_id' => $branch->id,
            'branch' => $branch->branch_name,
            'gender_type' => 'mixed',
            'room_status' => 'available',
            'price' => 500000,
            'max_guest' => 1,
            'is_available' => true,
        ]);
        Room::create([
            'room_name' => 'Kamar Branch 2',
            'branch_id' => $branch->id,
            'branch' => $branch->branch_name,
            'gender_type' => 'mixed',
            'room_status' => 'occupied',
            'price' => 600000,
            'max_guest' => 1,
            'is_available' => false,
        ]);

        $response = $this
            ->actingAs($owner)
            ->post('/api/owner/branches/'.$branch->id, [
                '_method' => 'PUT',
                'branch_name' => 'Cabang Baru',
                'city' => 'Bandung',
                'address' => 'Alamat baru',
                'description' => 'Deskripsi baru',
                'maps_url' => 'https://maps.google.com/?q=KosHandayani+Baru',
                'cover_image' => UploadedFile::fake()->createWithContent(
                    'cover.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII='),
                ),
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.branch_name', 'Cabang Baru')
            ->assertJsonPath('data.city', 'Bandung')
            ->assertJsonPath('data.address', 'Alamat baru')
            ->assertJsonPath('data.description', 'Deskripsi baru')
            ->assertJsonPath('data.maps_url', 'https://maps.google.com/?q=KosHandayani+Baru')
            ->assertJsonPath('data.room_count', 2)
            ->assertJsonPath('data.available_room_count', 1)
            ->assertJsonPath('data.occupied_room_count', 1)
            ->assertJson(fn ($json) => $json
                ->whereType('data.cover_image', 'string')
                ->whereType('data.cover_image_url', 'string')
                ->etc()
            );

        $branch->refresh();
        Storage::disk('public')->assertMissing('branches/old-cover.jpg');
        Storage::disk('public')->assertExists($branch->cover_image);
        $this->assertSame('Cabang Baru', $availableRoom->fresh()->branch);
    }

    public function test_owner_branch_endpoints_are_owner_only_and_validate_payload(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $owner = User::factory()->create(['role' => 'owner']);
        $branch = Branch::create(['branch_name' => 'Cabang Validasi']);

        $this
            ->actingAs($tenant)
            ->getJson('/api/owner/branches')
            ->assertForbidden();

        $this
            ->actingAs($owner)
            ->putJson('/api/owner/branches/'.$branch->id, [
                'branch_name' => '',
                'maps_url' => 'bukan-url',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['branch_name', 'maps_url']);
    }
}
