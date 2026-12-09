<div class="badge bg-light-info">
    <div class="mb-2">{{ \Carbon\Carbon::parse($row->appointment_date)->format('H:i') }}</div>
    <div>{{ \Carbon\Carbon::parse($row->appointment_date)->translatedFormat('d/m/Y') }}</div>
</div>
