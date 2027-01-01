<div class="row">
    <div class="col-12 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">{{ __('messages.ipd_charges') }}</h5>
            @if (! $ipdPatientDepartment->bill_status && ! getLoggedinPatient() && canAccessRoute('ipd.bill.adjust'))
                <button type="button" class="btn btn-sm btn-light-warning" data-bs-toggle="modal" data-bs-target="#ipdBillAdjustModal"><i class="fas fa-sliders-h me-1"></i>{{ __('messages.bill_adjust.button') }}</button>
            @endif
        </div>
        @if (! $ipdPatientDepartment->bill_status && ! getLoggedinPatient() && canAccessRoute('ipd.bill.adjust'))
            @include('ipd_bills.adjust_modal')
        @endif
        <div class="table-responsive">
            <table
                class="table table-responsive-sm table-striped align-middle table-row-dashed fs-6 gx-5 gy-5 no-footer w-100">
                <thead class="thead-light">
                    <tr class="{{getCurrentLoginUserLanguageName()=='ar' ? 'text-end' : 'text-start'}} text-muted fw-bolder fs-7 text-uppercase gs-0">
                        <th scope="col">{{ __('messages.account.type') }}</th>
                        <th scope="col">{{ __('messages.medicine.category') }}</th>
                        <th scope="col">{{ __('messages.ipd_patient_charges.date') }}</th>
                        <th scope="col" class="text-end text-nowrap pe-5">{{ __('messages.invoice.amount') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="text-gray-600 fw-bold">
                    @foreach ($bill['charges'] as $charge)
                        <tr>
                            <td>{{ $charge->charge_type }}</td>
                            <td>{{ $charge->chargecategory->name }}@if ($charge->getAttribute('adjusted')) <span class="badge badge-light-warning ms-1">{{ __('messages.bill_adjust.adjusted') }}</span>@endif</td>
                            <td>{{ $charge->date->format('d/m/Y') }}</td>
                            <td class="text-end text-nowrap pe-5">
                                {{ checkNumberFormat($charge->applied_charge, strtoupper(getCurrentCurrency())) }}
                            </td>
                        </tr>
                    @endforeach
                    @foreach ($bill['exam_items'] ?? [] as $exam)
                        <tr>
                            <td>{{ __('messages.exam_orders.exam') }}</td>
                            <td>{{ $exam->description }}@if ($exam->getAttribute('adjusted')) <span class="badge badge-light-warning ms-1">{{ __('messages.bill_adjust.adjusted') }}</span>@endif</td>
                            <td>{{ $exam->order->ordered_at->format('d/m/Y') }}</td>
                            <td class="text-end text-nowrap pe-5">{{ formatMoney($exam->total) }}</td>
                        </tr>
                    @endforeach
                    @foreach ($bill['extra_lines'] ?? [] as $line)
                        <tr>
                            <td>{{ $line['type'] }}</td>
                            <td>{{ $line['description'] }}@if (! empty($line['adjusted'])) <span class="badge badge-light-warning ms-1">{{ __('messages.bill_adjust.adjusted') }}</span>@endif</td>
                            <td>{{ $line['date']->format('d/m/Y') }}</td>
                            <td class="text-end text-nowrap pe-5">{{ formatMoney($line['amount']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td class="w-100 " colspan="4">
                            <div class="d-flex justify-content-between">
                                {{ __('messages.bill.total_amount') . ':' }}
                                <span class="pl-2 font-weight-bold pe-5">
                                    <span>
                                        {{ checkNumberFormat($bill['total_charges'], strtoupper(getCurrentCurrency())) }}
                                    </span>
                                </span>
                            </div>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <div class="col-12 col-xl-8 ms-xl-auto">
        <h5>{{ __('messages.account.payments') }}</h5>
        <div class="table-responsive-sm">
            <table
                class="table table-responsive-sm table-striped align-middle table-row-dashed fs-6 gx-5 gy-5 no-footer w-100">
                <thead class="thead-light">
                    <tr class="{{getCurrentLoginUserLanguageName()=='ar' ? 'text-end' : 'text-start'}} text-muted fw-bolder fs-7 text-uppercase gs-0">
                        <th scope="col">{{ __('messages.ipd_payments.payment_mode') }}</th>
                        <th scope="col">{{ __('messages.ipd_patient_charges.date') }}</th>
                        <th scope="col" class="text-end text-nowrap pe-5">
                            {{ __('messages.ipd_bill.paid_amount') }}</th>
                    </tr>
                </thead>
                <tbody class="text-gray-600 fw-bold">
                    @foreach ($bill['payments'] as $payment)
                        <tr>
                            <td>{{ $payment->payment_mode_name }}</td>
                            <td>{{ $payment->date->format('d/m/Y') }}</td>
                            <td class="text-end text-nowrap pe-5">
                                {{ checkNumberFormat($payment->amount, strtoupper(getCurrentCurrency())) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td class="w-100 " colspan="3">
                            <div class="d-flex justify-content-between">
                                {{ __('messages.bill.total_amount') . ':' }}
                                <span class="pl-2 font-weight-bold pe-5">
                                    <span>
                                        {{ checkNumberFormat($bill['total_payment'], strtoupper($bill['payment_currency']->currency_symbol ?? getCurrentCurrency())) }}
                                    </span>
                                </span>
                            </div>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @if ($bill['policy'] && ! $ipdPatientDepartment->bill_status && canAccessRoute('ipd.patient.ceiling'))
            {{-- the insurer's ceiling per act (back of the card): its % applies up to that price on every line of the stay --}}
            {{ Form::open(['route' => ['ipd.patient.ceiling', $ipdPatientDepartment->id], 'class' => 'd-flex flex-wrap align-items-end gap-3 mb-6']) }}
                <div style="max-width: 280px">
                    <label class="form-label fs-7">{{ __('messages.reception_visit.ceiling') }}</label>
                    <div class="input-group">
                        <input type="number" name="price_ceiling" min="0" step="1" class="form-control" value="{{ $ipdPatientDepartment->price_ceiling ? $ipdPatientDepartment->price_ceiling + 0 : '' }}" placeholder="{{ __('messages.reception_visit.ceiling_none') }}">
                        <span class="input-group-text">{{ getCurrencySymbol() }}</span>
                    </div>
                </div>
                <button type="submit" class="btn btn-light-primary">{{ __('messages.common.save') }}</button>
                <div class="form-text w-100 mt-0">{{ __('messages.reception_visit.ceiling_hint') }}</div>
            {{ Form::close() }}
        @endif
        <form id="ipdBillForm">
            <input type="hidden" value="{{ $ipdPatientDepartment->id }}" name="ipd_patient_department_id">
            @if ($ipdPatientDepartment->bill)
                <input type="hidden" value="{{ $ipdPatientDepartment->bill->id }}" name="bill_id">
            @endif
            <div class="row mb-5">
                <div class="col-lg-12 col-md-12 table-responsive-sm">
                    <table
                        class="table table-responsive-sm table-striped align-middle table-row-dashed fs-6 gx-5 gy-5 no-footer w-100">
                        <thead class="thead-light">
                            <tr class="{{getCurrentLoginUserLanguageName()=='ar' ? 'text-end' : 'text-start'}} text-muted fw-bolder fs-7 text-uppercase gs-0">
                                <th class="h5 font-weight-bold" scope="col" colspan="2">
                                    {{ __('messages.bill.bill_summary') }}</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 fw-bold">
                            <tr>
                                <td>{{ __('messages.bed.bed_charge') . ':' }}
                                    @foreach ($bill['bed_lines'] ?? [] as $line)
                                        <div class="text-muted fs-7">{{ $line['bed']->name }} · {{ $line['units'] }} {{ __('messages.ipd_bill_extra.bases.' . $line['basis']) }} × {{ formatAmount($line['unit_price']) }}@if (! empty($line['adjusted'])) <span class="badge badge-light-warning ms-1">{{ __('messages.bill_adjust.adjusted') }}</span>@endif</div>
                                    @endforeach
                                </td>
                                <td class="text-end text-nowrap pe-5 font-weight-bold">
                                    <span id="bedCharge" data-amount={{$bill['bed_charges']}}>
                                        {{ checkNumberFormat($bill['bed_charges'], strtoupper(getCurrentCurrency())) }}
                                    </span>
                            </tr>
                            <tr>
                                <td>{{ __('messages.ipd_bill.total_charges') . ':' }}</td>
                                <td class="text-end text-nowrap pe-5 font-weight-bold">
                                    <span id="totalCharges" data-amount={{$bill['total_charges']}}>
                                        {{ checkNumberFormat($bill['total_charges'], strtoupper($bill['payment_currency']->currency_symbol ?? getCurrentCurrency())) }}
                                    </span>
                            </tr>
                            <tr>
                                @php
                                    $grossTotal = $bill['total_charges']+ $bill['bed_charges']
                                @endphp
                                <td>{{ __('messages.ipd_bill.gross_total') . ':' }}</td>
                                <td class="text-end text-nowrap pe-5 font-weight-bold">
                                    <span id="grossTotal" data-amount={{$grossTotal}}>
                                        {{ checkNumberFormat($grossTotal, strtoupper($bill['payment_currency']->currency_symbol ?? getCurrentCurrency())) }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td>{{ __('messages.ipd_bill_extra.cover_amount') . ':' }}
                                    <div class="text-muted fs-7">{{ $bill['policy']?->option_label ?? __('messages.patient_insurance.self_pay') }}</div></td>
                                <td class="text-end text-nowrap pe-5 font-weight-bold">
                                    <span id="coverAmount" data-amount="{{ $bill['cover_amount'] ?? 0 }}">-{{ formatMoney($bill['cover_amount'] ?? 0) }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td>{{ __('messages.ipd_bill_extra.advances') . ':' }}</td>
                                <td class="text-end text-nowrap pe-5 font-weight-bold">
                                    <span id="advancesTotal" data-amount="{{ $bill['advances_total'] ?? 0 }}">-{{ formatMoney($bill['advances_total'] ?? 0) }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td>{{ __('messages.ipd_bill.discount_in_percentage') . ' (%) :' }}</td>
                                <td class="text-end font-weight-bold">
                                    <div class="input-group ms-auto" style="max-width: 160px">
                                        <input type="text"
                                            class="form-control text-end price-input"
                                            name="discount_in_percentage" id="discountPercent"
                                            value="{{ $bill['discount_in_percentage'] }}" required placeholder="0" {{getLoggedinPatient() == true ? 'disabled' : ''}}>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>{{ __('messages.ipd_bill.tax_in_percentage') . ' (%) :' }}</td>
                                <td class="text-end font-weight-bold">
                                    <div class="input-group ms-auto" style="max-width: 160px">
                                        <input type="text" name="tax_in_percentage" id="taxPercentage"
                                            class="form-control text-end price-input"
                                            value="{{ $bill['tax_in_percentage'] }}" required placeholder="0" {{getLoggedinPatient() == true ? 'disabled' : ''}}>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>{{ __('messages.ipd_bill.other_charges') . ':' }}</td>
                                <td class="text-end font-weight-bold">
                                    <div class="input-group ms-auto" style="max-width: 160px">
                                        <input type="text" class="form-control text-end price-input" name="other_charges"
                                            id="otherCharges" value="{{ $bill['other_charges'] }}" required placeholder="0" {{getLoggedinPatient() == true ? 'disabled' : ''}}>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>{{ __('messages.ipd_bill.paid_amount') . ':' }}</td>
                                <td class="text-end text-nowrap pe-5 font-weight-bold">
                                    {{--                                <span>{{ getCurrencySymbol() }}</span> --}}
                                    <span id="totalPayments" data-amount="{{$bill['total_payment']}}" >
                                        {{ checkNumberFormat($bill['total_payment'], strtoupper($bill['payment_currency']->currency_symbol ?? getCurrentCurrency())) }}
                                    </span>
                            </tr>
                            <tr>
                                {{Form::hidden('currecnyName',getCurrentCurrency(),['class' => 'currentCurrencyName'])}}
                                <td class="font-weight-bold">{{ __('messages.ipd_bill.net_payable_amount') . ':' }}
                                    (<span id="billStatus" data-paid="{{ __('messages.invoice.paid') }}" data-unpaid="{{ __('messages.invoice.not_paid') }}"></span>)
                                </td>
                                <td class="text-end text-nowrap pe-5 font-weight-bold netPayabelAmount" data-format='@json(currencyFormatSettings() + ['symbol' => getCurrencySymbol()])'>
                                    {{ formatMoney(round($bill['net_payable_amount'], 2)) }}
                                </td>
                            </tr>
                            @if (($bill['advance_returned'] ?? 0) > 0)
                                <tr>
                                    <td>{{ __('messages.advance_return.returned') }}:</td>
                                    <td class="text-end pe-5">
                                        <div>{{ formatMoney($bill['advance_returned']) }}</div>
                                        @canroute('refunds.print')
                                        @foreach ($bill['advance_refunds'] ?? [] as $advanceRefund)
                                            <a href="{{ route('refunds.print', $advanceRefund->id) }}" target="_blank" class="btn btn-sm btn-light-primary mt-1">
                                                <i class="fas fa-print me-1"></i>{{ __('messages.advance_return.print') }} N° {{ $advanceRefund->id }}
                                            </a>
                                        @endforeach
                                        @endcanroute
                                    </td>
                                </tr>
                            @endif
                            @php($toReturn = max(0, round(-(float) $bill['net_payable_amount'], 2)))
                            @if ($toReturn > 0)
                                <tr class="bg-light-warning">
                                    <td class="fw-bold text-warning">{{ __('messages.advance_return.to_return') }}:
                                        <div class="text-muted fs-7 fw-normal">{{ __('messages.advance_return.hint') }}</div>
                                    </td>
                                    <td class="text-end pe-5">
                                        <div class="fw-bolder fs-5 text-warning">{{ formatMoney($toReturn) }}</div>
                                        @canroute('ipd.advance.return')
                                        <button type="submit" form="ipdAdvanceReturnForm" class="btn btn-sm btn-warning mt-2"><i class="fas fa-hand-holding-usd me-1"></i>{{ __('messages.advance_return.button') }}</button>
                                        @endcanroute
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
            @if (!empty($bill['supplementary_items']) && $bill['supplementary_items']->isNotEmpty())
                <div class="card border border-warning mb-5">
                    <div class="card-body py-4">
                        <h6 class="mb-1">{{ __('messages.supplementary.items') }}</h6>
                        <div class="form-text mb-3">{{ __('messages.supplementary.items_hint') }}</div>
                        @foreach ($bill['supplementary_items'] as $item)
                            <div class="border-top py-2">
                                <div class="d-flex justify-content-between gap-3"><span class="fw-bold">{{ $item->description }}</span><span class="text-muted text-nowrap">{{ \Illuminate\Support\Carbon::parse($item->order->ordered_at)->format('d/m/Y') }}</span></div>
                                <div class="d-flex flex-wrap fs-7" style="column-gap: 1.25rem; row-gap: .15rem">
                                    <span>{{ __('messages.claims.total') }} : <b class="text-nowrap">{{ formatMoney($item->total) }}</b></span>
                                    <span>{{ __('messages.supplementary.payer') }} : <b class="text-nowrap">{{ formatMoney($item->payer_amount) }}</b></span>
                                    <span>{{ __('messages.supplementary.patient') }} : <b class="text-nowrap">{{ formatMoney($item->patient_amount) }}</b></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            <a href="{{ url('ipd-bills/' . $ipdPatientDepartment->id . '/pdf') }}" target="_blank"
                class="btn btn-success mb-5 btn-active-light-primary me-2 {{ $ipdPatientDepartment->bill ? '' : 'disabled' }} "
                id="printBillBtn" role="button" aria-pressed="true">{{ __('messages.bill.print_bill') }}</a>
            <a href="{{ route('ipd.bill.interim', $ipdPatientDepartment->id) }}" target="_blank" class="btn mb-5 btn-light-primary me-2">{{ __('messages.ipd_bill_extra.interim_bill') }}</a>
            <a href="{{  url('ipd-discharge-patient/' . $ipdPatientDepartment->id . '/pdf') }}" target="_blank"
                class="btn btn-success mb-5 btn-active-light-primary me-2 {{ $ipdPatientDepartment->bill ? '' : 'disabled' }} "
                id="printIpdPatientDischargeSlipBtn" role="button" aria-pressed="true">{{ __('messages.ipd_patient.print_discharge_slip') }}</a>
            @if (!getLoggedinPatient())
                @if (!$ipdPatientDepartment->bill_status)
                    <button type="submit" class="btn mb-5 btn-primary me-2" id="saveIpdBillbtn"><i class="fas fa-file-invoice me-1"></i>
                        {{ __('messages.bill.generate_bill') . ' & ' . __('messages.ipd_bill.discharge_patient') }}
                    </button>
                @endif
            @endif
        </form>
        @if (max(0, round(-(float) $bill['net_payable_amount'], 2)) > 0)
            @canroute('ipd.advance.return')
            <form method="POST" id="ipdAdvanceReturnForm" action="{{ route('ipd.advance.return', $bill['ipd_patient_department']->id) }}" class="d-none"
                  data-msg="{{ __('messages.advance_return.confirm', ['amount' => formatMoney(max(0, round(-(float) $bill['net_payable_amount'], 2)))]) }}" onsubmit="return confirm(this.dataset.msg)">
                @csrf
            </form>
            @endcanroute
        @endif
        @if ($ipdPatientDepartment->bill_status && $ipdPatientDepartment->bill && $ipdPatientDepartment->patient_insurance_id && !getLoggedinPatient())
            @canroute('ipd.bill.insurer_invoice')
                <form method="POST" action="{{ route('ipd.bill.insurer_invoice', $ipdPatientDepartment->id) }}" target="_blank" class="d-inline">
                    @csrf
                    <button type="submit" class="btn mb-5 btn-light-success me-2"><i class="fas fa-file-invoice-dollar me-1"></i>{{ __('messages.ipd_bill_extra.insurer_invoice') }}</button>
                </form>
                <div class="form-text mb-3">{{ __('messages.ipd_bill_extra.insurer_invoice_hint') }}</div>
            @endcanroute
        @endif
    </div>
</div>
@if (session('advance_refund_print'))
    {{-- the advance was just given back: open its paper to print and sign --}}
    <script>window.open(@json(session('advance_refund_print')), '_blank');</script>
@endif
