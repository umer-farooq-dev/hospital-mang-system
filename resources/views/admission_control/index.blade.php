@extends('layouts.app')
@section('title')
    {{ __('messages.admission_control.title') }}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="mb-7">
            <h1 class="mb-2">@yield('title')</h1>
            <div class="text-muted">{{ __('messages.admission_control.intro') }}</div>
        </div>
    </div>
@endsection
@section('content')
    <div class="container-fluid">
        @include('flash::message')
        <div class="card">
            <div class="card-body">
                <form method="GET" action="{{ route('admission-control.index') }}" class="row g-3 align-items-end mb-6">
                    <div class="col-md-2"><label class="form-label">{{ __('messages.reception_report.from') }}</label>
                        <input type="date" name="from" class="form-control" value="{{ $filters['from']->toDateString() }}"></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.reception_report.to') }}</label>
                        <input type="date" name="to" class="form-control" value="{{ $filters['to']->toDateString() }}"></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.admission_control.payer') }}</label>
                        <select name="insurance" class="form-select">
                            <option value="">{{ __('messages.filter.All') }}</option>
                            <option value="direct" {{ $filters['insurance'] === 'direct' ? 'selected' : '' }}>{{ __('messages.admission_control.self_pay') }}</option>
                            @foreach ($insurances as $id => $name)
                                <option value="{{ $id }}" {{ $filters['insurance'] === $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.admission_control.type') }}</label>
                        <select name="type" class="form-select">
                            <option value="">{{ __('messages.filter.All') }}</option>
                            @foreach (\App\Utils\AdmissionControl::TYPES as $type)
                                <option value="{{ $type }}" {{ $filters['type'] === $type ? 'selected' : '' }}>{{ __('messages.admission_control.types.' . $type) }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-2">
                        <label class="form-check form-check-custom mt-8">
                            <input type="checkbox" name="incomplete" value="1" class="form-check-input" {{ $filters['incomplete'] ? 'checked' : '' }}>
                            <span class="form-check-label">{{ __('messages.admission_control.only_incomplete') }}</span>
                        </label></div>
                    <div class="col-md-2 text-md-end"><button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>{{ __('messages.common.filter') }}</button></div>
                </form>

                <div class="d-flex flex-wrap gap-6 mb-5 text-muted">
                    <span>{{ __('messages.admission_control.count') }} : <b class="text-dark">{{ $rows->count() }}</b></span>
                    <span>{{ __('messages.admission_control.incomplete') }} : <b class="text-danger">{{ $rows->filter(fn ($r) => $r->missing)->count() }}</b></span>
                    <span>{{ __('messages.claims.payer_share') }} : <b class="text-dark">{{ formatMoney($rows->sum('payer_amount')) }}</b></span>
                    <span>{{ __('messages.claims.patient_share') }} : <b class="text-dark">{{ formatMoney($rows->sum('patient_amount')) }}</b></span>
                </div>

                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle fs-7">
                        <thead>
                            <tr class="text-muted text-uppercase fs-8">
                                <th>{{ __('messages.stock.date') }}</th>
                                <th>{{ __('messages.claims.patient') }}</th>
                                <th>{{ __('messages.claims.act') }}</th>
                                <th>{{ __('messages.admission_control.payer') }}</th>
                                <th style="min-width:110px">{{ __('messages.claims.voucher') }}</th>
                                <th style="min-width:110px">{{ __('messages.claims.print.policy') }}</th>
                                <th style="min-width:100px">{{ __('messages.claims.print.member') }}</th>
                                <th style="min-width:110px">{{ __('messages.claims.print.company') }}</th>
                                <th class="text-end">{{ __('messages.admission_control.amounts') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                @php($form = 'ac-' . $row->type . '-' . $row->id)
                                @php($bad = fn ($field) => in_array($field, $row->missing) ? 'is-invalid' : '')
                                <tr style="{{ $row->missing ? 'background:#fff7f7; box-shadow: inset 4px 0 0 #f1416c' : '' }}">
                                    <td class="text-nowrap">{{ $row->date?->format('d/m/Y H:i') }}</td>
                                    <td>{{ $row->patient->patientUser->full_name ?? '' }}<div class="text-muted fs-8">{{ $row->patient->patient_unique_id ?? '' }}</div></td>
                                    <td>
                                        <span class="badge bg-light-primary text-primary mb-1">{{ __('messages.admission_control.types.' . $row->type) }}</span>
                                        <div>@if ($row->link)<a href="{{ $row->link }}">{{ $row->act }}</a>@else{{ $row->act }}@endif</div>
                                        @if ($row->author)<div class="text-muted fs-8">{{ __('messages.claims.entered_by', ['name' => $row->author]) }}</div>@endif
                                    </td>
                                    <td>{{ $row->policy?->insurance?->name ?? __('messages.admission_control.self_pay') }}
                                        @if ($row->policy)<div class="text-muted fs-8">{{ rtrim(rtrim(number_format((float) $row->policy->effective_coverage, 2, ',', ''), '0'), ',') }} %</div>@endif</td>
                                    @if ($row->policy)
                                        <td><input form="{{ $form }}" name="voucher_number" value="{{ $row->voucher }}" maxlength="50" class="form-control form-control-sm {{ $bad('voucher') }}"></td>
                                        <td><input form="{{ $form }}" name="policy_number" value="{{ $row->policy->policy_number }}" maxlength="100" class="form-control form-control-sm {{ $bad('policy') }}"></td>
                                        <td><input form="{{ $form }}" name="member_number" value="{{ $row->policy->member_number }}" maxlength="100" class="form-control form-control-sm {{ $bad('member') }}"></td>
                                        <td><input form="{{ $form }}" name="group_name" value="{{ $row->policy->group_name }}" maxlength="150" class="form-control form-control-sm"></td>
                                    @else
                                        <td colspan="4" class="text-muted">—</td>
                                    @endif
                                    <td class="text-end text-nowrap">
                                        <div class="fw-bold">{{ formatMoney($row->total) }}</div>
                                        <div class="text-muted fs-8">{{ __('messages.admission_control.payer_short') }} {{ formatMoney($row->payer_amount) }}</div>
                                        <div class="text-muted fs-8">{{ __('messages.admission_control.patient_short') }} {{ formatMoney($row->patient_amount) }}</div>
                                    </td>
                                    <td>
                                        @if ($row->policy)
                                            @canroute('admission-control.update')
                                                <form id="{{ $form }}" method="POST" action="{{ route('admission-control.update', [$row->type, $row->id]) }}">@csrf</form>
                                                <button type="submit" form="{{ $form }}" class="btn btn-sm btn-primary" title="{{ __('messages.common.save') }}"><i class="fas fa-save"></i></button>
                                            @endcanroute
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="text-center text-muted py-8">{{ __('messages.admission_control.none') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
