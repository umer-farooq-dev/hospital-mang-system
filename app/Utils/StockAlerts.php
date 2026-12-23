<?php

namespace App\Utils;

use App\Models\Medicine;
use App\Models\StockBatch;
use App\Models\StockLevel;
use App\Models\Store;

/** Products of a store at or below their minimum, or above their maximum (Commandes fournisseurs > Seuils). */
class StockAlerts
{
    public static function rows(int $storeId): array
    {
        $levels = StockLevel::where('store_id', $storeId)->where('stockable_type', Medicine::class)
            ->where(fn ($q) => $q->where('reorder_level', '>', 0)->orWhere('max_level', '>', 0))->get();
        if ($levels->isEmpty()) {
            return ['low' => collect(), 'high' => collect()];
        }
        $onHand = StockBatch::where('store_id', $storeId)->where('stockable_type', Medicine::class)->whereIn('stockable_id', $levels->pluck('stockable_id'))
            ->selectRaw('stockable_id, SUM(quantity) as qty')->groupBy('stockable_id')->pluck('qty', 'stockable_id');
        $names = Medicine::whereIn('id', $levels->pluck('stockable_id'))->pluck('name', 'id');
        $row = fn ($l) => ['id' => $l->stockable_id, 'name' => $names[$l->stockable_id] ?? '', 'on_hand' => (int) ($onHand[$l->stockable_id] ?? 0),
            'min' => (int) $l->reorder_level, 'max' => (int) $l->max_level];
        $all = $levels->map($row)->filter(fn ($r) => $r['name'] !== '');

        return [
            'low' => $all->filter(fn ($r) => $r['min'] > 0 && $r['on_hand'] <= $r['min'])->sortBy('name')->values(),
            'high' => $all->filter(fn ($r) => $r['max'] > 0 && $r['on_hand'] > $r['max'])->sortBy('name')->values(),
        ];
    }

    /** Counts for the banner of the pharmacy pages, for the user's default store. */
    public static function banner(): ?array
    {
        $storeId = Stock::defaultStoreId();
        if (! $storeId || ! isset(Store::options()[$storeId])) {
            return null;
        }
        $rows = self::rows($storeId);
        if ($rows['low']->isEmpty() && $rows['high']->isEmpty()) {
            return null;
        }

        return ['store_id' => $storeId, 'store' => Store::options()[$storeId], 'low' => $rows['low'], 'high' => $rows['high']];
    }
}
