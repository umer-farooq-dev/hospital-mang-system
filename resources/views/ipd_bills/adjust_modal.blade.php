{{-- Head of admission: adjust the stay bill line by line (new amount, left to the patient, removed) and add lines. --}}
@php
    $adjustments = $bill['adjustments'] ?? collect();
    $byKey = $adjustments->whereNotNull('line_key')->keyBy('line_key');
    $addedRows = $adjustments->whereNull('line_key')->values();
    $lastAdjustment = $adjustments->sortByDesc('updated_at')->first();
@endphp
<div class="modal fade" id="ipdBillAdjustModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            {{ Form::open(['route' => ['ipd.bill.adjust', $ipdPatientDepartment->id], 'method' => 'post', 'id' => 'ipdBillAdjustForm']) }}
            <div class="modal-header">
                <h3 class="modal-title">{{ __('messages.bill_adjust.title') }}</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-muted fs-7 mb-4">{{ __('messages.bill_adjust.hint') }}</div>
                @if ($lastAdjustment)
                    <div class="alert alert-light-primary py-2 fs-7">{{ __('messages.bill_adjust.last', ['user' => $lastAdjustment->user->full_name ?? '', 'date' => $lastAdjustment->updated_at->format('d/m/Y H:i')]) }} · {{ $lastAdjustment->reason }}</div>
                @endif
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle fs-7 mb-6">
                        <thead>
                            <tr class="text-muted text-uppercase fs-8">
                                <th>{{ __('messages.bill_adjust.line') }}</th>
                                <th class="text-end">{{ __('messages.bill_adjust.computed') }}</th>
                                <th style="width:150px">{{ __('messages.bill_adjust.new_amount') }}</th>
                                <th class="text-center" style="width:110px">{{ __('messages.bill_adjust.not_covered') }}</th>
                                <th class="text-center" style="width:80px">{{ __('messages.bill_adjust.removed') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (\App\Repositories\IpdBillRepository::adjustableLines($bill) as $line)
                                @php($current = $byKey[$line['key']] ?? null)
                                <tr class="{{ $current?->removed ? 'text-decoration-line-through text-muted' : '' }}">
                                    <td><div class="fw-bold">{{ $line['type'] }}</div><div class="text-muted fs-8">{{ $line['description'] }}</div></td>
                                    <td class="text-end text-nowrap">{{ formatMoney($line['amount']) }}</td>
                                    <td><input type="number" min="0" step="any" class="form-control form-control-sm" name="lines[{{ $line['key'] }}][amount]"
                                               value="{{ $current?->amount !== null ? rtrim(rtrim(number_format($current->amount, 2, '.', ''), '0'), '.') : '' }}" placeholder="{{ __('messages.bill_adjust.empty_hint') }}"></td>
                                    <td class="text-center"><input type="checkbox" class="form-check-input" name="lines[{{ $line['key'] }}][not_covered]" value="1" @checked($current?->not_covered)></td>
                                    <td class="text-center"><input type="checkbox" class="form-check-input" name="lines[{{ $line['key'] }}][removed]" value="1" @checked($current?->removed)></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <h5 class="mb-3">{{ __('messages.bill_adjust.add_title') }}</h5>
                <table class="table table-row-dashed align-middle fs-7 mb-6">
                    <thead>
                        <tr class="text-muted text-uppercase fs-8">
                            <th>{{ __('messages.bill_adjust.description') }}</th>
                            <th style="width:150px">{{ __('messages.bill_adjust.amount') }}</th>
                            <th class="text-center" style="width:110px">{{ __('messages.bill_adjust.not_covered') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($addedRows->concat(array_fill(0, 3, null)) as $i => $added)
                            <tr>
                                <td><input type="text" maxlength="255" class="form-control form-control-sm" name="added[{{ $i }}][description]" value="{{ $added?->description }}"></td>
                                <td><input type="number" min="0" step="any" class="form-control form-control-sm" name="added[{{ $i }}][amount]" value="{{ $added ? rtrim(rtrim(number_format($added->amount, 2, '.', ''), '0'), '.') : '' }}"></td>
                                <td class="text-center"><input type="checkbox" class="form-check-input" name="added[{{ $i }}][not_covered]" value="1" @checked($added?->not_covered)></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <label class="form-label required">{{ __('messages.bill_adjust.reason') }}</label>
                <textarea name="reason" class="form-control" rows="2" maxlength="500" required minlength="3">{{ old('reason', $lastAdjustment?->reason) }}</textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('messages.common.cancel') }}</button>
                <button type="submit" class="btn btn-primary" onclick="if (this.form.checkValidity()) { this.disabled = true; this.form.submit(); }">{{ __('messages.bill_adjust.save') }}</button>
            </div>
            {{ Form::close() }}
        </div>
    </div>
</div>
<script>
    // the bill sits in a tab: the window is moved to the page body so it opens from any tab
    (function () {
        const move = () => { const m = document.getElementById('ipdBillAdjustModal'); if (m && m.parentElement !== document.body) document.body.appendChild(m); };
        document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', move) : move();
    })();
</script>
