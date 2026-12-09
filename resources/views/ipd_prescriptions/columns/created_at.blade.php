@if ($row->created_at === null)
    {{ __('messages.common.n/a') }}
@else
    <div class="badge bg-light-info">
        <div>
            {{ \Carbon\Carbon::parse($row->created_at)->translatedFormat('d/m/Y') }}
        </div>
    </div>
@endif
