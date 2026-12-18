<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->insurance?->claim_title ?: __('messages.claims.invoice') }} {{ $invoice->number }}</title>
    <style>
        @page { size: A4; margin: 12mm 12mm 18mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111; }
        .top { display: flex; justify-content: space-between; align-items: flex-start; }
        .clinic b { font-size: 15px; } .muted { color: #555; }
        .title { background: #ddd; font-size: 20px; font-weight: bold; text-align: center; padding: 6px; margin: 10px 0; letter-spacing: 1px; }
        .boxes { display: flex; gap: 12px; margin-bottom: 10px; } .box { flex: 1; border: 1px solid #555; border-radius: 6px; padding: 8px; }
        .box .k { display: inline-block; min-width: 135px; font-weight: bold; } .doit { font-size: 16px; font-weight: bold; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #777; padding: 3px 5px; }
        th { background: #ddd; text-align: left; font-size: 10px; } .num { text-align: right; white-space: nowrap; }
        tr.cat td { background: #eee; font-weight: bold; } tr.sub td { background: #f6f6f6; font-weight: bold; }
        .totals { margin-top: 10px; display: flex; gap: 12px; } .totals .box table td { border: 0; padding: 2px 4px; }
        .words { margin: 12px 0; } .sign { display: flex; justify-content: space-between; margin-top: 18px; }
        .footer { position: fixed; bottom: -12mm; left: 0; right: 0; text-align: center; font-weight: bold; font-size: 13px; }
        .page { page-break-after: always; } .page:last-of-type { page-break-after: auto; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="no-print" style="text-align:right"><button onclick="window.print()">{{ __('messages.cashier.print') }}</button></div>
@php($clinic = $settings['company_name']->value ?? getAppName())
@if (!empty($texts['claim_footer']))<div class="footer">{{ $texts['claim_footer'] }}</div>@endif
<div class="page">
    <div class="top">
        <div class="clinic">
            <b>{{ $clinic }}</b><br>
            <span class="muted">{{ $settings['hospital_address']->value ?? '' }}</span><br>
            <span class="muted">{{ $settings['hospital_phone']->value ?? '' }} {{ !empty($settings['hospital_email']->value) ? '· ' . $settings['hospital_email']->value : '' }}</span>
            @if (!empty($texts['claim_header_legal']))<br><span class="muted">{{ $texts['claim_header_legal'] }}</span>@endif
        </div>
        <div class="muted">{{ __('messages.stock.date') }} : {{ $invoice->issued_on->format('d/m/Y') }}</div>
    </div>

<div class="title">{{ mb_strtoupper($invoice->insurance?->claim_title ?: __('messages.claims.invoice')) }} N° {{ $invoice->number }}</div>
<div class="boxes"><div class="box" style="flex:0 0 55%; margin-left:auto">
    <div class="doit">{{ __('messages.claims.print.owes') }} : {{ $invoice->insurance->name ?? '' }}</div>
    @if ($invoice->insurance?->address)<div style="white-space: pre-line">{{ $invoice->insurance->address }}</div>@endif
    @if ($invoice->insurance?->phone)<div>{{ __('messages.claims.print.phone') }} : {{ $invoice->insurance->phone }}</div>@endif
    @foreach (['tax_id', 'trade_register', 'tax_regime', 'tax_division'] as $field)
        @if ($invoice->insurance?->{$field})<div>{{ __('messages.insurance.' . $field) }} : {{ $invoice->insurance->{$field} }}</div>@endif
    @endforeach
    <div class="muted">{{ __('messages.claims.period') }} : {{ $invoice->period_from->format('d/m/Y') }} – {{ $invoice->period_to->format('d/m/Y') }}</div>
</div></div>
@foreach ($companies as $company => $list)
<table style="margin-bottom:8px">
    <thead><tr><th colspan="8">{{ $company !== '' ? mb_strtoupper($company) : __('messages.claims.no_company') }}</th></tr>
    <tr><th>{{ __('messages.claims.print.invoice_no') }}</th><th>{{ __('messages.stock.date') }}</th><th>{{ __('messages.claims.print.name') }}</th><th>{{ __('messages.claims.print.voucher_card') }}</th><th>{{ __('messages.claims.print.policy') }}</th><th>{{ __('messages.claims.print.member') }}</th><th class="num">{{ __('messages.claims.print.ticket') }}</th><th class="num">{{ __('messages.claims.print.to_pay') }}</th></tr></thead>
    <tbody>
        @foreach ($list as $r)
            <tr><td>{{ $r->number }}</td><td class="num">{{ $r->date?->format('d/m/Y') }}</td><td>{{ $r->patient->patientUser->full_name ?? '' }}</td><td>{{ $r->voucher }}</td>
                <td>{{ $r->policy->policy_number ?? '' }}</td><td>{{ $r->policy->member_number ?? '' }}</td><td class="num">{{ formatAmount($r->patient_amount) }}</td><td class="num">{{ formatAmount($r->payer_amount) }}</td></tr>
        @endforeach
        <tr class="sub"><td colspan="6">{{ __('messages.claims.print.total') }} {{ $company !== '' ? mb_strtoupper($company) : __('messages.claims.no_company') }}</td><td class="num">{{ formatAmount($list->sum('patient_amount')) }}</td><td class="num">{{ formatAmount($list->sum('payer_amount')) }}</td></tr>
    </tbody>
</table>
@endforeach
<div class="totals"><div class="box" style="flex:0 0 45%; margin-left:auto"><table>
    <tr><td>{{ __('messages.claims.print.total') }} :</td><td class="num">{{ formatAmount($invoice->lines->sum('total')) }}</td></tr>
    <tr><td>{{ __('messages.claims.print.ticket') }} :</td><td class="num">{{ formatAmount($invoice->lines->sum('patient_amount')) }}</td></tr>
    <tr><td><b>{{ __('messages.claims.print.rest') }} :</b></td><td class="num"><b>{{ formatAmount($invoice->lines->sum('payer_amount')) }}</b></td></tr>
</table></div></div>
<div class="words">{{ __('messages.claims.print.stopped_at') }} <b>{{ \App\Utils\ClaimPrint::inWords($invoice->lines->sum('payer_amount')) }}</b></div>
<div class="sign"><div></div><div><b>{{ mb_strtoupper(__('messages.claims.print.accounting')) }}</b>@if (!empty($texts['claim_signatory']) && mb_strtolower(trim($texts['claim_signatory'])) !== mb_strtolower(__('messages.claims.print.accounting')))<br><br><br><b>{{ $texts['claim_signatory'] }}</b>@endif</div></div>
</div>
</body>
</html>
