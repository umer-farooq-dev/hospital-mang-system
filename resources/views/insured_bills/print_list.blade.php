<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('messages.insured_bills.title') }} · {{ $filters['from']->format('d/m/Y') }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm 10mm 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5px; color: #111; margin: 0; }
        .doc-title { text-align: center; margin: 6px 0 10px; }
        .doc-title h1 { font-size: 17px; letter-spacing: 1px; margin: 0 0 3px; text-transform: uppercase; }
        .doc-title div { color: #444; }
        .printed { text-align: right; color: #555; font-size: 10px; }
        table.list { width: 100%; border-collapse: collapse; table-layout: auto; }
        table.list th, table.list td { border: 1px solid #999; padding: 3px 4px; text-align: left; vertical-align: top; }
        table.list th { background: #eee; font-size: 9.5px; text-transform: uppercase; }
        table.list .n { text-align: right; white-space: nowrap; }
        table.list tfoot td { font-weight: bold; background: #f6f6f6; }
        .muted { color: #555; font-size: 9.5px; }
        .sign { display: flex; justify-content: space-between; margin-top: 22px; }
        .bar { text-align: right; margin-bottom: 6px; }
        @media print { .no-print { display: none !important; } thead { display: table-header-group; } tr { page-break-inside: avoid; } }
    </style>
</head>
<body>
<div class="bar no-print"><button type="button" onclick="window.print()">{{ __('messages.cashier.print') }}</button></div>
@include('layouts.letterhead')
<div class="printed">{{ __('messages.service_summary.printed_on', ['date' => now()->format('d/m/Y H:i')]) }}</div>
<div class="doc-title">
    <h1>{{ __('messages.insured_bills.title') }}</h1>
    <div>
        {{ $filters['from']->isSameDay($filters['to']) ? $filters['from']->format('d/m/Y') : __('messages.service_summary.period', ['from' => $filters['from']->format('d/m/Y'), 'to' => $filters['to']->format('d/m/Y')]) }}
        @if ($filters['insurance']) · {{ $insurances[$filters['insurance']] ?? '' }}@endif
        @if ($filters['company'] !== '') · {{ $filters['company'] }}@endif
        @if ($filters['state']) · {{ __('messages.insured_bills.states.' . $filters['state']) }}@endif
        @if ($filters['type']) · {{ __('messages.insured_bills.types.' . $filters['type']) }}@endif
        @if ($filters['operator']) · {{ __('messages.insured_bills.operator') }} : {{ $operators[$filters['operator']] ?? '' }}@endif
        @if ($search !== '') · « {{ $search }} »@endif
    </div>
</div>
@php($money = fn ($value) => number_format((float) $value, 0, ',', ' '))
<table class="list">
    <thead>
    <tr>
        <th>#</th>
        <th>{{ __('messages.insured_bills.number') }}</th>
        <th>{{ __('messages.stock.date') }}</th>
        <th>{{ __('messages.claims.patient') }}</th>
        <th>{{ __('messages.claims.voucher') }}</th>
        <th class="n">{{ __('messages.insured_bills.total') }}</th>
        <th class="n">{{ __('messages.insured_bills.reduction_short') }}</th>
        <th class="n">{{ __('messages.insured_bills.patient_share') }}</th>
        <th class="n">{{ __('messages.insured_bills.payer_share') }}</th>
        <th>{{ __('messages.insured_bills.state') }}</th>
        <th>{{ __('messages.insured_bills.insurer') }}</th>
        <th>{{ __('messages.claims.print.company') }}</th>
        <th>{{ __('messages.insured_bills.operator') }}</th>
    </tr>
    </thead>
    <tbody>
    @forelse ($rows as $n => $row)
        <tr>
            <td class="n">{{ $n + 1 }}</td>
            <td style="white-space:nowrap">{{ $row->ref }}<div class="muted">{{ __('messages.insured_bills.types.' . $row->type) }}</div></td>
            <td style="white-space:nowrap">{{ $row->date?->format('d/m/Y') }}</td>
            <td>{{ $row->patient_name }}<div class="muted">{{ $row->patient_code }}</div></td>
            <td>{{ $row->voucher }}</td>
            <td class="n">{{ $money($row->total) }}</td>
            <td class="n">{{ $money($row->reduction) }}</td>
            <td class="n">{{ $money($row->patient_amount) }}</td>
            <td class="n"><b>{{ $money($row->payer_amount) }}</b></td>
            <td>{{ __('messages.insured_bills.states.' . $row->state) }}@foreach ($row->invoices as $invoice)<div class="muted">{{ $invoice->number }}</div>@endforeach</td>
            <td>{{ $row->insurer }}</td>
            <td>{{ $row->company ?? '—' }}@if ($row->policy_number)<div class="muted">{{ __('messages.claims.print.policy') }} {{ $row->policy_number }}</div>@endif</td>
            <td>{{ $row->operator }}</td>
        </tr>
    @empty
        <tr><td colspan="13" style="text-align:center;padding:14px">{{ __('messages.insured_bills.none') }}</td></tr>
    @endforelse
    </tbody>
    @if ($rows->isNotEmpty())
        <tfoot>
        <tr>
            <td colspan="5">{{ $rows->count() }} {{ __('messages.insured_bills.lines') }}</td>
            <td class="n">{{ $money($rows->sum('total')) }}</td>
            <td class="n">{{ $money($rows->sum('reduction')) }}</td>
            <td class="n">{{ $money($rows->sum('patient_amount')) }}</td>
            <td class="n">{{ $money($rows->sum('payer_amount')) }}</td>
            <td colspan="4"></td>
        </tr>
        </tfoot>
    @endif
</table>
<div class="muted" style="margin-top:4px">{{ __('messages.insured_bills.amounts_in') }}</div>
<div class="sign"><div>{{ __('messages.insured_bills.operator') }}</div><div>{{ __('messages.admission_control.title') }}</div></div>
@if (request()->boolean('autoprint'))<script>window.addEventListener('load', () => window.print());</script>@endif
</body>
</html>
