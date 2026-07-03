<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Expense;
use App\Models\LeaseReminder;
use App\Models\Payment;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\RoomFacility;
use App\Models\RoomImage;
use App\Models\RoomOccupancy;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DemoDataSeeder extends Seeder
{
    private const PASSWORD = 'Password123';

    private const PNG_PLACEHOLDER = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=';

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->ensureBaseStorage();

            $owner = $this->seedOwner();
            $tenants = $this->seedTenants();
            $branches = $this->seedBranches();
            $rooms = $this->seedRooms($branches);

            $this->seedRentalLifecycle($rooms, $tenants);
            $this->seedExpenses($branches, $owner);
        });
    }

    private function seedOwner(): User
    {
        return $this->upsertUser('owner@koshandayani.test', [
            'name' => 'Owner Demo KosHandayani',
            'role' => 'owner',
            'phone' => '081200000001',
            'job' => 'Pengelola Kos',
            'address' => 'Jl. Handayani No. 1, Bandung',
        ]);
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function seedTenants()
    {
        return collect(range(1, 10))->map(function (int $index): User {
            $number = str_pad((string) $index, 2, '0', STR_PAD_LEFT);

            return $this->upsertUser("penyewa{$number}@koshandayani.test", [
                'name' => "Penyewa Demo {$number}",
                'role' => 'tenant',
                'phone' => '0813000000'.$number,
                'job' => $index % 2 === 0 ? 'Karyawan' : 'Mahasiswa',
                'address' => "Jl. Demo Penyewa {$number}, Bandung",
            ]);
        })->values();
    }

    private function upsertUser(string $email, array $attributes): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            ...$attributes,
            'email' => $email,
            'password' => self::PASSWORD,
            'email_verified_at' => now(),
            'profile_completed' => true,
        ]);
        $user->save();

        return $user;
    }

    /**
     * @return \Illuminate\Support\Collection<int, Branch>
     */
    private function seedBranches()
    {
        $items = collect([
            [
                'branch_name' => 'Demo Handayani Setiabudi',
                'city' => 'Bandung',
                'address' => 'Jl. Setiabudi No. 88, Bandung',
                'description' => 'Cabang demo dekat kampus dan pusat kuliner.',
                'cover_image' => 'demo/branches/setiabudi.png',
                'maps_url' => 'https://maps.google.com/?q=Setiabudi+Bandung',
            ],
            [
                'branch_name' => 'Demo Handayani Cihampelas',
                'city' => 'Bandung',
                'address' => 'Jl. Cihampelas No. 27, Bandung',
                'description' => 'Cabang demo dengan akses cepat ke area komersial.',
                'cover_image' => 'demo/branches/cihampelas.png',
                'maps_url' => 'https://maps.google.com/?q=Cihampelas+Bandung',
            ],
        ]);

        return $items->map(function (array $branch): Branch {
            $this->ensurePublicPng($branch['cover_image']);

            return Branch::updateOrCreate(
                ['branch_name' => $branch['branch_name']],
                $branch,
            );
        })->values();
    }

    /**
     * @param \Illuminate\Support\Collection<int, Branch> $branches
     * @return \Illuminate\Support\Collection<int, Room>
     */
    private function seedRooms($branches)
    {
        return collect(range(1, 20))->map(function (int $index) use ($branches): Room {
            $branch = $index <= 10 ? $branches[0] : $branches[1];
            $branchCode = $index <= 10 ? 'A' : 'B';
            $roomNumber = (($index - 1) % 10) + 1;
            $roomName = sprintf('Demo %s-%02d', $branchCode, $roomNumber);
            $status = $index <= 12 ? 'occupied' : ($index <= 14 ? 'maintenance' : 'available');
            $thumbnail = sprintf('demo/rooms/%s-01.png', strtolower(str_replace(' ', '-', $roomName)));
            $roomData = [
                'branch_id' => $branch->id,
                'gender_type' => $index % 3 === 0 ? 'mixed' : ($index % 2 === 0 ? 'female' : 'male'),
                'description' => 'Kamar demo siap tampil untuk alur katalog, pengajuan, pembayaran, dan laporan.',
                'thumbnail' => $thumbnail,
                'max_guest' => 1,
                'price' => 850000 + ($roomNumber * 25000),
                'room_status' => $status,
                'is_available' => $status === 'available',
            ];

            if (Schema::hasColumn('rooms', 'branch')) {
                $roomData['branch'] = $branch->branch_name;
            }

            $this->ensurePublicPng($thumbnail);

            $room = Room::updateOrCreate(
                ['room_name' => $roomName],
                $roomData,
            );

            $this->seedRoomFacilities($room, ['WiFi', 'AC', 'Kamar Mandi Dalam', 'Lemari']);
            $this->seedRoomImages($room, $roomName);

            return $room->fresh(['branch', 'facilities', 'images']);
        })->values();
    }

    private function seedRoomFacilities(Room $room, array $facilities): void
    {
        foreach ($facilities as $facility) {
            RoomFacility::updateOrCreate([
                'room_id' => $room->id,
                'facility_name' => $facility,
            ]);
        }
    }

    private function seedRoomImages(Room $room, string $roomName): void
    {
        foreach (range(1, 4) as $position) {
            $path = sprintf(
                'demo/rooms/%s-%02d.png',
                strtolower(str_replace(' ', '-', $roomName)),
                $position,
            );
            $this->ensurePublicPng($path);

            RoomImage::updateOrCreate(
                [
                    'room_id' => $room->id,
                    'image_url' => $path,
                ],
                ['is_primary' => $position === 1],
            );
        }

        $room->images()->where('image_url', '!=', $room->thumbnail)->update(['is_primary' => false]);
        $room->images()->where('image_url', $room->thumbnail)->update(['is_primary' => true]);
    }

    /**
     * @param \Illuminate\Support\Collection<int, Room> $rooms
     * @param \Illuminate\Support\Collection<int, User> $tenants
     */
    private function seedRentalLifecycle($rooms, $tenants): void
    {
        $today = Carbon::today();
        $endOffsets = [30, 7, 1, -2, 45, 75, 90, 120, 150, 180, 210, 240];
        $renewalDurations = [1, 3, 6, 12, 1];

        foreach ($rooms->take(12)->values() as $index => $room) {
            $tenant = $tenants[$index % $tenants->count()];
            $finalEnd = $today->copy()->addDays($endOffsets[$index]);
            $renewalMonths = $renewalDurations[$index] ?? null;
            $initialEnd = $renewalMonths
                ? $finalEnd->copy()->subMonthsNoOverflow($renewalMonths)
                : $finalEnd->copy();
            $moveIn = $initialEnd->copy()->subMonthsNoOverflow(12);
            $applicationNumber = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $ktpPath = "demo/rental_documents/tenant-{$applicationNumber}-ktp.png";
            $kkPath = "demo/rental_documents/tenant-{$applicationNumber}-kk.png";

            $this->ensurePrivatePng($ktpPath);
            $this->ensurePrivatePng($kkPath);

            $application = RentalApplication::updateOrCreate(
                [
                    'user_id' => $tenant->id,
                    'room_id' => $room->id,
                ],
                [
                    'move_in_date' => $moveIn->toDateString(),
                    'duration' => '12 Bulan',
                    'ktp_file' => $ktpPath,
                    'kk_file' => $kkPath,
                    'status' => 'approved',
                    'owner_notes' => 'Data demo disetujui untuk kebutuhan presentasi.',
                    'payment_status' => 'paid',
                    'approved_at' => $moveIn->copy()->subDays(7),
                    'paid_at' => $moveIn->copy()->subDays(5),
                ],
            );

            $amounts = $this->paymentAmounts((int) $room->price, 12);

            Payment::updateOrCreate(
                ['order_id' => 'DEMO-INIT-'.$applicationNumber],
                [
                    'rental_application_id' => $application->id,
                    'payment_category' => Payment::CATEGORY_INITIAL_RENT,
                    'room_occupancy_id' => null,
                    'subtotal_amount' => $amounts['subtotal_amount'],
                    'discount_amount' => $amounts['discount_amount'],
                    'duration_months' => 12,
                    'monthly_price' => $room->price,
                    'period_start' => $moveIn->toDateString(),
                    'period_end' => $initialEnd->toDateString(),
                    'transaction_id' => 'DEMO-TRX-INIT-'.$applicationNumber,
                    'gross_amount' => $amounts['gross_amount'],
                    'payment_type' => 'bank_transfer',
                    'transaction_status' => 'settlement',
                    'snap_token' => null,
                    'paid_at' => $moveIn->copy()->subDays(5),
                    'settlement_time' => $moveIn->copy()->subDays(5),
                ],
            );

            $occupancy = RoomOccupancy::updateOrCreate(
                ['rental_application_id' => $application->id],
                [
                    'user_id' => $tenant->id,
                    'room_id' => $room->id,
                    'start_date' => $moveIn->toDateString(),
                    'end_date' => $finalEnd->toDateString(),
                    'status' => 'active',
                ],
            );

            $room->update([
                'is_available' => false,
                'room_status' => 'occupied',
            ]);

            if ($renewalMonths) {
                $this->seedRenewalPayment($application, $occupancy, $room, $index + 1, $initialEnd, $finalEnd, $renewalMonths);
            }

            $this->seedReminder($occupancy, $tenant, $endOffsets[$index]);
        }
    }

    private function seedRenewalPayment(
        RentalApplication $application,
        RoomOccupancy $occupancy,
        Room $room,
        int $index,
        Carbon $initialEnd,
        Carbon $finalEnd,
        int $durationMonths,
    ): void {
        $number = str_pad((string) $index, 2, '0', STR_PAD_LEFT);
        $amounts = $this->paymentAmounts((int) $room->price, $durationMonths);
        $paidAt = Carbon::today()->subDays($index);

        Payment::updateOrCreate(
            ['order_id' => 'DEMO-REN-'.$number],
            [
                'rental_application_id' => $application->id,
                'payment_category' => Payment::CATEGORY_RENEWAL,
                'room_occupancy_id' => $occupancy->id,
                'subtotal_amount' => $amounts['subtotal_amount'],
                'discount_amount' => $amounts['discount_amount'],
                'duration_months' => $durationMonths,
                'monthly_price' => $room->price,
                'period_start' => $initialEnd->copy()->addDay()->toDateString(),
                'period_end' => $finalEnd->toDateString(),
                'transaction_id' => 'DEMO-TRX-REN-'.$number,
                'gross_amount' => $amounts['gross_amount'],
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'settlement',
                'snap_token' => null,
                'paid_at' => $paidAt,
                'settlement_time' => $paidAt,
            ],
        );
    }

    private function seedReminder(RoomOccupancy $occupancy, User $tenant, int $daysRemaining): void
    {
        $type = match (true) {
            $daysRemaining < 0 => 'OVERDUE_D'.abs($daysRemaining),
            $daysRemaining <= 1 => 'H-1',
            $daysRemaining <= 7 => 'H-7',
            default => 'H-30',
        };

        LeaseReminder::updateOrCreate(
            [
                'room_occupancy_id' => $occupancy->id,
                'reminder_type' => $type,
                'channel' => 'email',
            ],
            [
                'user_id' => $tenant->id,
                'sent_at' => now()->subHours(max(1, abs($daysRemaining))),
            ],
        );
    }

    /**
     * @param \Illuminate\Support\Collection<int, Branch> $branches
     */
    private function seedExpenses($branches, User $owner): void
    {
        $items = [
            ['Perawatan', 'Demo: Perawatan AC rutin', 650000],
            ['Utilitas', 'Demo: Tagihan listrik area bersama', 1250000],
            ['Internet', 'Demo: Internet bulanan', 550000],
            ['Kebersihan', 'Demo: Jasa kebersihan mingguan', 400000],
            ['Keamanan', 'Demo: Iuran keamanan lingkungan', 300000],
            ['Perlengkapan', 'Demo: Penggantian sprei dan bantal', 720000],
            ['Pajak', 'Demo: Administrasi pajak dan retribusi', 500000],
            ['Lainnya', 'Demo: Perbaikan kunci pintu', 275000],
        ];

        foreach ($items as $index => [$category, $description, $amount]) {
            $number = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $receiptPath = "demo/expenses/receipt-{$number}.png";
            $this->ensurePrivatePng($receiptPath);

            Expense::updateOrCreate(
                ['description' => $description],
                [
                    'branch_id' => $branches[$index % $branches->count()]->id,
                    'category' => $category,
                    'amount' => $amount,
                    'receipt_path' => $receiptPath,
                    'expense_date' => Carbon::today()->startOfMonth()->addDays($index * 2)->toDateString(),
                    'created_by' => $owner->id,
                ],
            );
        }
    }

    /**
     * @return array{subtotal_amount: int, discount_amount: int, gross_amount: int}
     */
    private function paymentAmounts(int $monthlyPrice, int $months): array
    {
        $discount = match ($months) {
            3 => 100000,
            6 => 200000,
            12 => 300000,
            default => 0,
        };
        $subtotal = max(0, $monthlyPrice * $months);

        return [
            'subtotal_amount' => $subtotal,
            'discount_amount' => min($subtotal, $discount),
            'gross_amount' => max(0, $subtotal - $discount),
        ];
    }

    private function ensureBaseStorage(): void
    {
        foreach (['demo/branches', 'demo/rooms'] as $path) {
            Storage::disk('public')->makeDirectory($path);
        }

        foreach (['demo/rental_documents', 'demo/expenses'] as $path) {
            Storage::disk('local')->makeDirectory($path);
        }
    }

    private function ensurePublicPng(string $path): void
    {
        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, base64_decode(self::PNG_PLACEHOLDER));
        }
    }

    private function ensurePrivatePng(string $path): void
    {
        if (! Storage::disk('local')->exists($path)) {
            Storage::disk('local')->put($path, base64_decode(self::PNG_PLACEHOLDER));
        }
    }
}
