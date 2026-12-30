<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseMedicine extends Model
{
    protected $fillable =
        [
            'purchase_no',
            'total',
            'discount',
            'tax',
            'net_amount',
            'payment_type',
            'payment_status',
            'payment_note',
            'note',
            'tenant_id',
            'store_id',
            'supplier_id',
            'invoice_number',
            'invoice_date',
            'order_number',
            'order_date',
            'delivery_date',
            'purchase_order_id',
            'validated_at',
            'validated_by',
        ];

    protected $casts = ['validated_at' => 'datetime', 'invoice_date' => 'date', 'order_date' => 'date', 'delivery_date' => 'date'];

    /** The stock clerk's receipts wait for the pharmacist when the setting asks it; the pharmacist's own are validated. */
    public static function needsValidation(): bool
    {
        // work done by the system (imports, console) is not waiting for anyone
        return auth()->check() && \App\Utils\Stock::setting('stock_entry_validation', '0') === '1' && ! canAccessRoute('medicine-purchase.validate');
    }

    public function isPending(): bool
    {
        return $this->validated_at === null;
    }

    /** The pharmacist validates: every line's lot enters the store now. */
    public function validateEntry(int $userId): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($userId) {
            $fresh = self::lockForUpdate()->findOrFail($this->id);
            if (! $fresh->isPending()) {
                return;
            }
            $fresh->forceFill(['validated_at' => now(), 'validated_by' => $userId])->save();
            foreach (PurchasedMedicine::where('purchase_medicines_id', $fresh->id)->get() as $line) {
                PurchasedMedicine::receiveLine($line, $fresh);
            }
        });
    }

    protected static function booted(): void
    {
        static::creating(function (self $purchase) {
            // the number shown on the form may have been taken meanwhile
            if (! $purchase->purchase_no || self::where('purchase_no', $purchase->purchase_no)->exists()) {
                $purchase->purchase_no = generateUniquePurchaseNumber();
            }
            if ($purchase->validated_at === null && ! self::needsValidation()) {
                $purchase->validated_at = now();
                $purchase->validated_by = auth()->id();
            }
        });
    }

    const PURCHASE_MEDICINE_CASH = 0;

    const PURCHASE_MEDICINE_CHEQUE = 1;

    const PURCHASE_MEDICINE_STRIPE = 5;

    const PURCHASE_MEDICINE_RAZORPAY = 2;

    const PURCHASE_MEDICINE_PAYSTACK = 3;

    const PURCHASE_MEDICINE_PHONEPE = 4;

    const PURCHASE_MEDICINE_FLUTTERWAVE = 6;

    public function purchasedMedcines(): HasMany
    {
        return $this->hasMany(PurchasedMedicine::class, 'purchase_medicines_id');
    }

    public function store(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function purchaseOrder(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function supplier(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** Store the goods go into: the one chosen, else the default store (saved on the purchase). */
    public function receivingStoreId(): int
    {
        if (! $this->store_id) {
            $storeId = \App\Utils\Stock::defaultStoreId();
            if (! $storeId) {
                throw new \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException(__('messages.stock.no_store'));
            }
            $this->forceFill(['store_id' => $storeId])->saveQuietly();
        }

        return (int) $this->store_id;
    }
}
