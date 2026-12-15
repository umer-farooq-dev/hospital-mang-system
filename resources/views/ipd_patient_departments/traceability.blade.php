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
