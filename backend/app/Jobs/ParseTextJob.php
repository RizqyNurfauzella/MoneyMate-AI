<?php

namespace App\Jobs;

use App\Application\DTOs\ParsedTransactionData;
use App\Application\Services\TransactionIngestionService;
use App\Infrastructure\AI\AiEngineClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

final class ParseTextJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $waId,
        public readonly string $text,
    ) {
    }

    public function handle(AiEngineClient $ai, TransactionIngestionService $transactions): void
    {
        try {
            $parsedTransactions = $ai->parseTextBatch($this->text);
            $transactionIds = [];

            foreach ($parsedTransactions as $parsed) {
                $transactionIds[] = $transactions->ingest(ParsedTransactionData::fromAiPayload($this->waId, $parsed, 'whatsapp_text'));
            }

            if ($transactionIds !== []) {
                SendWhatsAppInsightJob::dispatch($this->waId, $transactionIds);
            }
        } catch (\Throwable $exception) {
            Log::error('ParseTextJob failed', [
                'wa_id' => $this->waId,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}
