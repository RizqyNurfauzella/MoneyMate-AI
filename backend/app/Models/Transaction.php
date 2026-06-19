<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'category_id',
        'merchant_id',
        'wallet_id',
        'type',
        'amount',
        'description',
        'transaction_date',
        'source',
    ];

    protected $casts = [
        'amount' => 'integer',
        'transaction_date' => 'immutable_datetime',
    ];
}
