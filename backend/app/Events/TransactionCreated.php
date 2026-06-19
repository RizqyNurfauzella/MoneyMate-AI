<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class TransactionCreated
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly string $transactionId,
    ) {
    }
}
