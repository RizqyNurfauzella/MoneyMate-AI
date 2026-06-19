<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'wa_id',
        'name',
        'sheet_id',
    ];

    protected $hidden = [
        'remember_token',
    ];
}
