<?php

use App\Jobs\SyncTransactionToGoogleSheetsJob;
use App\Infrastructure\GoogleSheets\GoogleSheetsDashboardBuilder;
use App\Models\Transaction;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('queue:work --stop-when-empty')->everyMinute()->withoutOverlapping();

Artisan::command('sheets:sync-existing {--wa_id=} {--limit=100}', function (): int {
    $query = Transaction::query()
        ->with('user')
        ->latest()
        ->limit((int) $this->option('limit'));

    if ($this->option('wa_id')) {
        $query->whereHas('user', fn ($userQuery) => $userQuery->where('wa_id', $this->option('wa_id')));
    }

    $transactions = $query->get();

    foreach ($transactions as $transaction) {
        SyncTransactionToGoogleSheetsJob::dispatch($transaction->id);
    }

    $this->info("Dispatched {$transactions->count()} Google Sheets sync job(s).");

    return 0;
})->purpose('Dispatch Google Sheets sync jobs for existing transactions.');

Artisan::command('sheets:setup-dashboard', function (GoogleSheetsDashboardBuilder $dashboard): int {
    $dashboard->build();
    $this->info('Google Sheets dashboard has been formatted.');

    return 0;
})->purpose('Create and format the MoneyMate Google Sheets dashboard.');
