@if ($row->report_date === null)
    {{ __('messages.common.n/a') }}
@else
    <div class="badge bg-light-info">
        <div class="mb-2">{{ \Carbon\Carbon::parse($row->report_date)->format('H:i') }}</div>
        <div>{{ \Carbon\Carbon::parse($row->report_date)->translatedFormat('d/m/Y') }}</div>
    </div>
@endif
