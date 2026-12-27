@extends('layouts.app')
@section('title')
    {{ __('messages.tariff_import.title') }}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="d-md-flex align-items-center justify-content-between mb-7">
            <h1 class="mb-0">@yield('title')</h1>
            <a href="{{ route('price-lists.tariff') }}" class="btn btn-outline-primary">{{ __('messages.price_list.tariff') }}</a>
        </div>
    </div>
@endsection
@section('content')
    <div class="container-fluid">
        <div class="d-flex flex-column">
            @include('flash::message')
            @include('layouts.errors')

            {{-- 1. the grid to fill and where the prices come from --}}
            <div class="card mb-5">
                <div class="card-body">
                    <div class="text-muted mb-5">{{ __('messages.tariff_import.hint') }}</div>
                    <form method="POST" action="{{ route('price-lists.import.preview') }}" enctype="multipart/form-data" class="row g-5 align-items-start"
                          onsubmit="this.querySelector('[type=submit]').disabled = true;">
                        @csrf
                        <div class="col-md-3">
                            <label class="form-label required">{{ __('messages.tariff_import.list') }}</label>
                            <select name="price_list_id" class="form-select" required>
                                @foreach ($lists as $priceList)
                                    <option value="{{ $priceList->id }}" @selected((int) old('price_list_id', $list->id ?? 0) === $priceList->id)>{{ $priceList->label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">{{ __('messages.tariff_import.list_hint') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">{{ __('messages.tariff_import.source') }}</label>
                            <select name="source" id="importSource" class="form-select" required>
                                @foreach ($referentials as $key => $referential)
                                    <option value="{{ $key }}" @selected(old('source', $chosenSource ?? '') === $key)>{{ $referential['name'] }}</option>
                                @endforeach
                                <option value="file" @selected(old('source', $chosenSource ?? '') === 'file')>{{ __('messages.tariff_import.from_file') }}</option>
                            </select>
                            <div class="mt-3" id="importFile">
                                <input type="file" name="file" accept=".csv,.txt" class="form-control" aria-label="{{ __('messages.tariff_import.file') }}">
                                <div class="form-text">{{ __('messages.tariff_import.file_hint') }}</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label d-none d-md-block">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100 d-flex align-items-center justify-content-center" style="height: calc(1.5em + 1.55rem + 2px)"><i class="fas fa-search me-2"></i>{{ __('messages.tariff_import.compare') }}</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- 2. preview: the admin keeps what is right, nothing is saved before "Enregistrer" --}}
            @if ($matches !== null)
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-5">
                            <div>
                                <div class="fw-bold fs-5">{{ __('messages.tariff_import.found', ['count' => count($matches), 'total' => $sourceCount, 'list' => $list->label]) }}</div>
                                <div class="text-muted fs-7">{{ __('messages.tariff_import.preview_hint') }}</div>
                            </div>
                            <div class="d-flex gap-2">
                                <input type="search" id="importFilter" class="form-control form-control-sm" style="width: 220px" placeholder="{{ __('messages.common.search') }}">
                                <button type="button" class="btn btn-sm btn-light" id="importAll">{{ __('messages.tariff_import.tick_all') }}</button>
                                <button type="button" class="btn btn-sm btn-light" id="importNone">{{ __('messages.tariff_import.tick_none') }}</button>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('price-lists.import.apply') }}" id="importApplyForm">
                            @csrf
                            <input type="hidden" name="price_list_id" value="{{ $list->id }}">
                            <input type="hidden" name="selection" id="importSelection">
                            <div class="table-responsive" style="max-height: 65vh">
                                <table class="table table-row-dashed align-middle fs-7 mb-0">
                                    <thead class="position-sticky top-0 bg-white" style="z-index: 1">
                                        <tr class="text-muted fw-bolder text-uppercase">
                                            <th style="width: 40px"></th>
                                            <th>{{ __('messages.tariff_import.clinic_act') }}</th>
                                            <th class="text-end">{{ __('messages.tariff_import.clinic_price') }}</th>
                                            <th>{{ __('messages.tariff_import.source_act') }}</th>
                                            <th class="text-end">{{ __('messages.tariff_import.new_price') }}</th>
                                            <th class="text-end">{{ __('messages.tariff_import.current') }}</th>
                                            <th class="text-end">{{ __('messages.tariff_import.score') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($matches as $match)
                                            @php($sure = $match['score'] >= 0.9)
                                            <tr class="import-row" data-text="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($match['act'].' '.$match['source'])) }}">
                                                <td><input type="checkbox" class="form-check-input import-tick" @checked($sure)
                                                           data-type="{{ $match['type'] }}" data-id="{{ $match['id'] }}" data-price="{{ $match['price'] }}"></td>
                                                <td>{{ $match['act'] }}<div class="text-muted fs-8">{{ __('messages.price_list.types.'.$match['type']) }}</div></td>
                                                <td class="text-end text-nowrap">{{ formatMoney($match['base']) }}</td>
                                                <td>{{ $match['source'] }}</td>
                                                <td class="text-end text-nowrap fw-bold">{{ formatMoney($match['price']) }}</td>
                                                <td class="text-end text-nowrap text-muted">{{ $match['current'] !== null ? formatMoney($match['current']) : '—' }}</td>
                                                <td class="text-end text-nowrap fw-bolder {{ $sure ? 'text-success' : ($match['score'] >= 0.75 ? 'text-warning' : 'text-danger') }}">{{ round($match['score'] * 100) }} %</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mt-5">
                                <div class="text-muted fs-7"><span id="importCount">0</span> {{ __('messages.tariff_import.ticked') }}</div>
                                <button type="submit" class="btn btn-primary">{{ __('messages.tariff_import.save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
@section('page_scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const source = document.getElementById('importSource');
            const file = document.getElementById('importFile');
            const toggleFile = () => file.classList.toggle('d-none', source.value !== 'file');
            source.addEventListener('change', toggleFile);
            toggleFile();

            const form = document.getElementById('importApplyForm');
            if (!form) {
                return;
            }
            const ticks = () => Array.from(document.querySelectorAll('.import-tick'));
            const count = () => document.getElementById('importCount').textContent = ticks().filter((t) => t.checked).length;
            const visible = (t) => t.closest('tr').style.display !== 'none';
            document.addEventListener('change', (e) => e.target.classList.contains('import-tick') && count());
            document.getElementById('importAll').addEventListener('click', () => { ticks().filter(visible).forEach((t) => t.checked = true); count(); });
            document.getElementById('importNone').addEventListener('click', () => { ticks().filter(visible).forEach((t) => t.checked = false); count(); });
            document.getElementById('importFilter').addEventListener('input', function () {
                const q = this.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
                document.querySelectorAll('.import-row').forEach((row) => row.style.display = row.dataset.text.includes(q) ? '' : 'none');
            });
            // one field instead of thousands of inputs (the server limits the number of fields)
            form.addEventListener('submit', (e) => {
                const rows = ticks().filter((t) => t.checked).map((t) => ({type: t.dataset.type, id: +t.dataset.id, price: +t.dataset.price}));
                if (!rows.length) {
                    e.preventDefault();
                    return;
                }
                document.getElementById('importSelection').value = JSON.stringify(rows);
                form.querySelector('[type=submit]').disabled = true;
            });
            count();
        });
    </script>
@endsection
