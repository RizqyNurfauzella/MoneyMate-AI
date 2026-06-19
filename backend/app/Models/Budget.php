<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Budget extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'category_id', 'period', 'amount', 'starts_at', 'ends_at'];

    protected $casts = [
        'amount' => 'integer',
        'starts_at' => 'date',
        'ends_at' => 'date',
    ];
}
