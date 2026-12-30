@php
    $stayChoices = \App\Repositories\IpdBillRepository::stayChoices();
    $stayTicked = \App\Repositories\IpdBillRepository::stayChargesFor($ipdPatientDepartment)->pluck('id')->all();
    $stayCanEdit = ! $ipdPatientDepartment->bill_status && canAccessRoute('ipd.patient.stay-acts');
@endphp
@if ($stayChoices->isNotEmpty())
    <div class="card mb-5">
        <div class="card-body py-5">
            <form method="POST" action="{{ route('ipd.patient.stay-acts', $ipdPatientDepartment->id) }}">
                @csrf
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                    <div>
                        <h3 class="mb-1 fs-5">{{ __('messages.ipd_daily.stay_acts_title') }}</h3>
                        <div class="text-muted fs-7">{{ $stayCanEdit ? __('messages.ipd_daily.stay_acts_hint') : ($ipdPatientDepartment->bill_status ? __('messages.ipd_daily.stay_acts_locked') : '') }}</div>
                    </div>
                    @if ($stayCanEdit)
                        <button type="submit" class="btn btn-primary btn-sm">{{ __('messages.common.save') }}</button>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-6">
                    @foreach ($stayChoices as $charge)
                        <label class="form-check form-check-custom form-check-solid align-items-center">
                            <input class="form-check-input" type="checkbox" name="stay_charge_ids[]" value="{{ $charge->id }}"
                                {{ in_array($charge->id, $stayTicked) ? 'checked' : '' }} {{ $stayCanEdit ? '' : 'disabled' }}>
                            <span class="form-check-label text-gray-800">{{ $charge->code }}</span>
                        </label>
                    @endforeach
                </div>
            </form>
        </div>
    </div>
@endif
