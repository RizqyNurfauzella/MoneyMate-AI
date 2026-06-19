<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Merchant extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'default_category_id',
        'user_id',
    ];
}
