@if(Auth::user()->hasRole('Admin|Patient'))
    <div class="badge bg-light-info">
        <div class="mb-2">{{ \Carbon\Carbon::parse($row->invoice_date)->format('H:i') }}</div>
        <div>{{ \Carbon\Carbon::parse($row->invoice_date)->translatedFormat('d/m/Y') }}</div>
    </div>
@elseif(Auth::user()->hasRole('Accountant'))
    <div class="badge bg-light-info">
        <div class="mb-2">{{ \Carbon\Carbon::parse($row->invoice_date)->format('H:i') }}</div>
        <div>{{ \Carbon\Carbon::parse($row->invoice_date)->translatedFormat('d/m/Y') }}</div>
    </div>
@else
    <div class="badge bg-light-info">
        <div class="mb-2">{{ \Carbon\Carbon::parse($row->invoice_date)->format('H:i') }}</div>
        <div>{{ \Carbon\Carbon::parse($row->invoice_date)->translatedFormat('d/m/Y') }}</div>
    </div>
@endif
