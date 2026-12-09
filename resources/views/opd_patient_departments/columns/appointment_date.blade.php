@if ($row->appointment_date === null)
    {{ __('messages.common.n/a') }}
@endif
<div class="badge bg-light-info">
    <div class="mb-2">{{ \Carbon\Carbon::parse($row->appointment_date)->format('H:i') }}
    </div>
    <div>
        {{ \Carbon\Carbon::parse($row->appointment_date)->isoFormat('Do MMMM YYYY') }}
    </div>
</div>
