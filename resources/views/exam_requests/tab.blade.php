<div class="card">
    <div class="card-body">
        @canroute('exam-requests.store')
        @if ($errors->hasAny(['tests', 'tests.*', 'outside_exams', 'clinical_info']))
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        {{ Form::open(['route' => ['exam-requests.store', $opdPatientDepartment->id], 'method' => 'post', 'class' => 'row g-5 mb-7']) }}
        <div class="col-12">
            {{ Form::label('examRequestTests', __('messages.exam_orders.exams') . ':', ['class' => 'form-label']) }}
            {{ Form::select('tests[]', \App\Models\ExamOrder::catalogue(), old('tests'), ['class' => 'form-select', 'multiple', 'id' => 'examRequestTests', 'data-control' => 'select2', 'data-width' => '100%', 'data-placeholder' => __('messages.exam_orders.choose_exams')]) }}
        </div>
        <div class="col-md-6">
            {{ Form::label('outside_exams', __('messages.exam_requests.outside') . ':', ['class' => 'form-label']) }}
            {{ Form::textarea('outside_exams', old('outside_exams'), ['class' => 'form-control', 'rows' => 3, 'maxlength' => 2000, 'placeholder' => __('messages.exam_requests.outside_hint')]) }}
        </div>
        <div class="col-md-6">
            {{ Form::label('clinical_info', __('messages.exam_requests.clinical_info') . ':', ['class' => 'form-label']) }}
            {{ Form::textarea('clinical_info', old('clinical_info'), ['class' => 'form-control', 'rows' => 3, 'maxlength' => 2000]) }}
        </div>
        <div class="col-12 text-end">
            <button class="btn btn-primary"><i class="fas fa-vial me-2"></i>{{ __('messages.exam_requests.save') }}</button>
        </div>
        {{ Form::close() }}
        @endcanroute

        @php
            $reports = \App\Models\ExamOrder::where('patient_id', $opdPatientDepartment->patient_id)
                ->whereHas('items', fn ($q) => $q->whereIn('status', ['validated', 'released']))->with('items')->latest('id')->limit(20)->get();
        @endphp
        @if ($reports->isNotEmpty() && canAccessRoute('exam-orders.report'))
            <h5 class="mb-3">{{ __('messages.lab.results_title') }}</h5>
            <div class="d-flex flex-wrap gap-2 mb-7">
                @foreach ($reports as $report)
                    <a href="{{ route('exam-orders.report', $report->id) }}" target="_blank" class="btn btn-sm btn-light-success">
                        <i class="fas fa-file-medical me-1"></i>{{ $report->ordered_at?->format('d/m/Y') }} · {{ \Illuminate\Support\Str::limit($report->items->whereIn('status', ['validated', 'released'])->pluck('description')->implode(', '), 60) }}
                    </a>
                @endforeach
            </div>
        @endif
        @php
            $examRequests = \App\Models\ExamRequest::with('doctor.doctorUser')->where('patient_id', $opdPatientDepartment->patient_id)->latest('id')->get();
        @endphp
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle">
                <thead>
                    <tr class="text-muted fw-bolder fs-7 text-uppercase">
                        <th>{{ __('messages.cashier.date') }}</th>
                        <th>{{ __('messages.exam_requests.number') }}</th>
                        <th>{{ __('messages.exam_orders.exams') }}</th>
                        <th>{{ __('messages.exam_orders.prescriber') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($examRequests as $examRequest)
                        @php
                            $remaining = $examRequest->remaining();
                        @endphp
                        <tr class="{{ $examRequest->cancelled_at ? 'text-decoration-line-through text-muted' : '' }}">
                            <td class="text-nowrap">{{ $examRequest->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-nowrap">{{ $examRequest->number }}</td>
                            <td>
                                {{-- orange: not paid yet --}}
                                @foreach (\App\Models\ExamRequest::names($examRequest->tests ?? []) as $key => $name)
                                    <span class="badge bg-light-{{ in_array($key, $remaining, true) ? 'warning' : 'success' }} me-1 mb-1">{{ $name }}</span>
                                @endforeach
                                @if ($examRequest->outside_exams)
                                    <div class="text-muted fs-7">{{ __('messages.exam_requests.outside') }} : {{ $examRequest->outside_exams }}</div>
                                @endif
                            </td>
                            <td>{{ $examRequest->doctor->doctorUser->full_name ?? '' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('exam-requests.show', $examRequest->id) }}" target="_blank" class="btn btn-sm btn-light-success" title="{{ __('messages.cashier.print') }}"><i class="fas fa-print"></i></a>
                                @if (! $examRequest->cancelled_at && ! $examRequest->placed_tests && $examRequest->opd_patient_department_id)
                                    @canroute('exam-requests.destroy')
                                    {{ Form::open(['route' => ['exam-requests.destroy', $examRequest->id], 'method' => 'delete', 'class' => 'd-inline']) }}
                                    <button class="btn btn-sm btn-light-danger" title="{{ __('messages.exam_requests.cancel') }}"><i class="fas fa-times"></i></button>
                                    {{ Form::close() }}
                                    @endcanroute
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">{{ __('messages.exam_orders.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
    // back from saving: open this tab
    window.addEventListener('load', () => {
        if (location.hash === '#opdExamRequests' || {{ $errors->hasAny(['tests', 'tests.*', 'outside_exams', 'clinical_info']) ? 'true' : 'false' }}) {
            document.getElementById('opdExamRequestsTab')?.click();
        }
    });
</script>
