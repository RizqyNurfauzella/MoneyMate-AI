<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ReceiptItem extends Model
{
    use HasUuids;

    protected $fillable = ['receipt_image_id', 'name', 'quantity', 'unit_price', 'total_price'];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'integer',
        'total_price' => 'integer',
    ];
}
