<?php

namespace App\Jobs;

use App\Application\Services\FinanceInsightMessageBuilder;
use App\Infrastructure\WhatsApp\TwilioWhatsAppMessenger;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

final class SendWhatsAppInsightJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, string>  $transactionIds
     */
    public function __construct(
        public readonly string $waId,
        public readonly array $transactionIds,
    ) {
    }

    public function handle(FinanceInsightMessageBuilder $builder, TwilioWhatsAppMessenger $messenger): void
    {
        try {
            $message = $builder->build($this->transactionIds);

            if ($message === null) {
                Log::warning('Interactive WhatsApp insight skipped because no transaction was found.', [
                    'wa_id' => $this->waId,
                    'transaction_ids' => $this->transactionIds,
                ]);

                return;
            }

            $messenger->send($this->waId, $message);
        } catch (\Throwable $exception) {
            Log::error('SendWhatsAppInsightJob failed.', [
                'wa_id' => $this->waId,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}
