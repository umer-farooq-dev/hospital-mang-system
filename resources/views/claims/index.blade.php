@extends('layouts.app')
@section('title')
    {{ __('messages.claims.claims') }}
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
        @include('flash::message')
        @include('layouts.errors')
        @canroute('claims.store')
            <div class="card mb-7">
                <div class="card-body">
                    <h5 class="mb-4">{{ __('messages.claims.new') }}</h5>
                    <form method="get" action="{{ route('claims.create') }}" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label required">{{ __('messages.claims.payer') }}</label>
                            {{ Form::select('insurance_id', $insurances, null, ['class' => 'form-select', 'required', 'placeholder' => __('messages.common.choose')]) }}
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">{{ __('messages.claims.kind') }}</label>
                            {{ Form::select('kind', collect(\App\Models\ClaimInvoice::KINDS)->mapWithKeys(fn ($k) => [$k => __('messages.claims.kinds.' . $k)])->all(), null, ['class' => 'form-select', 'placeholder' => __('messages.claims.all_kinds')]) }}
                        </div>
                        <div class="col-md-2"><label class="form-label required">{{ __('messages.stock_report.from') }}</label><input type="date" name="from" class="form-control" required value="{{ now()->subMonthNoOverflow()->startOfMonth()->toDateString() }}"></div>
                        <div class="col-md-3"><label class="form-label required">{{ __('messages.stock_report.to') }}</label><input type="date" name="to" class="form-control" required value="{{ now()->subMonthNoOverflow()->endOfMonth()->toDateString() }}"></div>
                        <div class="col-md-2"><button class="btn btn-primary w-100">{{ __('messages.claims.preview') }}</button></div>
                        <div class="col-12 form-text">{{ __('messages.claims.new_hint') }}</div>
                    </form>
                </div>
            </div>
        @endcanroute
        <div class="card mb-7">
            <div class="card-body">
                <form method="get" class="row g-3 mb-5 align-items-end">
                    <div class="col-md-3">{{ Form::select('insurance_id', $insurances, request('insurance_id'), ['class' => 'form-select', 'placeholder' => __('messages.claims.all_payers')]) }}</div>
                    <div class="col-md-2">{{ Form::select('kind', collect(\App\Models\ClaimInvoice::KINDS)->mapWithKeys(fn ($k) => [$k => __('messages.claims.kinds.' . $k)])->all(), $kind, ['class' => 'form-select', 'placeholder' => __('messages.claims.all_kinds')]) }}</div>
                    <div class="col-md-2"><input type="date" name="from" class="form-control" value="{{ request('from') }}" title="{{ __('messages.claims.issued_on') }} – {{ __('messages.stock_report.from') }}"></div>
                    <div class="col-md-2"><input type="date" name="to" class="form-control" value="{{ request('to') }}" title="{{ __('messages.claims.issued_on') }} – {{ __('messages.stock_report.to') }}"></div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">{{ __('messages.stock_transfer.all_statuses') }}</option>
                            @foreach (\App\Models\ClaimInvoice::STATUSES as $option)
                                <option value="{{ $option }}" {{ $status === $option ? 'selected' : '' }}>{{ __('messages.claims.statuses.' . $option) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-auto d-flex flex-wrap gap-2">
                        <button class="btn btn-primary">{{ __('messages.common.filter') }}</button>
                        @canroute('claims.recap')
                            <button class="btn btn-light-primary" formaction="{{ route('claims.recap') }}" formtarget="_blank" title="{{ __('messages.claims.recap_hint') }}"><i class="fas fa-print me-1"></i>{{ __('messages.claims.recap') }}</button>
                        @endcanroute
                    </div>
                    <div class="col-12 form-text mt-1">{{ __('messages.claims.recap_hint') }}</div>
                </form>
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle">
                        <thead>
                            <tr class="text-muted fs-7 text-uppercase">
                                <th>{{ __('messages.claims.number') }}</th>
                                <th>{{ __('messages.claims.payer') }}</th>
                                <th>{{ __('messages.claims.kind') }}</th>
                                <th>{{ __('messages.claims.period') }}</th>
                                <th>{{ __('messages.claims.issued_on') }}</th>
                                <th>{{ __('messages.claims.due_on') }}</th>
                                <th class="text-end">{{ __('messages.claims.claimed') }}</th>
                                <th class="text-end">{{ __('messages.claims.outstanding') }}</th>
                                <th>{{ __('messages.stock_transfer.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($invoices as $invoice)
                                <tr>
                                    <td style="max-width:170px"><a href="{{ route('claims.show', $invoice->id) }}" class="text-nowrap">{{ $invoice->number }}</a>
                                        @php($patientIds = $invoice->lines->pluck('patient_id')->filter()->unique())
                                        <div class="text-muted fs-8 text-break">
                                            @if ($patientIds->count() === 1)
                                                {{ $invoice->lines->firstWhere('patient_id', $patientIds->first())?->patient?->patientUser?->full_name }}
                                            @elseif ($patientIds->count() > 1)
                                                {{ trans_choice('messages.claims.patients_count', $patientIds->count(), ['count' => $patientIds->count()]) }}
                                            @endif
                                        </div>
                                        @if ($invoice->author)<div class="text-muted fs-8 text-break">{{ __('messages.claims.by', ['name' => $invoice->author->full_name]) }}</div>@endif</td>
                                    <td>{{ $invoice->insurance->name ?? '' }}</td>
                                    <td>{{ __('messages.claims.kinds.' . ($invoice->kind ?: 'care')) }}</td>
                                    <td>{{ $invoice->period_from->format('d/m/Y') }} – {{ $invoice->period_to->format('d/m/Y') }}</td>
                                    <td>{{ $invoice->issued_on->format('d/m/Y') }}</td>
                                    <td class="{{ $invoice->due_on && $invoice->due_on->isPast() && $invoice->outstanding() > 0 ? 'text-danger fw-bold' : '' }}">{{ $invoice->due_on?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="text-end">{{ formatMoney($invoice->total_claimed) }}</td>
                                    <td class="text-end">{{ formatMoney($invoice->outstanding()) }}</td>
                                    <td>@include('claims.status', ['status' => $invoice->status])</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted">{{ __('messages.claims.none') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $invoices->links() }}
            </div>
        </div>
        @canroute('claims.settings')
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-4">{{ __('messages.claims.numbering') }}</h5>
                    {{ Form::open(['route' => 'claims.settings', 'method' => 'post', 'class' => 'row g-3 align-items-end']) }}
                    @php($numbering = \App\Models\ClaimInvoice::numberingParts($settings['claim_invoice_format'] ?? null))
                    <div class="col-md-3">
                        {{ Form::label('claim_number_prefix', __('messages.claims.prefix') . ':', ['class' => 'form-label']) }}
                        {{ Form::text('claim_number_prefix', $numbering['prefix'], ['class' => 'form-control claim-number-part', 'maxlength' => 15, 'placeholder' => 'FAC']) }}
                    </div>
                    <div class="col-md-5">
                        {{ Form::label('claim_number_format', __('messages.claims.format') . ':', ['class' => 'form-label']) }}
                        <select name="claim_number_format" class="form-select claim-number-part">
                            @foreach (\App\Models\ClaimInvoice::NUMBER_FORMATS as $key => $pattern)
                                <option value="{{ $key }}" {{ $numbering['format'] === $key ? 'selected' : '' }}>{{ __('messages.claims.formats.' . $key) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        {{ Form::label('claim_number_suffix', __('messages.claims.suffix') . ':', ['class' => 'form-label']) }}
                        {{ Form::text('claim_number_suffix', $numbering['suffix'], ['class' => 'form-control claim-number-part', 'maxlength' => 15, 'placeholder' => 'SUKA']) }}
                    </div>
                    <div class="col-md-3">
                        {{ Form::label('claim_invoice_digits', __('messages.claims.digits') . ':', ['class' => 'form-label']) }}
                        {{ Form::number('claim_invoice_digits', $settings['claim_invoice_digits'] ?? 4, ['class' => 'form-control', 'min' => 1, 'max' => 8, 'required']) }}
                    </div>
                    <div class="col-md-3">
                        {{ Form::label('proforma_validity_days', __('messages.proforma.validity_days') . ':', ['class' => 'form-label']) }}
                        {{ Form::number('proforma_validity_days', $settings['proforma_validity_days'] ?? 30, ['class' => 'form-control', 'min' => 0, 'max' => 3650, 'required']) }}
                    </div>
                    @php($stayNumbering = \App\Models\ClaimInvoice::numberingParts($settings['claim_stay_invoice_format'] ?? null))
                    <div class="col-12">
                        <label class="form-check form-check-custom form-check-solid">
                            <input type="hidden" name="stay_series" value="0">
                            <input class="form-check-input" type="checkbox" name="stay_series" value="1" id="claimStaySeries" {{ !empty($settings['claim_stay_invoice_format']) ? 'checked' : '' }}>
                            <span class="form-check-label">{{ __('messages.claims.stay_series') }}</span>
                        </label>
                    </div>
                    <div class="col-12 row g-3 m-0 p-0 {{ empty($settings['claim_stay_invoice_format']) ? 'd-none' : '' }}" id="claimStayNumbering">
                        <div class="col-md-3">
                            {{ Form::label('stay_number_prefix', __('messages.claims.prefix') . ':', ['class' => 'form-label']) }}
                            {{ Form::text('stay_number_prefix', $stayNumbering['prefix'], ['class' => 'form-control', 'maxlength' => 15, 'placeholder' => 'HOS']) }}
                        </div>
                        <div class="col-md-5">
                            {{ Form::label('stay_number_format', __('messages.claims.format') . ':', ['class' => 'form-label']) }}
                            <select name="stay_number_format" class="form-select">
                                @foreach (\App\Models\ClaimInvoice::NUMBER_FORMATS as $key => $pattern)
                                    <option value="{{ $key }}" {{ $stayNumbering['format'] === $key ? 'selected' : '' }}>{{ __('messages.claims.formats.' . $key) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('stay_number_suffix', __('messages.claims.suffix') . ':', ['class' => 'form-label']) }}
                            {{ Form::text('stay_number_suffix', $stayNumbering['suffix'], ['class' => 'form-control', 'maxlength' => 15, 'placeholder' => 'SUKA']) }}
                        </div>
                    </div>
                    <script>
                        document.getElementById('claimStaySeries').addEventListener('change', function () {
                            document.getElementById('claimStayNumbering').classList.toggle('d-none', !this.checked);
                        });
                    </script>
                    <div class="col-md-6">
                        {{ Form::label('claim_header_legal', __('messages.claims.print.header_legal') . ':', ['class' => 'form-label']) }}
                        {{ Form::text('claim_header_legal', $settings['claim_header_legal'] ?? '', ['class' => 'form-control', 'maxlength' => 300, 'placeholder' => 'N° IFU : … RCCM : …']) }}
                    </div>
                    <div class="col-md-6">
                        {{ Form::label('claim_footer', __('messages.claims.print.footer') . ':', ['class' => 'form-label']) }}
                        {{ Form::text('claim_footer', $settings['claim_footer'] ?? '', ['class' => 'form-control', 'maxlength' => 300, 'placeholder' => 'Compte BOA n° … – Compte BCB n° …']) }}
                    </div>
                    <div class="col-md-8">
                        {{ Form::label('claim_payment_terms', __('messages.claims.print.payment_terms') . ':', ['class' => 'form-label']) }}
                        {{ Form::textarea('claim_payment_terms', $settings['claim_payment_terms'] ?? '', ['class' => 'form-control', 'rows' => 2, 'maxlength' => 500, 'placeholder' => __('messages.claims.print.payment_terms_example')]) }}
                    </div>
                    <div class="col-md-4">
                        {{ Form::label('claim_payment_mode', __('messages.claims.print.payment_mode') . ':', ['class' => 'form-label']) }}
                        {{ Form::text('claim_payment_mode', $settings['claim_payment_mode'] ?? '', ['class' => 'form-control', 'maxlength' => 100, 'placeholder' => __('messages.claims.print.payment_mode_example')]) }}
                    </div>
                    <div class="col-md-4">
                        {{ Form::label('claim_signatory', __('messages.claims.print.signatory') . ':', ['class' => 'form-label']) }}
                        {{ Form::text('claim_signatory', $settings['claim_signatory'] ?? '', ['class' => 'form-control', 'maxlength' => 100, 'placeholder' => __('messages.claims.print.accounting')]) }}
                    </div>
                    <div class="col-md-3 ms-auto"><button class="btn btn-primary w-100">{{ __('messages.common.save') }}</button></div>
                    <div class="col-12 fs-7 text-gray-700">{{ __('messages.claims.example') }} : <span class="fw-bold" id="claimNumberExample"></span></div>
                    <script>
                        (function () {
                            const formats = @json(\App\Models\ClaimInvoice::NUMBER_FORMATS);
                            const form = document.querySelector('[name=claim_number_format]').form;
                            const show = function () {
                                const now = new Date(), digits = parseInt(form.claim_invoice_digits.value, 10) || 4;
                                let number = formats[form.claim_number_format.value].replace('{seq}', '2'.padStart(digits, '0'))
                                    .replace('{mm}', String(now.getMonth() + 1).padStart(2, '0')).replace('{yyyy}', now.getFullYear()).replace('{yy}', String(now.getFullYear()).slice(2));
                                const prefix = form.claim_number_prefix.value.trim(), suffix = form.claim_number_suffix.value.trim();
                                document.getElementById('claimNumberExample').textContent = (prefix ? prefix + '-' : '') + number + (suffix ? '/' + suffix : '');
                            };
                            form.addEventListener('input', show);
                            form.addEventListener('change', show);
                            show();
                        })();
                    </script>
                    {{ Form::close() }}
                </div>
            </div>
        @endcanroute
    </div>
@endsection
