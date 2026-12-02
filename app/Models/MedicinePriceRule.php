<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** How the selling price of a kind of product follows its purchase price (set by the admin on the stores screen). */
class MedicinePriceRule extends Model
{
    protected $fillable = ['name', 'coefficient', 'limit_price', 'coefficient_above', 'rounding', 'is_active'];

    protected $casts = ['coefficient' => 'float', 'limit_price' => 'float', 'coefficient_above' => 'float', 'rounding' => 'integer', 'is_active' => 'boolean'];

    public static function options(?int $current = null): array
    {
        return self::where('is_active', true)->when($current, fn ($q) => $q->orWhere('id', $current))->orderBy('id')->pluck('name', 'id')->all();
    }

    /** Selling price for a purchase price, null when the price is typed by hand. */
    public function sellingPrice(float $cost): ?float
    {
        if (! $this->coefficient || $cost <= 0) {
            return null;
        }
        $above = $this->limit_price !== null && $this->coefficient_above && $cost > $this->limit_price;
        $step = max(1, $this->rounding ?? 1);

        return round($cost * ($above ? $this->coefficient_above : $this->coefficient) / $step) * $step;
    }
}
