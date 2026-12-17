{{-- Changes of the bill after it was issued, with their reason --}}
@php $revisions = \App\Models\BillRevision::for('ipd', $ipdPatientDepartment->id); @endphp
<div class="card mb-5">
    <div class="card-body">
        <h4 class="mb-4">{{ __('messages.bill_revision.title') }}</h4>
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle">
                <thead><tr class="text-muted fw-bolder fs-7 text-uppercase">
                    <th>{{ __('messages.cashier.date') }}</th><th>{{ __('messages.bill_revision.by') }}</th><th>{{ __('messages.bill_revision.reason') }}</th>
                    <th class="text-end">{{ __('messages.bill_revision.before') }}</th><th class="text-end">{{ __('messages.bill_revision.after') }}</th><th>{{ __('messages.bill_revision.reissued') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($revisions as $r)
                        <tr>
                            <td class="text-nowrap">{{ $r->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $r->user?->full_name ?? '—' }}</td>
                            <td style="min-width:220px;white-space:normal">{{ $r->reason }}</td>
                            <td class="text-end text-nowrap">{{ $r->amount_before !== null ? formatMoney($r->amount_before) : '—' }}</td>
                            <td class="text-end text-nowrap">{{ $r->amount_after !== null ? formatMoney($r->amount_after) : '—' }}</td>
                            <td class="text-nowrap">{{ $r->closed_at ? $r->closed_at->format('d/m/Y H:i').' · '.($r->closer?->full_name ?? '') : __('messages.bill_revision.open') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">{{ __('messages.traceability.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
{{-- Traceability of a stay: money (receipts with their cashier), pharmacy products, medicines given --}}
<div class="card mb-5">
    <div class="card-body">
        <h4 class="mb-4">{{ __('messages.traceability.money') }}</h4>
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle">
                <thead><tr class="text-muted fw-bolder fs-7 text-uppercase">
                    <th>{{ __('messages.cashier.date') }}</th><th>{{ __('messages.doctor_fees.receipt') }}</th><th>{{ __('messages.cashier.nature') }}</th>
                    <th>{{ __('messages.cashier.payment_method') }}</th><th class="text-end">{{ __('messages.cashier.amount') }}</th><th>{{ __('messages.traceability.cashier') }}</th><th>{{ __('messages.common.status') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($trace['money'] as $line)
                        <tr class="{{ $line->receipt->status === 'valid' ? '' : 'text-danger text-decoration-line-through' }}">
                            <td class="text-nowrap">{{ $line->receipt->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $line->receipt->receipt_number }}</td>
                            <td>{{ $line->description }}</td>
                            <td>{{ $line->receipt->payment_method_name }}</td>
                            <td class="text-end text-nowrap">{{ formatMoney($line->amount) }}</td>
                            <td>{{ $line->receipt->user->full_name ?? '' }}</td>
                            <td>{{ __('messages.receipts.status.' . $line->receipt->status) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">{{ __('messages.traceability.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="card mb-5">
    <div class="card-body">
        <h4 class="mb-4">{{ __('messages.traceability.products') }}</h4>
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle">
                <thead><tr class="text-muted fw-bolder fs-7 text-uppercase">
                    <th>{{ __('messages.cashier.date') }}</th><th>{{ __('messages.traceability.bill') }}</th><th>{{ __('messages.traceability.product') }}</th>
                    <th class="text-end">{{ __('messages.claims.print.qty') }}</th><th class="text-end">{{ __('messages.cashier.amount') }}</th><th>{{ __('messages.traceability.dispensed_by') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($trace['products'] as $p)
                        <tr><td class="text-nowrap">{{ $p['date']->format('d/m/Y H:i') }}</td><td>{{ $p['bill'] }}</td><td>{{ $p['product'] }}</td>
                            <td class="text-end">{{ $p['qty'] }}</td><td class="text-end text-nowrap">{{ formatMoney($p['amount']) }}</td><td>{{ $p['by'] ?: '—' }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">{{ __('messages.traceability.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <h4 class="mb-4">{{ __('messages.traceability.given') }}</h4>
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle">
                <thead><tr class="text-muted fw-bolder fs-7 text-uppercase">
                    <th>{{ __('messages.traceability.given_at') }}</th><th>{{ __('messages.traceability.product') }}</th><th>{{ __('messages.traceability.given_by') }}</th><th>{{ __('messages.ambulance.note') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($trace['given'] as $g)
                        <tr><td class="text-nowrap">{{ $g['at']->format('d/m/Y H:i') }}</td><td>{{ $g['product'] }}</td><td>{{ $g['by'] ?: '—' }}</td><td>{{ $g['note'] }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">{{ __('messages.traceability.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Journal: every addition, change and removal on the stay, with who did it --}}
@php $journal = \App\Models\AuditLog::historyFor('ipd', $ipdPatientDepartment->id)->take(300); @endphp
<div class="card mt-5">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <h4 class="mb-0">{{ __('messages.bill_revision.journal') }}</h4>
            @include('audit_logs.history_button', ['type' => 'ipd', 'id' => $ipdPatientDepartment->id])
        </div>
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle">
                <thead><tr class="text-muted fw-bolder fs-7 text-uppercase">
                    <th>{{ __('messages.cashier.date') }}</th><th>{{ __('messages.bill_revision.by') }}</th><th>{{ __('messages.bill_revision.action') }}</th>
                    <th>{{ __('messages.bill_revision.item') }}</th><th>{{ __('messages.bill_revision.detail') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($journal as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-nowrap">{{ $log->user?->full_name ?? '—' }}</td>
                            <td>@php $c = ['created' => 'success', 'updated' => 'warning', 'deleted' => 'danger'][$log->event] ?? 'primary'; @endphp<span class="badge bg-light-{{ $c }} text-{{ $c }}">{{ __('messages.audit_log.history_events.'.$log->event) }}</span></td>
                            <td class="text-nowrap">{{ $log->record_name }}</td>
                            <td class="text-muted fs-7" style="min-width:320px;white-space:normal">{{ $log->summary() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">{{ __('messages.traceability.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
