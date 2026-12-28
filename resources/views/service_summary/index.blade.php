@extends('layouts.app')
@section('title')
    {{ __('messages.service_summary.title') }}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="mb-7">
            <h1 class="mb-4">@yield('title')</h1>
            @include('cashier.nav')
        </div>
    </div>
@endsection
@section('content')
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <div class="form-text mb-5">{{ __('messages.service_summary.hint') }}</div>
                <form method="GET" class="row g-3 align-items-end mb-6 d-print-none">
                    <div class="col-md-2">
                        <label class="form-label">{{ __('messages.reception_report.from') }}</label>
                        <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('messages.reception_report.to') }}</label>
                        <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control">
                    </div>
                    <div class="col-md-auto d-flex gap-2">
                        <button class="btn btn-primary">{{ __('messages.common.filter') }}</button>
                        <a href="{{ route('service-summary.print', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" target="_blank"
                           class="btn btn-outline-primary"><i class="fas fa-print me-1"></i>{{ __('messages.cashier.print') }}</a>
                        @include('layouts.export_button')
                    </div>
                </form>
                @include('service_summary.styles')
                <div class="fs-6">@include('service_summary.table')</div>
            </div>
        </div>
    </div>
@endsection
