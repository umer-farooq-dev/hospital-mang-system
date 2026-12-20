@extends('layouts.auth_app')
@section('title')
    {{ __('messages.credentials.first_title') }}
@endsection
@section('content')
    @php $settingValue = getSettingValue(); @endphp
    <div class="d-flex flex-column flex-column-fluid align-items-center justify-content-top p-4">
        <div class="col-12 text-center">
            <img alt="{{ getAppName() }}" src="{{ asset($settingValue['app_logo']['value']) }}" class="img-fluid logo-fix-size mb-7 mb-sm-10">
        </div>
        <div class="width-540">
            @include('flash::message')
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
        <div class="bg-white rounded-15 shadow-md width-540 px-5 px-sm-7 py-10 mx-auto">
            <h1 class="text-center mb-3">{{ __('messages.credentials.first_title') }}</h1>
            <p class="text-center text-gray-700 mb-7">{{ Auth::user()->first_name }} {{ Auth::user()->last_name }}</p>
            <div class="alert alert-info mb-7">{{ __('messages.credentials.first_intro') }}</div>
            <form method="post" action="{{ route('password.first.update') }}">
                @csrf
                <div class="mb-sm-7 mb-4">
                    <label for="password" class="form-label">{{ __('messages.credentials.new_password') }}:<span class="required"></span></label>
                    <input name="password" type="password" class="form-control" id="password" required minlength="8" autocomplete="new-password">
                </div>
                <div class="mb-sm-7 mb-4">
                    <label for="password_confirmation" class="form-label">{{ __('messages.credentials.confirm_password') }}:<span class="required"></span></label>
                    <input name="password_confirmation" type="password" class="form-control" id="password_confirmation" required minlength="8" autocomplete="new-password">
                </div>
                <div class="d-grid mb-5">
                    <button type="submit" class="btn btn-primary">{{ __('messages.credentials.save') }}</button>
                </div>
            </form>
            <div class="text-center">
                <a href="{{ route('logout.user') }}" class="link-info fs-6 text-decoration-none">{{ __('messages.user.logout') }}</a>
            </div>
        </div>
    </div>
@endsection
