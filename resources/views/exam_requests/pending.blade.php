{{-- exams prescribed by a doctor and not paid yet: $requests, $patient, $current (the one being paid) --}}
@foreach ($requests as $pending)
    <div class="alert alert-{{ ($current ?? null)?->id === $pending->id ? 'success' : 'primary' }} alert-important d-flex flex-wrap align-items-center gap-3">
        <i class="fas fa-vial fs-2"></i>
        <div class="flex-grow-1">
            <div class="fw-bold">{{ __('messages.exam_requests.prescribed', ['number' => $pending->number, 'doctor' => $pending->doctor->doctorUser->full_name ?? '', 'date' => $pending->created_at->format('d/m/Y')]) }}</div>
            <div class="fs-7">{{ implode(', ', \App\Models\ExamRequest::names($pending->remaining())) }}</div>
        </div>
        @if (($current ?? null)?->id !== $pending->id)
            @canroute('reception-desk.visit')
            <a href="{{ route('reception-desk.visit', ['patient' => $patient->id, 'request' => $pending->id]) }}" class="btn btn-sm btn-primary">{{ __('messages.exam_requests.collect') }}</a>
            @endcanroute
        @endif
    </div>
@endforeach
