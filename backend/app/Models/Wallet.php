<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'name',
        'currency',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];
}
