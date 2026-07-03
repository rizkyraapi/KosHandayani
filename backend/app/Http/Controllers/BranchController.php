<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class BranchController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Branch::query()
                ->orderBy('branch_name')
                ->get()
                ->map(fn (Branch $branch) => $this->formatBranch($branch, includeStats: false)),
        );
    }

    public function ownerIndex(Request $request): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        $branches = Branch::query()
            ->withCount([
                'rooms as room_count',
                'rooms as available_room_count' => fn ($query) => $query->where('room_status', 'available'),
                'rooms as occupied_room_count' => fn ($query) => $query->where('room_status', 'occupied'),
            ])
            ->orderBy('branch_name')
            ->get()
            ->map(fn (Branch $branch) => $this->formatBranch($branch, includeStats: true))
            ->values();

        return response()->json([
            'success' => true,
            'data' => $branches,
        ]);
    }

    public function ownerShow(Request $request, Branch $branch): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        $branch->loadCount([
            'rooms as room_count',
            'rooms as available_room_count' => fn ($query) => $query->where('room_status', 'available'),
            'rooms as occupied_room_count' => fn ($query) => $query->where('room_status', 'occupied'),
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->formatBranch($branch, includeStats: true),
        ]);
    }

    public function ownerUpdate(Request $request, Branch $branch): JsonResponse
    {
        if ($response = $this->ensureOwner($request)) {
            return $response;
        }

        $validated = $request->validate([
            'branch_name' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'maps_url' => ['nullable', 'url', 'max:2048'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $oldCoverImage = $branch->cover_image;
        $newCoverImage = $request->file('cover_image')?->store('branches', 'public');

        try {
            DB::transaction(function () use ($branch, $validated, $newCoverImage): void {
                $previousName = (string) $branch->branch_name;

                $branch->fill([
                    'branch_name' => $validated['branch_name'],
                    'city' => $validated['city'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'maps_url' => $validated['maps_url'] ?? null,
                ]);

                if ($newCoverImage) {
                    $branch->cover_image = $newCoverImage;
                }

                $branch->save();

                if ($previousName !== $branch->branch_name && Schema::hasColumn('rooms', 'branch')) {
                    Room::query()
                        ->where('branch_id', $branch->id)
                        ->update(['branch' => $branch->branch_name]);
                }
            });
        } catch (\Throwable $exception) {
            if ($newCoverImage) {
                Storage::disk('public')->delete($newCoverImage);
            }

            throw $exception;
        }

        if ($newCoverImage && $oldCoverImage && $oldCoverImage !== $newCoverImage) {
            Storage::disk('public')->delete($oldCoverImage);
        }

        $branch->refresh()->loadCount([
            'rooms as room_count',
            'rooms as available_room_count' => fn ($query) => $query->where('room_status', 'available'),
            'rooms as occupied_room_count' => fn ($query) => $query->where('room_status', 'occupied'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Informasi cabang berhasil diperbarui.',
            'data' => $this->formatBranch($branch, includeStats: true),
        ]);
    }

    private function formatBranch(Branch $branch, bool $includeStats = false): array
    {
        $data = [
            'id' => $branch->id,
            'branch_name' => $branch->branch_name,
            'city' => $branch->city,
            'address' => $branch->address,
            'description' => $branch->description,
            'maps_url' => $branch->maps_url,
            'cover_image_url' => $branch->cover_image_url,
        ];

        if ($includeStats) {
            $data['cover_image'] = $branch->cover_image;
            $data['room_count'] = (int) ($branch->getAttribute('room_count') ?? 0);
            $data['available_room_count'] = (int) ($branch->getAttribute('available_room_count') ?? 0);
            $data['occupied_room_count'] = (int) ($branch->getAttribute('occupied_room_count') ?? 0);
        }

        return $data;
    }

    private function ensureOwner(Request $request): ?JsonResponse
    {
        if ($request->user()?->role === 'owner') {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => 'Anda tidak memiliki akses untuk melakukan ini.',
            'data' => null,
        ], 403);
    }
}
