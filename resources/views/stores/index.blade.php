@extends('layouts.app')
@section('title')
    {{ __('messages.stock.stores') }}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="d-md-flex align-items-center justify-content-between mb-7">
            <h1 class="mb-0">@yield('title')</h1>
            @canroute('stock.index')<a href="{{ route('stock.index') }}" class="btn btn-outline-primary">{{ __('messages.stock.stock') }}</a>@endcanroute
        </div>
    </div>
@endsection
@section('content')
    @php
        $canEdit = canAccessRoute('stores.update');
    @endphp
    <div class="container-fluid">
        @include('flash::message')
        @include('layouts.errors')
        <div class="card mb-7">
            <div class="card-body">
                <div class="form-text mb-5">{{ __('messages.stock.users_hint') }}
                    @canroute('master-lists.index') · <a href="{{ route('master-lists.index', ['type' => 'store_type']) }}">{{ __('messages.master_list.types.store_type') }}</a>@endcanroute
                </div>
                {{ Form::open(['route' => 'stores.update', 'method' => 'post']) }}
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle">
                        <thead>
                            <tr class="text-muted fs-7 text-uppercase">
                                <th style="min-width: 160px">{{ __('messages.stock.store') }}</th>
                                <th style="min-width: 90px">{{ __('messages.stock.code') }}</th>
                                <th style="min-width: 140px">{{ __('messages.stock.type') }}</th>
                                <th style="min-width: 135px; white-space: normal">{{ __('messages.mar_stock.ward') }}</th>
                                <th style="min-width: 190px; white-space: normal">{{ __('messages.stock.users') }}</th>
                                <th style="min-width: 80px">{{ __('messages.stock.sort') }}</th>
                                <th style="white-space: normal; min-width: 80px">{{ __('messages.stock.can_sell') }}</th>
                                <th>{{ __('messages.common.active') }}</th>
                            </tr>
                        </thead>
                        @foreach ($stores->push(null) as $store)
                            @continue(! $store && ! $canEdit)
                            @php
                                $f = $store ? 'stores[' . $store->id . ']' : 'new';
                                $off = $canEdit ? [] : ['disabled' => 'disabled'];
                            @endphp
                            <tr class="{{ $store ? '' : 'bg-light-primary' }}">
                                <td>{{ Form::text($f . '[name]', $store?->name, ['class' => 'form-control form-control-sm', 'maxlength' => 150, 'placeholder' => $store ? '' : __('messages.stock.new_store')] + ($store ? ['required' => 'required'] : []) + $off) }}</td>
                                <td>{{ Form::text($f . '[code]', $store?->code, ['class' => 'form-control form-control-sm', 'maxlength' => 30] + $off) }}</td>
                                <td>{{ Form::select($f . '[store_type]', \App\Models\MasterListItem::options('store_type', $store?->store_type), $store?->store_type, ['class' => 'form-select form-select-sm', 'placeholder' => __('messages.common.choose')] + $off) }}</td>
                                <td>{{ Form::select($f . '[bed_type_id]', $bedTypes, $store?->bed_type_id, ['class' => 'form-select form-select-sm', 'placeholder' => '—'] + $off) }}</td>
                                <td>{{ Form::select($f . '[users][]', $users, $store ? $store->users->pluck('id')->all() : [], ['class' => 'form-select form-select-sm', 'multiple' => 'multiple', 'data-control' => 'select2'] + $off) }}</td>
                                <td>{{ Form::number($f . '[sort_order]', $store?->sort_order ?? 0, ['class' => 'form-control form-control-sm w-80px', 'min' => 0] + $off) }}</td>
                                <td><input type="checkbox" class="form-check-input" name="{{ $f }}[can_sell]" value="1" {{ $store?->can_sell ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}></td>
                                <td>@if ($store)<input type="checkbox" class="form-check-input" name="{{ $f }}[is_active]" value="1" {{ $store->is_active ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>@endif</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
                @if ($canEdit)
                    <div class="d-flex justify-content-end">{{ Form::submit(__('messages.common.save'), ['class' => 'btn btn-primary']) }}</div>
                @endif
                {{ Form::close() }}
            </div>
        </div>

        <div class="card mb-7">
            <div class="card-body">
                <h5 class="mb-2">{{ __('messages.price_rule.title') }}</h5>
                <div class="form-text mb-5">{{ __('messages.price_rule.hint') }}</div>
                {{ Form::open(['route' => 'stores.price-rules', 'method' => 'post']) }}
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle">
                        <thead>
                            <tr class="text-muted fs-7 text-uppercase">
                                <th>{{ __('messages.price_rule.name') }}</th>
                                <th>{{ __('messages.price_rule.coefficient') }}</th>
                                <th>{{ __('messages.price_rule.limit') }}</th>
                                <th>{{ __('messages.price_rule.above') }}</th>
                                <th>{{ __('messages.price_rule.rounding') }}</th>
                                <th>{{ __('messages.common.active') }}</th>
                            </tr>
                        </thead>
                        @foreach ($priceRules->push(null) as $rule)
                            @continue(! $rule && ! $canEdit)
                            @php
                                $f = 'rules[' . ($rule->id ?? 'new') . ']';
                                $off = $canEdit ? [] : ['disabled' => 'disabled'];
                            @endphp
                            <tr class="{{ $rule ? '' : 'bg-light-primary' }}">
                                <td>{{ Form::text($f . '[name]', $rule?->name, ['class' => 'form-control form-control-sm', 'maxlength' => 100, 'placeholder' => $rule ? '' : __('messages.price_rule.new')] + $off) }}</td>
                                <td>{{ Form::number($f . '[coefficient]', $rule?->coefficient, ['class' => 'form-control form-control-sm', 'min' => 0.01, 'step' => 'any', 'placeholder' => __('messages.price_rule.typed')] + $off) }}</td>
                                <td>{{ Form::number($f . '[limit_price]', $rule?->limit_price, ['class' => 'form-control form-control-sm', 'min' => 0, 'step' => 'any'] + $off) }}</td>
                                <td>{{ Form::number($f . '[coefficient_above]', $rule?->coefficient_above, ['class' => 'form-control form-control-sm', 'min' => 0.01, 'step' => 'any'] + $off) }}</td>
                                <td>{{ Form::number($f . '[rounding]', $rule?->rounding ?? 1, ['class' => 'form-control form-control-sm w-100px', 'min' => 1, 'max' => 1000] + $off) }}</td>
                                <td>@if ($rule)<input type="checkbox" class="form-check-input" name="{{ $f }}[is_active]" value="1" {{ $rule->is_active ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>@endif</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
                @if ($canEdit)
                    <div class="d-flex justify-content-end">{{ Form::submit(__('messages.common.save'), ['class' => 'btn btn-primary']) }}</div>
                @endif
                {{ Form::close() }}
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="mb-5">{{ __('messages.stock.settings') }}</h5>
                {{ Form::open(['route' => 'stores.settings', 'method' => 'post']) }}
                <div class="row">
                    <div class="col-md-6 mb-5">
                        <label class="form-check form-switch"><input type="checkbox" class="form-check-input" name="stock_entry_validation" value="1" {{ ($settings['stock_entry_validation'] ?? '0') === '1' ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>
                            <span class="form-check-label">{{ __('messages.stock_entry.setting') }}</span></label>
                        <div class="form-text">{{ __('messages.stock_entry.setting_hint') }}</div>
                    </div>
                    <div class="col-md-6 mb-5">
                        <label class="form-check form-switch"><input type="checkbox" class="form-check-input" name="stock_fefo" value="1" {{ ($settings['stock_fefo'] ?? '1') === '1' ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>
                            <span class="form-check-label">{{ __('messages.stock.fefo') }}</span></label>
                        <div class="form-text">{{ __('messages.stock.fefo_hint') }}</div>
                    </div>
                    <div class="col-md-6 mb-5">
                        <label class="form-check form-switch"><input type="checkbox" class="form-check-input" name="stock_allow_negative" value="1" {{ ($settings['stock_allow_negative'] ?? '0') === '1' ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>
                            <span class="form-check-label">{{ __('messages.stock.allow_negative') }}</span></label>
                        <div class="form-text">{{ __('messages.stock.allow_negative_hint') }}</div>
                    </div>
                    <div class="col-md-6 mb-5">
                        <label class="form-check form-switch"><input type="checkbox" class="form-check-input" name="stock_sell_expired" value="1" {{ ($settings['stock_sell_expired'] ?? '0') === '1' ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>
                            <span class="form-check-label">{{ __('messages.stock.sell_expired') }}</span></label>
                    </div>
                    <div class="col-md-3 mb-5">
                        {{ Form::label('stock_expiry_alert_days', __('messages.stock.expiry_alert_days') . ':', ['class' => 'form-label']) }}
                        {{ Form::number('stock_expiry_alert_days', $settings['stock_expiry_alert_days'] ?? 90, ['class' => 'form-control', 'min' => 0, 'max' => 3650, 'required'] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                    </div>
                    <div class="col-md-3 mb-5">
                        {{ Form::label('pharmacy_default_store', __('messages.stock.default_store') . ':', ['class' => 'form-label']) }}
                        {{ Form::select('pharmacy_default_store', $stores->filter()->where('is_active', true)->pluck('name', 'id'), $settings['pharmacy_default_store'] ?? null, ['class' => 'form-select', 'required'] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                        <div class="form-text">{{ __('messages.stock.default_store_hint') }}</div>
                    </div>
                    <div class="col-md-3 mb-5">
                        {{ Form::label('inventory_default_store', __('messages.stock.inventory_store') . ':', ['class' => 'form-label']) }}
                        {{ Form::select('inventory_default_store', $stores->filter()->where('is_active', true)->pluck('name', 'id'), $settings['inventory_default_store'] ?? null, ['class' => 'form-select', 'required'] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                        <div class="form-text">{{ __('messages.stock.inventory_store_hint') }}</div>
                    </div>
                    <div class="col-md-6 mb-5">
                        <label class="form-check form-switch"><input type="checkbox" class="form-check-input" name="stock_transfer_approval" value="1" {{ ($settings['stock_transfer_approval'] ?? '1') === '1' ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>
                            <span class="form-check-label">{{ __('messages.stock_transfer.approval_setting') }}</span></label>
                        <div class="form-text">{{ __('messages.stock_transfer.approval_hint') }}</div>
                    </div>
                    <div class="col-md-3 mb-5">
                        {{ Form::label('stock_transfer_prefix', __('messages.stock_transfer.prefix') . ':', ['class' => 'form-label']) }}
                        {{ Form::text('stock_transfer_prefix', $settings['stock_transfer_prefix'] ?? 'TR', ['class' => 'form-control', 'maxlength' => 10, 'required'] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                    </div>
                    <div class="col-md-3 mb-5">
                        {{ Form::label('stock_count_prefix', __('messages.stock_count.prefix') . ':', ['class' => 'form-label']) }}
                        {{ Form::text('stock_count_prefix', $settings['stock_count_prefix'] ?? 'SC', ['class' => 'form-control', 'maxlength' => 10, 'required'] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                    </div>
                    <div class="col-md-6 mb-5">
                        {{ Form::label('pharmacy_charge_category', __('messages.pharmacy_sale.charge_category') . ':', ['class' => 'form-label']) }}
                        {{ Form::select('pharmacy_charge_category', \App\Models\ChargeCategory::orderBy('name')->pluck('name', 'id'), $settings['pharmacy_charge_category'] ?? null, ['class' => 'form-select', 'placeholder' => __('messages.common.choose')] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                        <div class="form-text">{{ __('messages.pharmacy_sale.charge_category_hint') }}</div>
                    </div>
                    <div class="col-md-3 mb-5">
                        {{ Form::label('purchase_order_prefix', __('messages.purchase_order.prefix') . ':', ['class' => 'form-label']) }}
                        {{ Form::text('purchase_order_prefix', $settings['purchase_order_prefix'] ?? 'PO', ['class' => 'form-control', 'maxlength' => 10, 'required'] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                    </div>
                    <div class="col-md-6 mb-5">
                        <label class="form-check form-switch"><input type="checkbox" class="form-check-input" name="mar_auto_issue" value="1" {{ ($settings['mar_auto_issue'] ?? '0') === '1' ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>
                            <span class="form-check-label">{{ __('messages.mar_stock.setting') }}</span></label>
                        <div class="form-text">{{ __('messages.mar_stock.setting_hint') }}</div>
                    </div>
                    <div class="col-md-3 mb-5">
                        {{ Form::label('mar_given_status', __('messages.mar_stock.given_status') . ':', ['class' => 'form-label']) }}
                        {{ Form::select('mar_given_status', $marStatuses, $settings['mar_given_status'] ?? 1, ['class' => 'form-select', 'required'] + ($canEdit ? [] : ['disabled' => 'disabled'])) }}
                    </div>
                    <div class="col-md-6 mb-5">
                        <label class="form-check form-switch"><input type="checkbox" class="form-check-input" name="stock_count_blind" value="1" {{ ($settings['stock_count_blind'] ?? '0') === '1' ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}>
                            <span class="form-check-label">{{ __('messages.stock_count.blind_default') }}</span></label>
                        <div class="form-text">{{ __('messages.stock_count.blind_hint') }}</div>
                    </div>
                </div>
                @if ($canEdit)
                    <div class="d-flex justify-content-end">{{ Form::submit(__('messages.common.save'), ['class' => 'btn btn-primary']) }}</div>
                @endif
                {{ Form::close() }}
            </div>
        </div>
    </div>
@endsection
