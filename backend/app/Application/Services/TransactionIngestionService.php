<?php

namespace App\Application\Services;

use App\Application\DTOs\ParsedTransactionData;
use App\Domain\Transactions\TransactionRepositoryInterface;
use App\Events\TransactionCreated;
use Illuminate\Support\Facades\DB;

final readonly class TransactionIngestionService
{
    public function __construct(
        private TransactionRepositoryInterface $transactions,
    ) {
    }

    public function ingest(ParsedTransactionData $data): string
    {
        return DB::transaction(function () use ($data): string {
            $transaction = $this->transactions->storeParsed($data);

            if ($transaction->wasRecentlyCreated) {
                TransactionCreated::dispatch($transaction->id);
            }

            return $transaction->id;
        });
    }
}
