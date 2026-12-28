<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('messages.service_summary.title') }} · {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</title>
    <style>
        @page { size: A4; margin: 12mm 12mm 14mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        .doc-title { text-align: center; margin: 6px 0 14px; }
        .doc-title h1 { font-size: 20px; letter-spacing: 1px; margin: 0 0 3px; text-transform: uppercase; }
        .doc-title div { color: #444; }
        .printed { text-align: right; color: #555; font-size: 10px; }
        @media print { .no-print { display: none; } }
    </style>
    @include('service_summary.styles')
</head>
<body>
<div class="no-print" style="text-align:right; margin-bottom:8px"><button onclick="window.print()">{{ __('messages.cashier.print') }}</button></div>
@include('layouts.letterhead')
<div class="printed">{{ __('messages.service_summary.printed_on', ['date' => now()->format('d/m/Y H:i')]) }}</div>
<div class="doc-title">
    <h1>{{ __('messages.service_summary.title') }}</h1>
    <div>{{ __('messages.service_summary.period', ['from' => $from->format('d/m/Y'), 'to' => $to->format('d/m/Y')]) }}</div>
</div>
@include('service_summary.table')
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
</body>
</html>
