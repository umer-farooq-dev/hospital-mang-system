<?php

namespace App\Utils;

use App\Models\MasterListItem;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * DDG (dépôts des services: paediatrics, emergency, maternity...): for each department store, what it received
 * in the period, what it sent back, and what it holds now, product by product.
 */
class DepartmentStores
{
    /** Code of the "Service" store type (Master lists > Store types), the default stores of the DDG page. */
    public static function wardType(): ?int
    {
        $item = MasterListItem::where('type', 'store_type')->where('lang_key', 'like', '%store_type.ward')->first();

        return $item?->code;
    }

    /** @return Collection<int, array{store: Store, products: Collection}> */
    public static function blocks(?int $type, Carbon $from, Carbon $to): Collection
    {
        $stores = Store::where('is_active', true)->when($type, fn ($q) => $q->where('store_type', $type))->orderBy('sort_order')->orderBy('name')->get();

        return $stores->map(function (Store $store) use ($from, $to) {
            // goods that came in (sent to this store) and went back (returned from it), counted when received
            $moves = DB::table('stock_transfer_items')->join('stock_transfers', 'stock_transfers.id', '=', 'stock_transfer_items.stock_transfer_id')
                ->where('stock_transfers.status', 'received')->whereBetween('stock_transfers.received_at', [$from, $to])
                ->where(fn ($q) => $q->where('stock_transfers.to_store_id', $store->id)->orWhere('stock_transfers.from_store_id', $store->id))
                ->get(['stock_transfers.to_store_id', 'stock_transfers.kind', 'stock_transfer_items.stockable_type', 'stock_transfer_items.stockable_id', 'stock_transfer_items.quantity_sent']);
            $onHand = DB::table('stock_batches')->where('store_id', $store->id)->where('quantity', '>', 0)
                ->groupBy('stockable_type', 'stockable_id')->select('stockable_type', 'stockable_id', DB::raw('SUM(quantity) as quantity'))->get();

            $products = [];
            $row = function &($type, $id) use (&$products) {
                $products[$type.':'.$id] ??= ['type' => $type, 'id' => (int) $id, 'received' => 0, 'returned' => 0, 'on_hand' => 0];

                return $products[$type.':'.$id];
            };
            foreach ($moves as $m) {
                $r = &$row($m->stockable_type, $m->stockable_id);
                (int) $m->to_store_id === $store->id ? $r['received'] += (int) $m->quantity_sent : $r['returned'] += (int) $m->quantity_sent;
                unset($r);
            }
            foreach ($onHand as $b) {
                $r = &$row($b->stockable_type, $b->stockable_id);
                $r['on_hand'] = (int) $b->quantity;
                unset($r);
            }
            $names = self::names(collect($products));

            $products = array_filter($products, fn ($p) => $p['received'] || $p['returned'] || $p['on_hand']);

            return ['store' => $store, 'products' => collect($products)->map(fn ($p) => $p + ['name' => $names[$p['type'].':'.$p['id']] ?? '#'.$p['id']])
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()];
        });
    }

    private static function names(Collection $products): array
    {
        $names = [];
        foreach ($products->groupBy('type') as $type => $rows) {
            $table = (new $type)->getTable();
            foreach (DB::table($table)->whereIn('id', $rows->pluck('id'))->pluck('name', 'id') as $id => $name) {
                $names[$type.':'.$id] = $name;
            }
        }

        return $names;
    }
}
