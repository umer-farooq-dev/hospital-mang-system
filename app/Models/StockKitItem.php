<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockKitItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['stock_kit_id', 'medicine_id', 'quantity'];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
}
