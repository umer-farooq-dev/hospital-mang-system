@extends('layouts.app')
@section('title')
    {{ __('messages.cashier.cashier') }}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="mb-7">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                <h1 class="mb-0">@yield('title')</h1>
                @if ($session)
                    <span class="badge bg-light-success text-success fs-6 py-2 px-3"><i class="fas fa-cash-register me-1"></i>{{ $session->counter->code }} · {{ $session->counter->name }}</span>
                @endif
            </div>
            @include('cashier.nav')
        </div>
    </div>
@endsection
@section('content')
    <div class="container-fluid" id="cashierPage"
         data-print-url=""
         data-index-url="{{ route('cashier.index') }}">
        <div class="d-flex flex-column">
            @include('flash::message')
            @include('layouts.errors')

            @if (request('closed'))
                <div class="alert alert-info alert-important d-flex justify-content-between align-items-center">
                    <span>{{ __('messages.cashier.session_closed_hint') }}</span>
                    <a href="{{ route('cash-sessions.print', request('closed')) }}" target="_blank" class="btn btn-sm btn-primary"><i class="fas fa-print me-1"></i>{{ __('messages.cashier.print_close') }}</a>
                </div>
                @include('layouts.auto_print', ['url' => route('cash-sessions.print', ['cashSession' => request()->integer('closed'), 'autoprint' => 1])])
            @endif
            @if (request('print'))
                @include('layouts.auto_print', ['url' => route('receipts.print', ['receipt' => request()->integer('print'), 'autoprint' => 1])])
            @endif

            @if (! $user->cash_counter_id)
                <div class="alert alert-warning alert-important">{{ __('messages.cashier.no_counter') }}</div>
            @elseif (! $session)
                <div class="card">
                    <div class="card-body">
                        <h3 class="mb-5">{{ __('messages.cashier.open_session') }}</h3>
                        {{ Form::open(['route' => 'cashier.open', 'method' => 'post', 'class' => 'row g-4 align-items-end']) }}
                        {{ Form::hidden('patient', request('patient')) }}
                        <div class="col-md-4">
                            {{ Form::label('opening_float', __('messages.cashier.opening_float') . ':', ['class' => 'form-label']) }}
                            {{ Form::number('opening_float', 0, ['class' => 'form-control', 'min' => 0, 'step' => 'any']) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::submit(__('messages.cashier.open_session'), ['class' => 'btn btn-primary']) }}
                        </div>
                        {{ Form::close() }}
                    </div>
                </div>
            @else
                <div class="row">
                    <div class="col-xl-8 mb-7">
                        <div class="card h-100">
                            <div class="card-body">
                                <h3 class="mb-5">{{ __('messages.cashier.collect') }}</h3>
                                @if (request('patient'))
                                    @include('exam_requests.pending', ['requests' => \App\Models\ExamRequest::pendingFor((int) request('patient')), 'patient' => (object) ['id' => (int) request('patient')]])
                                @endif
                                <form method="GET" action="{{ route('cashier.index') }}" class="mb-5">
                                    <select name="patient" id="cashierPatient" class="form-select" data-control="select2" data-placeholder="{{ __('messages.cashier.choose_patient') }}">
                                        <option value=""></option>
                                        @foreach ($patients as $id => $label)
                                            <option value="{{ $id }}" {{ (int) $patientId === $id ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </form>

                                @if ($patientId && $items->isEmpty())
                                    <div class="text-muted py-5 text-center">{{ __('messages.cashier.nothing_to_pay') }}</div>
                                @elseif ($items->isNotEmpty())
                                    {{ Form::open(['route' => 'cashier.collect', 'method' => 'post', 'id' => 'cashierCollectForm']) }}
                                    {{ Form::hidden('patient_id', $patientId) }}
                                    <div class="table-responsive">
                                        <table class="table align-middle table-row-dashed">
                                            <thead>
                                                <tr class="text-muted fw-bolder fs-7 text-uppercase">
                                                    <th></th>
                                                    <th>{{ __('messages.cashier.date') }}</th>
                                                    <th>{{ __('messages.cashier.nature') }}</th>
                                                    <th class="text-end">{{ __('messages.split.gross') }}</th>
                                                    <th class="text-end">{{ __('messages.split.discount') }}</th>
                                                    <th class="text-end">{{ __('messages.split.payer_share') }}</th>
                                                    <th class="text-end">{{ __('messages.cashier.to_pay') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($items as $item)
                                                    <tr>
                                                        <td><input type="checkbox" class="form-check-input cashier-line" name="items[]" value="{{ $item['key'] }}" data-amount="{{ $item['outstanding'] }}" data-full="{{ $item['outstanding'] }}" checked></td>
                                                        <td class="text-nowrap">{{ $item['date']->format('d/m/Y H:i') }}</td>
                                                        <td>
                                                            {{ $item['description'] }}
                                                            <div class="text-muted fs-7">{{ $item['detail'] }}</div>

                                                        </td>
                                                        <td class="text-end text-nowrap">{{ formatMoney($item['total']) }}</td>
                                                        <td class="text-end text-nowrap">{{ formatMoney($item['discount']) }}</td>
                                                        <td class="text-end text-nowrap">{{ formatMoney($item['payer']) }}</td>
                                                        <td class="text-end text-nowrap fw-bold">{{ formatMoney($item['outstanding']) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    @foreach ($items->filter(fn ($i) => ! empty($i['products'])) as $item)
                                        <div class="cashier-products border border-dashed border-success rounded p-3 mb-4" data-line="{{ $item['key'] }}">
                                            <div class="fw-bold fs-7 mb-2">{{ $item['description'] }} · {{ __('messages.cashier.products_title') }}</div>
                                            <div class="d-flex flex-wrap gap-2">
                                                @foreach ($item['products'] as $product)
                                                    <label class="d-inline-flex align-items-center gap-2 fs-7 border rounded px-3 py-2 bg-light">
                                                        <input type="checkbox" class="form-check-input cashier-product" name="products[{{ $item['id'] }}][]" value="{{ $product['id'] }}" data-gross="{{ $product['amount'] }}" checked>
                                                        <span>{{ $product['name'] }} × {{ $product['quantity'] }}</span>
                                                        <span class="text-muted text-nowrap">{{ formatMoney($product['amount']) }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <div class="text-muted fs-8 mt-2">{{ __('messages.cashier.products_hint') }}</div>
                                        </div>
                                    @endforeach
                                    <div class="row g-4 align-items-end">
                                        <div class="col-md-3">
                                            {{ Form::label('payment_method', __('messages.cashier.payment_method') . ':', ['class' => 'form-label']) }}
                                            {{ Form::select('payment_method', $paymentMethods, old('payment_method', array_key_first($paymentMethods)), ['class' => 'form-select', 'required']) }}
                                        </div>
                                        <div class="col-md-3">
                                            {{ Form::label('amount_received', __('messages.cashier.amount_received') . ':', ['class' => 'form-label']) }}
                                            {{ Form::number('amount_received', old('amount_received'), ['class' => 'form-control', 'id' => 'cashierReceived', 'min' => 0, 'step' => 'any']) }}
                                        </div>
                                        <div class="col-md-3">
                                            {{ Form::label('cheque_number', __('messages.cashier.cheque_number') . ':', ['class' => 'form-label']) }}
                                            {{ Form::text('cheque_number', old('cheque_number'), ['class' => 'form-control', 'maxlength' => 50]) }}
                                        </div>
                                        <div class="col-md-3">
                                            {{ Form::label('cheque_drawer', __('messages.cashier.cheque_drawer') . ':', ['class' => 'form-label']) }}
                                            {{ Form::text('cheque_drawer', old('cheque_drawer'), ['class' => 'form-control', 'maxlength' => 100]) }}
                                        </div>
                                        <div class="col-md-6">
                                            <div class="row g-3">
                                                @include('cashier.second_payment', ['methods' => $paymentMethods])
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-6 gap-3">
                                        <div class="fs-4">
                                            {{ __('messages.cashier.total_to_pay') }}: @php($fmt = currencyFormatSettings())<span class="fw-bolder text-primary" id="cashierTotal" data-symbol="{{ getCurrencySymbol() }}" data-decimals="{{ $fmt['decimals'] }}" data-dec="{{ $fmt['decimal_separator'] }}" data-thousands="{{ $fmt['thousands_separator'] }}" data-position="{{ $fmt['symbol_position'] }}">{{ formatMoney($items->sum('outstanding')) }}</span>
                                            <span class="ms-6 text-muted fs-6">{{ __('messages.cashier.change') }}: <span id="cashierChange">{{ formatMoney(0) }}</span></span>
                                        </div>
                                        <div class="d-flex gap-3">
                                            <a href="{{ route('cashier.index') }}" class="btn btn-light">{{ __('messages.common.cancel') }}</a>
                                            {{ Form::submit(__('messages.cashier.validate'), ['class' => 'btn btn-primary']) }}
                                        </div>
                                    </div>
                                    {{ Form::close() }}
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-4 mb-7">
                        @canroute('cashier.caution')
                        <div class="card mb-7">
                            <div class="card-body">
                                <h3 class="mb-2">{{ __('messages.caution.before_title') }}</h3>
                                <div class="text-muted fs-7 mb-4">{{ __('messages.caution.before_hint') }}</div>
                                {{ Form::open(['route' => 'cashier.caution', 'method' => 'post', 'id' => 'cashierCautionForm']) }}
                                <div class="mb-3">
                                    <select name="caution_patient_id" class="form-select" data-control="select2" data-placeholder="{{ __('messages.cashier.choose_patient') }}" required>
                                        <option value=""></option>
                                        @foreach ($cautionPatients as $id => $label)
                                            <option value="{{ $id }}" @selected((int) old('caution_patient_id', $patientId) === $id)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="row g-3 mb-4">
                                    <div class="col-6">
                                        <input type="number" name="caution_amount" class="form-control" min="1" step="any" required value="{{ old('caution_amount') }}" placeholder="{{ __('messages.caution.amount') }}">
                                    </div>
                                    <div class="col-6">
                                        {{ Form::select('caution_method', $paymentMethods, old('caution_method', array_key_first($paymentMethods)), ['class' => 'form-select', 'required']) }}
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-light-primary w-100" onclick="this.disabled=true;this.form.submit();">{{ __('messages.caution.before_save') }}</button>
                                @error('caution_amount')<div class="text-danger fs-7 mt-2">{{ $message }}</div>@enderror
                                {{ Form::close() }}
                            </div>
                        </div>
                        @endcanroute
                        <div class="card mb-7">
                            <div class="card-body">
                                <h3 class="mb-4">{{ __('messages.cashier.session') }}</h3>
                                <div class="text-muted mb-1">{{ __('messages.cashier.opened_at') }}: {{ $session->opened_at->format('d/m/Y H:i') }} · {{ $session->user->full_name }}</div>
                                <div class="text-muted mb-4">{{ __('messages.cashier.opening_float') }}: {{ formatMoney($session->opening_float) }}</div>
                                <table class="table table-sm mb-4">
                                    @forelse ($totals as $method => $total)
                                        <tr><td>{{ \App\Models\PaymentMethod::label($method) }}</td><td class="text-end fw-bold">{{ formatMoney($total) }}</td></tr>
                                    @empty
                                        <tr><td class="text-muted">{{ __('messages.cashier.no_receipt_yet') }}</td></tr>
                                    @endforelse
                                </table>
                                @canroute('cashier.transfer')
                                <button type="button" class="btn btn-light-primary w-100 mb-3" data-bs-toggle="modal" data-bs-target="#cashierTransferModal">{{ __('messages.fund_transfer.title') }}</button>
                                @endcanroute
                                @canroute('cashier.close')
                                <button type="button" class="btn btn-light-danger w-100" data-bs-toggle="modal" data-bs-target="#cashierCloseModal">{{ __('messages.cashier.close_session') }}</button>
                                @endcanroute
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-body">
                                <h3 class="mb-4">{{ __('messages.cashier.recent_receipts') }}</h3>
                                @forelse ($recentReceipts as $receipt)
                                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                        <div>
                                            <div class="fw-bold">N° {{ $receipt->receipt_number }} · {{ formatMoney($receipt->amount) }}</div>
                                            <div class="text-muted fs-7">{{ $receipt->patient->patientUser->full_name ?? '' }} · {{ $receipt->created_at->format('H:i') }}</div>
                                        </div>
                                        <div class="d-flex gap-1 ms-auto me-1">
                                            <a href="{{ route('receipts.print', $receipt->id) }}" target="_blank" class="btn btn-sm btn-light" title="{{ __('messages.cashier.print') }}"><i class="fas fa-print"></i></a>
                                            @if ($receipt->lines->contains(fn ($l) => in_array($l->payable_type, ['opd_visit', 'exam_item', 'medicine_bill'], true)
                                                && ($l->payable?->patient_insurance_id ?? $l->payable?->order?->patient_insurance_id)))
                                                <a href="{{ route('receipts.insured-invoice', $receipt->id) }}" target="_blank" class="btn btn-sm btn-light-primary" title="{{ __('messages.insured_bills.print_invoice_hint') }}"><i class="fas fa-file-invoice"></i></a>
                                            @endif
                                        </div>
                                        @include('audit_logs.history_button', ['type' => 'receipt', 'id' => $receipt->id, 'small' => true])
                                    </div>
                                @empty
                                    <div class="text-muted">{{ __('messages.cashier.no_receipt_yet') }}</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <div id="cashierTransferModal" class="modal fade" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            {{ Form::open(['route' => 'cashier.transfer', 'method' => 'post']) }}
                            <div class="modal-header">
                                <h2>{{ __('messages.fund_transfer.title') }}</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-5">
                                    {{ Form::label('target', __('messages.fund_transfer.to') . ':', ['class' => 'form-label']) }}<span class="required"></span>
                                    {{ Form::select('target', $transferTargets, null, ['class' => 'form-select', 'required', 'placeholder' => __('messages.common.choose')]) }}
                                    <div class="form-text">{{ __('messages.fund_transfer.to_hint') }}</div>
                                </div>
                                <div class="row">
                                    <div class="col-6 mb-5">
                                        {{ Form::label('payment_method', __('messages.cashier.payment_method') . ':', ['class' => 'form-label']) }}
                                        {{ Form::select('payment_method', $paymentMethods, \App\Repositories\CashierRepository::cashMethod(), ['class' => 'form-select', 'required']) }}
                                    </div>
                                    <div class="col-6 mb-5">
                                        {{ Form::label('amount', __('messages.cashier.amount') . ':', ['class' => 'form-label']) }}<span class="required"></span>
                                        {{ Form::number('amount', null, ['class' => 'form-control', 'min' => 1, 'step' => 'any', 'required']) }}
                                    </div>
                                </div>
                                {{ Form::label('notes', __('messages.cashier.notes') . ':', ['class' => 'form-label']) }}
                                {{ Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 2, 'maxlength' => 1000]) }}
                            </div>
                            <div class="modal-footer">
                                {{ Form::submit(__('messages.fund_transfer.send'), ['class' => 'btn btn-primary']) }}
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('messages.common.cancel') }}</button>
                            </div>
                            {{ Form::close() }}
                        </div>
                    </div>
                </div>

                <div id="cashierCloseModal" class="modal fade" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            {{ Form::open(['route' => 'cashier.close', 'method' => 'post']) }}
                            <div class="modal-header">
                                <h2>{{ __('messages.cashier.close_session') }}</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                @php($cashMethod = \App\Repositories\CashierRepository::cashMethod())
                                @php($expectedByMethod = \App\Repositories\CashierRepository::expectedByMethod($session))
                                <p class="text-muted">{{ __('messages.cashier.count_hint') }}</p>
                                @foreach ($expectedByMethod as $method => $expectedAmount)
                                    @if ($method == $cashMethod || abs($expectedAmount) >= 0.005)
                                        <div class="row g-2 align-items-center mb-3">
                                            <label class="col-5 form-label mb-0 {{ $method == $cashMethod ? 'required' : '' }}">{{ \App\Models\PaymentMethod::label($method) }}</label>
                                            <div class="col-3 text-muted text-end">{{ formatMoney($expectedAmount) }}</div>
                                            <div class="col-4"><input type="number" name="counted[{{ $method }}]" class="form-control" min="0" step="any" {{ $method == $cashMethod ? 'required' : '' }}></div>
                                        </div>
                                    @endif
                                @endforeach
                                <div>
                                    {{ Form::label('notes', __('messages.cashier.notes') . ':', ['class' => 'form-label']) }}
                                    {{ Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 2, 'maxlength' => 1000]) }}
                                </div>
                            </div>
                            <div class="modal-footer">
                                {{ Form::submit(__('messages.cashier.close_session'), ['class' => 'btn btn-danger']) }}
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('messages.common.cancel') }}</button>
                            </div>
                            {{ Form::close() }}
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
