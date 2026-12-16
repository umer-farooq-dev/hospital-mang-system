@extends('layouts.app')
@section('title')
    {{ __('messages.ddg.heading') }}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="d-md-flex align-items-center justify-content-between mb-7">
            <h1 class="mb-0">@yield('title')</h1>
            @include('layouts.export_button')
        </div>
    </div>
@endsection
@section('content')
    <div class="container-fluid">
        <div class="card mb-7">
            <div class="card-body">
                <div class="form-text mb-4">{{ __('messages.ddg.hint') }}</div>
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">{{ __('messages.ddg.type') }}</label>
                        {{ Form::select('type', $types, $type, ['class' => 'form-select', 'placeholder' => __('messages.ddg.all_types')]) }}
                    </div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.cashier_control.from') }}</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.cashier_control.to') }}</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
                    <div class="col-md-auto"><button class="btn btn-primary">{{ __('messages.common.filter') }}</button></div>
                </form>
            </div>
        </div>
        @forelse ($blocks as $block)
            <div class="card mb-7">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                        <h4 class="mb-0">{{ $block['store']->name }}</h4>
                        <div class="d-flex flex-wrap gap-2">
                            @canroute('stock-transfers.create')
                                <a href="{{ route('stock-transfers.create', ['kind' => 'requisition', 'to_store_id' => $block['store']->id]) }}" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1"></i>{{ __('messages.ddg.ask') }}</a>
                                <a href="{{ route('stock-transfers.create', ['kind' => 'return', 'from_store_id' => $block['store']->id]) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-undo me-1"></i>{{ __('messages.ddg.give_back') }}</a>
                            @endcanroute
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-row-dashed align-middle mb-0">
                            <thead>
                                <tr class="text-muted fs-7 text-uppercase">
                                    <th>{{ __('messages.ddg.product') }}</th>
                                    <th class="text-end">{{ __('messages.ddg.received') }}</th>
                                    <th class="text-end">{{ __('messages.ddg.returned') }}</th>
                                    <th class="text-end">{{ __('messages.ddg.on_hand') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($block['products'] as $p)
                                    <tr>
                                        <td>{{ $p['name'] }}</td>
                                        <td class="text-end">{{ $p['received'] ?: '—' }}</td>
                                        <td class="text-end">{{ $p['returned'] ?: '—' }}</td>
                                        <td class="text-end fw-bold">{{ $p['on_hand'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">{{ __('messages.ddg.none') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <div class="card"><div class="card-body text-center text-muted">{{ __('messages.ddg.no_store') }}</div></div>
        @endforelse
    </div>
@endsection
