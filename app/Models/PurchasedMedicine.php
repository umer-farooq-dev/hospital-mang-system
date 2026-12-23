<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * App\Models\PurchasedMedicine
 *
 * @property int $id
 * @property int $purchase_medicines_id
 * @property int|null $medicine_id
 * @property string|null $expiry_date
 * @property string $lot_no
 * @property float $tax
 * @property int $quantity
 * @property float $amount
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Medicine|null $medicines
 *
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine query()
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine whereExpiryDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine whereLotNo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine whereMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine wherePurchaseMedicinesId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine whereTax($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchasedMedicine whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class PurchasedMedicine extends Model
{
    protected $fillable =
        [
            'purchase_medicines_id',
            'medicine_id',
            'lot_no',
            'expiry_date',
            'quantity',
            'amount',
            'tax',
            'tenant_id',
        ];

    public function medicines(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    /** Each purchase line is a goods receipt: its lot goes into the purchase's store at its unit cost. */
    protected static function booted(): void
    {
        static::created(function (self $line) {
            $purchase = PurchaseMedicine::find($line->purchase_medicines_id);
            // a receipt waiting for the pharmacist puts nothing in stock yet
            if ($purchase && ! $purchase->isPending()) {
                self::receiveLine($line, $purchase);
            }
        });
    }

    /** The line's lot enters the purchase's store at its unit cost. */
    public static function receiveLine(self $line, PurchaseMedicine $purchase): void
    {
        $medicine = Medicine::find($line->medicine_id);
        if (! $medicine || (int) $line->quantity <= 0) {
            return;
        }
        \App\Utils\Stock::receive($medicine, $purchase->receivingStoreId(), (int) $line->quantity, [
            'batch_no' => $line->lot_no, 'expiry_date' => $line->expiry_date,
            'unit_cost' => (float) $line->amount / (int) $line->quantity, 'supplier_id' => $purchase->supplier_id,
        ], $purchase);
        // a product with a price rule follows its last purchase price, taxes of the line (BIC) included; free units do not count
        if ($medicine->price_rule_id && (float) $line->amount > 0) {
            $medicine->update(['buying_price' => round((float) $line->amount * (1 + (float) $line->tax / 100) / (int) $line->quantity, 2)]);
        }
    }
}
