<?php

namespace App\Domain\Transactions;

use App\Application\DTOs\ParsedTransactionData;
use App\Models\Transaction;

interface TransactionRepositoryInterface
{
    public function storeParsed(ParsedTransactionData $data): Transaction;
}
