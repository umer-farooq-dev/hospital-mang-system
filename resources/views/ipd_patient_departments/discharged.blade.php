@extends('layouts.app')
@section('title')
    {{ __('messages.ipd_discharged.title') }}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="d-md-flex align-items-center justify-content-between mb-7">
            <div>
                <h1 class="mb-2">@yield('title')</h1>
                <div class="text-muted">{{ __('messages.ipd_discharged.intro') }}</div>
            </div>
            <a href="{{ route('ipd.patient.index') }}" class="btn btn-outline-primary mt-4 mt-md-0">{{ __('messages.ipd_patient.ipd_patients') }}</a>
        </div>
    </div>
@endsection
@section('content')
    <div class="container-fluid">
        @include('flash::message')
        <div class="card">
            <div class="card-body">
                <form method="GET" action="{{ route('ipd.patient.discharged') }}" class="row g-3 align-items-end mb-6">
                    <div class="col-md-2"><label class="form-label">{{ __('messages.ipd_discharged.from') }}</label>
                        <input type="date" name="from" class="form-control" value="{{ $filters['from']->toDateString() }}"></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.ipd_discharged.to') }}</label>
                        <input type="date" name="to" class="form-control" value="{{ $filters['to']->toDateString() }}"></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.ipd_patient.doctor_id') }}</label>
                        <select name="doctor" class="form-select">
                            <option value="">{{ __('messages.filter.All') }}</option>
                            @foreach ($doctors as $id => $name)
                                <option value="{{ $id }}" {{ $filters['doctor'] === $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.admission_control.payer') }}</label>
                        <select name="insurance" class="form-select">
                            <option value="">{{ __('messages.filter.All') }}</option>
                            <option value="direct" {{ $filters['insurance'] === 'direct' ? 'selected' : '' }}>{{ __('messages.admission_control.self_pay') }}</option>
                            @foreach ($insurances as $id => $name)
                                <option value="{{ $id }}" {{ $filters['insurance'] === $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.ipd_discharged.search') }}</label>
                        <input type="text" name="search" class="form-control" value="{{ $filters['search'] }}" placeholder="{{ __('messages.ipd_discharged.search_hint') }}"></div>
                    <div class="col-md-2 text-md-end"><button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>{{ __('messages.common.filter') }}</button></div>
                </form>

                <div class="d-flex flex-wrap gap-6 mb-5 text-muted">
                    <span>{{ __('messages.ipd_discharged.count') }} : <b class="text-dark">{{ $stays->count() }}</b></span>
                    <span>{{ __('messages.admission_control.self_pay') }} : <b class="text-dark">{{ $stays->whereNull('patient_insurance_id')->count() }}</b></span>
                    <span>{{ __('messages.ipd_discharged.insured') }} : <b class="text-dark">{{ $stays->whereNotNull('patient_insurance_id')->count() }}</b></span>
                    <span>{{ __('messages.ipd_discharged.billed') }} : <b class="text-dark">{{ formatMoney($stays->sum(fn ($s) => $s->bill ? (float) $s->bill->gross_total + (float) $s->bill->other_charges - (float) $s->bill->reduction_amount : 0)) }}</b></span>
                </div>

                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle fs-7">
                        <thead>
                            <tr class="text-muted text-uppercase fs-8">
                                <th>{{ __('messages.ipd_discharged.number') }}</th>
                                <th>{{ __('messages.claims.patient') }}</th>
                                <th>{{ __('messages.ipd_patient.doctor_id') }}</th>
                                <th title="{{ __('messages.ipd_discharged.room') }}">{{ __('messages.ipd_discharged.bed') }}</th>
                                <th>{{ __('messages.admission_control.payer') }}</th>
                                <th>{{ __('messages.ipd_discharged.period') }}</th>
                                <th class="text-end">{{ __('messages.ipd_discharged.amount') }}</th>
                                <th class="text-end"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($stays as $stay)
                                @php
                                    $in = \Illuminate\Support\Carbon::parse($stay->admission_date);
                                    $out = \Illuminate\Support\Carbon::parse($stay->discharge_date);
                                @endphp
                                <tr>
                                    <td class="text-nowrap"><a href="{{ route('ipd.patient.show', $stay->id) }}">{{ $stay->ipd_number }}</a></td>
                                    <td style="min-width:140px">{{ $stay->patient->patientUser->full_name ?? '' }}<div class="text-muted fs-8">{{ $stay->patient->patient_unique_id ?? '' }}</div></td>
                                    <td style="min-width:120px">{{ $stay->doctor->doctorUser->full_name ?? '' }}</td>
                                    <td>{{ $stay->bed->name ?? '' }}</td>
                                    <td>
                                        @if ($stay->patientInsurance)
                                            <span class="badge bg-light-primary text-primary text-wrap text-start">{{ $stay->patientInsurance->insurance->name ?? '' }}</span>
                                        @else
                                            <span class="badge bg-light text-dark">{{ __('messages.admission_control.self_pay') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">{{ $in->format('d/m/Y') }}<br>→ {{ $out->format('d/m/Y') }}
                                        <div class="text-muted fs-8">{{ trans_choice('messages.ipd_discharged.days_count', $days = max(1, (int) $in->copy()->startOfDay()->diffInDays($out->copy()->startOfDay())), ['count' => $days]) }}</div></td>
                                    <td class="text-end text-nowrap">
                                        @if ($stay->bill)
                                            <div class="fw-bold">{{ formatMoney((float) $stay->bill->gross_total + (float) $stay->bill->other_charges - (float) $stay->bill->reduction_amount) }}</div>
                                            @if ((float) $stay->bill->payer_amount > 0)
                                                <div class="text-muted fs-8">{{ __('messages.admission_control.payer_short') }} {{ formatMoney($stay->bill->payer_amount) }}</div>
                                            @endif
                                        @else
                                            <span class="text-muted">{{ __('messages.ipd_discharged.not_billed') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex flex-column gap-1">
                                        <a href="{{ route('ipd.patient.show', $stay->id) }}" class="btn btn-icon btn-sm btn-light-primary" title="{{ __('messages.ipd_discharged.stay') }}"><i class="fas fa-eye"></i></a>
                                        @if ($stay->bill)
                                            <a href="{{ url('ipd-bills/' . $stay->id . '/pdf') }}" target="_blank" class="btn btn-icon btn-sm btn-primary" title="{{ __('messages.ipd_discharged.recap') }}"><i class="fas fa-file-invoice"></i></a>
                                        @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted py-8">{{ __('messages.ipd_discharged.none') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
