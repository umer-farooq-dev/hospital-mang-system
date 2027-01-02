@if (! $lines)
    <div class="text-muted">{{ __('messages.exam_orders.choose_exams') }}</div>
@else
    @php
        $sum = fn ($key) => array_sum(array_map(fn ($l) => $l['split'][$key], $lines));
        $warnings = array_unique(array_merge(...array_map(fn ($l) => $l['split']['warnings'], $lines)));
    @endphp
    <div class="border rounded p-4 bg-light">
        <table class="table table-sm align-middle mb-3">
            <thead>
                <tr class="text-muted fs-7 text-uppercase">
                    <th>{{ __('messages.cashier.nature') }}</th>
                    <th class="text-center" style="width:90px">{{ __('messages.exam_orders.quantity') }}</th>
                    <th class="text-end">{{ __('messages.split.gross') }}</th>
                    @if ($withCeiling ?? false)
                        <th class="text-end" style="width:150px">{{ __('messages.exam_orders.line_ceiling') }}</th>
                    @endif
                    <th class="text-end">{{ __('messages.split.discount') }}</th>
                    <th class="text-end">{{ __('messages.split.payer_share') }}</th>
                    <th class="text-end">{{ __('messages.split.patient_share') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $line)
                    <tr>
                        <td>{{ $line['description'] }}
                            @if (($line['coefficient'] ?? 1) != 1)
                                <div class="text-muted fs-8">{{ __('messages.doctor_fees.coefficient_applied', ['coefficient' => rtrim(rtrim(number_format($line['coefficient'], 2, ',', ''), '0'), ',')]) }}</div>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($line['is_act'] ?? false)
                                <input type="number" min="1" step="1" name="quantities[{{ $line['key'] }}]" value="{{ $line['quantity'] ?? 1 }}" class="form-control form-control-sm text-center exam-line-qty">
                            @else
                                1
                            @endif
                        </td>
                        <td class="text-end text-nowrap">{{ formatMoney($line['split']['gross']) }}</td>
                        @if ($withCeiling ?? false)
                            <td class="text-end">
                                <input type="number" min="0" step="1" name="ceilings[{{ $line['key'] }}]" value="{{ $line['ceiling'] !== null ? (float) $line['ceiling'] : '' }}"
                                       class="form-control form-control-sm text-end exam-line-ceiling" placeholder="{{ __('messages.exam_orders.line_ceiling_none') }}">
                            </td>
                        @endif
                        <td class="text-end" style="width:130px">
                            <input type="number" min="0" step="1" name="reductions[{{ $line['key'] }}]" value="{{ $line['reduction'] ? (float) $line['reduction'] : '' }}"
                                   class="form-control form-control-sm text-end exam-line-reduction" placeholder="0" title="{{ __('messages.exam_orders.line_reduction_hint') }}">
                            @if ($line['split']['discount_amount'] > 0)<div class="text-muted fs-8 text-nowrap mt-1">{{ formatMoney($line['split']['discount_amount']) }}</div>@endif
                        </td>
                        <td class="text-end text-nowrap">{{ formatMoney($line['split']['payer_amount']) }}</td>
                        <td class="text-end text-nowrap fw-bold">{{ formatMoney($line['split']['patient_amount']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="fw-bolder">
                    <td>{{ __('messages.cashier.total_amount') }}</td>
                    <td></td>
                    <td class="text-end text-nowrap">{{ formatMoney($sum('gross')) }}</td>
                    @if ($withCeiling ?? false)
                        <td></td>
                    @endif
                    <td class="text-end text-nowrap">{{ formatMoney($sum('discount_amount')) }}</td>
                    <td class="text-end text-nowrap">{{ formatMoney($sum('payer_amount')) }}</td>
                    <td class="text-end text-nowrap text-primary fs-5">{{ formatMoney($sum('patient_amount')) }}</td>
                </tr>
            </tfoot>
        </table>
        @foreach ($warnings as $warning)
            <div class="alert alert-warning py-2 px-3 mb-2 fs-7">{{ __('messages.split.warnings.' . $warning) }}</div>
        @endforeach
    </div>
@endif
