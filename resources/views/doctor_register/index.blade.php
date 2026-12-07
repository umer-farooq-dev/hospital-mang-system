@extends('layouts.app')
@section('title')
    {{ __('messages.doctor_register.title') }}
@endsection
@section('content')
    @php
        $canMove = canAccessRoute('doctor-register.visit.update');
        $canRemove = canAccessRoute('doctor-register.visit.destroy');
        $patientName = fn ($p) => ($p?->patientUser?->full_name ?? '') . ($p?->patient_unique_id ? ' (' . $p->patient_unique_id . ')' : '');
    @endphp
    <div class="container-fluid">
        @include('flash::message')
        @include('layouts.errors')
        <div class="card mb-7">
            <div class="card-body">
                <div class="form-text mb-5">{{ __('messages.doctor_register.hint') }}</div>
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">{{ __('messages.doctor_register.doctor') }}</label>
                        {{ Form::select('doctor_id', $doctors, $doctorId, ['class' => 'form-select', 'data-control' => 'select2', 'placeholder' => __('messages.common.choose'), 'required']) }}
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">{{ __('messages.cashier_control.from') }}</label>
                        <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">{{ __('messages.cashier_control.to') }}</label>
                        <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control">
                    </div>
                    <div class="col-md-2"><button class="btn btn-primary w-100">{{ __('messages.common.filter') }}</button></div>
                </form>
            </div>
        </div>
        @if ($doctorId)
            @foreach (['visits' => $visits, 'orders' => $orders] as $kind => $rows)
                <div class="card mb-7">
                    <div class="card-body">
                        <h5 class="mb-4">{{ __('messages.doctor_register.' . $kind) }} <span class="badge bg-light-primary text-primary ms-1">{{ $rows->count() }}</span></h5>
                        <div class="table-responsive">
                            <table class="table table-row-dashed align-middle mb-0">
                                <thead>
                                    <tr class="text-muted fs-7 text-uppercase">
                                        <th>{{ __('messages.cashier_control.date') }}</th>
                                        <th>{{ __('messages.doctor_register.patient') }}</th>
                                        <th>{{ __('messages.doctor_register.what') }}</th>
                                        <th>{{ __('messages.doctor_register.payment') }}</th>
                                        @if ($canMove)<th>{{ __('messages.doctor_register.move') }}</th>@endif
                                        @if ($canRemove)<th></th>@endif
                                    </tr>
                                </thead>
                                @forelse ($rows as $row)
                                    @php
                                        $isVisit = $kind === 'visits';
                                        $paid = $isVisit ? in_array($row->id, $paidVisits, true) : $row->items->contains(fn ($i) => in_array($i->id, $paidItems, true));
                                        $route = $isVisit ? 'visit' : 'order';
                                    @endphp
                                    <tr>
                                        <td>{{ ($isVisit ? $row->appointment_date : $row->ordered_at)?->translatedFormat('d/m/Y H:i') }}</td>
                                        <td>{{ $patientName($row->patient) }}</td>
                                        <td>{{ $isVisit ? __('messages.doctor_register.consultation') . ' ' . $row->opd_number : $row->items->pluck('description')->implode(', ') }}</td>
                                        <td>
                                            <span class="badge {{ $paid ? 'bg-light-success text-success' : 'bg-light-warning text-warning' }}">{{ __('messages.doctor_register.' . ($paid ? 'paid_badge' : 'unpaid_badge')) }}</span>
                                        </td>
                                        @if ($canMove)
                                            <td>
                                                {{ Form::open(['route' => ['doctor-register.' . $route . '.update', $row->id], 'method' => 'put', 'class' => 'd-flex gap-2']) }}
                                                {{ Form::select('doctor_id', $doctors, $row->doctor_id, ['class' => 'form-select form-select-sm', 'required']) }}
                                                <button class="btn btn-sm btn-light-primary">{{ __('messages.common.save') }}</button>
                                                {{ Form::close() }}
                                            </td>
                                        @endif
                                        @if ($canRemove)
                                            <td class="text-end">
                                                @unless ($paid)
                                                    {{ Form::open(['route' => ['doctor-register.' . $route . '.destroy', $row->id], 'method' => 'delete']) }}
                                                    <button class="btn btn-sm btn-light-danger">{{ __('messages.doctor_register.remove') }}</button>
                                                    {{ Form::close() }}
                                                @endunless
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted">{{ __('messages.cashier_control.none') }}</td></tr>
                                @endforelse
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
@endsection
