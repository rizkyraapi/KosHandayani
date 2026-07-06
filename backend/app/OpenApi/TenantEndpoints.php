<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/profile', operationId: 'showTenantProfile', summary: 'Mengambil profil penyewa',
    description: 'Mengambil profil pengguna dengan peran penyewa untuk halaman profil dan pemeriksaan kelengkapan data sebelum pengajuan sewa.',
    tags: ['Profile'], security: [['sanctum' => []]],
    responses: [
        new OA\Response(response: 200, description: 'Profil penyewa.', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
    ]
)]
#[OA\Post(
    path: '/profile', operationId: 'updateTenantProfilePost', summary: 'Memperbarui profil penyewa',
    description: 'Memperbarui nama lengkap, WhatsApp, pekerjaan, alamat, dan foto profil penyewa. POST disediakan untuk unggahan multipart yang kompatibel dengan browser.',
    tags: ['Profile'], security: [['sanctum' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(
        required: ['full_name', 'whatsapp', 'pekerjaan', 'address'], properties: [
            new OA\Property(property: 'full_name', type: 'string', maxLength: 255),
            new OA\Property(property: 'whatsapp', type: 'string', example: '081234567890'),
            new OA\Property(property: 'pekerjaan', type: 'string', maxLength: 255),
            new OA\Property(property: 'address', type: 'string', maxLength: 1000),
            new OA\Property(property: 'profile_photo', type: 'string', format: 'binary', nullable: true),
        ]
    ))),
    responses: [
        new OA\Response(response: 200, description: 'Profil berhasil diperbarui.'),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
    ]
)]
#[OA\Put(
    path: '/profile', operationId: 'updateTenantProfilePut', summary: 'Memperbarui profil penyewa melalui PUT',
    description: 'Alias PUT untuk pembaruan profil penyewa. Untuk unggahan file pada sebagian klien, gunakan endpoint POST multipart.',
    tags: ['Profile'], security: [['sanctum' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(
        required: ['full_name', 'whatsapp', 'pekerjaan', 'address'], properties: [
            new OA\Property(property: 'full_name', type: 'string'), new OA\Property(property: 'whatsapp', type: 'string'),
            new OA\Property(property: 'pekerjaan', type: 'string'), new OA\Property(property: 'address', type: 'string'),
            new OA\Property(property: 'profile_photo', type: 'string', format: 'binary', nullable: true),
        ]
    ))),
    responses: [
        new OA\Response(response: 200, description: 'Profil berhasil diperbarui.'),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
    ]
)]
#[OA\Post(
    path: '/profile/update', operationId: 'updateTenantProfileCompatibility', summary: 'Memperbarui profil melalui route kompatibilitas',
    description: 'Route kompatibilitas frontend lama untuk operasi pembaruan profil yang sama. Tidak memiliki business logic terpisah.',
    tags: ['Profile'], security: [['sanctum' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(
        required: ['full_name', 'whatsapp', 'pekerjaan', 'address'], properties: [
            new OA\Property(property: 'full_name', type: 'string'), new OA\Property(property: 'whatsapp', type: 'string'),
            new OA\Property(property: 'pekerjaan', type: 'string'), new OA\Property(property: 'address', type: 'string'),
            new OA\Property(property: 'profile_photo', type: 'string', format: 'binary', nullable: true),
        ]
    ))),
    responses: [
        new OA\Response(response: 200, description: 'Profil berhasil diperbarui.'),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
    ]
)]
#[OA\Post(
    path: '/rental-applications', operationId: 'createRentalApplication', summary: 'Mengajukan sewa kamar',
    description: 'Digunakan penyewa terverifikasi untuk mengajukan kamar dengan tanggal masuk, durasi, KTP, dan KK. Sistem memeriksa kelengkapan profil, ketersediaan kamar, dan pengajuan aktif sebelum menyimpan data untuk ditinjau pemilik.',
    tags: ['Rental Applications'], security: [['sanctum' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(
        required: ['room_id', 'move_in_date', 'duration', 'ktp_file', 'kk_file'], properties: [
            new OA\Property(property: 'room_id', type: 'integer', example: 10),
            new OA\Property(property: 'move_in_date', type: 'string', format: 'date', example: '2026-08-01'),
            new OA\Property(property: 'duration', type: 'string', enum: ['1 Bulan', '3 Bulan', '6 Bulan', '12 Bulan']),
            new OA\Property(property: 'ktp_file', type: 'string', format: 'binary'),
            new OA\Property(property: 'kk_file', type: 'string', format: 'binary'),
        ]
    ))),
    responses: [
        new OA\Response(response: 201, description: 'Pengajuan berhasil disimpan.'),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
    ]
)]
#[OA\Get(
    path: '/my-rental-applications', operationId: 'listMyRentalApplications', summary: 'Mengambil pengajuan sewa milik penyewa',
    description: 'Menampilkan seluruh pengajuan sewa pengguna aktif beserta ringkasan kamar, pembayaran, dan okupansi.',
    tags: ['Rental Applications'], security: [['sanctum' => []]],
    responses: [new OA\Response(response: 200, description: 'Daftar pengajuan sewa.'), new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
)]
#[OA\Get(
    path: '/my-rental-applications/{id}', operationId: 'showMyRentalApplication', summary: 'Mengambil detail pengajuan milik penyewa',
    description: 'Menampilkan detail satu pengajuan yang dipastikan dimiliki pengguna aktif, termasuk kamar, dokumen bertanda tangan, pembayaran, dan okupansi.',
    tags: ['Rental Applications'], security: [['sanctum' => []]],
    parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [new OA\Response(response: 200, description: 'Detail pengajuan.'), new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden'), new OA\Response(response: 404, ref: '#/components/responses/NotFound')]
)]
#[OA\Post(
    path: '/my-rental-applications/{id}/cancel', operationId: 'cancelMyRentalApplication', summary: 'Membatalkan pengajuan sewa',
    description: 'Membatalkan pengajuan milik penyewa hanya ketika statusnya masih menunggu peninjauan. Pembayaran atau okupansi yang sudah berjalan tidak dapat dibatalkan melalui endpoint ini.',
    tags: ['Rental Applications'], security: [['sanctum' => []]],
    parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [new OA\Response(response: 200, description: 'Pengajuan berhasil dibatalkan.'), new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden'), new OA\Response(response: 404, ref: '#/components/responses/NotFound'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')]
)]
#[OA\Post(
    path: '/payments/create', operationId: 'createInitialPayment', summary: 'Membuat pembayaran awal',
    description: 'Membuat transaksi Midtrans untuk pengajuan sewa milik penyewa yang telah disetujui. Endpoint mengembalikan Snap token dan tidak menetapkan pembayaran berhasil sebelum webhook atau sinkronisasi tervalidasi.',
    tags: ['Payments'], security: [['sanctum' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['rental_application_id'], properties: [new OA\Property(property: 'rental_application_id', type: 'integer', example: 12)])),
    responses: [new OA\Response(response: 201, description: 'Transaksi pembayaran awal dibuat.'), new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden'), new OA\Response(response: 404, ref: '#/components/responses/NotFound'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError'), new OA\Response(response: 429, ref: '#/components/responses/RateLimited')]
)]
#[OA\Get(
    path: '/payments/renewal-context', operationId: 'getRenewalContext', summary: 'Mengambil konteks perpanjangan sewa',
    description: 'Mengambil okupansi aktif, periode sewa, harga kamar, pilihan durasi, dan estimasi biaya yang digunakan halaman perpanjangan penyewa.',
    tags: ['Payments'], security: [['sanctum' => []]],
    responses: [new OA\Response(response: 200, description: 'Konteks perpanjangan.'), new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden'), new OA\Response(response: 404, ref: '#/components/responses/NotFound')]
)]
#[OA\Post(
    path: '/payments/renewal/create', operationId: 'createRenewalPayment', summary: 'Membuat pembayaran perpanjangan',
    description: 'Membuat transaksi Midtrans untuk memperpanjang okupansi aktif sesuai durasi yang didukung. Periode okupansi baru diterapkan setelah status pembayaran berhasil.',
    tags: ['Payments'], security: [['sanctum' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['duration_months'], properties: [new OA\Property(property: 'duration_months', type: 'integer', enum: [1, 3, 6, 12], example: 3)])),
    responses: [new OA\Response(response: 201, description: 'Transaksi perpanjangan dibuat.'), new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden'), new OA\Response(response: 404, ref: '#/components/responses/NotFound'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError'), new OA\Response(response: 429, ref: '#/components/responses/RateLimited')]
)]
#[OA\Post(
    path: '/payments/sync-status', operationId: 'syncPaymentStatus', summary: 'Menyinkronkan status pembayaran',
    description: 'Meminta status transaksi terkini ke Midtrans untuk order_id milik penyewa aktif. Endpoint menggunakan flow settlement yang sama dengan webhook dan tidak mengizinkan sinkronisasi pembayaran pengguna lain.',
    tags: ['Payments'], security: [['sanctum' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['order_id'], properties: [new OA\Property(property: 'order_id', type: 'string', example: 'KOS-INITIAL-10-1710000000')])) ,
    responses: [new OA\Response(response: 200, description: 'Status pembayaran tersinkron.'), new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden'), new OA\Response(response: 404, ref: '#/components/responses/NotFound'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError'), new OA\Response(response: 429, ref: '#/components/responses/RateLimited')]
)]
#[OA\Get(
    path: '/my-payments', operationId: 'listMyPayments', summary: 'Mengambil riwayat pembayaran penyewa',
    description: 'Menampilkan pembayaran awal dan perpanjangan milik penyewa aktif untuk halaman tagihan dan riwayat.',
    tags: ['Payments'], security: [['sanctum' => []]],
    responses: [new OA\Response(response: 200, description: 'Daftar pembayaran.'), new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
)]
#[OA\Get(
    path: '/payments/{payment}/receipt', operationId: 'downloadPaymentReceipt', summary: 'Mengunduh bukti pembayaran PDF',
    description: 'Menghasilkan PDF bukti pembayaran hanya untuk pembayaran settlement atau capture yang dimiliki penyewa aktif.',
    tags: ['Payments'], security: [['sanctum' => []]],
    parameters: [new OA\Parameter(name: 'payment', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [new OA\Response(response: 200, description: 'File bukti pembayaran PDF.', content: new OA\MediaType(mediaType: 'application/pdf')), new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden'), new OA\Response(response: 404, ref: '#/components/responses/NotFound'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')]
)]
#[OA\Get(
    path: '/payments/{id}', operationId: 'showMyPayment', summary: 'Mengambil detail pembayaran penyewa',
    description: 'Menampilkan satu pembayaran berdasarkan ID setelah kepemilikannya terhadap pengguna aktif diverifikasi.',
    tags: ['Payments'], security: [['sanctum' => []]],
    parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [new OA\Response(response: 200, description: 'Detail pembayaran.'), new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden'), new OA\Response(response: 404, ref: '#/components/responses/NotFound')]
)]
final class TenantEndpoints
{
}

