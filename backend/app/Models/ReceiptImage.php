<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ReceiptImage extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'transaction_id', 'image_url', 'storage_path', 'status'];
}
