<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('messages.stock_card.title') }} · {{ $medicine->name }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111; margin: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #444; padding: 4px 5px; }
        th { background: #f1f1f1; font-size: 11px; }
        .num { text-align: right; }
        .head td { border: none; padding: 2px 0; }
        .no-print { margin-bottom: 12px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        @media print { .no-print { display: none; } body { margin: 0; } @page { size: A4; margin: 12mm; } }
    </style>
</head>
<body>
@php
    $settings = getSettingValue();
    $balance = $opening;
    $unit = $medicine->unit ? \App\Models\MasterListItem::label('medicine_unit', $medicine->unit) : '';
    $form = $medicine->dosage_form ? \App\Models\MasterListItem::label('dosage_form', $medicine->dosage_form) : '';
@endphp
<form class="no-print" method="GET">
    <select name="store_id">@foreach ($stores as $id => $name)<option value="{{ $id }}" {{ $id == $storeId ? 'selected' : '' }}>{{ $name }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ $from->toDateString() }}">
    <input type="date" name="to" value="{{ $to->toDateString() }}">
    <button>{{ __('messages.common.filter') }}</button>
    <button type="button" onclick="window.print()">{{ __('messages.ot.print') }}</button>
</form>
<table class="head">
    <tr><td><b>{{ $settings['hospital_name']['value'] ?? getAppName() }}</b><br>{{ $stores[$storeId] ?? '' }}</td>
        <td style="text-align:right">{{ __('messages.stock_card.period', ['from' => $from->format('d/m/Y'), 'to' => $to->format('d/m/Y')]) }}</td></tr>
</table>
<h2 style="text-align:center; margin: 12px 0">{{ __('messages.stock_card.title') }}</h2>
<table class="head" style="margin-bottom:10px">
    <tr><td><b>{{ __('messages.stock_card.product') }} :</b> {{ $medicine->name }}</td><td><b>{{ __('messages.stock_card.form') }} :</b> {{ $form }}</td><td><b>{{ __('messages.stock_card.dosage') }} :</b> {{ $medicine->common_name }}</td></tr>
    <tr><td><b>{{ __('messages.stock_card.unit') }} :</b> {{ $unit }}</td>
        <td><b>{{ __('messages.stock_card.max') }} :</b> {{ $level ? $level->reorder_level + $level->reorder_quantity : '' }}</td>
        <td><b>{{ __('messages.stock_card.order_point') }} :</b> {{ $level->reorder_level ?? '' }}</td></tr>
</table>
<table>
    <thead>
    <tr>
        <th>{{ __('messages.stock_card.date') }}</th><th>{{ __('messages.stock_card.where') }}</th><th>{{ __('messages.stock_card.in') }}</th>
        <th>{{ __('messages.stock_card.out') }}</th><th>{{ __('messages.stock_card.adjust') }}</th><th>{{ __('messages.stock_card.left') }}</th>
        <th>{{ __('messages.stock_card.lot') }}</th><th>{{ __('messages.stock_card.expiry') }}</th><th>{{ __('messages.stock_card.note') }}</th>
    </tr>
    </thead>
    <tr><td>{{ $from->format('d/m/Y') }}</td><td>{{ __('messages.stock_card.report') }}</td><td style="background:#666"></td><td style="background:#666"></td><td style="background:#666"></td>
        <td class="num"><b>{{ $opening }}</b></td><td></td><td></td><td></td></tr>
    @foreach ($moves as $move)
        @php
            $balance += $move->quantity;
            $adjust = in_array($move->movement_type, ['adjustment', 'reversal'], true);
            $where = $move->movement_type === 'opening' ? __('messages.stock.opening')
                : __('messages.stock.types.' . $move->movement_type) . ' ' . $move->documentLink()[0]
                    . ($move->document instanceof \App\Models\StockTransfer ? ' · ' . $move->document->destination : '');
        @endphp
        <tr>
            <td>{{ $move->created_at->format('d/m/Y') }}</td>
            <td>{{ $where }}</td>
            <td class="num">{{ ! $adjust && $move->quantity > 0 ? $move->quantity : '' }}</td>
            <td class="num">{{ ! $adjust && $move->quantity < 0 ? -$move->quantity : '' }}</td>
            <td class="num">{{ $adjust ? ($move->quantity > 0 ? '+' : '') . $move->quantity : '' }}</td>
            <td class="num"><b>{{ $balance }}</b></td>
            <td>{{ $move->batch->batch_no ?? '' }}</td>
            <td>{{ $move->batch?->expiry_date ? \Illuminate\Support\Carbon::parse($move->batch->expiry_date)->format('m/Y') : '' }}</td>
            <td>{{ $move->note }}</td>
        </tr>
    @endforeach
</table>
</body>
</html>
