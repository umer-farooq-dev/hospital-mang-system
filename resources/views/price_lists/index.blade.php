@extends('layouts.app')
@section('title')
    {{ __('messages.price_list.price_lists') }}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="d-md-flex align-items-center justify-content-between mb-7">
            <h1 class="mb-0">@yield('title')</h1>
            @canroute('price-lists.tariff')
            <a href="{{ route('price-lists.tariff') }}" class="btn btn-primary"><i class="fas fa-table me-1"></i>{{ __('messages.price_list.tariff') }}</a>
            @endcanroute
        </div>
    </div>
@endsection
@section('content')
    @php
        $canEdit = canAccessRoute('price-lists.update');
        $dayNames = collect(range(1, 7))->mapWithKeys(fn ($d) => [$d => \Carbon\Carbon::now()->startOfWeek()->addDays($d - 1)->translatedFormat('D')]);
        $shortDays = collect(range(1, 7))->mapWithKeys(fn ($d) => [$d => \Illuminate\Support\Str::ucfirst(\Carbon\Carbon::now()->startOfWeek()->addDays($d - 1)->isoFormat('dd'))]);
    @endphp
    <div class="container-fluid">
        <div class="d-flex flex-column">
            @include('flash::message')
            @include('layouts.errors')

            <div class="card mb-7">
                <div class="card-header border-0 pt-6">
                    <div>
                        <h3 class="card-title fw-bold mb-1">{{ __('messages.price_list.price_lists') }}</h3>
                        <div class="text-muted fs-7">{{ __('messages.price_list.lists_hint') }}</div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'price-lists.update', 'method' => 'post']) }}
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed">
                            <thead>
                                <tr class="text-muted fw-bolder fs-7 text-uppercase">
                                    <th class="text-center">{{ __('messages.price_list.default') }}</th>
                                    <th>{{ __('messages.price_list.name') }}</th>
                                    <th style="width: 180px">{{ __('messages.price_list.adjustment_percent') }}</th>
                                    <th style="width: 160px" title="{{ __('messages.ot.k_value_hint') }}">{{ __('messages.ot.k_value') }}</th>
                                    <th class="text-center">{{ __('messages.common.active') }}</th>
                                    <th class="text-center">{{ __('messages.common.delete') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lists as $list)
                                    <tr>
                                        <td class="text-center">
                                            <input type="radio" class="form-check-input" name="default_id" value="{{ $list->id }}" {{ $list->is_default ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>
                                        </td>
                                        <td>
                                            <input type="text" class="form-control" name="lists[{{ $list->id }}][name]" value="{{ old('lists.' . $list->id . '.name', $list->label) }}" maxlength="100" required {{ $canEdit ? '' : 'disabled' }}>
                                        </td>
                                        <td>
                                            <div class="input-group">
                                                <input type="number" class="form-control" name="lists[{{ $list->id }}][adjustment_percent]" value="{{ old('lists.' . $list->id . '.adjustment_percent', $list->adjustment_percent + 0) }}" step="0.01" min="-100" max="1000" required {{ $canEdit ? '' : 'disabled' }}>
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </td>
                                        <td><input type="number" class="form-control" name="lists[{{ $list->id }}][k_value]" value="{{ old('lists.' . $list->id . '.k_value', $list->k_value !== null ? $list->k_value + 0 : '') }}" step="0.01" min="0" placeholder="{{ $list->is_default ? '0' : __('messages.ot.k_inherit') }}" {{ $canEdit ? '' : 'disabled' }}></td>
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input" name="lists[{{ $list->id }}][is_active]" value="1" {{ $list->is_active ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>
                                        </td>
                                        <td class="text-center">
                                            @if ($list->isInUse())
                                                <span class="text-muted fs-7" title="{{ __('messages.price_list.in_use_hint') }}">{{ __('messages.price_list.used') }}</span>
                                            @else
                                                <input type="checkbox" class="form-check-input border-danger" name="lists[{{ $list->id }}][delete]" value="1" {{ $canEdit ? '' : 'disabled' }}>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                @if ($canEdit)
                                    <tr class="bg-light">
                                        <td class="text-center text-muted fs-7">{{ __('messages.common.add') }}</td>
                                        <td><input type="text" class="form-control" name="new[name]" value="{{ old('new.name') }}" maxlength="100" placeholder="{{ __('messages.price_list.new_list') }}"></td>
                                        <td>
                                            <div class="input-group">
                                                <input type="number" class="form-control" name="new[adjustment_percent]" value="{{ old('new.adjustment_percent', 0) }}" step="0.01" min="-100" max="1000">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </td>
                                        <td><input type="number" class="form-control" name="new[k_value]" value="{{ old('new.k_value') }}" step="0.01" min="0" placeholder="{{ __('messages.ot.k_inherit') }}"></td>
                                        <td colspan="2"></td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    @if ($canEdit)
                        <div class="d-flex justify-content-end">
                            {{ Form::submit(__('messages.common.save'), ['class' => 'btn btn-primary']) }}
                        </div>
                    @endif
                    {{ Form::close() }}
                </div>
            </div>

            {{-- Consultation rates: fixed price by service, age and hours; first match wins --}}
            <div class="card mb-7" id="consultation-rates">
                <div class="card-header border-0 pt-6">
                    <div>
                        <h3 class="card-title fw-bold mb-1">{{ __('messages.consultation_rate.title') }}</h3>
                        <div class="text-muted fs-7">{{ __('messages.consultation_rate.hint') }}</div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'price-lists.rates.update', 'method' => 'post']) }}
                    @foreach ($rates->push(null) as $rate)
                        @continue(! $rate && ! $canEdit)
                        @php($field = $rate ? 'rates[' . $rate->id . ']' : 'new_rate')
                        @php($key = $rate ? 'r' . $rate->id : 'rnew')
                        @php($off = $canEdit ? '' : 'disabled')
                        <div class="border rounded p-5 mb-4 {{ $rate ? ($rate->is_active ? '' : 'opacity-50') : 'border-dashed bg-light' }}">
                            @unless ($rate)
                                <div class="fw-bold text-primary mb-3"><i class="fas fa-plus me-1"></i>{{ __('messages.consultation_rate.new_rate') }}</div>
                            @endunless
                            <div class="row g-4 align-items-end">
                                <div class="col-12 col-md-4">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.consultation_rate.order') }} / {{ __('messages.price_list.name') }}</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control px-3 flex-grow-0" style="width: 64px" name="{{ $field }}[sort_order]" value="{{ $rate?->sort_order ?? ($rates->filter()->max('sort_order') + 1) }}" min="0" max="999" title="{{ __('messages.consultation_rate.order') }}" {{ $off }}>
                                        <input type="text" class="form-control" name="{{ $field }}[name]" value="{{ $rate?->name }}" maxlength="100" {{ $rate ? 'required' : '' }} placeholder="{{ __('messages.consultation_rate.name_example') }}" title="{{ $rate?->name }}" {{ $off }}>
                                    </div>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.consultation_rate.service') }}</label>
                                    <select class="form-select" name="{{ $field }}[doctor_department_id]" {{ $off }}>
                                        <option value="">{{ __('messages.consultation_rate.all_services') }}</option>
                                        @foreach ($departments as $id => $title)
                                            <option value="{{ $id }}" {{ $rate && $rate->doctor_department_id == $id ? 'selected' : '' }}>{{ $title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.consultation_rate.specialty') }} <i class="fas fa-info-circle text-muted ms-1" title="{{ __('messages.consultation_rate.specialty_hint') }}"></i></label>
                                    <input type="text" class="form-control" name="{{ $field }}[specialty]" value="{{ $rate?->specialty }}" maxlength="100" placeholder="{{ __('messages.consultation_rate.specialty_placeholder') }}" title="{{ __('messages.consultation_rate.specialty_hint') }}" {{ $off }}>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.price_list.price') }}</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" name="{{ $field }}[price]" value="{{ $rate ? $rate->price + 0 : '' }}" step="1" min="0" {{ $rate ? 'required' : '' }} {{ $off }}>
                                        <span class="input-group-text px-2 fs-8">{{ getCurrencySymbol() }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-4 align-items-end mt-1">
                                <div class="col-6 col-md-2">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.consultation_rate.age') }}</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control px-3" name="{{ $field }}[age_min]" value="{{ $rate?->age_min }}" min="0" max="150" title="{{ __('messages.consultation_rate.age_min') }}" {{ $off }}>
                                        <span class="input-group-text px-2">–</span>
                                        <input type="number" class="form-control px-3" name="{{ $field }}[age_max]" value="{{ $rate?->age_max }}" min="0" max="150" title="{{ __('messages.consultation_rate.age_max') }}" {{ $off }}>
                                    </div>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.price_list.days') }}</label>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach ($dayNames as $d => $dayName)
                                            <input type="checkbox" class="btn-check" id="{{ $key }}d{{ $d }}" name="{{ $field }}[days][]" value="{{ $d }}" {{ $rate && in_array($d, $rate->dayList()) ? 'checked' : '' }} {{ $off }}>
                                            <label class="btn btn-sm btn-outline btn-outline-primary btn-active-primary px-0 py-2 text-center" style="width: 38px" for="{{ $key }}d{{ $d }}" title="{{ $dayName }}">{{ $shortDays[$d] }}</label>
                                        @endforeach
                                        <input type="checkbox" class="btn-check" id="{{ $key }}h" name="{{ $field }}[holidays]" value="1" {{ $rate?->holidays ? 'checked' : '' }} {{ $off }}>
                                        <label class="btn btn-sm btn-outline btn-outline-warning btn-active-warning px-3 py-2" for="{{ $key }}h">{{ __('messages.consultation_rate.holidays') }}</label>
                                    </div>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.consultation_rate.hours') }}</label>
                                    <div class="input-group">
                                        <input type="time" class="form-control px-3" name="{{ $field }}[start_time]" value="{{ $rate?->start_time ? substr($rate->start_time, 0, 5) : '' }}" title="{{ __('messages.price_list.start_time') }}" {{ $off }}>
                                        <span class="input-group-text px-2">–</span>
                                        <input type="time" class="form-control px-3" name="{{ $field }}[end_time]" value="{{ $rate?->end_time ? substr($rate->end_time, 0, 5) : '' }}" title="{{ __('messages.price_list.end_time') }}" {{ $off }}>
                                    </div>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.consultation_rate.price_list') }}</label>
                                    <select class="form-select" name="{{ $field }}[price_list_id]" {{ $off }}>
                                        <option value="">{{ __('messages.consultation_rate.all_lists') }}</option>
                                        @foreach ($lists as $list)
                                            <option value="{{ $list->id }}" {{ $rate && $rate->price_list_id == $list->id ? 'selected' : '' }}>{{ $list->label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.consultation_rate.doctor') }}</label>
                                    <select class="form-select" name="{{ $field }}[doctor_id]" {{ $off }}>
                                        <option value="">{{ __('messages.consultation_rate.all_doctors') }}</option>
                                        @foreach ($doctors as $id => $doctorName)
                                            <option value="{{ $id }}" {{ $rate && $rate->doctor_id == $id ? 'selected' : '' }}>{{ $doctorName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.consultation_rate.urgent') }}</label>
                                    <select class="form-select" name="{{ $field }}[urgent]" {{ $off }}>
                                        <option value="">{{ __('messages.consultation_rate.urgent_any') }}</option>
                                        <option value="1" {{ $rate && $rate->urgent === true ? 'selected' : '' }}>{{ __('messages.consultation_rate.urgent_yes') }}</option>
                                        <option value="0" {{ $rate && $rate->urgent === false ? 'selected' : '' }}>{{ __('messages.consultation_rate.urgent_no') }}</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.consultation_rate.pregnancy') }}</label>
                                    <select class="form-select" name="{{ $field }}[pregnancy]" {{ $off }}>
                                        <option value="">{{ __('messages.consultation_rate.pregnancy_any') }}</option>
                                        <option value="1" {{ $rate && $rate->pregnancy === true ? 'selected' : '' }}>{{ __('messages.consultation_rate.pregnancy_yes') }}</option>
                                        <option value="0" {{ $rate && $rate->pregnancy === false ? 'selected' : '' }}>{{ __('messages.consultation_rate.pregnancy_no') }}</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label fs-7 mb-1">{{ __('messages.consultation_rate.insured') }} <i class="fas fa-info-circle text-muted ms-1" title="{{ __('messages.consultation_rate.insured_hint') }}"></i></label>
                                    <select class="form-select" name="{{ $field }}[insured]" {{ $off }}>
                                        <option value="">{{ __('messages.consultation_rate.insured_any') }}</option>
                                        <option value="0" {{ $rate && $rate->insured === false ? 'selected' : '' }}>{{ __('messages.consultation_rate.insured_no') }}</option>
                                        <option value="1" {{ $rate && $rate->insured === true ? 'selected' : '' }}>{{ __('messages.consultation_rate.insured_yes') }}</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-2 d-flex gap-4 justify-content-md-end pb-3 order-md-last ms-md-auto">
                                    @if ($rate)
                                        <label class="form-check form-check-custom form-check-sm m-0">
                                            <input type="checkbox" class="form-check-input" name="{{ $field }}[is_active]" value="1" {{ $rate->is_active ? 'checked' : '' }} {{ $off }}>
                                            <span class="form-check-label fs-7 ms-2">{{ __('messages.common.active') }}</span>
                                        </label>
                                        <label class="form-check form-check-custom form-check-sm m-0">
                                            <input type="checkbox" class="form-check-input border-danger" name="{{ $field }}[delete]" value="1" {{ $off }}>
                                            <span class="form-check-label ms-2 text-danger" title="{{ __('messages.common.delete') }}"><i class="fas fa-trash text-danger"></i></span>
                                        </label>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                    <div class="text-muted fs-7 mb-7">{{ __('messages.consultation_rate.rules_hint') }}</div>

                    <h4 class="fw-bold mb-1">{{ __('messages.consultation_rate.holiday_list') }}</h4>
                    <div class="text-muted fs-7 mb-3">{{ __('messages.consultation_rate.holiday_hint') }}</div>
                    <div class="table-responsive" style="max-width: 560px">
                        <table class="table align-middle table-row-dashed">
                            <thead>
                                <tr class="text-muted fw-bolder fs-7 text-uppercase">
                                    <th style="width: 170px">{{ __('messages.consultation_rate.holiday_date') }}</th>
                                    <th>{{ __('messages.price_list.name') }}</th>
                                    <th class="text-center" style="width: 90px">{{ __('messages.common.delete') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($holidays as $holiday)
                                    <tr>
                                        <td>{{ $holiday->date->format('d/m/Y') }}</td>
                                        <td>{{ $holiday->name ?: '—' }}</td>
                                        <td class="text-center"><input type="checkbox" class="form-check-input border-danger" name="holidays[{{ $holiday->id }}][delete]" value="1" {{ $canEdit ? '' : 'disabled' }}></td>
                                    </tr>
                                @endforeach
                                @if ($canEdit)
                                    <tr class="bg-light">
                                        <td><input type="date" class="form-control" name="new_holiday[date]"></td>
                                        <td><input type="text" class="form-control" name="new_holiday[name]" maxlength="100" placeholder="{{ __('messages.consultation_rate.new_holiday') }}"></td>
                                        <td></td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    @if ($canEdit)
                        <div class="d-flex justify-content-end">
                            {{ Form::submit(__('messages.common.save'), ['class' => 'btn btn-primary']) }}
                        </div>
                    @endif
                    {{ Form::close() }}
                </div>
            </div>

            <div class="card">
                <div class="card-header border-0 pt-6">
                    <div>
                        <h3 class="card-title fw-bold mb-1">{{ __('messages.price_list.periods') }}</h3>
                        <div class="text-muted fs-7">{{ __('messages.price_list.periods_hint') }}</div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'price-lists.periods.update', 'method' => 'post']) }}
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed">
                            <thead>
                                <tr class="text-muted fw-bolder fs-7 text-uppercase">
                                    <th style="min-width: 190px">{{ __('messages.price_list.name') }} / {{ __('messages.price_list.period_scope') }}</th>
                                    <th style="width: 300px">{{ __('messages.price_list.days') }}</th>
                                    <th style="width: 200px">{{ __('messages.consultation_rate.hours') }}</th>
                                    <th style="width: 120px">{{ __('messages.price_list.surcharge_percent') }}</th>
                                    <th class="text-center">{{ __('messages.common.active') }}</th>
                                    <th class="text-center">{{ __('messages.common.delete') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($periods->push(null) as $period)
                                    @continue(! $period && ! $canEdit)
                                    @php($field = $period ? 'periods[' . $period->id . ']' : 'new_period')
                                    <tr class="{{ $period ? '' : 'bg-light' }}">
                                        <td><input type="text" class="form-control" name="{{ $field }}[name]" value="{{ $period?->label }}" maxlength="100" {{ $period ? 'required' : '' }} placeholder="{{ $period ? '' : __('messages.price_list.new_period') }}" {{ $canEdit ? '' : 'disabled' }}>
                                            <select class="form-select form-select-sm mt-2" title="{{ __('messages.price_list.period_scope') }}" name="{{ $field }}[charge_category_id]" {{ $canEdit ? '' : 'disabled' }}>
                                                <option value="">{{ __('messages.price_list.period_all_acts') }}</option>
                                                @foreach ($periodCategories as $categoryId => $categoryName)
                                                    <option value="{{ $categoryId }}" {{ $period && (int) $period->charge_category_id === (int) $categoryId ? 'selected' : '' }}>{{ $categoryName }}</option>
                                                @endforeach
                                            </select></td>
                                        <td>
                                            <div class="d-flex flex-nowrap gap-1">
                                                @foreach ($dayNames as $d => $dayName)
                                                    <input type="checkbox" class="btn-check" id="p{{ $period?->id ?? 'new' }}d{{ $d }}" name="{{ $field }}[days][]" value="{{ $d }}" {{ $period && in_array($d, $period->dayList()) ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>
                                                    <label class="btn btn-sm btn-outline btn-outline-primary btn-active-primary px-0 py-2 text-center" style="width: 38px" for="p{{ $period?->id ?? 'new' }}d{{ $d }}" title="{{ $dayName }}">{{ $shortDays[$d] }}</label>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td>
                                            <div class="input-group">
                                                <input type="time" class="form-control px-3" name="{{ $field }}[start_time]" value="{{ $period?->start_time ? substr($period->start_time, 0, 5) : '' }}" title="{{ __('messages.price_list.start_time') }}" {{ $canEdit ? '' : 'disabled' }}>
                                                <span class="input-group-text px-2">–</span>
                                                <input type="time" class="form-control px-3" name="{{ $field }}[end_time]" value="{{ $period?->end_time ? substr($period->end_time, 0, 5) : '' }}" title="{{ __('messages.price_list.end_time') }}" {{ $canEdit ? '' : 'disabled' }}>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="input-group flex-nowrap">
                                                <input type="number" class="form-control px-3" style="min-width: 64px" name="{{ $field }}[surcharge_percent]" value="{{ $period ? $period->surcharge_percent + 0 : 0 }}" step="0.01" min="0" max="1000" {{ $canEdit ? '' : 'disabled' }}>
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if ($period)
                                                <input type="checkbox" class="form-check-input" name="{{ $field }}[is_active]" value="1" {{ $period->is_active ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($period)
                                                <input type="checkbox" class="form-check-input border-danger" name="{{ $field }}[delete]" value="1" {{ $canEdit ? '' : 'disabled' }}>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="row mb-5">
                        <div class="col-md-4">
                            {{ Form::label('bed_charge_basis', __('messages.ipd_bill_extra.bed_basis') . ':', ['class' => 'form-label']) }}
                            {{ Form::select('bed_charge_basis', collect(\App\Repositories\IpdBillRepository::BED_BASES)->mapWithKeys(fn ($b) => [$b => __('messages.ipd_bill_extra.basis_names.' . $b)]), \App\Models\Setting::where('key', 'bed_charge_basis')->value('value') ?? 'day', ['class' => 'form-select'] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                        </div>
                        <div class="col-md-8 text-muted fs-7 d-flex align-items-end">{{ __('messages.ipd_bill_extra.bed_basis_hint') }}</div>
                    </div>
                    <div class="row mb-5">
                        <div class="col-md-8">
                            {{ Form::label('ipd_daily_charges', __('messages.ipd_daily.title') . ':', ['class' => 'form-label']) }}
                            <input type="hidden" name="ipd_daily_charges[]" value="">
                            {{ Form::select('ipd_daily_charges[]', $chargeOptions, $dailyIds, ['class' => 'form-select', 'multiple' => true, 'data-control' => 'select2', 'id' => 'ipd_daily_charges', 'data-placeholder' => __('messages.ipd_daily.placeholder')] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                        </div>
                        <div class="col-md-4 text-muted fs-7 d-flex align-items-end">{{ __('messages.ipd_daily.hint') }}</div>
                    </div>
                    <div class="row mb-5">
                        <div class="col-md-8">
                            {{ Form::label('ipd_stay_charges', __('messages.ipd_daily.stay_title') . ':', ['class' => 'form-label']) }}
                            <input type="hidden" name="ipd_stay_charges[]" value="">
                            {{ Form::select('ipd_stay_charges[]', $chargeOptions, $stayIds, ['class' => 'form-select', 'multiple' => true, 'data-control' => 'select2', 'id' => 'ipd_stay_charges', 'data-placeholder' => __('messages.ipd_daily.stay_placeholder')] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                        </div>
                        <div class="col-md-4 text-muted fs-7 d-flex align-items-end">{{ __('messages.ipd_daily.stay_hint') }}</div>
                    </div>
                    <div class="row mb-5">
                        <div class="col-md-8">
                            {{ Form::label('ipd_stay_optional_charges', __('messages.ipd_daily.optional_title') . ':', ['class' => 'form-label']) }}
                            <input type="hidden" name="ipd_stay_optional_charges[]" value="">
                            {{ Form::select('ipd_stay_optional_charges[]', $chargeOptions, $optionalStayIds, ['class' => 'form-select', 'multiple' => true, 'data-control' => 'select2', 'id' => 'ipd_stay_optional_charges', 'data-placeholder' => __('messages.ipd_daily.optional_placeholder')] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                        </div>
                        <div class="col-md-4 text-muted fs-7 d-flex align-items-end">{{ __('messages.ipd_daily.optional_hint') }}</div>
                    </div>
                    @if ($canEdit)
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="text-muted fs-7">{{ __('messages.price_list.periods_time_hint') }}</div>
                            {{ Form::submit(__('messages.common.save'), ['class' => 'btn btn-primary']) }}
                        </div>
                    @endif
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
