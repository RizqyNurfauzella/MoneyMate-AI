<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AiInsight extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'type', 'title', 'content', 'metadata'];

    protected $casts = [
        'metadata' => 'array',
    ];
}
