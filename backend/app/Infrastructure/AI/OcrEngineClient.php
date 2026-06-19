<?php

namespace App\Infrastructure\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final readonly class OcrEngineClient
{
    public function scanReceipt(string $imageUrl, string $locale = 'id-ID'): array
    {
        try {
            $response = Http::timeout((int) config('services.ocr_engine.timeout'))
                ->post(config('services.ocr_engine.url').'/ocr', [
                    'image_url' => $imageUrl,
                    'locale' => $locale,
                ])
                ->throw();

            return $response->json();
        } catch (\Throwable $exception) {
            Log::error('OCR engine request failed', [
                'message' => $exception->getMessage(),
                'image_url' => $imageUrl,
            ]);

            throw new RuntimeException('Struknya belum bisa dibaca. Pastikan foto jelas, lalu kirim ulang ya.');
        }
    }
}
