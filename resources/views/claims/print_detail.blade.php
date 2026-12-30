<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->insurance?->claim_title ?: __('messages.claims.invoice') }} {{ $invoice->number }}</title>
    @include('claims.detail_style')
</head>
<body>
<div class="no-print" style="text-align:right"><button onclick="window.print()">{{ __('messages.cashier.print') }}</button></div>
@php($clinic = $settings['company_name']->value ?? getAppName())
@if (!empty($texts['claim_footer']))<div class="footer">{{ $texts['claim_footer'] }}</div>@endif
@foreach ($patients as $i => $p)
    @include('claims.detail_page', ['count' => $patients->count()])
@endforeach
</body>
</html>
