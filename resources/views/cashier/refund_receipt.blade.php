<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('messages.advance_return.paper_title') }} {{ $refund->id }}</title>
    @php
        $receipt = $refund->receipt;
        $user = $receipt->patient->patientUser;
        $width = ['a5' => '148mm', 'a4' => '210mm', 'thermal' => '80mm'][$paper] ?? '148mm';
    @endphp
    <style>
        @page { size: {{ $paper === 'thermal' ? '80mm auto' : strtoupper($paper) }}; margin: 8mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: {{ $paper === 'thermal' ? '10px' : '12px' }}; color: #111; margin: 0; }
        .receipt { width: {{ $width }}; max-width: 100%; margin: 0 auto; padding: 4mm; box-sizing: border-box; }
        .head { display: flex; gap: 10px; align-items: center; border-bottom: 2px solid #111; padding-bottom: 6px; }
        .head img { max-height: 55px; max-width: 70px; }
        .head .name { font-size: 1.35em; font-weight: bold; }
        .muted { color: #555; }
        .title { text-align: center; font-size: 1.25em; font-weight: bold; margin: 10px 0 6px; letter-spacing: 1px; }
        table { width: 100%; border-collapse: collapse; }
        .info td { padding: 2px 0; vertical-align: top; }
        .lines td { border: 1px solid #333; padding: 5px; }
        .lines td:first-child { background: #f3f3f3; width: 55%; }
        .num { text-align: right; white-space: nowrap; }
        .amount td { font-weight: bold; font-size: 1.15em; }
        .sign { margin-top: 18px; display: flex; justify-content: space-between; gap: 20px; }
        .sign div { width: 48%; }
        .sign .line { border-top: 1px solid #333; margin-top: 34px; padding-top: 3px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="receipt">
    <div class="no-print" style="text-align:right; margin-bottom:6px">
        <button onclick="window.print()">{{ __('messages.cashier.print') }}</button>
    </div>
    <div class="head">
        <img src="{{ getLogoUrl() }}" alt="">
        <div>
            <div class="name">{{ $settings['company_name']->value ?? getAppName() }}</div>
            <div class="muted">{{ $settings['hospital_address']->value ?? '' }}</div>
            <div class="muted">{{ $settings['hospital_phone']->value ?? '' }} @if (! empty($settings['hospital_email']->value)) · {{ $settings['hospital_email']->value }} @endif</div>
        </div>
    </div>
    <div class="muted" style="margin-top:4px">{{ __('messages.cashier.printed_on', ['date' => now()->format('d/m/Y'), 'time' => now()->format('H:i')]) }}</div>

    <div class="title">{{ mb_strtoupper(__('messages.advance_return.paper_title')) }} N° {{ $refund->id }}</div>

    <table class="info">
        <tr>
            <td><b>{{ __('messages.cashier.patient') }}:</b> {{ $user->full_name ?? '' }}</td>
            <td class="num"><b>ID:</b> {{ $receipt->patient->patient_unique_id }}</td>
        </tr>
        <tr>
            <td>@if ($user?->phone) {{ $user->phone }} @endif</td>
            <td class="num">{{ $refund->created_at->format('d/m/Y H:i') }}</td>
        </tr>
    </table>

    <table class="lines" style="margin-top:8px">
        @if ($refund->ipdPatientDepartment)
            <tr><td>{{ __('messages.advance_return.paper_stay') }}</td><td class="num">{{ $refund->ipdPatientDepartment->ipd_number }}</td></tr>
        @endif
        <tr><td>{{ __('messages.advance_return.paper_receipt') }}</td><td class="num">{{ $receipt->receipt_number }} · {{ $receipt->created_at->format('d/m/Y') }}</td></tr>
        <tr><td>{{ __('messages.receipts.reason') }}</td><td class="num">{{ $refund->reason_name }}</td></tr>
        <tr><td>{{ __('messages.cashier.payment_method') }}</td><td class="num">{{ mb_strtoupper(\App\Models\PaymentMethod::label($refund->payment_method) ?? '') }}</td></tr>
        <tr class="amount"><td>{{ __('messages.advance_return.paper_amount') }}</td><td class="num">{{ formatMoney($refund->amount) }}</td></tr>
    </table>

    <div class="sign">
        <div><b>{{ __('messages.cashier.cashier_signature') }}</b><br>{{ $refund->user->full_name ?? '' }} @if ($refund->counter) · {{ $refund->counter->code }} @endif<div class="line"></div></div>
        <div><b>{{ __('messages.advance_return.paper_patient_sign') }}</b><br>&nbsp;<div class="line"></div></div>
    </div>
</div>
@if (request('autoprint'))
    <script>window.addEventListener('load', function () { window.print(); });</script>
@endif
</body>
</html>
