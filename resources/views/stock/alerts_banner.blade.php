{{-- Products at their minimum or above their maximum in the default store (Seuils) --}}
@php($stockAlerts = \App\Utils\StockAlerts::banner())
@if ($stockAlerts)
    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-4 py-3 mb-5">
        <i class="fas fa-exclamation-triangle fs-3 text-warning"></i>
        <div class="flex-grow-1">
            <div class="fw-bold">{{ __('messages.stock_alerts.title', ['store' => $stockAlerts['store']]) }}</div>
            <div class="fs-7">
                @if ($stockAlerts['low']->isNotEmpty())
                    <span class="me-4"><b class="text-danger">{{ $stockAlerts['low']->count() }}</b> {{ __('messages.stock_alerts.low') }} :
                        {{ $stockAlerts['low']->take(4)->pluck('name')->implode(', ') }}{{ $stockAlerts['low']->count() > 4 ? '…' : '' }}</span>
                @endif
                @if ($stockAlerts['high']->isNotEmpty())
                    <span><b class="text-primary">{{ $stockAlerts['high']->count() }}</b> {{ __('messages.stock_alerts.high') }} :
                        {{ $stockAlerts['high']->take(4)->pluck('name')->implode(', ') }}{{ $stockAlerts['high']->count() > 4 ? '…' : '' }}</span>
                @endif
            </div>
        </div>
        @canroute('purchase-orders.reorder')
            <a href="{{ route('purchase-orders.reorder', ['store_id' => $stockAlerts['store_id']]) }}" class="btn btn-sm btn-warning">{{ __('messages.stock_alerts.see') }}</a>
        @endcanroute
    </div>
@endif
@canroute('medicine-purchase.validate')
    @php($pendingEntries = \App\Models\PurchaseMedicine::whereNull('validated_at')->count())
    @if ($pendingEntries > 0)
        <div class="alert alert-info d-flex flex-wrap align-items-center gap-4 py-3 mb-5">
            <i class="fas fa-clipboard-check fs-3"></i>
            <div class="flex-grow-1 fw-bold">{{ trans_choice('messages.stock_entry.banner', $pendingEntries, ['n' => $pendingEntries]) }}</div>
            <a href="{{ route('medicine-purchase.index') }}" class="btn btn-sm btn-info">{{ __('messages.stock_entry.see') }}</a>
        </div>
    @endif
@endcanroute
