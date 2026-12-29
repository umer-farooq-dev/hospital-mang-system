@extends('layouts.app')
@section('title')
    {{ __('messages.stock_transfer.new.' . $kind) }}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="d-md-flex align-items-center justify-content-between mb-7">
            <h1 class="mb-0">@yield('title')</h1>
            <a href="{{ route('stock-transfers.index') }}" class="btn btn-outline-primary">{{ __('messages.common.back') }}</a>
        </div>
    </div>
@endsection
@section('content')
    <script>
        // the product list is written in the first lines only; a line gets it when it is opened (keeps the page light)
        // every product line gets a search box (select2) once it has its list
        window.fillProductOptions = function (select) {
            if (! select) {
                return;
            }
            if (select.options.length <= 1) {
                const source = select.form.querySelector('select[name="medicine[]"]');
                select.innerHTML = source.innerHTML;
                select.value = '';
            }
            if (! $(select).hasClass('select2-hidden-accessible')) {
                $(select).select2({ width: '100%', placeholder: select.options[0] ? select.options[0].text : '' });
            }
        };
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.transfer-line:not(.d-none) select[name="medicine[]"]').forEach(window.fillProductOptions);
        });
    </script>

    @php
        $isRequisition = in_array($kind, ['requisition', 'consumption'], true);
        $rows = 40;
    @endphp
    <div class="container-fluid">
        @include('layouts.errors')
        <div class="card">
            <div class="card-body">
                <div class="form-text mb-5">{{ __('messages.stock_transfer.hints.' . $kind) }}</div>
                @include('stock.scanner', ['mode' => 'transfer'])
                {{ Form::open(['route' => 'stock-transfers.store', 'method' => 'post']) }}
                {{ Form::hidden('kind', $kind) }}
                <div class="row">
                    <div class="col-md-4 mb-5">
                        {{ Form::label('from_store_id', __('messages.stock_transfer.from') . ':', ['class' => 'form-label required']) }}
                        {{ Form::select('from_store_id', $isRequisition ? $allStores : $myStores, old('from_store_id', request('from_store_id') ?: ($isRequisition ? null : \App\Utils\Stock::defaultStoreId())), ['class' => 'form-select', 'required', 'placeholder' => __('messages.common.choose')]) }}
                    </div>
                    <div class="col-md-4 mb-5">
                        @if ($kind === 'consumption')
                            {{ Form::label('service', __('messages.stock_transfer.service') . ':', ['class' => 'form-label required']) }}
                            {{ Form::select('service', $services, old('service'), ['class' => 'form-select', 'required', 'placeholder' => __('messages.common.choose')]) }}
                        @elseif ($kind === 'supplier_return')
                            {{ Form::label('supplier_id', __('messages.stock.supplier') . ':', ['class' => 'form-label required']) }}
                            {{ Form::select('supplier_id', $suppliers, old('supplier_id'), ['class' => 'form-select', 'required', 'placeholder' => __('messages.common.choose')]) }}
                        @else
                            {{ Form::label('to_store_id', __('messages.stock_transfer.to') . ':', ['class' => 'form-label required']) }}
                            {{ Form::select('to_store_id', $isRequisition ? $myStores : $allStores, old('to_store_id', request('to_store_id')), ['class' => 'form-select', 'required', 'placeholder' => __('messages.common.choose')]) }}
                        @endif
                    </div>
                    <div class="col-md-4 mb-5">
                        {{ Form::label('note', __('messages.stock_transfer.note') . ':', ['class' => 'form-label']) }}
                        {{ Form::text('note', old('note'), ['class' => 'form-control', 'maxlength' => 500]) }}
                    </div>
                </div>
                @if ($kits)
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-5">
                        <select id="kitPick" class="form-select" style="max-width:320px">
                            <option value="">{{ __('messages.stock_kit.choose') }}</option>
                            @foreach ($kits as $id => $kit)
                                <option value="{{ $id }}">{{ $kit['name'] }}</option>
                            @endforeach
                        </select>
                        <span>×</span>
                        <input type="number" id="kitCount" class="form-control" style="width:90px" value="1" min="1">
                        <button type="button" class="btn btn-primary" id="kitAdd">{{ __('messages.stock_kit.add') }}</button>
                    </div>
                    <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            const kits = @json($kits);
                            document.getElementById('kitAdd').addEventListener('click', function () {
                                const kit = kits[document.getElementById('kitPick').value];
                                const count = Math.max(1, parseInt(document.getElementById('kitCount').value, 10) || 1);
                                if (!kit) { return; }
                                kit.lines.forEach(function ([id, qty]) {
                                    const rows = [...document.querySelectorAll('.transfer-line')];
                                    // same product already on a line: add to it, else take the first empty line
                                    const row = rows.find((r) => r.querySelector('select').value === String(id)) || rows.find((r) => !r.querySelector('select').value);
                                    if (!row) { return; }
                                    const select = row.querySelector('select');
                                    fillProductOptions(select);
                                    const input = row.querySelector('input');
                                    row.classList.remove('d-none');
                                    input.value = (select.value === String(id) ? (parseInt(input.value, 10) || 0) : 0) + qty * count;
                                    $(select).val(String(id)).trigger('change');
                                });
                            });
                        });
                    </script>
                @endif
                <table class="table table-row-dashed align-middle">
                    <thead>
                        <tr class="text-muted fs-7 text-uppercase">
                            <th>{{ __('messages.medicine.medicine') }} <span class="text-muted text-lowercase">({{ __('messages.stock_transfer.total_in_stock') }})</span></th>
                            <th class="w-150px text-end">{{ __('messages.stock_transfer.available_from') }}</th>
                            <th class="w-150px">{{ __('messages.stock.quantity') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for ($i = 0; $i < $rows; $i++)
                            <tr class="transfer-line {{ $i >= 3 && ! old('medicine.' . $i) ? 'd-none' : '' }}">
                                <td>{{ Form::select('medicine[]', $i < 3 || old('medicine.' . $i) ? $medicines : [], old('medicine.' . $i), ['class' => 'form-select', 'placeholder' => __('messages.medicine_bills.select_medicine')]) }}</td>
                                <td class="text-end fw-bold transfer-available">—</td>
                                <td>{{ Form::number('quantity[]', old('quantity.' . $i), ['class' => 'form-control', 'min' => 0]) }}</td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-light-primary" onclick="var r=document.querySelector('.transfer-line.d-none'); if (r) { r.classList.remove('d-none'); fillProductOptions(r.querySelector('select')); }">{{ __('messages.stock_transfer.add_line') }}</button>
                    {{ Form::submit(__('messages.common.save'), ['class' => 'btn btn-primary']) }}
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>
    <script>
        // "quantité dispo": what the supplying store holds of each chosen product
        document.addEventListener('DOMContentLoaded', function () {
            const from = document.querySelector('select[name="from_store_id"]');
            const url = @json(route('stock-transfers.available'));
            let timer = null;
            const refresh = () => {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    const rows = [...document.querySelectorAll('.transfer-line')];
                    const ids = rows.map((r) => r.querySelector('select').value).filter(Boolean);
                    if (!from.value || !ids.length) {
                        rows.forEach((r) => r.querySelector('.transfer-available').textContent = '—');
                        return;
                    }
                    $.get(url, { store_id: from.value, medicines: ids }).done((qty) => {
                        rows.forEach((r) => {
                            const id = r.querySelector('select').value;
                            const cell = r.querySelector('.transfer-available');
                            cell.textContent = id ? (qty[id] ?? 0) : '—';
                            cell.classList.toggle('text-danger', !!id && (qty[id] ?? 0) <= 0);
                        });
                    });
                }, 200);
            };
            $(document).on('change', 'select[name="medicine[]"], select[name="from_store_id"]', refresh);
            refresh();
        });
    </script>
@endsection
