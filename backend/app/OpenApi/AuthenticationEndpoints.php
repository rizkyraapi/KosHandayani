<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/register',
    operationId: 'registerTenant',
    summary: 'Mendaftarkan akun penyewa',
    description: 'Endpoint publik untuk membuat akun penyewa baru. Sistem menyimpan akun dengan peran tenant dan mengirimkan email verifikasi sebelum pengajuan sewa dapat dilakukan.',
    tags: ['Authentication'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
        required: ['name', 'phone', 'email', 'password', 'password_confirmation'],
        properties: [
            new OA\Property(property: 'name', type: 'string', example: 'Muhammad Rizky'),
            new OA\Property(property: 'phone', type: 'string', example: '081234567890'),
            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'tenant@example.com'),
            new OA\Property(property: 'password', type: 'string', format: 'password', example: 'Rahasia123'),
            new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'Rahasia123'),
        ]
    )),
    responses: [
        new OA\Response(response: 201, description: 'Akun berhasil dibuat.', content: new OA\JsonContent(example: ['message' => 'Register berhasil. Silakan cek email untuk verifikasi.', 'token' => '1|sanctum-token', 'user' => ['id' => 10, 'role' => 'tenant']])),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        new OA\Response(response: 429, ref: '#/components/responses/RateLimited'),
    ]
)]
#[OA\Post(
    path: '/login',
    operationId: 'login',
    summary: 'Masuk ke aplikasi',
    description: 'Endpoint publik untuk mengautentikasi pengguna berdasarkan email dan kata sandi. Respons berhasil berisi token Sanctum yang digunakan pada endpoint terlindungi. Opsi remember mempertahankan token lebih lama sesuai flow login aplikasi.',
    tags: ['Authentication'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
        required: ['email', 'password'],
        properties: [
            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'tenant@example.com'),
            new OA\Property(property: 'password', type: 'string', format: 'password', example: 'Rahasia123'),
            new OA\Property(property: 'remember', type: 'boolean', example: true),
        ]
    )),
    responses: [
        new OA\Response(response: 200, description: 'Login berhasil.', content: new OA\JsonContent(example: ['message' => 'Login berhasil', 'token' => '2|sanctum-token', 'user' => ['id' => 10, 'role' => 'tenant']])),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        new OA\Response(response: 429, ref: '#/components/responses/RateLimited'),
    ]
)]
#[OA\Post(
    path: '/forgot-password',
    operationId: 'sendPasswordResetLink',
    summary: 'Mengirim tautan reset kata sandi',
    description: 'Endpoint publik untuk meminta email reset kata sandi. Respons dibuat sama baik email terdaftar maupun tidak agar keberadaan akun tidak dapat ditebak.',
    tags: ['Password Reset'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['email'], properties: [
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'tenant@example.com'),
    ])),
    responses: [
        new OA\Response(response: 200, description: 'Permintaan diterima.', content: new OA\JsonContent(example: ['success' => true, 'message' => 'Jika email terdaftar, tautan reset password telah dikirim.'])),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        new OA\Response(response: 429, ref: '#/components/responses/RateLimited'),
    ]
)]
#[OA\Post(
    path: '/reset-password',
    operationId: 'resetPassword',
    summary: 'Memperbarui kata sandi dari tautan reset',
    description: 'Endpoint publik untuk menetapkan kata sandi baru menggunakan token sekali pakai dari email. Token kedaluwarsa atau tidak valid akan ditolak oleh Password Broker Laravel.',
    tags: ['Password Reset'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
        required: ['token', 'email', 'password', 'password_confirmation'],
        properties: [
            new OA\Property(property: 'token', type: 'string', example: 'reset-token'),
            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'tenant@example.com'),
            new OA\Property(property: 'password', type: 'string', format: 'password', example: 'BaruRahasia123'),
            new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'BaruRahasia123'),
        ]
    )),
    responses: [
        new OA\Response(response: 200, description: 'Kata sandi berhasil diperbarui.', content: new OA\JsonContent(example: ['success' => true, 'message' => 'Kata sandi berhasil diperbarui.'])),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        new OA\Response(response: 429, ref: '#/components/responses/RateLimited'),
    ]
)]
#[OA\Post(
    path: '/logout',
    operationId: 'logout',
    summary: 'Keluar dari aplikasi',
    description: 'Mencabut token Sanctum yang sedang digunakan sehingga sesi API pengguna berakhir tanpa mengubah data bisnis lain.',
    tags: ['Authentication'],
    security: [['sanctum' => []]],
    responses: [
        new OA\Response(response: 200, description: 'Logout berhasil.', content: new OA\JsonContent(example: ['message' => 'Logout berhasil'])),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
    ]
)]
#[OA\Get(
    path: '/me',
    operationId: 'getAuthenticatedUser',
    summary: 'Mengambil identitas pengguna aktif',
    description: 'Mengembalikan data akun dari token Sanctum aktif. Endpoint ini digunakan frontend untuk memulihkan status login dan menentukan area penyewa atau pemilik.',
    tags: ['Authentication'],
    security: [['sanctum' => []]],
    responses: [
        new OA\Response(response: 200, description: 'Data pengguna aktif.', content: new OA\JsonContent(example: ['id' => 10, 'name' => 'Muhammad Rizky', 'email' => 'tenant@example.com', 'role' => 'tenant'])),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
    ]
)]
#[OA\Put(
    path: '/change-password',
    operationId: 'changePassword',
    summary: 'Mengubah kata sandi pengguna',
    description: 'Memperbarui kata sandi akun yang sedang login setelah kata sandi saat ini diverifikasi.',
    tags: ['Authentication'],
    security: [['sanctum' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
        required: ['current_password', 'new_password', 'new_password_confirmation'],
        properties: [
            new OA\Property(property: 'current_password', type: 'string', format: 'password'),
            new OA\Property(property: 'new_password', type: 'string', format: 'password', example: 'BaruRahasia123'),
            new OA\Property(property: 'new_password_confirmation', type: 'string', format: 'password', example: 'BaruRahasia123'),
        ]
    )),
    responses: [
        new OA\Response(response: 200, description: 'Kata sandi berhasil diubah.'),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
    ]
)]
#[OA\Post(
    path: '/email/resend-verification',
    operationId: 'resendEmailVerification',
    summary: 'Mengirim ulang email verifikasi',
    description: 'Mengirim ulang tautan verifikasi kepada pengguna yang sedang login dan belum memverifikasi alamat emailnya.',
    tags: ['Email Verification'],
    security: [['sanctum' => []]],
    responses: [
        new OA\Response(response: 200, description: 'Tautan verifikasi dikirim atau email sudah terverifikasi.'),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        new OA\Response(response: 429, ref: '#/components/responses/RateLimited'),
    ]
)]
#[OA\Get(
    path: '/email/verification-status',
    operationId: 'getEmailVerificationStatus',
    summary: 'Memeriksa status verifikasi email',
    description: 'Mengembalikan status verifikasi alamat email pengguna aktif agar frontend dapat membatasi pengajuan sewa dan pembayaran.',
    tags: ['Email Verification'],
    security: [['sanctum' => []]],
    responses: [
        new OA\Response(response: 200, description: 'Status verifikasi email.', content: new OA\JsonContent(example: ['verified' => true])),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
    ]
)]
#[OA\Get(
    path: '/email/verify/{id}/{hash}',
    operationId: 'verifyEmail',
    summary: 'Memverifikasi alamat email',
    description: 'Endpoint signed URL yang dibuka dari email verifikasi. Laravel memvalidasi tanda tangan, ID pengguna, dan hash email sebelum menandai alamat email sebagai terverifikasi.',
    tags: ['Email Verification'],
    parameters: [
        new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'hash', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'expires', in: 'query', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'signature', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
    ],
    responses: [
        new OA\Response(response: 302, description: 'Verifikasi berhasil dan pengguna diarahkan ke frontend.'),
        new OA\Response(response: 403, description: 'Signed URL tidak valid atau telah kedaluwarsa.'),
    ]
)]
final class AuthenticationEndpoints
{
}

