{{-- Caution: money left by the patient during the stay; it is taken off the bill, and what is left over is refunded --}}
@if (! $ipdPatientDepartment->bill_status && canAccessRoute('ipd.patient.caution'))
    @php $cautions = \App\Models\AdvancedPayment::where('ipd_patient_department_id', $ipdPatientDepartment->id)->orderBy('id')->get(); @endphp
    <div class="modal fade" id="cautionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                {{-- one click only: the button is locked while the caution is being saved --}}
                {{ Form::open(['route' => ['ipd.patient.caution', $ipdPatientDepartment->id], 'method' => 'post', 'onsubmit' => "if (this.dataset.sent) { return false; } this.dataset.sent = 1; this.querySelector('[type=submit]').disabled = true;"]) }}
                <div class="modal-header">
                    <h3 class="modal-title">{{ __('messages.caution.caution') }}</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-muted fs-7 mb-5">{{ __('messages.caution.hint') }}</div>
                    @if ($cautions->isNotEmpty())
                        <table class="table table-row-dashed align-middle mb-6">
                            <thead><tr class="text-muted fw-bolder fs-7 text-uppercase">
                                <th>{{ __('messages.caution.number') }}</th><th>{{ __('messages.ipd_patient_charges.date') }}</th><th class="text-end">{{ __('messages.caution.amount') }}</th>
                            </tr></thead>
                            <tbody>
                                @foreach ($cautions as $caution)
                                    <tr><td class="text-nowrap">{{ $caution->receipt_no }}</td><td>{{ \Carbon\Carbon::parse($caution->date)->format('d/m/Y') }}</td><td class="text-end">{{ formatMoney($caution->amount) }}</td></tr>
                                @endforeach
                                <tr class="fw-bold"><td colspan="2">{{ __('messages.caution.total') }}</td><td class="text-end">{{ formatMoney($cautions->sum('amount')) }}</td></tr>
                            </tbody>
                        </table>
                    @endif
                    <div class="row g-4">
                        <div class="col-6">
                            {{ Form::label('caution_amount', __('messages.caution.amount') . ':', ['class' => 'form-label required']) }}
                            <div class="input-group">
                                <input type="number" name="amount" id="caution_amount" class="form-control" min="1" step="1" required>
                                <span class="input-group-text">{{ getCurrencySymbol() }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            {{ Form::label('caution_method', __('messages.cashier.payment_method') . ':', ['class' => 'form-label required']) }}
                            {{ Form::select('payment_method', \App\Models\PaymentMethod::options(), \App\Repositories\CashierRepository::cashMethod(), ['class' => 'form-select', 'id' => 'caution_method', 'required']) }}
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('messages.common.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('messages.caution.save') }}</button>
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>
@endif
