<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/branches', operationId: 'listPublicBranches', summary: 'Mengambil daftar cabang',
    description: 'Endpoint publik untuk menampilkan informasi cabang pada beranda, termasuk nama, kota, alamat, deskripsi, gambar sampul, dan tautan Google Maps.',
    tags: ['Branches'],
    responses: [
        new OA\Response(response: 200, description: 'Daftar cabang.', content: new OA\JsonContent(type: 'array', items: new OA\Items(type: 'object'), example: [['id' => 1, 'branch_name' => 'Cabang 1', 'city' => 'Pekanbaru', 'maps_url' => 'https://maps.app.goo.gl/example']])),
        new OA\Response(response: 500, ref: '#/components/responses/ServerError'),
    ]
)]
#[OA\Get(
    path: '/rooms', operationId: 'listPublicRooms', summary: 'Mengambil daftar kamar',
    description: 'Endpoint publik untuk pencarian dan katalog kamar seluruh cabang. Filter dapat membatasi cabang, jenis penghuni, status, rentang harga, kamar tertentu, dan jumlah hasil.',
    tags: ['Rooms'],
    parameters: [
        new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string'), description: 'Kata kunci nama kamar, cabang, fasilitas, status, atau deskripsi.'),
        new OA\Parameter(name: 'branch_id', in: 'query', schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'gender_type', in: 'query', schema: new OA\Schema(type: 'string', enum: ['male', 'female', 'mixed'])),
        new OA\Parameter(name: 'room_status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['available', 'occupied', 'maintenance'])),
        new OA\Parameter(name: 'price_min', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 0)),
        new OA\Parameter(name: 'price_max', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 0)),
        new OA\Parameter(name: 'exclude_id', in: 'query', schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', maximum: 24)),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Daftar kamar.', content: new OA\JsonContent(type: 'array', items: new OA\Items(type: 'object'))),
        new OA\Response(response: 500, ref: '#/components/responses/ServerError'),
    ]
)]
#[OA\Get(
    path: '/rooms/{room}', operationId: 'showPublicRoom', summary: 'Mengambil detail kamar',
    description: 'Endpoint publik untuk menampilkan detail kamar, cabang, fasilitas, dan galeri foto sebelum penyewa mengajukan sewa.',
    tags: ['Rooms'],
    parameters: [new OA\Parameter(name: 'room', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [
        new OA\Response(response: 200, description: 'Detail kamar.', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
    ]
)]
#[OA\Post(
    path: '/payments/notification', operationId: 'receiveMidtransNotification', summary: 'Menerima notifikasi pembayaran Midtrans',
    description: 'Webhook publik khusus server Midtrans. Sistem memverifikasi signature_key, menemukan pembayaran dari order_id, lalu menyelaraskan status pembayaran, okupansi, perpanjangan, reminder, dan analytics melalui flow bisnis yang sudah ada. Endpoint ini tidak ditujukan untuk pengguna Swagger biasa.',
    tags: ['Midtrans Webhook'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
        required: ['order_id', 'transaction_status', 'signature_key', 'status_code', 'gross_amount'],
        properties: [
            new OA\Property(property: 'order_id', type: 'string', example: 'KOS-INITIAL-10-1710000000'),
            new OA\Property(property: 'transaction_status', type: 'string', enum: ['settlement', 'capture', 'pending', 'expire', 'cancel', 'deny']),
            new OA\Property(property: 'signature_key', type: 'string'),
            new OA\Property(property: 'status_code', type: 'string', example: '200'),
            new OA\Property(property: 'gross_amount', type: 'string', example: '1400000.00'),
            new OA\Property(property: 'transaction_id', type: 'string', nullable: true),
            new OA\Property(property: 'payment_type', type: 'string', nullable: true),
            new OA\Property(property: 'settlement_time', type: 'string', nullable: true),
            new OA\Property(property: 'transaction_time', type: 'string', nullable: true),
            new OA\Property(property: 'fraud_status', type: 'string', nullable: true),
        ]
    )),
    responses: [
        new OA\Response(response: 200, description: 'Notifikasi berhasil diproses.'),
        new OA\Response(response: 401, description: 'Signature Midtrans tidak valid.'),
        new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        new OA\Response(response: 429, ref: '#/components/responses/RateLimited'),
    ]
)]
#[OA\Get(
    path: '/rental-documents/{application}/{type}', operationId: 'showSignedRentalDocument', summary: 'Membuka dokumen pengajuan sewa',
    description: 'Mengalirkan dokumen KTP atau KK privat menggunakan signed URL Laravel. Tautan hanya berlaku sampai waktu kedaluwarsa yang ditandatangani server.',
    tags: ['Signed Files'],
    parameters: [
        new OA\Parameter(name: 'application', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'type', in: 'path', required: true, schema: new OA\Schema(type: 'string', enum: ['ktp', 'kk'])),
        new OA\Parameter(name: 'expires', in: 'query', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'signature', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Konten file dokumen.', content: new OA\MediaType(mediaType: 'application/octet-stream')),
        new OA\Response(response: 403, description: 'Signed URL tidak valid atau kedaluwarsa.'),
        new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
    ]
)]
#[OA\Get(
    path: '/expense-receipts/{expense}', operationId: 'showSignedExpenseReceipt', summary: 'Membuka bukti pengeluaran',
    description: 'Mengalirkan gambar atau PDF bukti pengeluaran melalui signed URL Laravel. Endpoint digunakan pada pemantauan pengeluaran tanpa membuka akses file secara umum.',
    tags: ['Signed Files'],
    parameters: [
        new OA\Parameter(name: 'expense', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'expires', in: 'query', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'signature', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Konten file bukti pengeluaran.', content: new OA\MediaType(mediaType: 'application/octet-stream')),
        new OA\Response(response: 403, description: 'Signed URL tidak valid atau kedaluwarsa.'),
        new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
    ]
)]
final class PublicEndpoints
{
}
