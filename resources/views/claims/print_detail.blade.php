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
        .box .k { display: inline-block; min-width: 135px; font-weight: bold; } .box .k2 { display: inline-block; min-width: 110px; } .doit { font-size: 16px; font-weight: bold; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #777; padding: 3px 5px; }
        th { background: #ddd; text-align: left; font-size: 10px; } .num { text-align: right; white-space: nowrap; }
        tr.cat td { background: #eee; font-weight: bold; } tr.sub td { background: #f6f6f6; font-weight: bold; }
        .totals { margin-top: 10px; display: flex; gap: 12px; } .totals .box table td { border: 0; padding: 2px 4px; } .totals .box table.cond { margin-top: 4px; } .totals .box table.cond th, .totals .box table.cond td { border: 1px solid #777; padding: 2px 4px; }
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
@foreach ($patients as $i => $p)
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

    <div class="title">{{ mb_strtoupper($invoice->insurance?->claim_title ?: __('messages.claims.invoice')) }} N° {{ $invoice->number }}{{ $patients->count() > 1 ? '-' . ($i + 1) : '' }}</div>
    <div class="boxes">
        <div class="box">
            <div><span class="k">{{ __('messages.claims.print.patient') }} :</span> {{ $p['patient']->patientUser->full_name ?? '' }}</div>
            <div><span class="k">{{ __('messages.claims.print.address') }} :</span> {{ $p['patient']->address?->address1 ?? '' }}</div>
            <div><span class="k">{{ __('messages.claims.print.phone') }} :</span> {{ $p['patient']->patientUser->phone ?? '' }}</div>
            <div><span class="k">{{ __('messages.claims.print.rate') }} :</span> {{ $p['policy'] ? rtrim(rtrim(number_format((float) $p['policy']->effective_coverage, 2, ',', ''), '0'), ',') . ' %' : '' }}</div>
            <div><span class="k">{{ __('messages.claims.print.company') }} :</span> {{ $p['policy']->group_name ?? '' }}</div>
            <div><span class="k">{{ __('messages.claims.print.member') }} :</span> {{ $p['policy']->member_number ?? '' }}</div>
            <div><span class="k">{{ __('messages.claims.print.policy') }} :</span> {{ $p['policy']->policy_number ?? '' }}</div>
            <div><span class="k">{{ __('messages.claims.print.room') }} :</span> {{ $p['room'] ?? '' }} &nbsp; <span class="k" style="min-width:0">{{ __('messages.claims.print.voucher') }} :</span> {{ $p['voucher'] }}</div>
        </div>
        <div class="box">
            <div class="doit">{{ __('messages.claims.print.owes') }} : {{ $invoice->insurance->name ?? '' }}</div>
            @if ($invoice->insurance?->address)<div style="white-space: pre-line">{{ $invoice->insurance->address }}</div>@endif
            @if ($invoice->insurance?->phone)<div><span class="k2">{{ __('messages.claims.print.phone') }} :</span> {{ $invoice->insurance->phone }}</div>@endif
            @foreach (['tax_id', 'trade_register', 'tax_regime', 'tax_division'] as $field)
                @if ($invoice->insurance?->{$field})<div><span class="k2">{{ __('messages.insurance.' . $field) }} :</span> {{ $invoice->insurance->{$field} }}</div>@endif
            @endforeach
        </div>
    </div>
    <table>
        <thead><tr><th>{{ __('messages.claims.print.nature') }}</th><th class="num">{{ __('messages.claims.print.qty') }}</th><th class="num">{{ __('messages.claims.print.unit') }}</th><th class="num">{{ __('messages.claims.print.amount') }}</th><th class="num">{{ __('messages.claims.print.insured_part') }}</th><th class="num">{{ __('messages.claims.print.billed') }}</th></tr></thead>
        <tbody>
            @foreach ($p['categories'] as $category => $rows)
                <tr class="cat"><td colspan="6">{{ $category }}</td></tr>
                @foreach ($rows as $r)
                    <tr><td>{{ $r['description'] }}</td><td class="num">{{ $r['qty'] }}</td><td class="num">{{ formatAmount($r['unit']) }}</td><td class="num">{{ formatAmount($r['total']) }}</td><td class="num">{{ formatAmount($r['patient']) }}</td><td class="num">{{ formatAmount($r['payer']) }}</td></tr>
                @endforeach
                <tr class="sub"><td colspan="3">{{ __('messages.claims.print.total') }} {{ $category }}</td><td class="num">{{ formatAmount(collect($rows)->sum('total')) }}</td><td class="num">{{ formatAmount(collect($rows)->sum('patient')) }}</td><td class="num">{{ formatAmount(collect($rows)->sum('payer')) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <div class="totals">
        <div class="box">
            <b>{{ __('messages.claims.print.conditions') }}</b>
            <table class="cond">
                <tr><th>{{ __('messages.claims.print.amount') }}</th><th>{{ __('messages.claims.print.mode') }}</th><th>{{ __('messages.claims.print.due') }}</th></tr>
                <tr><td class="num">{{ formatAmount($p['payer_amount']) }}</td><td>{{ $texts['claim_payment_mode'] ?? '' }}</td><td>{{ $invoice->due_on?->format('d/m/Y') }}</td></tr>
            </table>
            <div style="white-space: pre-line; margin-top: 4px">{{ $texts['claim_payment_terms'] ?? '' }}</div>
        </div>
        <div class="box">
            <table>
                <tr><td>{{ __('messages.claims.print.total') }} :</td><td class="num">{{ formatAmount($p['total']) }}</td></tr>
                <tr><td>{{ __('messages.claims.print.ticket') }} :</td><td class="num">{{ formatAmount($p['patient_amount']) }}</td></tr>
                <tr><td><b>{{ __('messages.claims.print.payer_share') }} :</b></td><td class="num"><b>{{ formatAmount($p['payer_amount']) }}</b></td></tr>
            </table>
        </div>
    </div>
    <div class="words">{{ __('messages.claims.print.stopped_at') }} <b>{{ \App\Utils\ClaimPrint::inWords($p['payer_amount']) }}</b></div>
    <div class="sign"><div>{{ __('messages.claims.print.accounting') }}@if (!empty($texts['claim_signatory']) && mb_strtolower(trim($texts['claim_signatory'])) !== mb_strtolower(__('messages.claims.print.accounting')))<br><br><br><b>{{ $texts['claim_signatory'] }}</b>@endif</div><div>{{ __('messages.claims.print.contact_sign') }}</div></div>
    </div>
@endforeach
</body>
</html>
