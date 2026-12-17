{{-- One guarantee of the payer's schedule of benefits: where it applies, then the rate, reductions and limits. --}}
@php($v = fn ($field) => $rule && $rule->{$field} !== null ? $rule->{$field} + 0 : '')
<tr class="coverage-row">
    <td>
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">{{ __('messages.coverage.department') }}</label>
                {{ Form::select('coverage[' . $i . '][doctor_department_id]', $departments, $rule?->doctor_department_id, ['class' => 'form-select form-select-sm', 'placeholder' => __('messages.coverage.all_departments')]) }}
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('messages.coverage.charge_category') }}</label>
                {{ Form::select('coverage[' . $i . '][charge_category_id]', $chargeCategories, $rule?->charge_category_id, ['class' => 'form-select form-select-sm', 'placeholder' => __('messages.coverage.any_category')]) }}
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('messages.coverage.kind') }}</label>
                {{ Form::select('coverage[' . $i . '][item_kind]', $coverageKinds, $rule?->item_kind, ['class' => 'form-select form-select-sm', 'placeholder' => __('messages.coverage.any_kind')]) }}
            </div>
            <div class="col-md-4 d-flex flex-column gap-1 pb-1">
                <label class="form-check form-check-sm mb-0"><input type="checkbox" class="form-check-input" name="coverage[{{ $i }}][not_covered]" value="1" {{ $rule?->not_covered ? 'checked' : '' }}><span class="form-check-label fs-7">{{ __('messages.coverage.not_covered') }}</span></label>
                <label class="form-check form-check-sm mb-0"><input type="checkbox" class="form-check-input" name="coverage[{{ $i }}][needs_approval]" value="1" {{ $rule?->needs_approval ? 'checked' : '' }}><span class="form-check-label fs-7">{{ __('messages.coverage.needs_approval') }}</span></label>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">{{ __('messages.coverage.percent') }} %</label>
                <input type="number" class="form-control form-control-sm" name="coverage[{{ $i }}][coverage_percent]" value="{{ $v('coverage_percent') }}" min="0" max="100" step="0.01" placeholder="{{ __('messages.coverage.payer_percent') }}">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">{{ __('messages.coverage.discount') }} %</label>
                <input type="number" class="form-control form-control-sm" name="coverage[{{ $i }}][discount_percent]" value="{{ $v('discount_percent') }}" min="0" max="100" step="0.01">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">{{ __('messages.coverage.price_ceiling') }}</label>
                <input type="number" class="form-control form-control-sm" name="coverage[{{ $i }}][price_ceiling]" value="{{ $v('price_ceiling') }}" min="0" step="any">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">{{ __('messages.coverage.max_amount') }}</label>
                <input type="number" class="form-control form-control-sm" name="coverage[{{ $i }}][max_amount]" value="{{ $v('max_amount') }}" min="0" step="any">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">{{ __('messages.coverage.annual_max') }}</label>
                <input type="number" class="form-control form-control-sm" name="coverage[{{ $i }}][annual_max]" value="{{ $v('annual_max') }}" min="0" step="any">
            </div>
            <div class="col-md-2 text-end pb-1">
                <a href="javascript:void(0)" class="delete-coverage-rule btn btn-sm btn-light-danger" title="{{ __('messages.common.delete') }}"><i class="fa-solid fa-trash me-1"></i>{{ __('messages.common.delete') }}</a>
            </div>
        </div>
    </td>
</tr>
