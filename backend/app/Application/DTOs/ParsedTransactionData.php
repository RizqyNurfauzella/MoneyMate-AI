<?php

namespace App\Application\DTOs;

use Carbon\CarbonImmutable;

final readonly class ParsedTransactionData
{
    public function __construct(
        public string $waId,
        public string $type,
        public int $amount,
        public ?string $description,
        public ?string $categoryName,
        public ?string $merchantName,
        public CarbonImmutable $transactionDate,
        public string $source,
        public array $rawPayload = [],
    ) {
    }

    public static function fromAiPayload(string $waId, array $payload, string $source): self
    {
        return new self(
            waId: $waId,
            type: $payload['type'] ?? 'expense',
            amount: (int) ($payload['amount'] ?? 0),
            description: $payload['description'] ?? null,
            categoryName: $payload['category'] ?? null,
            merchantName: $payload['merchant'] ?? null,
            transactionDate: CarbonImmutable::parse($payload['transaction_date'] ?? now()),
            source: $source,
            rawPayload: $payload,
        );
    }
}
