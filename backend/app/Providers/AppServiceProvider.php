<?php

namespace App\Providers;

use App\Domain\Transactions\TransactionRepositoryInterface;
use App\Events\TransactionCreated;
use App\Jobs\SyncTransactionToGoogleSheetsJob;
use App\Infrastructure\Persistence\EloquentTransactionRepository;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TransactionRepositoryInterface::class, EloquentTransactionRepository::class);
    }

    public function boot(): void
    {
        Event::listen(TransactionCreated::class, function (TransactionCreated $event): void {
            SyncTransactionToGoogleSheetsJob::dispatch($event->transactionId);
        });
    }
}
