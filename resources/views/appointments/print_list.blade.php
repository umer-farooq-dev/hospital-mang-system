<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('messages.appointment.print_title') }} · {{ $from->format('d/m/Y') }}</title>
    <style>
        @page { size: A4; margin: 12mm 12mm 14mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        .doc-title { text-align: center; margin: 6px 0 12px; }
        .doc-title h1 { font-size: 18px; letter-spacing: 1px; margin: 0 0 3px; text-transform: uppercase; }
        .doc-title div { color: #444; }
        .printed { text-align: right; color: #555; font-size: 10px; }
        table.list { width: 100%; border-collapse: collapse; }
        table.list th, table.list td { border: 1px solid #999; padding: 4px 5px; text-align: left; vertical-align: top; }
        table.list th { background: #eee; }
        table.list td.num { width: 22px; text-align: center; }
        table.list td.time { white-space: nowrap; }
        .day { background: #f6f6f6; font-weight: bold; }
        .filters { display: flex; flex-wrap: wrap; gap: 8px; align-items: end; margin: 8px 0 12px; padding: 8px; border: 1px solid #ddd; background: #fafafa; }
        .filters label { display: block; font-size: 10px; color: #555; margin-bottom: 2px; }
        .filters input, .filters select, .filters button { font-size: 12px; padding: 4px 6px; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
<form class="filters no-print" method="GET" action="{{ route('appointments.print-list') }}">
    <div><label>{{ __('messages.appointment.print_from') }}</label><input type="date" name="from" value="{{ $from->toDateString() }}"></div>
    <div><label>{{ __('messages.appointment.print_to') }}</label><input type="date" name="to" value="{{ $to->toDateString() }}"></div>
    @unless (getLoggedInUser()->hasRole('Doctor'))
        <div><label>{{ __('messages.case.doctor') }}</label>
            <select name="doctor_id">
                <option value="">{{ __('messages.appointment.print_all_doctors') }}</option>
                @foreach ($doctors as $id => $name)
                    <option value="{{ $id }}" {{ (int) $doctorId === (int) $id ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
        </div>
    @endunless
    <div><label>&nbsp;</label><label style="font-size:12px;color:#111"><input type="checkbox" name="with_cancelled" value="1" {{ request()->boolean('with_cancelled') ? 'checked' : '' }}> {{ __('messages.appointment.print_with_cancelled') }}</label></div>
    <div><button type="submit">{{ __('messages.appointment.print_show') }}</button></div>
    <div style="margin-left:auto"><button type="button" onclick="window.print()">{{ __('messages.cashier.print') }}</button></div>
</form>
@include('layouts.letterhead')
<div class="printed">{{ __('messages.service_summary.printed_on', ['date' => now()->format('d/m/Y H:i')]) }}</div>
<div class="doc-title">
    <h1>{{ __('messages.appointment.print_title') }}</h1>
    <div>
        {{ $from->isSameDay($to) ? $from->format('d/m/Y') : __('messages.service_summary.period', ['from' => $from->format('d/m/Y'), 'to' => $to->format('d/m/Y')]) }}
        @if ($doctorId && isset($doctors[$doctorId])) · {{ $doctors[$doctorId] }} @endif
        · {{ trans_choice('messages.appointment.print_count', $appointments->count(), ['count' => $appointments->count()]) }}
    </div>
</div>
<table class="list">
    <thead>
    <tr>
        <th>#</th>
        <th>{{ __('messages.appointment.print_time') }}</th>
        <th>{{ __('messages.case.patient') }}</th>
        <th>{{ __('messages.user.phone') }}</th>
        @unless ($doctorId)<th>{{ __('messages.case.doctor') }}</th>@endunless
        <th>{{ __('messages.appointment.description') }}</th>
        <th>{{ __('messages.common.status') }}</th>
    </tr>
    </thead>
    <tbody>
    @php $lastDay = null; $columns = $doctorId ? 6 : 7; @endphp
    @forelse ($appointments as $i => $appointment)
        @if (! $from->isSameDay($to) && $lastDay !== $appointment->opd_date->toDateString())
            @php $lastDay = $appointment->opd_date->toDateString(); @endphp
            <tr class="day"><td colspan="{{ $columns }}">{{ ucfirst($appointment->opd_date->locale(app()->getLocale())->isoFormat('dddd D MMMM YYYY')) }}</td></tr>
        @endif
        <tr>
            <td class="num">{{ $i + 1 }}</td>
            <td class="time">{{ $appointment->opd_date->format('H:i') }}</td>
            <td>{{ $appointment->patient?->patientUser?->full_name }}</td>
            <td class="time">{{ $appointment->patient?->patientUser?->phone }}</td>
            @unless ($doctorId)<td>{{ $appointment->doctor?->doctorUser?->full_name }}</td>@endunless
            <td>{{ $appointment->problem }}</td>
            <td class="time">{{ __('messages.appointment.print_status.'.$appointment->is_completed) }}</td>
        </tr>
    @empty
        <tr><td colspan="{{ $columns }}" style="text-align:center;color:#666">{{ __('messages.appointment.print_none') }}</td></tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
