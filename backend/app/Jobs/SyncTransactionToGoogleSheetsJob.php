<?php

namespace App\Jobs;

use App\Infrastructure\GoogleSheets\GoogleSheetsTransactionExporter;
use App\Models\Transaction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

final class SyncTransactionToGoogleSheetsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $transactionId,
    ) {
    }

    public function handle(GoogleSheetsTransactionExporter $exporter): void
    {
        $transaction = Transaction::query()
            ->with(['user', 'category', 'merchant', 'wallet'])
            ->find($this->transactionId);

        if (! $transaction) {
            Log::warning('Google Sheets sync skipped because transaction was not found.', [
                'transaction_id' => $this->transactionId,
            ]);

            return;
        }

        $exporter->export($transaction);
    }
}
