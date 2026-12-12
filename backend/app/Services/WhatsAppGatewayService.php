<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppGatewayService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.whatsapp.enabled', false)
            && filled(config('services.whatsapp.url'));
    }

    public function gatewayUrl(): string
    {
        return rtrim((string) config('services.whatsapp.url', 'http://127.0.0.1:3001'), '/');
    }

    public function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return strlen($digits) >= 10 ? $digits : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getStatus(): array
    {
        $base = [
            'enabled' => $this->isEnabled(),
            'reachable' => false,
            'connected' => false,
            'status' => $this->isEnabled() ? 'offline' : 'disabled',
            'qr_data_url' => null,
            'connected_user' => null,
            'last_error' => null,
            'gateway_url' => $this->gatewayUrl(),
            'updated_at' => null,
        ];

        if (! $this->isEnabled()) {
            $base['last_error'] = 'WHATSAPP_GATEWAY_ENABLED bernilai false pada konfigurasi backend.';

            return $base;
        }

        try {
            $response = $this->httpClient()->get($this->gatewayUrl().'/status');

            if (! $response->successful()) {
                $base['reachable'] = true;
                $base['status'] = 'error';
                $base['last_error'] = $response->json('message') ?: 'Gateway mengembalikan HTTP '.$response->status();

                return $base;
            }

            $data = $response->json('data') ?? [];

            return [
                'enabled' => true,
                'reachable' => true,
                'connected' => (bool) ($data['connected'] ?? false),
                'status' => (string) ($data['status'] ?? 'initializing'),
                'qr_data_url' => $data['qr_data_url'] ?? null,
                'connected_user' => $data['connected_user'] ?? null,
                'last_error' => $data['last_error'] ?? null,
                'gateway_url' => $this->gatewayUrl(),
                'updated_at' => $data['updated_at'] ?? null,
            ];
        } catch (Throwable $exception) {
            $base['last_error'] = 'Tidak dapat terhubung ke layanan WhatsApp Gateway. Pastikan service Node.js berjalan.';

            Log::debug('WhatsApp gateway status check failed', [
                'gateway_url' => $this->gatewayUrl(),
                'message' => $exception->getMessage(),
            ]);

            return $base;
        }
    }

    /**
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function reconnect(): array
    {
        if (! $this->isEnabled()) {
            return [
                'success' => false,
                'message' => 'WhatsApp Gateway dinonaktifkan pada konfigurasi server.',
            ];
        }

        try {
            $response = $this->httpClient()->post($this->gatewayUrl().'/reconnect');

            return [
                'success' => $response->successful(),
                'message' => (string) ($response->json('message') ?: 'Permintaan reconnect dikirim ke WhatsApp Gateway.'),
                'data' => is_array($response->json('data')) ? $response->json('data') : [],
            ];
        } catch (Throwable $exception) {
            return [
                'success' => false,
                'message' => 'Gagal menghubungi WhatsApp Gateway: '.$exception->getMessage(),
            ];
        }
    }

    /**
     * @return array{success: bool, message: string}
     */
    public function logout(): array
    {
        if (! $this->isEnabled()) {
            return [
                'success' => false,
                'message' => 'WhatsApp Gateway dinonaktifkan pada konfigurasi server.',
            ];
        }

        try {
            $response = $this->httpClient()->post($this->gatewayUrl().'/logout');

            return [
                'success' => $response->successful(),
                'message' => (string) ($response->json('message') ?: 'Sesi WhatsApp berhasil diputus.'),
            ];
        } catch (Throwable $exception) {
            return [
                'success' => false,
                'message' => 'Gagal memutus sesi WhatsApp Gateway: '.$exception->getMessage(),
            ];
        }
    }

    /**
     * @return array{success: bool, message_id: ?string, to: string, error: ?string}
     */
    public function sendMessage(string $phone, string $message): array
    {
        $normalized = $this->normalizePhone($phone);

        if (! $normalized) {
            return [
                'success' => false,
                'message_id' => null,
                'to' => $phone,
                'error' => 'Format nomor WhatsApp penerima tidak valid.',
            ];
        }

        if (! $this->isEnabled()) {
            return [
                'success' => false,
                'message_id' => null,
                'to' => $normalized,
                'error' => 'WhatsApp Gateway tidak aktif pada konfigurasi backend.',
            ];
        }

        try {
            $response = $this->httpClient()->post($this->gatewayUrl().'/send-message', [
                'phone' => $normalized,
                'message' => $message,
            ]);

            if (! $response->successful() || ! $response->json('success')) {
                return [
                    'success' => false,
                    'message_id' => null,
                    'to' => $normalized,
                    'error' => (string) ($response->json('message') ?: 'WhatsApp Gateway menolak pengiriman (HTTP '.$response->status().').'),
                ];
            }

            $data = $response->json('data') ?? [];

            return [
                'success' => true,
                'message_id' => isset($data['message_id']) ? (string) $data['message_id'] : null,
                'to' => (string) ($data['to'] ?? $normalized),
                'error' => null,
            ];
        } catch (Throwable $exception) {
            return [
                'success' => false,
                'message_id' => null,
                'to' => $normalized,
                'error' => 'WhatsApp Gateway tidak dapat dihubungi: '.$exception->getMessage(),
            ];
        }
    }

    private function httpClient()
    {
        return Http::timeout((int) config('services.whatsapp.timeout', 15))
            ->acceptJson()
            ->withHeaders([
                'X-API-Key' => (string) config('services.whatsapp.api_key', ''),
            ]);
    }
}
