{{-- margin of a product: selling price - purchase price, and that gap as a share of the purchase price --}}
@if ($row->buying_price > 0 && $row->selling_price > 0)
    @php($margin = (float) $row->selling_price - (float) $row->buying_price)
    <span class="text-nowrap {{ $margin < 0 ? 'text-danger fw-bold' : '' }}" title="{{ __('messages.medicine.margin_hint') }}">
        {{ checkNumberFormat($margin, strtoupper(getCurrentCurrency())) }}
        <span class="text-muted fs-8">({{ number_format($margin / (float) $row->buying_price * 100, 0, ',', ' ') }} %)</span>
    </span>
@else
    —
@endif
