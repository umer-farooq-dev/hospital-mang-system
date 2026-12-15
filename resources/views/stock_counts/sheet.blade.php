<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('messages.stock_count.sheet_title') }} N° {{ $count->number }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111; }
        .head { display: flex; justify-content: space-between; margin-bottom: 8px; }
        h1 { font-size: 18px; text-align: center; margin: 10px 0; font-style: italic; }
        h2 { font-size: 15px; text-align: center; margin: 4px 0 10px; }
        table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #333; padding: 4px 5px; vertical-align: top; }
        th { background: #eee; font-size: 10px; } .num { text-align: right; white-space: nowrap; } .c { text-align: center; } .muted { color: #555; }
        tr { page-break-inside: avoid; } td.blank { height: 16px; }
        .sign { margin-top: 18px; display: flex; gap: 60px; } .sign div { flex: 1; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="no-print" style="text-align:right"><button onclick="window.print()">{{ __('messages.cashier.print') }}</button></div>
<div class="head">
    <div>
        <b>{{ $settings['company_name']->value ?? getAppName() }}</b><br>
        <span class="muted">{{ $settings['hospital_address']->value ?? '' }}</span><br>
        {{ __('messages.stock_report.store') }} : <b>{{ $count->store->name ?? '' }}</b>
    </div>
    <div style="text-align:right">{{ __('messages.stock_count.sheet_country') }}<br><span class="muted">{{ __('messages.stock_count.sheet_motto') }}</span></div>
</div>
<h1>{{ __('messages.stock_count.sheet_title') }}</h1>
<h2>{{ __('messages.stock_count.sheet_title') }} N° {{ $count->number }}</h2>
<table>
    <thead>
        <tr>
            <th style="width:30px">N°</th>
            <th>{{ __('messages.stock_count.sheet_designation') }}</th>
            <th>{{ __('messages.stock_count.sheet_unit') }}</th>
            <th>{{ __('messages.stock_count.sheet_physical') }}</th>
            <th>{{ __('messages.stock_count.sheet_theoretical') }}</th>
            <th>{{ __('messages.stock_count.sheet_gap') }}</th>
            <th>{{ __('messages.stock_count.sheet_batch') }}</th>
            <th>{{ __('messages.stock_count.sheet_expiry') }}</th>
            <th style="width:18%">{{ __('messages.stock_count.sheet_observations') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($lines as $i => $line)
            @php($item = $line->stockable)
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td>{{ $item->name ?? '' }}{{ ($item && $item->dosage_form && isset($forms[$item->dosage_form])) ? ', ' . $forms[$item->dosage_form] : '' }}</td>
                <td>{{ ($item && $item->unit && isset($units[$item->unit])) ? $units[$item->unit] : '' }}</td>
                <td class="num">{{ $line->counted_quantity }}</td>
                <td class="num">{{ $showExpected ? $line->system_quantity : '' }}</td>
                <td class="num">{{ $line->counted_quantity !== null && $showExpected ? $line->counted_quantity - $line->system_quantity : '' }}</td>
                <td>{{ $line->batch_no }}</td>
                <td class="c">{{ $line->expiry_date ? \Carbon\Carbon::parse($line->expiry_date)->format('d/m/Y') : '' }}</td>
                <td></td>
            </tr>
        @empty
            @for ($i = 1; $i <= 15; $i++)
                <tr><td class="c">{{ $i }}</td><td class="blank"></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            @endfor
        @endforelse
    </tbody>
</table>
<div class="sign">
    <div>{{ __('messages.stock_count.sheet_date') }} : ....................................</div>
    <div>{{ __('messages.stock_count.sheet_signatures') }} :</div>
</div>
</body>
</html>
