<?php

namespace App\Jobs;

use App\Application\DTOs\ParsedTransactionData;
use App\Application\Services\TransactionIngestionService;
use App\Infrastructure\AI\OcrEngineClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

final class ProcessOcrJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $waId,
        public readonly string $imageUrl,
    ) {
    }

    public function handle(OcrEngineClient $ocr, TransactionIngestionService $transactions): void
    {
        try {
            $result = $ocr->scanReceipt($this->imageUrl);
            $transactionIds = [];

            foreach ($result['transactions'] ?? [] as $parsed) {
                $transactionIds[] = $transactions->ingest(ParsedTransactionData::fromAiPayload($this->waId, $parsed, 'whatsapp_receipt'));
            }

            if ($transactionIds !== []) {
                SendWhatsAppInsightJob::dispatch($this->waId, $transactionIds);
            }
        } catch (\Throwable $exception) {
            Log::error('ProcessOcrJob failed', [
                'wa_id' => $this->waId,
                'image_url' => $this->imageUrl,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}
