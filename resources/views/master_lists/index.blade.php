@extends('layouts.app')
@section('title')
    {{ __('messages.master_list.master_lists') }}
@endsection
@section('content')
    <div class="container-fluid">
        <div class="d-flex flex-column">
            @include('flash::message')
            {{ Form::hidden('masterListCreateUrl', route('master-lists.store'), ['id' => 'indexMasterListCreateUrl']) }}
            {{ Form::hidden('masterListUrl', url('master-lists'), ['id' => 'indexMasterListUrl']) }}
            {{ Form::hidden('master_list_item', __('messages.master_list.item'), ['id' => 'masterListItemLabel']) }}

            <div class="row g-5">
                <div class="col-lg-3">
                    <div class="card master-list-nav">
                        <div class="card-body p-3">
                            <input type="search" class="form-control form-control-sm mb-3" placeholder="{{ __('messages.common.search') }}"
                                   oninput="var q=this.value.toLowerCase(); this.closest('.card-body').querySelectorAll('a').forEach(function (a) { a.classList.toggle('d-none', a.textContent.toLowerCase().indexOf(q) < 0); });">
                            <div class="list-group list-group-flush">
                                @foreach ($types as $listType)
                                    <a href="{{ route('master-lists.index', ['type' => $listType]) }}"
                                       class="list-group-item list-group-item-action border-0 rounded {{ $listType === $type ? 'active' : '' }}">
                                        {{ __('messages.master_list.types.'.$listType) }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-9">
                    <h3 class="mb-1">{{ __('messages.master_list.types.'.$type) }}</h3>
                    <div class="text-gray-600 fs-7 mb-4">{{ __('messages.master_list.inactive_hint') }}</div>
                    <livewire:master-list-table :type="$type" :key="$type"/>
                </div>
            </div>
            @include('master_lists.add_modal')
            @include('master_lists.edit_modal')
        </div>
    </div>
@endsection
{{--
        JS File :- assets/js/master_lists/master_lists.js
                   assets/js/custom/new-edit-modal-form.js
--}}
