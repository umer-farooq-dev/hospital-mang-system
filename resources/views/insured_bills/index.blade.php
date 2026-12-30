@extends('layouts.app')
@section('title')
    {{ __('messages.insured_bills.title') }}
@endsection
@section('header_toolbar')
    <div class="container-fluid d-print-none">
        <div class="d-md-flex align-items-center justify-content-between mb-7">
            <div>
                <h1 class="mb-2">@yield('title')</h1>
                <div class="text-muted">{{ __('messages.insured_bills.intro') }}</div>
            </div>
            <div class="d-flex flex-wrap flex-xl-nowrap flex-shrink-0 gap-2 mt-4 mt-md-0 ms-md-4">
                <a href="{{ route('insured-bills.index', ['from' => today()->toDateString(), 'to' => today()->toDateString(), 'operator' => getLoggedInUserId()]) }}"
                   class="btn btn-outline-primary" title="{{ __('messages.insured_bills.my_day_hint') }}"><i class="fas fa-calendar-day me-1"></i>{{ __('messages.insured_bills.my_day') }}</a>
                <a href="{{ request()->fullUrlWithQuery(['print' => 1, 'autoprint' => 1]) }}" target="_blank" id="insuredBillPrintList" class="btn btn-outline-primary"><i class="fas fa-print me-1"></i>{{ __('messages.insured_bills.print_list') }}</a>
                @include('layouts.export_button')
                @if ($filters['insurance'] && canAccessRoute('claims.create'))
                    <a href="{{ route('claims.create', ['insurance_id' => $filters['insurance'], 'from' => $filters['from']->toDateString(), 'to' => $filters['to']->toDateString()]) }}"
                       class="btn btn-primary" title="{{ __('messages.insured_bills.consolidate_hint') }}"><i class="fas fa-layer-group me-1"></i>{{ __('messages.insured_bills.consolidate') }}</a>
                @endif
            </div>
        </div>
    </div>
@endsection
@section('content')
    @php
        $stateBadge = ['open' => 'bg-light-warning text-warning', 'invoiced' => 'bg-light-primary text-primary', 'paid' => 'bg-light-success text-success'];
        $money = fn ($value) => number_format((float) $value, 0, ',', ' ');
        $sortKey = fn ($text) => \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii((string) $text));
    @endphp
    <div class="container-fluid">
        @include('flash::message')
        <div class="card">
            <div class="card-body">
                <form method="GET" action="{{ route('insured-bills.index') }}" class="row g-3 align-items-end mb-5 d-print-none">
                    <div class="col-md-2"><label class="form-label">{{ __('messages.reception_report.from') }}</label>
                        <input type="date" name="from" class="form-control" value="{{ $filters['from']->toDateString() }}"></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.reception_report.to') }}</label>
                        <input type="date" name="to" class="form-control" value="{{ $filters['to']->toDateString() }}"></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.insured_bills.insurer') }}</label>
                        <select name="insurance" class="form-select" data-control="select2">
                            <option value="">{{ __('messages.filter.All') }}</option>
                            @foreach ($insurances as $id => $name)
                                <option value="{{ $id }}" {{ $filters['insurance'] === $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.claims.print.company') }}</label>
                        <select name="company" class="form-select" data-control="select2">
                            <option value="">{{ __('messages.filter.All') }}</option>
                            @foreach ($companies as $company)
                                <option value="{{ $company }}" {{ $filters['company'] === $company ? 'selected' : '' }}>{{ $company }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.insured_bills.state') }}</label>
                        <select name="state" class="form-select">
                            <option value="">{{ __('messages.filter.All') }}</option>
                            @foreach (\App\Utils\InsuredBills::STATES as $state)
                                <option value="{{ $state }}" {{ $filters['state'] === $state ? 'selected' : '' }}>{{ __('messages.insured_bills.states.' . $state) }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.admission_control.type') }}</label>
                        <select name="type" class="form-select">
                            <option value="">{{ __('messages.filter.All') }}</option>
                            @foreach (\App\Utils\InsuredBills::TYPES as $type)
                                <option value="{{ $type }}" {{ $filters['type'] === $type ? 'selected' : '' }}>{{ __('messages.insured_bills.types.' . $type) }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-4 position-relative">
                        <i class="fas fa-search position-absolute text-muted" style="left:26px;top:50%;transform:translateY(-50%)"></i>
                        <input type="search" id="insuredBillSearch" onkeydown="if (event.key === 'Enter') event.preventDefault();" class="form-control ps-10" placeholder="{{ __('messages.insured_bills.search') }}" autocomplete="off">
                    </div>
                    <div class="col-md-2"><label class="form-label">{{ __('messages.insured_bills.operator') }}</label>
                        <select name="operator" class="form-select" data-control="select2">
                            <option value="">{{ __('messages.filter.All') }}</option>
                            @foreach ($operators as $id => $name)
                                <option value="{{ $id }}" {{ $filters['operator'] === $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-2"><button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>{{ __('messages.common.filter') }}</button></div>
                </form>
                <div class="d-none d-print-block mb-3 fw-bold">
                    {{ __('messages.insured_bills.title') }} · {{ $filters['from']->format('d/m/Y') }} – {{ $filters['to']->format('d/m/Y') }}
                    @if ($filters['insurance']) · {{ $insurances[$filters['insurance']] ?? '' }}@endif
                    @if ($filters['company'] !== '') · {{ $filters['company'] }}@endif
                    @if ($filters['operator']) · {{ __('messages.insured_bills.operator') }} : {{ $operators[$filters['operator']] ?? '' }}@endif
                </div>

                <div class="text-muted fs-8 text-end mb-1">{{ __('messages.insured_bills.amounts_in') }}</div>
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle fs-7" id="insuredBillsTable">
                        <thead>
                            <tr class="text-muted text-uppercase fs-8">
                                <th data-sort="text" role="button">{{ __('messages.insured_bills.number') }} <i class="fas fa-sort fs-9"></i></th>
                                <th data-sort="text" role="button">{{ __('messages.stock.date') }} <i class="fas fa-sort fs-9"></i></th>
                                <th data-sort="text" role="button">{{ __('messages.claims.patient') }} <i class="fas fa-sort fs-9"></i></th>
                                <th data-sort="number" role="button" class="text-end">{{ __('messages.insured_bills.total') }} <i class="fas fa-sort fs-9"></i></th>
                                <th data-sort="number" role="button" class="text-end" title="{{ __('messages.insured_bills.reduction') }}">{{ __('messages.insured_bills.reduction_short') }} <i class="fas fa-sort fs-9"></i></th>
                                <th data-sort="number" role="button" class="text-end" title="{{ __('messages.claims.patient_share') }}">{{ __('messages.insured_bills.patient_share') }} <i class="fas fa-sort fs-9"></i></th>
                                <th data-sort="number" role="button" class="text-end" style="white-space:normal;min-width:70px" title="{{ __('messages.claims.payer_share') }}">{{ __('messages.insured_bills.payer_share') }} <i class="fas fa-sort fs-9"></i></th>
                                <th data-sort="text" role="button">{{ __('messages.insured_bills.state') }} <i class="fas fa-sort fs-9"></i></th>
                                <th data-sort="text" role="button">{{ __('messages.insured_bills.insurer') }} <i class="fas fa-sort fs-9"></i></th>
                                <th data-sort="text" role="button">{{ __('messages.claims.print.company') }} <i class="fas fa-sort fs-9"></i></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <td data-value="{{ $sortKey($row->ref) }}" style="min-width:120px;max-width:170px">
                                        <span class="text-nowrap">@if ($row->link)<a href="{{ $row->link }}">{{ $row->ref }}</a>@else{{ $row->ref }}@endif
                                            @if ($row->print_id)<a href="{{ route('insured-bills.invoice', [$row->type, $row->print_id]) }}" target="_blank" class="ms-1 text-gray-600" title="{{ __('messages.insured_bills.print_invoice_hint') }}"><i class="fas fa-print"></i></a>@endif</span>
                                        <div class="text-muted fs-8" title="{{ $row->act }}">{{ __('messages.insured_bills.types.' . $row->type) }}@if ($row->voucher) · {{ __('messages.claims.voucher') }} {{ $row->voucher }}@endif</div>
                                    </td>
                                    <td data-value="{{ $row->date?->format('YmdHi') }}" class="text-nowrap">{{ $row->date?->format('d/m/Y') }}
                                        @if ($row->operator)<div class="text-muted fs-8 text-truncate" style="max-width:85px" title="{{ __('messages.insured_bills.operator') }} : {{ $row->operator }}">{{ $row->operator }}</div>@endif</td>
                                    <td data-value="{{ $sortKey($row->patient_name) }}" style="min-width:120px">{{ $row->patient_name }}<div class="text-muted fs-8">{{ $row->patient_code }}</div></td>
                                    <td data-value="{{ $row->total }}" data-sum="total" class="text-end text-nowrap">{{ $money($row->total) }}</td>
                                    <td data-value="{{ $row->reduction }}" data-sum="reduction" class="text-end text-nowrap">{{ $money($row->reduction) }}</td>
                                    <td data-value="{{ $row->patient_amount }}" data-sum="patient" class="text-end text-nowrap">{{ $money($row->patient_amount) }}</td>
                                    <td data-value="{{ $row->payer_amount }}" data-sum="payer" class="text-end text-nowrap fw-bold">{{ $money($row->payer_amount) }}</td>
                                    <td data-value="{{ $row->state }}">
                                        <span class="badge {{ $stateBadge[$row->state] }}">{{ __('messages.insured_bills.states.' . $row->state) }}</span>
                                        @foreach ($row->invoices as $invoice)
                                            <div class="fs-8 text-nowrap">@canroute('claims.show')<a href="{{ route('claims.show', $invoice->id) }}">{{ $invoice->number }}</a>@else{{ $invoice->number }}@endcanroute</div>
                                        @endforeach
                                    </td>
                                    <td data-value="{{ $sortKey($row->insurer) }}" style="min-width:110px">{{ $row->insurer }}</td>
                                    <td data-value="{{ $sortKey($row->company ?? 'zzz') }}" style="min-width:120px">{{ $row->company ?? '—' }}
                                        @if ($row->policy_number)<div class="text-muted fs-8">{{ __('messages.claims.print.policy') }} {{ $row->policy_number }}</div>@endif</td>
                                </tr>
                            @empty
                                <tr class="no-rows"><td colspan="10" class="text-center text-muted py-8">{{ __('messages.insured_bills.none') }}</td></tr>
                            @endforelse
                        </tbody>
                        @if ($rows->isNotEmpty())
                            <tfoot>
                                <tr class="fw-bold border-top">
                                    <td colspan="3"><span id="insuredBillCount">{{ $rows->count() }}</span> {{ __('messages.insured_bills.lines') }}</td>
                                    <td class="text-end text-nowrap" data-total="total">{{ $money($rows->sum('total')) }}</td>
                                    <td class="text-end text-nowrap" data-total="reduction">{{ $money($rows->sum('reduction')) }}</td>
                                    <td class="text-end text-nowrap" data-total="patient">{{ $money($rows->sum('patient_amount')) }}</td>
                                    <td class="text-end text-nowrap" data-total="payer">{{ $money($rows->sum('payer_amount')) }}</td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    <style>
        #insuredBillsTable th, #insuredBillsTable td { padding: .55rem .4rem !important; }
        #insuredBillsTable th { white-space: nowrap; }
        @media print { #insuredBillsTable th i { display: none; } }
    </style>
    <script>
        (function () {
            const fold = (text) => (text || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
            const money = new Intl.NumberFormat('fr-FR', {maximumFractionDigits: 0});
            const table = () => document.getElementById('insuredBillsTable');
            const refresh = () => {
                const rows = [...table().tBodies[0].rows].filter(r => !r.classList.contains('no-rows') && r.style.display !== 'none');
                const count = document.getElementById('insuredBillCount');
                if (count) count.textContent = rows.length;
                document.querySelectorAll('#insuredBillsTable [data-total]').forEach(cell => {
                    const sum = rows.reduce((s, r) => s + parseFloat(r.querySelector('[data-sum="' + cell.dataset.total + '"]')?.dataset.value || 0), 0);
                    cell.textContent = money.format(sum).replace(/\u202f|\u00a0/g, ' ');
                });
            };
            // the printed list keeps the words typed in the search box
            document.addEventListener('click', function (event) {
                const link = event.target.closest('#insuredBillPrintList');
                if (!link) return;
                const url = new URL(link.href);
                url.searchParams.set('q', document.getElementById('insuredBillSearch')?.value || '');
                link.href = url.toString();
            });
            document.addEventListener('input', function (event) {
                if (event.target.id !== 'insuredBillSearch') return;
                const words = fold(event.target.value).split(/\s+/).filter(Boolean);
                [...table().tBodies[0].rows].forEach(row => {
                    if (row.classList.contains('no-rows')) return;
                    const text = fold(row.innerText);
                    row.style.display = words.every(w => text.includes(w)) ? '' : 'none';
                });
                refresh();
            });
            document.addEventListener('click', function (event) {
                const th = event.target.closest('#insuredBillsTable th[data-sort]');
                if (!th) return;
                const index = [...th.parentNode.children].indexOf(th);
                const asc = th.dataset.dir !== 'asc';
                th.parentNode.querySelectorAll('th').forEach(h => { delete h.dataset.dir; h.querySelector('i')?.classList.replace('fa-sort-up', 'fa-sort'); h.querySelector('i')?.classList.replace('fa-sort-down', 'fa-sort'); });
                th.dataset.dir = asc ? 'asc' : 'desc';
                th.querySelector('i')?.classList.replace('fa-sort', asc ? 'fa-sort-up' : 'fa-sort-down');
                const body = table().tBodies[0];
                const value = r => r.children[index]?.dataset.value ?? '';
                [...body.rows].filter(r => !r.classList.contains('no-rows'))
                    .sort((a, b) => {
                        const x = value(a), y = value(b);
                        const c = th.dataset.sort === 'number' ? parseFloat(x || 0) - parseFloat(y || 0) : x.localeCompare(y, 'fr', {numeric: true});
                        return asc ? c : -c;
                    }).forEach(r => body.appendChild(r));
            });
        })();
    </script>
@endsection
