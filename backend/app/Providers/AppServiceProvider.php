<?php

namespace App\Providers;

use App\Domain\Transactions\TransactionRepositoryInterface;
use App\Infrastructure\Persistence\EloquentTransactionRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TransactionRepositoryInterface::class, EloquentTransactionRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
