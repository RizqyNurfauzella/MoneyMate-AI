<?php

use App\Application\DTOs\ParsedTransactionData;

it('maps AI payload into a parsed transaction DTO', function () {
    $dto = ParsedTransactionData::fromAiPayload('whatsapp:+628123', [
        'type' => 'expense',
        'amount' => 45000,
        'description' => 'makan ayam',
        'category' => 'Food',
        'merchant' => 'KFC',
        'transaction_date' => '2026-06-19',
    ], 'whatsapp_text');

    expect($dto->waId)->toBe('whatsapp:+628123')
        ->and($dto->amount)->toBe(45000)
        ->and($dto->categoryName)->toBe('Food')
        ->and($dto->merchantName)->toBe('KFC');
});
