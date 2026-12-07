@extends('layouts.app')
@section('title')
    {{ __('messages.cashier_control.title') }}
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
        $columns = \App\Utils\CashierControl::COLUMNS;
        $withAmount = ['receipts', 'void_requests', 'voids', 'refunds'];
    @endphp
    <div class="container-fluid">
        <div class="card mb-7">
            <div class="card-body">
                <div class="form-text mb-5">{{ __('messages.cashier_control.hint') }}</div>
                <form method="GET" class="row g-3 align-items-end mb-6">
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
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle">
                        <thead>
                            <tr class="text-muted fs-7 text-uppercase">
                                <th>{{ __('messages.cashier_control.user') }}</th>
                                @foreach ($columns as $column)
                                    <th class="text-end">{{ __('messages.cashier_control.columns.' . $column) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $id => $row)
                                <tr class="{{ $userId === $id ? 'bg-light-primary' : '' }}">
                                    <td><a href="{{ route('cashier-control.index', ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'user' => $id]) }}">{{ $row['user'] }}</a></td>
                                    @foreach ($columns as $column)
                                        <td class="text-end {{ $column !== 'receipts' && $row[$column] > 0 ? 'fw-bold text-danger' : '' }}">
                                            {{ $row[$column] }}
                                            @if (in_array($column, $withAmount, true) && $row[$column] > 0)
                                                <div class="fs-8 text-muted fw-normal">{{ formatMoney($row[$column . '_amount']) }}</div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($columns) + 1 }}" class="text-center text-muted">{{ __('messages.cashier_control.none') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @if ($userId)
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-4">{{ __('messages.cashier_control.details', ['user' => $rows[$userId]['user'] ?? '']) }}</h5>
                    <table class="table table-row-dashed align-middle mb-0">
                        <thead>
                            <tr class="text-muted fs-7 text-uppercase">
                                <th>{{ __('messages.cashier_control.date') }}</th>
                                <th>{{ __('messages.cashier_control.what') }}</th>
                                <th>{{ __('messages.cashier_control.receipt') }}</th>
                                <th class="text-end">{{ __('messages.cashier_control.amount') }}</th>
                                <th>{{ __('messages.cashier_control.detail') }}</th>
                            </tr>
                        </thead>
                        @forelse ($events as $event)
                            <tr>
                                <td>{{ $event[0]?->translatedFormat('d/m/Y H:i') }}</td>
                                <td>{{ __('messages.cashier_control.columns.' . $event[1]) }}</td>
                                <td>{{ $event[2] ?? '—' }}</td>
                                <td class="text-end">{{ $event[3] !== null ? formatMoney($event[3]) : '' }}</td>
                                <td>
                                    {{ $event[4] }}
                                    @if (isset($event[5]) && canAccessRoute('audit-logs.show'))
                                        <a href="{{ route('audit-logs.show', $event[5]->id) }}" class="ms-2">{{ __('messages.cashier_control.see') }}</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">{{ __('messages.cashier_control.none') }}</td></tr>
                        @endforelse
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
