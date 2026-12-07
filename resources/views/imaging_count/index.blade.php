@extends('layouts.app')
@section('title')
    {{ __('messages.imaging_count.title') }}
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
    @php
        $periods = collect($rows)->groupBy('period');
        $show = fn ($p) => $group === 'month' ? \Illuminate\Support\Carbon::parse($p . '-01')->translatedFormat('F Y') : \Illuminate\Support\Carbon::parse($p)->translatedFormat('D d/m/Y');
    @endphp
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <div class="form-text mb-5">{{ __('messages.imaging_count.hint') }}</div>
                <form method="GET" class="row g-3 align-items-end mb-6">
                    <div class="col-md-2">
                        <label class="form-label">{{ __('messages.cashier_control.from') }}</label>
                        <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('messages.cashier_control.to') }}</label>
                        <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('messages.imaging_count.group') }}</label>
                        <select name="group" class="form-select">
                            @foreach (\App\Utils\ImagingCount::GROUPS as $option)
                                <option value="{{ $option }}" {{ $group === $option ? 'selected' : '' }}>{{ __('messages.imaging_count.groups.' . $option) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('messages.imaging_count.by') }}</label>
                        <select name="by" class="form-select">
                            @foreach (\App\Utils\ImagingCount::BY as $option)
                                <option value="{{ $option }}" {{ $by === $option ? 'selected' : '' }}>{{ __('messages.imaging_count.bys.' . $option) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('messages.imaging_count.category') }}</label>
                        {{ Form::select('category_id', $categories, $categoryId, ['class' => 'form-select', 'placeholder' => __('messages.imaging_count.all')]) }}
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1">{{ __('messages.common.filter') }}</button>
                        <button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="fas fa-print"></i></button>
                    </div>
                </form>
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle">
                        <thead>
                            <tr class="text-muted fs-7 text-uppercase">
                                <th>{{ __('messages.imaging_count.groups.' . $group) }}</th>
                                <th>{{ __('messages.imaging_count.bys.' . $by) }}</th>
                                <th class="text-end">{{ __('messages.imaging_count.count') }}</th>
                                <th class="text-end">{{ __('messages.imaging_count.total') }}</th>
                                <th class="text-end">{{ __('messages.imaging_count.paid') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($periods as $period => $lines)
                                @foreach ($lines as $line)
                                    <tr>
                                        <td>{{ $loop->first ? $show($period) : '' }}</td>
                                        <td>{{ $line['label'] }}</td>
                                        <td class="text-end">{{ $line['count'] }}</td>
                                        <td class="text-end">{{ formatMoney($line['total']) }}</td>
                                        <td class="text-end">{{ formatMoney($line['paid']) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="fw-bold bg-light">
                                    <td colspan="2" class="text-end">{{ __('messages.imaging_count.subtotal', ['period' => $show($period)]) }}</td>
                                    <td class="text-end">{{ $lines->sum('count') }}</td>
                                    <td class="text-end">{{ formatMoney($lines->sum('total')) }}</td>
                                    <td class="text-end">{{ formatMoney($lines->sum('paid')) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">{{ __('messages.cashier_control.none') }}</td></tr>
                            @endforelse
                        </tbody>
                        @if ($periods->count() > 1)
                            <tfoot>
                                <tr class="fw-bolder fs-5">
                                    <td colspan="2" class="text-end">{{ __('messages.imaging_count.grand_total') }}</td>
                                    <td class="text-end">{{ collect($rows)->sum('count') }}</td>
                                    <td class="text-end">{{ formatMoney(collect($rows)->sum('total')) }}</td>
                                    <td class="text-end">{{ formatMoney(collect($rows)->sum('paid')) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
