@extends('layouts.app')
@section('title')
    {{ __('messages.stock_kit.kits') }}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="d-md-flex align-items-center justify-content-between mb-7">
            <h1 class="mb-0">@yield('title')</h1>
            <a href="{{ route('stock-transfers.index') }}" class="btn btn-outline-primary">{{ __('messages.stock_transfer.transfers') }}</a>
        </div>
    </div>
@endsection
@section('content')
    <script>
        // the product list is written in the first lines only; a line gets it when it is opened (keeps the page light)
        window.fillProductOptions = function (select) {
            if (select && select.options.length <= 1) {
                const source = select.form.querySelector('select[name="medicine[]"]');
                select.innerHTML = source.innerHTML;
                select.value = '';
            }
        };
    </script>

    @php
        $lines = $edit ? $edit->items->map(fn ($i) => [$i->medicine_id, $i->quantity])->values()->all() : [];
    @endphp
    <div class="container-fluid">
        @include('flash::message')
        @include('layouts.errors')
        <div class="row">
            <div class="col-lg-5 mb-7">
                <div class="card">
                    <div class="card-body">
                        @forelse ($kits as $kit)
                            <div class="border-bottom pb-4 mb-4">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="fw-bold">{{ $kit->name }} @unless ($kit->is_active)<span class="badge bg-light-danger text-danger ms-1">{{ __('messages.stock_kit.inactive') }}</span>@endunless</div>
                                        @if ($kit->note)<div class="text-muted fs-7">{{ $kit->note }}</div>@endif
                                        <div class="fs-7 mt-1">{{ $kit->items->map(fn ($i) => ($i->medicine->name ?? '#'.$i->medicine_id).' × '.$i->quantity)->implode(', ') }}</div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        @canroute('stock-kits.update')
                                            <a href="{{ route('stock-kits.index', ['edit' => $kit->id]) }}" class="btn btn-sm btn-light-primary">{{ __('messages.common.edit') }}</a>
                                        @endcanroute
                                        @canroute('stock-kits.destroy')
                                            {{ Form::open(['route' => ['stock-kits.destroy', $kit->id], 'method' => 'delete', 'onsubmit' => 'return confirm(' . json_encode(__('messages.stock_kit.confirm_delete')) . ')']) }}
                                            <button class="btn btn-sm btn-light-danger">{{ __('messages.common.delete') }}</button>
                                            {{ Form::close() }}
                                        @endcanroute
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-muted">{{ __('messages.stock_kit.none') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
            @if (canAccessRoute($edit ? 'stock-kits.update' : 'stock-kits.store'))
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="mb-5">{{ $edit ? __('messages.stock_kit.edit', ['name' => $edit->name]) : __('messages.stock_kit.new') }}</h5>
                            {{ Form::open(['route' => $edit ? ['stock-kits.update', $edit->id] : 'stock-kits.store', 'method' => $edit ? 'put' : 'post']) }}
                            <div class="row">
                                <div class="col-md-6 mb-5">
                                    {{ Form::label('name', __('messages.stock_kit.name') . ':', ['class' => 'form-label required']) }}
                                    {{ Form::text('name', old('name', $edit->name ?? null), ['class' => 'form-control', 'required', 'maxlength' => 150]) }}
                                </div>
                                <div class="col-md-6 mb-5">
                                    {{ Form::label('note', __('messages.stock_transfer.note') . ':', ['class' => 'form-label']) }}
                                    {{ Form::text('note', old('note', $edit->note ?? null), ['class' => 'form-control', 'maxlength' => 500]) }}
                                </div>
                            </div>
                            @if ($edit)
                                <div class="form-check mb-5">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" class="form-check-input" name="is_active" value="1" id="kitActive" {{ $edit->is_active ? 'checked' : '' }}>
                                    <label class="form-check-label" for="kitActive">{{ __('messages.stock_kit.active') }}</label>
                                </div>
                            @endif
                            <table class="table table-row-dashed align-middle">
                                <thead>
                                    <tr class="text-muted fs-7 text-uppercase">
                                        <th>{{ __('messages.medicine.medicine') }}</th>
                                        <th class="w-150px">{{ __('messages.stock.quantity') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @for ($i = 0; $i < \App\Http\Controllers\StockKitController::LINES; $i++)
                                        @php
                                            $line = $lines[$i] ?? [null, null];
                                        @endphp
                                        <tr class="kit-line {{ $i >= max(3, count($lines)) && ! old('medicine.' . $i) ? 'd-none' : '' }}">
                                            <td>{{ Form::select('medicine[]', $i < max(3, count($lines)) || old('medicine.' . $i) ? $medicines : [], old('medicine.' . $i, $line[0]), ['class' => 'form-select', 'placeholder' => __('messages.medicine_bills.select_medicine')]) }}</td>
                                            <td>{{ Form::number('quantity[]', old('quantity.' . $i, $line[1]), ['class' => 'form-control', 'min' => 0]) }}</td>
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-light-primary" onclick="var r=document.querySelector('.kit-line.d-none'); if (r) { r.classList.remove('d-none'); fillProductOptions(r.querySelector('select')); }">{{ __('messages.stock_transfer.add_line') }}</button>
                                <div>
                                    @if ($edit)<a href="{{ route('stock-kits.index') }}" class="btn btn-light me-2">{{ __('messages.common.cancel') }}</a>@endif
                                    {{ Form::submit(__('messages.common.save'), ['class' => 'btn btn-primary']) }}
                                </div>
                            </div>
                            {{ Form::close() }}
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
