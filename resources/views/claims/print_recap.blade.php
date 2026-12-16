<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('messages.claims.recap_title') }} · {{ $insurance->name }}</title>
    <style>
        @page { size: A4; margin: 12mm 12mm 18mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111; }
        .top { display: flex; justify-content: space-between; align-items: flex-start; }
        .clinic b { font-size: 15px; } .muted { color: #555; }
        .title { background: #ddd; font-size: 18px; font-weight: bold; text-align: center; padding: 6px; margin: 10px 0; letter-spacing: 1px; }
        .box { border: 1px solid #555; border-radius: 6px; padding: 8px; } .doit { font-size: 16px; font-weight: bold; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; } th, td { border: 1px solid #777; padding: 3px 5px; }
        th { background: #ddd; text-align: left; font-size: 10px; } .num { text-align: right; white-space: nowrap; }
        tr.company th { background: #bbb; font-size: 12px; } tr.sub td { background: #f0f0f0; font-weight: bold; }
        .totals { display: flex; justify-content: flex-end; margin-top: 10px; } .totals .box { min-width: 45%; } .totals td { border: 0; padding: 2px 4px; }
        .words { margin: 12px 0; } .sign { text-align: right; margin-top: 18px; }
        .footer { position: fixed; bottom: -12mm; left: 0; right: 0; text-align: center; font-weight: bold; font-size: 13px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="no-print" style="text-align:right"><button onclick="window.print()">{{ __('messages.cashier.print') }}</button></div>
@php($clinic = $settings['company_name']->value ?? getAppName())
@if (!empty($texts['claim_footer']))<div class="footer">{{ $texts['claim_footer'] }}</div>@endif
<div class="top">
    <div class="clinic">
        <b>{{ $clinic }}</b><br>
        <span class="muted">{{ $settings['hospital_address']->value ?? '' }}</span><br>
        <span class="muted">{{ $settings['hospital_phone']->value ?? '' }} {{ !empty($settings['hospital_email']->value) ? '· ' . $settings['hospital_email']->value : '' }}</span>
        @if (!empty($texts['claim_header_legal']))<br><span class="muted">{{ $texts['claim_header_legal'] }}</span>@endif
    </div>
    <div class="muted">{{ __('messages.stock.date') }} : {{ now()->format('d/m/Y') }}</div>
</div>

<div class="title">{{ mb_strtoupper(__('messages.claims.recap_title')) }}{{ $kind ? ' · ' . mb_strtoupper(__('messages.claims.kinds.' . $kind)) : '' }}</div>
<div style="display:flex; justify-content:flex-end; margin-bottom:10px"><div class="box" style="min-width:55%">
    <div class="doit">{{ __('messages.claims.print.owes') }} : {{ $insurance->name }}</div>
    @if ($insurance->address)<div style="white-space: pre-line">{{ $insurance->address }}</div>@endif
    @if ($insurance->phone)<div>{{ __('messages.claims.print.phone') }} : {{ $insurance->phone }}</div>@endif
    @foreach (['tax_id', 'trade_register', 'tax_regime', 'tax_division'] as $field)
        @if ($insurance->{$field})<div>{{ __('messages.insurance.' . $field) }} : {{ $insurance->{$field} }}</div>@endif
    @endforeach
    <div class="muted">{{ __('messages.claims.period') }} : {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</div>
</div></div>

@forelse ($companies as $company => $list)
    <table>
        <thead>
            <tr class="company"><th colspan="8">{{ $company !== '' ? mb_strtoupper($company) : __('messages.claims.no_company') }}</th></tr>
            <tr><th>{{ __('messages.claims.print.invoice_no') }}</th><th>{{ __('messages.stock.date') }}</th><th>{{ __('messages.claims.print.name') }}</th><th>{{ __('messages.claims.print.voucher_card') }}</th><th>{{ __('messages.claims.print.policy') }}</th><th>{{ __('messages.claims.print.member') }}</th><th class="num">{{ __('messages.claims.print.ticket') }}</th><th class="num">{{ __('messages.claims.print.to_pay') }}</th></tr>
        </thead>
        <tbody>
            @foreach ($list as $r)
                <tr><td>{{ $r->number }}</td><td class="num">{{ $r->date?->format('d/m/Y') }}</td><td>{{ $r->patient->patientUser->full_name ?? '' }}</td><td>{{ $r->voucher }}</td>
                    <td>{{ $r->policy->policy_number ?? '' }}</td><td>{{ $r->policy->member_number ?? '' }}</td><td class="num">{{ formatAmount($r->patient_amount) }}</td><td class="num">{{ formatAmount($r->payer_amount) }}</td></tr>
            @endforeach
            <tr class="sub"><td colspan="6">{{ __('messages.claims.print.total') }} {{ $company !== '' ? mb_strtoupper($company) : __('messages.claims.no_company') }}</td><td class="num">{{ formatAmount($list->sum('patient_amount')) }}</td><td class="num">{{ formatAmount($list->sum('payer_amount')) }}</td></tr>
        </tbody>
    </table>
@empty
    <p class="muted">{{ __('messages.claims.none') }}</p>
@endforelse

<div class="totals"><div class="box"><table>
    <tr><td>{{ __('messages.claims.print.total') }} :</td><td class="num">{{ formatAmount($rows->sum('total')) }}</td></tr>
    <tr><td>{{ __('messages.claims.print.ticket') }} :</td><td class="num">{{ formatAmount($rows->sum('patient_amount')) }}</td></tr>
    <tr><td><b>{{ __('messages.claims.print.rest') }} :</b></td><td class="num"><b>{{ formatAmount($rows->sum('payer_amount')) }}</b></td></tr>
</table></div></div>
<div class="words">{{ __('messages.claims.print.stopped_at') }} <b>{{ \App\Utils\ClaimPrint::inWords($rows->sum('payer_amount')) }}</b></div>
<div class="sign"><b>{{ mb_strtoupper(__('messages.claims.print.accounting')) }}</b>@if (!empty($texts['claim_signatory']) && mb_strtolower(trim($texts['claim_signatory'])) !== mb_strtolower(__('messages.claims.print.accounting')))<br><br><br><b>{{ $texts['claim_signatory'] }}</b>@endif</div>
</body>
</html>
