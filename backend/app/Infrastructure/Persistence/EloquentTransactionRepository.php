<?php

namespace App\Infrastructure\Persistence;

use App\Application\DTOs\ParsedTransactionData;
use App\Domain\Transactions\TransactionRepositoryInterface;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\Log;

final class EloquentTransactionRepository implements TransactionRepositoryInterface
{
    public function storeParsed(ParsedTransactionData $data): Transaction
    {
        $user = User::firstOrCreate(
            ['wa_id' => $data->waId],
            ['name' => 'WhatsApp User '.$data->waId],
        );

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Default'],
            ['currency' => 'IDR', 'is_default' => true],
        );

        $category = null;
        if ($data->categoryName) {
            $category = Category::firstOrCreate(
                ['user_id' => $user->id, 'name' => $data->categoryName, 'type' => $data->type],
                ['icon' => 'wallet', 'is_default' => false],
            );
        }

        $merchant = null;
        if ($data->merchantName) {
            $merchant = Merchant::firstOrCreate(
                ['user_id' => $user->id, 'name' => $data->merchantName],
                ['default_category_id' => $category?->id],
            );
        }

        $duplicate = Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', $data->type)
            ->where('amount', $data->amount)
            ->whereBetween('transaction_date', [
                $data->transactionDate->subMinutes(5),
                $data->transactionDate->addMinutes(5),
            ])
            ->first();

        if ($duplicate) {
            Log::info('Duplicate transaction detected', [
                'transaction_id' => $duplicate->id,
                'wa_id' => $data->waId,
            ]);

            return $duplicate;
        }

        return Transaction::create([
            'user_id' => $user->id,
            'category_id' => $category?->id,
            'merchant_id' => $merchant?->id,
            'wallet_id' => $wallet->id,
            'type' => $data->type,
            'amount' => $data->amount,
            'description' => $data->description,
            'transaction_date' => $data->transactionDate,
            'source' => $data->source,
        ]);
    }
}
