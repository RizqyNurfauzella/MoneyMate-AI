<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class OcrResult extends Model
{
    use HasUuids;

    protected $fillable = ['receipt_image_id', 'provider', 'raw_text', 'parsed_json', 'confidence'];

    protected $casts = [
        'parsed_json' => 'array',
        'confidence' => 'decimal:4',
    ];
}
