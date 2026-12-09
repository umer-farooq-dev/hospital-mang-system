@if ($row->created_at === null)
    {{ __('messages.common.n/a') }}
@else
    <div class="badge bg-light-primary">
        <div class="mb-2">{{ \Carbon\Carbon::parse($row->created_at)->format('H:i') }}
            <div class="mt-2">
                {{ \Carbon\Carbon::parse($row->created_at)->translatedFormat('d/m/Y') }}
            </div>
        </div>
@endif
