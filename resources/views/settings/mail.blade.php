@extends('settings.edit')
@section('title')
    {{ __('messages.mail_settings.title') }}
@endsection
@section('section')
    @php($values = \App\Models\Setting::whereIn('key', \App\Models\Setting::MAIL_KEYS)->pluck('value', 'key'))
    {{ Form::open(['route' => 'settings.mail.update', 'method' => 'post', 'autocomplete' => 'off']) }}
    <div class="row">
        <div class="col-12 mb-5">
            <h5 class="mb-1">{{ __('messages.mail_settings.title') }}</h5>
            <div class="form-text">{{ __('messages.mail_settings.hint') }}</div>
        </div>
        <div class="col-md-6 mb-5">
            {{ Form::label('mail_from_name', __('messages.mail_settings.from_name') . ':', ['class' => 'form-label']) }}
            {{ Form::text('mail_from_name', $values['mail_from_name'] ?? getAppName(), ['class' => 'form-control', 'maxlength' => 191]) }}
        </div>
        <div class="col-md-6 mb-5">
            {{ Form::label('mail_from_address', __('messages.mail_settings.from_address') . ':', ['class' => 'form-label required']) }}
            {{ Form::email('mail_from_address', $values['mail_from_address'] ?? '', ['class' => 'form-control', 'required', 'maxlength' => 191, 'placeholder' => 'no-reply@exemple.com']) }}
        </div>
        <div class="col-md-6 mb-5">
            {{ Form::label('mail_mailer', __('messages.mail_settings.mailer') . ':', ['class' => 'form-label required']) }}
            {{ Form::select('mail_mailer', \App\Models\Setting::MAIL_MAILERS, $values['mail_mailer'] ?? 'smtp', ['class' => 'form-select', 'required']) }}
        </div>
        <div class="col-md-6 mb-5">
            {{ Form::label('mail_host', __('messages.mail_settings.host') . ':', ['class' => 'form-label']) }}
            {{ Form::text('mail_host', $values['mail_host'] ?? '', ['class' => 'form-control', 'maxlength' => 191, 'placeholder' => 'mail.exemple.com']) }}
        </div>
        <div class="col-md-6 mb-5">
            {{ Form::label('mail_port', __('messages.mail_settings.port') . ':', ['class' => 'form-label']) }}
            {{ Form::number('mail_port', $values['mail_port'] ?? '587', ['class' => 'form-control', 'min' => 1, 'max' => 65535]) }}
        </div>
        <div class="col-md-6 mb-5">
            {{ Form::label('mail_encryption', __('messages.mail_settings.encryption') . ':', ['class' => 'form-label']) }}
            {{ Form::select('mail_encryption', \App\Models\Setting::MAIL_ENCRYPTIONS, $values['mail_encryption'] ?? 'tls', ['class' => 'form-select']) }}
        </div>
        <div class="col-md-6 mb-5">
            {{ Form::label('mail_username', __('messages.mail_settings.username') . ':', ['class' => 'form-label']) }}
            {{ Form::text('mail_username', $values['mail_username'] ?? '', ['class' => 'form-control', 'maxlength' => 191, 'autocomplete' => 'off']) }}
        </div>
        <div class="col-md-6 mb-5">
            {{ Form::label('mail_password', __('messages.mail_settings.password') . ':', ['class' => 'form-label']) }}
            <input type="password" name="mail_password" id="mail_password" class="form-control" maxlength="191" autocomplete="new-password"
                placeholder="{{ filled($values['mail_password'] ?? null) ? __('messages.mail_settings.password_kept') : '' }}">
        </div>
    </div>
    <div class="d-flex justify-content-end">
        {{ Form::submit(__('messages.common.save'), ['class' => 'btn btn-primary']) }}
    </div>
    {{ Form::close() }}

    <hr class="my-8">
    <h5 class="mb-1">{{ __('messages.mail_settings.test_title') }}</h5>
    <div class="form-text mb-4">{{ __('messages.mail_settings.test_hint') }}</div>
    {{ Form::open(['route' => 'settings.mail.test', 'method' => 'post', 'class' => 'row g-3 align-items-end']) }}
    <div class="col-md-6">
        {{ Form::label('test_email', __('messages.mail_settings.test_email') . ':', ['class' => 'form-label required']) }}
        {{ Form::email('test_email', auth()->user()->email, ['class' => 'form-control', 'required']) }}
    </div>
    <div class="col-md-auto">
        <button type="submit" class="btn btn-outline-primary"><i class="fas fa-paper-plane me-1"></i>{{ __('messages.mail_settings.test_send') }}</button>
    </div>
    {{ Form::close() }}
@endsection
