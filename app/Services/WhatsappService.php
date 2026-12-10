<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim pesan WhatsApp (driver WAHA self-hosted gratis atau gateway HTTP lain).
 * Aktifkan dengan mengisi WAHA_URL di berkas .env.
 */
class WhatsappService
{
    public function aktif(): bool
    {
        return filled(config('services.waha.url'));
    }

    public function kirim(?string $nomorTujuan, string $pesan): bool
    {
        if (! $this->aktif() || blank($nomorTujuan)) {
            return false;
        }

        $nomor = preg_replace('/[^0-9]/', '', $nomorTujuan);
        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }

        try {
            $url = rtrim((string) config('services.waha.url'), '/').'/api/sendText';
            $apiKey = (string) config('services.waha.api_key');

            $resp = Http::timeout(10)
                ->withHeaders($apiKey !== '' ? ['X-Api-Key' => $apiKey] : [])
                ->post($url, [
                    'session' => config('services.waha.session', 'default'),
                    'chatId' => $nomor.'@c.us',
                    'text' => $pesan,
                ]);

            return $resp->successful();
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim WhatsApp WAHA: '.$e->getMessage());

            return false;
        }
    }
}
