<?php

namespace App\Infrastructure\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final readonly class AiEngineClient
{
    public function parseText(string $text, string $locale = 'id-ID'): array
    {
        try {
            $response = Http::timeout((int) config('services.ai_engine.timeout'))
                ->post(config('services.ai_engine.url').'/parse-text', [
                    'text' => $text,
                    'locale' => $locale,
                ])
                ->throw();

            return $response->json();
        } catch (ConnectionException $exception) {
            Log::error('AI engine connection failed', ['message' => $exception->getMessage()]);
            throw new RuntimeException('MoneyMate sedang sulit membaca pesanmu. Coba lagi sebentar ya.');
        } catch (\Throwable $exception) {
            Log::error('AI engine request failed', ['message' => $exception->getMessage()]);
            throw new RuntimeException('Pesanmu belum berhasil diproses. Tolong kirim ulang dengan format yang lebih jelas.');
        }
    }

    public function parseTextBatch(string $text, string $locale = 'id-ID'): array
    {
        try {
            $response = Http::timeout((int) config('services.ai_engine.timeout'))
                ->post(config('services.ai_engine.url').'/parse-text-batch', [
                    'text' => $text,
                    'locale' => $locale,
                ])
                ->throw();

            return $response->json('transactions', []);
        } catch (ConnectionException $exception) {
            Log::error('AI engine batch connection failed', ['message' => $exception->getMessage()]);
            throw new RuntimeException('MoneyMate sedang sulit membaca pesanmu. Coba lagi sebentar ya.');
        } catch (\Throwable $exception) {
            Log::error('AI engine batch request failed', ['message' => $exception->getMessage()]);
            throw new RuntimeException('Pesanmu belum berhasil diproses. Tolong kirim ulang dengan format yang lebih jelas.');
        }
    }
}
