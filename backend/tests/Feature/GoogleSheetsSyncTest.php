<?php

use App\Infrastructure\GoogleSheets\GoogleSheetsTransactionExporter;
use App\Models\Transaction;
use Illuminate\Support\Facades\Log;

it('skips Google Sheets export when integration is disabled', function () {
    config()->set('services.google_sheets.enabled', false);
    Log::spy();

    $transaction = new Transaction([
        'type' => 'expense',
        'amount' => 50000,
        'description' => 'beli bensin',
        'source' => 'whatsapp_text',
        'transaction_date' => now(),
    ]);
    $transaction->id = '019ee111-1111-7111-8111-111111111111';

    $result = app(GoogleSheetsTransactionExporter::class)->export($transaction);

    expect($result)->toBeFalse();
    Log::shouldHaveReceived('info')->withArgs(
        fn (string $message, array $context): bool => $message === 'Google Sheets sync skipped because integration is disabled.'
            && $context['transaction_id'] === $transaction->id
    );
});
