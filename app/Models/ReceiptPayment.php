<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One payment method of a receipt and the amount paid with it. */
class ReceiptPayment extends Model
{
    protected $table = 'receipt_payments';

    protected $fillable = ['receipt_id', 'payment_method', 'amount'];

    protected $casts = ['payment_method' => 'integer', 'amount' => 'float'];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }
}
