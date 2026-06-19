<?php

use App\Application\Services\FinanceInsightMessageBuilder;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Carbon\CarbonImmutable;

it('builds a friendly finance insight with a sheets link', function () {
    config()->set('services.google_sheets.spreadsheet_id', 'sheet-123');
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-06-20 10:00:00', 'Asia/Jakarta'));

    $user = User::create([
        'wa_id' => 'whatsapp:+628123456789',
        'name' => 'Rizqy',
        'sheet_id' => 'user-sheet-456',
    ]);

    $wallet = Wallet::create([
        'user_id' => $user->id,
        'name' => 'Default',
        'currency' => 'IDR',
        'is_default' => true,
    ]);

    $food = Category::create([
        'user_id' => $user->id,
        'name' => 'Food',
        'type' => 'expense',
        'is_default' => false,
    ]);

    Transaction::create([
        'user_id' => $user->id,
        'wallet_id' => $wallet->id,
        'type' => 'income',
        'amount' => 7000000,
        'description' => 'gaji kantor',
        'transaction_date' => '2026-06-20 09:00:00',
        'source' => 'whatsapp_text',
    ]);

    $transaction = Transaction::create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'wallet_id' => $wallet->id,
        'type' => 'expense',
        'amount' => 58000,
        'description' => 'beli kopi',
        'transaction_date' => '2026-06-20 09:30:00',
        'source' => 'whatsapp_text',
    ]);

    $message = app(FinanceInsightMessageBuilder::class)->build([$transaction->id]);

    expect($message)
        ->toContain('Siap, pengeluaran Rp58.000 sudah tercatat.')
        ->toContain('Hebat, kamu masih hemat.')
        ->toContain('Makanan & Minuman')
        ->toContain('https://docs.google.com/spreadsheets/d/user-sheet-456/edit');

    CarbonImmutable::setTestNow();
});
