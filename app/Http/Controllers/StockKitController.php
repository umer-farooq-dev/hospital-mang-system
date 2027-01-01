<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\StockKit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laracasts\Flash\Flash;

/** Kits: a named list of products (surgery kit, anaesthesia kit...) used on requisitions and service requests. */
class StockKitController extends AppBaseController
{
    const LINES = 40;

    public function index(Request $request)
    {
        return view('stock_kits.index', [
            'kits' => StockKit::with('items.medicine')->orderBy('name')->get(),
            'edit' => $request->integer('edit') ? StockKit::with('items')->find($request->integer('edit')) : null,
            'medicines' => Medicine::active()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function store(Request $request)
    {
        $this->save(new StockKit, $request);

        return redirect()->route('stock-kits.index');
    }

    public function update(Request $request, StockKit $stockKit)
    {
        $this->save($stockKit, $request);

        return redirect()->route('stock-kits.index');
    }

    public function destroy(StockKit $stockKit)
    {
        $stockKit->delete();
        Flash::success(__('messages.stock_kit.deleted'));

        return redirect()->route('stock-kits.index');
    }

    private function save(StockKit $kit, Request $request): void
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'note' => 'nullable|string|max:500',
            'medicine' => 'required|array',
            'medicine.*' => 'nullable|integer|exists:medicines,id',
            'quantity' => 'required|array',
            'quantity.*' => 'nullable|integer|min:0|max:100000',
        ]);
        $lines = [];
        foreach ($data['medicine'] as $i => $id) {
            if ($id && ($qty = (int) ($data['quantity'][$i] ?? 0)) > 0) {
                $lines[$id] = ($lines[$id] ?? 0) + $qty;
            }
        }
        if (! $lines) {
            throw \Illuminate\Validation\ValidationException::withMessages(['medicine' => __('messages.stock_transfer.no_lines')]);
        }
        DB::transaction(function () use ($kit, $data, $lines, $request) {
            $kit->fill(['name' => $data['name'], 'note' => $data['note'] ?? null, 'is_active' => $request->boolean('is_active', ! $kit->exists || $kit->is_active)])->save();
            $kit->items()->delete();
            foreach ($lines as $id => $qty) {
                $kit->items()->create(['medicine_id' => $id, 'quantity' => $qty]);
            }
        });
        Flash::success(__('messages.stock_kit.saved', ['name' => $kit->name]));
    }
}
