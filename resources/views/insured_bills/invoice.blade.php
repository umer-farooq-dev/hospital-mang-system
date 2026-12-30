<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('messages.insured_bills.invoice') }} {{ $invoices->pluck('number')->implode(', ') }}</title>
    @include('claims.detail_style')
</head>
<body>
<div class="no-print" style="text-align:right"><button onclick="window.print()">{{ __('messages.cashier.print') }}</button></div>
@php($clinic = $settings['company_name']->value ?? getAppName())
@if (!empty($texts['claim_footer']))<div class="footer">{{ $texts['claim_footer'] }}</div>@endif
@forelse ($invoices as $invoice)
    @foreach (\App\Utils\ClaimPrint::patients($invoice) as $i => $p)
        @include('claims.detail_page', ['count' => 1])
    @endforeach
@empty
    <p style="text-align:center;margin-top:40px">{{ __('messages.insured_bills.no_invoice') }}</p>
@endforelse
@if (request()->boolean('autoprint') && $invoices->isNotEmpty())<script>window.addEventListener('load', () => window.print());</script>@endif
</body>
</html>
