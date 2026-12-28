<div class="d-flex pe-5 text-nowrap">
    @if($row->buying_price)
        {{ checkNumberFormat($row->buying_price, strtoupper(getCurrentCurrency())) }}
    @else
        {{__('messages.common.n/a')}}
    @endif
</div>
