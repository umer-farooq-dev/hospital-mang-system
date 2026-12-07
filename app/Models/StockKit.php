<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A named list of products prepared together (surgery kit, anaesthesia kit...), added in one go to a requisition or a service's request. */
class StockKit extends Model
{
    protected $fillable = ['name', 'note', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function items(): HasMany
    {
        return $this->hasMany(StockKitItem::class);
    }

    /** Active kits with their lines, for the request forms: id => {name, lines: [[medicine id, qty], ...]}. */
    public static function forForms(): array
    {
        return self::with('items')->where('is_active', true)->orderBy('name')->get()
            ->mapWithKeys(fn ($k) => [$k->id => ['name' => $k->name, 'lines' => $k->items->map(fn ($i) => [$i->medicine_id, $i->quantity])->all()]])->all();
    }
}
