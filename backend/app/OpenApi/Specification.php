<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'KosHandayani REST API',
    description: 'Dokumentasi resmi REST API KosHandayani. Endpoint dilindungi sesuai autentikasi Laravel Sanctum, peran penyewa atau pemilik, signed URL, dan rate limiter yang diterapkan aplikasi.',
    contact: new OA\Contact(name: 'KosHandayani')
)]
#[OA\Server(url: '/api', description: 'Server API pada host aktif')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum token',
    description: 'Masukkan token Sanctum yang diterima setelah login. Swagger UI akan menambahkan awalan Bearer secara otomatis.'
)]
#[OA\Tag(name: 'Authentication', description: 'Registrasi, login, logout, identitas pengguna, dan perubahan kata sandi.')]
#[OA\Tag(name: 'Email Verification', description: 'Verifikasi alamat email dan pengiriman ulang tautan verifikasi.')]
#[OA\Tag(name: 'Password Reset', description: 'Permintaan dan penyelesaian pengaturan ulang kata sandi.')]
#[OA\Tag(name: 'Branches', description: 'Informasi cabang publik dan pengelolaan cabang oleh pemilik.')]
#[OA\Tag(name: 'Rooms', description: 'Katalog kamar publik dan pengelolaan kamar oleh pemilik.')]
#[OA\Tag(name: 'Profile', description: 'Profil penyewa.')]
#[OA\Tag(name: 'Rental Applications', description: 'Pengajuan sewa penyewa dan pemeriksaannya oleh pemilik.')]
#[OA\Tag(name: 'Payments', description: 'Pembayaran awal, perpanjangan, sinkronisasi, riwayat, dan bukti pembayaran.')]
#[OA\Tag(name: 'Owner Dashboard', description: 'Dashboard, pemantauan kamar, pengajuan, penyewa, dan pemasukan pemilik.')]
#[OA\Tag(name: 'Expenses', description: 'Pencatatan dan pemantauan pengeluaran.')]
#[OA\Tag(name: 'Reports', description: 'Analitik laporan keuangan dan ekspor PDF.')]
#[OA\Tag(name: 'Signed Files', description: 'Dokumen privat yang hanya dibuka melalui signed URL Laravel.')]
#[OA\Tag(name: 'Midtrans Webhook', description: 'Penerimaan notifikasi status transaksi dari Midtrans.')]
#[OA\Tag(name: 'Development', description: 'Endpoint bantuan lokal/testing yang tidak tersedia pada production.')]
#[OA\Response(
    response: 'Unauthenticated',
    description: 'Token tidak tersedia, tidak valid, atau sesi telah berakhir.',
    content: new OA\JsonContent(example: ['message' => 'Unauthenticated.'])
)]
#[OA\Response(
    response: 'Forbidden',
    description: 'Pengguna tidak memiliki peran atau izin yang diperlukan.',
    content: new OA\JsonContent(example: ['success' => false, 'message' => 'Anda tidak memiliki akses untuk melakukan ini.', 'data' => null])
)]
#[OA\Response(
    response: 'ValidationError',
    description: 'Data masukan tidak memenuhi aturan validasi.',
    content: new OA\JsonContent(example: ['message' => 'Mohon periksa kembali data yang dimasukkan.', 'errors' => ['field' => ['Data tidak valid.']]])
)]
#[OA\Response(
    response: 'NotFound',
    description: 'Data yang diminta tidak ditemukan.',
    content: new OA\JsonContent(example: ['message' => 'Data tidak ditemukan.'])
)]
#[OA\Response(
    response: 'RateLimited',
    description: 'Terlalu banyak permintaan dalam waktu singkat.',
    content: new OA\JsonContent(example: ['message' => 'Too Many Attempts.'])
)]
#[OA\Response(
    response: 'ServerError',
    description: 'Permintaan tidak dapat diselesaikan karena kesalahan server.',
    content: new OA\JsonContent(example: ['message' => 'Terjadi kesalahan. Silakan coba lagi.'])
)]
final class Specification
{
}
