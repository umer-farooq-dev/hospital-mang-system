<div class="badge bg-light-info mt-1">
    <div class="mb-2">{{ \Carbon\Carbon::parse($row->admission_date)->format('H:i') }}</div>
    <div>{{ \Carbon\Carbon::parse($row->admission_date)->format('d/m/Y') }}</div>
</div>
