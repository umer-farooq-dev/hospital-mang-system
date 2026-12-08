<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('messages.cashier.close_report') }} {{ $session->closing_number }}</title>
    <style>
        @page { size: A4; margin: 12mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 15px; margin: 14px 0 6px; }
        .muted { color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 4px 6px; }
        th { background: #eee; text-align: left; }
        .num { text-align: right; white-space: nowrap; }
        .void td { color: #b91c1c; text-decoration: line-through; }
        .signatures td { border: 0; width: 50%; padding-top: 28px; vertical-align: top; }
        .signatures .line { border-top: 1px solid #111; margin-top: 50px; padding-top: 4px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
@php
    $valid = $session->receipts->whereNull('voided_at');
    $cashTotal = $totals[$cashMethod] ?? 0;
    $expected = $session->expected_cash ?? ($session->opening_float + $cashTotal);
@endphp
<div class="no-print" style="text-align:right"><button onclick="window.print()">{{ __('messages.cashier.print') }}</button></div>
<h1>{{ $settings['company_name']->value ?? getAppName() }}</h1>
<div class="muted">{{ $settings['hospital_address']->value ?? '' }} · {{ $settings['hospital_phone']->value ?? '' }}</div>
<h2>{{ __('messages.cashier.close_report') }} {{ $session->closing_number ? 'N° ' . $session->closing_number : '(' . __('messages.cashier.session_open') . ')' }}</h2>
<table>
    <tr><td>{{ __('messages.cashier.counter') }}</td><td>{{ $session->counter->code }} · {{ $session->counter->name }}</td>
        <td>{{ __('messages.cashier.operator') }}</td><td>{{ $session->user->full_name }}</td></tr>
    <tr><td>{{ __('messages.cashier.opened_at') }}</td><td>{{ $session->opened_at->format('d/m/Y H:i') }}</td>
        <td>{{ __('messages.cashier.closed_at') }}</td><td>{{ $session->closed_at?->format('d/m/Y H:i') ?? '—' }}</td></tr>
</table>

<h2>{{ __('messages.cashier.summary') }}</h2>
<table>
    <tr><td>{{ __('messages.cashier.opening_float') }}</td><td class="num">{{ formatMoney($session->opening_float) }}</td></tr>
    @foreach ($totals as $method => $total)
        <tr><td>{{ \App\Models\PaymentMethod::label($method) }}</td><td class="num">{{ formatMoney($total) }}</td></tr>
    @endforeach
    <tr><th>{{ __('messages.cashier.total_collected') }}</th><th class="num">{{ formatMoney(array_sum($totals)) }}</th></tr>
    <tr><td>{{ __('messages.cashier.expected_cash') }}</td><td class="num">{{ formatMoney($expected) }}</td></tr>
    @if ($session->counted_by_method)
        @foreach ($session->counted_by_method as $method => $counted)
            <tr><td>{{ __('messages.cashier.counted') }} · {{ \App\Models\PaymentMethod::label($method) }}</td><td class="num">{{ formatMoney($counted) }}
                ({{ __('messages.cashier.difference') }} {{ formatMoney($session->differences()[$method] ?? 0) }})</td></tr>
        @endforeach
    @elseif ($session->counted_cash !== null)
        <tr><td>{{ __('messages.cashier.counted_cash') }}</td><td class="num">{{ formatMoney($session->counted_cash) }}</td></tr>
        <tr><th>{{ __('messages.cashier.difference') }}</th><th class="num">{{ formatMoney($session->counted_cash - $expected) }}</th></tr>
    @endif
    @if ($session->approval_status)
        <tr><th>{{ __('messages.cashier.approval') }}</th><th class="num">{{ $session->approval_status === 'approved'
            ? __('messages.cashier.approved_by', ['name' => $session->approver->full_name ?? '', 'date' => $session->approved_at?->format('d/m/Y H:i')]).($session->approval_note ? ' · '.$session->approval_note : '')
            : __('messages.cashier.approval_pending') }}</th></tr>
    @endif
</table>

<h2>{{ __('messages.cashier.receipts') }} ({{ $valid->count() }})</h2>
<table>
    <thead><tr><th>{{ __('messages.cashier.receipt_no') }}</th><th>{{ __('messages.cashier.time') }}</th><th>{{ __('messages.cashier.patient') }}</th><th>{{ __('messages.cashier.payment_method') }}</th><th class="num">{{ __('messages.cashier.amount') }}</th></tr></thead>
    <tbody>
        @foreach ($session->receipts->sortBy('receipt_number') as $receipt)
            <tr class="{{ $receipt->voided_at ? 'void' : '' }}">
                <td>{{ $receipt->receipt_number }}</td>
                <td>{{ $receipt->created_at->format('H:i') }}</td>
                <td>{{ $receipt->patient->patientUser->full_name ?? '' }}</td>
                <td>{{ $receipt->payment_method_name }}</td>
                <td class="num">{{ formatMoney($receipt->amount) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@if ($session->refunds->isNotEmpty())
    <h2>{{ __('messages.receipts.refunds') }} ({{ $session->refunds->count() }})</h2>
    <table>
        <thead><tr><th>{{ __('messages.cashier.receipt_no') }}</th><th>{{ __('messages.cashier.time') }}</th><th>{{ __('messages.cashier.patient') }}</th><th>{{ __('messages.receipts.reason') }}</th><th class="num">{{ __('messages.cashier.amount') }}</th></tr></thead>
        <tbody>
            @foreach ($session->refunds as $refund)
                <tr><td>{{ $refund->receipt->receipt_number }}</td><td>{{ $refund->created_at->format('H:i') }}</td>
                    <td>{{ $refund->receipt->patient->patientUser->full_name ?? '' }}</td><td>{{ $refund->reason_name }}</td>
                    <td class="num">-{{ formatMoney($refund->amount) }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endif
@if ($session->transfersOut->isNotEmpty() || $session->transfersIn->isNotEmpty())
    <h2>{{ __('messages.fund_transfer.list') }}</h2>
    <table>
        <thead><tr><th>{{ __('messages.cashier.time') }}</th><th>{{ __('messages.cash_journal.label') }}</th><th>{{ __('messages.cashier.payment_method') }}</th><th class="num">{{ __('messages.cashier.amount') }}</th></tr></thead>
        <tbody>
            @foreach ($session->transfersOut as $t)
                <tr><td>{{ $t->created_at->format('H:i') }}</td><td>{{ __('messages.fund_transfer.out', ['to' => $t->destination_name]) }}</td>
                    <td>{{ \App\Models\PaymentMethod::label($t->payment_method) }}</td><td class="num">-{{ formatMoney($t->amount) }}</td></tr>
            @endforeach
            @foreach ($session->transfersIn as $t)
                <tr><td>{{ $t->created_at->format('H:i') }}</td><td>{{ __('messages.fund_transfer.in', ['from' => $t->fromCounter->code . ' · ' . $t->fromCounter->name]) }}</td>
                    <td>{{ \App\Models\PaymentMethod::label($t->payment_method) }}</td><td class="num">{{ formatMoney($t->amount) }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endif
@if ($session->notes)
    <p class="muted">{{ $session->notes }}</p>
@endif
<table class="signatures">
    <tr>
        <td>{{ __('messages.cashier.signature_cashier') }}<div class="line">{{ $session->user->full_name ?? '' }}</div></td>
        <td>{{ __('messages.cashier.signature_accountant') }}<div class="line">{{ __('messages.cashier.signature_name_date') }}</div></td>
    </tr>
</table>
@if (request('autoprint'))
    <script>window.addEventListener('load', function () { window.print(); });</script>
@endif
</body>
</html>
