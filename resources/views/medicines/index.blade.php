@extends('layouts.app')
@section('title')
    {{ __('messages.medicine.medicines') }}
@endsection
@section('css')
{{--    <link rel="stylesheet" href="{{ asset('assets/css/sub-header.css') }}">--}}
@endsection
@section('content')
    <div class="container-fluid">
        {{Form::hidden('medicineUrl',route('medicines.index'),['id'=>'indexMedicineUrl'])}}
        {{ Form::hidden('medicines-show-modal', url('medicines-show-modal'), ['id'=>'medicinesShowModal']) }}
        {{ Form::hidden('medicine-language', getCurrentLoginUserLanguageName(),['id' => 'medicineLanguage']) }}
        {{ Form::hidden('medicine', __('messages.medicine.medicine'), ['id' => 'Medicine']) }}
        <div class="d-flex flex-column">
            @include('flash::message')
            @php($usage = in_array(request('usage'), \App\Models\Medicine::USAGES, true) ? request('usage') : 'sale')
            <ul class="nav nav-tabs mb-5">
                @foreach (\App\Models\Medicine::USAGES as $tab)
                    <li class="nav-item me-6"><a class="nav-link p-0 {{ $usage === $tab ? 'active' : '' }}" href="{{ route('medicines.index', ['usage' => $tab]) }}">{{ __('messages.medicine.usages.' . $tab) }}</a></li>
                @endforeach
            </ul>
            <div class="text-muted fs-7 mb-3">{{ __('messages.medicine.usage_hints.' . $usage) }}</div>
            @php($state = in_array(request('state'), ['active', 'inactive', 'all'], true) ? request('state') : 'active')
            <div class="d-flex flex-wrap gap-2 mb-4">
                @foreach (['active', 'inactive', 'all'] as $option)
                    <a href="{{ route('medicines.index', ['usage' => $usage, 'state' => $option]) }}"
                       class="btn btn-sm {{ $state === $option ? 'btn-primary' : 'btn-light' }}">{{ __('messages.medicine.states.' . $option) }}</a>
                @endforeach
            </div>
            <livewire:medicine-table :usage="$usage" :state="$state" wire:key="medicines-{{ $usage }}-{{ $state }}"/>
            {{--            @include('medicines.table')--}}
        </div>
        @include('partials.page.templates.templates')
        @include('medicines.show_modal')
    </div>
@endsection
@section('page_scripts')
{{-- assets/js/moment.min.js --}}
@endsection
@section('scripts')
    {{-- assets/js/custom/input_price_format.js --}}
    {{-- assets/js/medicines/medicines.js --}}
@endsection

