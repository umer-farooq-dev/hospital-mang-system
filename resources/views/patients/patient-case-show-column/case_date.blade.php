<div class="badge bg-light-info">
    <div class="mb-2">{{ \Carbon\Carbon::parse($row->date)->format('H:i') }}</div>
    <div>{{ \Carbon\Carbon::parse($row->date)->format('d/m/Y') }}</div>
</div>
