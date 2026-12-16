@extends('layouts.app')
@section('title')
    {{ __('messages.monthly_summary.title') }}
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
        $months = range(1, 12);
        $value = fn ($cell) => $show === 'amount' ? formatAmount($cell['amount'] ?? 0) : number_format((int) ($cell['count'] ?? 0), 0, ',', ' ');
        $sum = fn (array $cells) => ['count' => array_sum(array_column($cells, 'count')), 'amount' => array_sum(array_column($cells, 'amount'))];
    @endphp
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <div class="form-text mb-5">{{ __('messages.monthly_summary.hint') }}</div>
                <form method="GET" class="row g-3 align-items-end mb-6 d-print-none">
                    <div class="col-md-2">
                        <label class="form-label">{{ __('messages.monthly_summary.year') }}</label>
                        <input type="number" name="year" value="{{ $year }}" min="2000" max="2100" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('messages.monthly_summary.show') }}</label>
                        <select name="show" class="form-select">
                            @foreach (['count', 'amount'] as $option)
                                <option value="{{ $option }}" {{ $show === $option ? 'selected' : '' }}>{{ __('messages.monthly_summary.shows.' . $option) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-auto d-flex gap-2">
                        <button class="btn btn-primary">{{ __('messages.common.filter') }}</button>
                        <button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="fas fa-print"></i></button>
                        @include('layouts.export_button')
                    </div>
                </form>
                <style>.monthly-table > thead > tr > th, .monthly-table > tbody > tr > td, .monthly-table > tfoot > tr > td { padding: .65rem .45rem !important; }
                    .monthly-table > thead > tr > th:first-child, .monthly-table > tbody > tr > td:first-child, .monthly-table > tfoot > tr > td:first-child { padding-left: 1rem !important; }</style>
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle monthly-table">
                        <thead>
                            <tr class="text-muted fs-7 text-uppercase">
                                <th>{{ __('messages.monthly_summary.activity') }}</th>
                                @foreach ($months as $m)
                                    <th class="text-end">{{ \Illuminate\Support\Carbon::create($year, $m)->translatedFormat('M') }}</th>
                                @endforeach
                                <th class="text-end">{{ __('messages.monthly_summary.total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <td class="fw-bold text-nowrap">{{ $row['label'] }}</td>
                                    @foreach ($months as $m)
                                        <td class="text-end text-nowrap">{{ isset($row['months'][$m]) ? $value($row['months'][$m]) : '—' }}</td>
                                    @endforeach
                                    <td class="text-end text-nowrap fw-bold">{{ $value($sum($row['months'])) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="14" class="text-center text-muted">{{ __('messages.monthly_summary.none') }}</td></tr>
                            @endforelse
                        </tbody>
                        @if ($rows && $show === 'amount')
                            <tfoot>
                                <tr class="fw-bold">
                                    <td>{{ __('messages.monthly_summary.total') }}</td>
                                    @foreach ($months as $m)
                                        @php($monthTotal = collect($rows)->sum(fn ($r) => $r['months'][$m]['amount'] ?? 0))
                                        <td class="text-end text-nowrap">{{ $monthTotal ? formatAmount($monthTotal) : '—' }}</td>
                                    @endforeach
                                    <td class="text-end text-nowrap">{{ formatAmount(collect($rows)->sum(fn ($r) => array_sum(array_column($r['months'], 'amount')))) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
