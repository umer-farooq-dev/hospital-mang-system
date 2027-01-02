<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\Store;
use App\Utils\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Stock on hand by store and batch, and the ledger of one item. */
class StockController extends AppBaseController
{
    const FILTERS = ['in_stock', 'expiring', 'expired', 'all'];

    // What the stock page can list: kind => [model, table].
    const KINDS = ['medicines' => [Medicine::class, 'medicines'], 'items' => [\App\Models\Item::class, 'items']];

    public function index(Request $request)
    {
        $stores = Store::options();
        $storeId = (int) $request->input('store_id');
        $filter = in_array($request->input('filter'), self::FILTERS, true) ? $request->input('filter') : 'in_stock';
        $search = trim((string) $request->input('search'));
        $alertDays = Stock::expiryAlertDays();
        $today = now()->toDateString();
        $kind = isset(self::KINDS[$request->input('kind')]) ? $request->input('kind') : 'medicines';
        [$class, $table] = self::KINDS[$kind];

        $query = StockBatch::query()->join($table.' as medicines', 'medicines.id', '=', 'stock_batches.stockable_id')
            ->where('stock_batches.stockable_type', $class)
            ->whereIn('stock_batches.store_id', $storeId && isset($stores[$storeId]) ? [$storeId] : array_keys($stores))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('medicines.name', 'like', "%{$search}%")
                ->when($kind === 'medicines', fn ($q) => $q->orWhere('medicines.common_name', 'like', "%{$search}%")->orWhere('medicines.barcode', $search))
                ->orWhere('stock_batches.batch_no', $search)))
            ->when($filter === 'in_stock', fn ($q) => $q->where('stock_batches.quantity', '!=', 0))
            ->when($filter === 'expiring', fn ($q) => $q->where('stock_batches.quantity', '>', 0)
                ->whereBetween('stock_batches.expiry_date', [$today, now()->addDays($alertDays)->toDateString()]))
            ->when($filter === 'expired', fn ($q) => $q->where('stock_batches.quantity', '>', 0)->where('stock_batches.expiry_date', '<', $today));

        $value = (clone $query)->sum(DB::raw('stock_batches.quantity * stock_batches.unit_cost'));
        $batches = $query->with('store')->select('stock_batches.*', 'medicines.name as item_name')
            ->orderBy('medicines.name')->orderByRaw('stock_batches.expiry_date IS NULL')->orderBy('stock_batches.expiry_date')
            ->paginate(50)->withQueryString();

        return view('stock.index', compact('stores', 'storeId', 'filter', 'search', 'batches', 'value', 'alertDays', 'kind'));
    }

    public function movements(Request $request, Medicine $medicine)
    {
        return $this->ledger($request, $medicine);
    }

    public function itemMovements(Request $request, \App\Models\Item $item)
    {
        return $this->ledger($request, $item);
    }

    /** Stock card ("Fiche de stock", ministry layout) of one product in one store over a period, to print. */
    public function card(Request $request, Medicine $medicine)
    {
        $stores = Store::options();
        $storeId = (int) $request->input('store_id') ?: (int) array_key_first($stores);
        abort_unless(isset($stores[$storeId]), 403);
        $from = \Carbon\Carbon::parse($request->input('from') ?: now()->startOfMonth())->startOfDay();
        $to = \Carbon\Carbon::parse($request->input('to') ?: now())->endOfDay();
        $query = StockMovement::where('stockable_type', $medicine->getMorphClass())->where('stockable_id', $medicine->id)->where('store_id', $storeId);
        $opening = (int) (clone $query)->where('created_at', '<', $from)->sum('quantity');
        $moves = (clone $query)->with('batch', 'document')->whereBetween('created_at', [$from, $to])->orderBy('id')->get();
        $level = \App\Models\StockLevel::where(['store_id' => $storeId, 'stockable_type' => $medicine->getMorphClass(), 'stockable_id' => $medicine->id])->first();

        return view('stock.card', compact('medicine', 'stores', 'storeId', 'from', 'to', 'opening', 'moves', 'level'));
    }

    /** Ledger of one medicine or item (optionally one store) with the running balance. */
    private function ledger(Request $request, \Illuminate\Database\Eloquent\Model $medicine)
    {
        $stores = Store::options();
        $storeId = (int) $request->input('store_id');
        $query = StockMovement::where('stockable_type', $medicine->getMorphClass())->where('stockable_id', $medicine->id)
            ->whereIn('store_id', $storeId && isset($stores[$storeId]) ? [$storeId] : array_keys($stores));
        // ponytail: the last 300 lines with the balance before them; add paging if one item's ledger often gets longer.
        $moves = (clone $query)->with('store', 'batch', 'user', 'document')->orderByDesc('id')->limit(300)->get()->reverse()->values();
        $balance = $moves->isEmpty() ? 0 : (int) (clone $query)->where('id', '<', $moves->first()->id)->sum('quantity');

        return view('stock.movements', compact('medicine', 'stores', 'storeId', 'moves', 'balance'));
    }

    /**
     * Stock found at the start and forgotten in the opening file, one product at a time: recorded like the
     * "Stock initial" import (same history in Import des données, a line already entered is not added twice).
     */
    public function storeOpening(Request $request)
    {
        $data = $request->validate([
            'medicine_id' => 'required|integer|exists:medicines,id',
            'store_id' => ['required', 'integer', \Illuminate\Validation\Rule::in(array_keys(Store::options()))],
            'quantity' => 'required|integer|min:1|max:1000000',
            'batch_no' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date',
            'unit_cost' => 'nullable|numeric|min:0',
        ], [], ['medicine_id' => __('messages.medicine.medicine'), 'store_id' => __('messages.stock.store'), 'quantity' => __('messages.stock.quantity')]);
        $medicine = Medicine::findOrFail($data['medicine_id']);
        $store = Store::findOrFail($data['store_id']);
        $row = array_filter(['Produit' => $medicine->name, 'Dépôt' => $store->name, 'Lot' => $data['batch_no'] ?? null,
            'Péremption' => $data['expiry_date'] ?? null, 'Quantité' => (string) $data['quantity'],
            'Prix achat' => isset($data['unit_cost']) ? (string) $data['unit_cost'] : null], fn ($v) => $v !== null && $v !== '');
        $run = \App\Models\DataImportRun::create(['kind' => 'opening_stock', 'file_name' => mb_substr(__('messages.stock.opening_form_run', ['item' => $medicine->name, 'qty' => $data['quantity']]), 0, 255),
            'user_id' => auth()->id(), 'options' => ['store_id' => $store->id]]);
        $run = (new \App\Utils\DataImport('opening_stock', ['store_id' => $store->id]))->run([$row], $run);
        if ($run->created) {
            \Laracasts\Flash\Flash::success(__('messages.stock.opening_form_saved', ['qty' => $data['quantity'], 'item' => $medicine->name, 'store' => $store->name]));
        } elseif ($run->existing) {
            \Laracasts\Flash\Flash::error(__('messages.stock.opening_form_existing', ['item' => $medicine->name]));
        } else {
            \Laracasts\Flash\Flash::error(collect($run->errors)->pluck('message')->implode(' ') ?: __('messages.common.something_went_wrong'));
        }

        return redirect()->route('stock.index', ['store_id' => $store->id, 'search' => $medicine->name]);
    }
}
