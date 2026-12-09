<div class="badge bg-light-info">
    <div class="mb-2">{{ \Carbon\Carbon::parse($row->opd_date)->format('H:i') }}</div>
    <div>{{ \Carbon\Carbon::parse($row->opd_date)->translatedFormat('d/m/Y') }}</div>
</div>
