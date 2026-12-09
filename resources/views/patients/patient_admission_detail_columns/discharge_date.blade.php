<div class="align-items-center mt-3">
    @if (!empty($row->discharge_date))
        <div class="badge bg-light-info">
            <div class="mb-2">{{ \Carbon\Carbon::parse($row->discharge_date)->format('H:i') }}</div>
            <div>{{ \Carbon\Carbon::parse($row->discharge_date)->format('d/m/Y') }}</div>
        </div>
    @else
        {{ __('messages.common.n/a') }}
    @endif
</div>
