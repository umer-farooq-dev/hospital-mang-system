{{-- Consolidated detail as on the old insurer invoice: voucher, patient share (T.M.) and payer share per line. $rows: claim lines or preview rows;
     $columns: the insurer's optional columns (Insurance::claimColumns), all of them when not given. --}}
@php($columns = $columns ?? \App\Models\Insurance::CLAIM_COLUMNS)
@php($authors = \App\Models\ClaimLine::authors($rows))
@php($span = 3 + (int) in_array('voucher', $columns) + (int) in_array('icd10', $columns))
<style>.claim-lines > thead > tr > th { white-space: normal; min-width: 85px; }</style>
<div class="table-responsive">
    <table class="table table-row-dashed align-middle claim-lines">
        <thead>
            <tr class="text-muted fs-7 text-uppercase">
                <th>{{ __('messages.stock.date') }}</th>
                <th>{{ __('messages.claims.patient') }}</th>
                @if (in_array('voucher', $columns))<th>{{ __('messages.claims.voucher') }}</th>@endif
                <th>{{ __('messages.claims.act') }}</th>
                @if (in_array('icd10', $columns))<th>{{ __('messages.claims.columns.icd10') }}</th>@endif
                <th class="text-end">{{ __('messages.claims.total') }}</th>
                @if (in_array('patient_share', $columns))<th class="text-end">{{ __('messages.claims.patient_share') }}</th>@endif
                <th class="text-end">{{ __('messages.claims.payer_share') }}</th>
                @if ($rows->first()?->status)<th>{{ __('messages.stock_transfer.status') }}</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($row->service_date)->format('d/m/Y') }}</td>
                    <td>{{ $row->patient->patientUser->full_name ?? '' }} @if (in_array('patient_number', $columns))<span class="text-muted fs-7">{{ $row->patient->patient_unique_id ?? '' }}</span>@endif</td>
                    @if (in_array('voucher', $columns))
                        <td>
                            @if (!empty($voucherForm))
                                <input type="text" name="vouchers[{{ $row->source_type }}:{{ $row->source_id }}]" form="{{ $voucherForm }}" value="{{ $row->voucher_number }}"
                                       maxlength="50" class="form-control form-control-sm" style="min-width: 110px" placeholder="—">
                            @else
                                {{ $row->voucher_number ?: '—' }}
                            @endif
                        </td>
                    @endif
                    <td>
                        {{ $row->description }}
                        @if (!empty($authors[$row->source_type . ':' . $row->source_id]))
                            <div class="text-muted fs-8">{{ __('messages.claims.entered_by', ['name' => $authors[$row->source_type . ':' . $row->source_id]]) }}</div>
                        @endif
                    </td>
                    @if (in_array('icd10', $columns))<td>{{ $row instanceof \App\Models\ClaimLine ? implode(', ', $row->icd10Codes()) : '' }}</td>@endif
                    <td class="text-end text-nowrap">{{ formatMoney($row->total) }}</td>
                    @if (in_array('patient_share', $columns))<td class="text-end text-nowrap">{{ formatMoney($row->patient_amount) }}</td>@endif
                    <td class="text-end text-nowrap fw-bold">{{ formatMoney($row->payer_amount) }}</td>
                    @if ($row->status)<td>@include('claims.status', ['status' => $row->status])</td>@endif
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted">{{ __('messages.claims.nothing') }}</td></tr>
            @endforelse
        </tbody>
        @if ($rows->isNotEmpty())
            <tfoot>
                <tr class="fw-bold">
                    <td colspan="{{ $span }}" class="text-end">{{ __('messages.claims.total') }}</td>
                    <td class="text-end text-nowrap">{{ formatMoney($rows->sum('total')) }}</td>
                    @if (in_array('patient_share', $columns))<td class="text-end text-nowrap">{{ formatMoney($rows->sum('patient_amount')) }}</td>@endif
                    <td class="text-end text-nowrap">{{ formatMoney($rows->sum('payer_amount')) }}</td>
                    @if ($rows->first()?->status)<td></td>@endif
                </tr>
            </tfoot>
        @endif
    </table>
</div>
