<!DOCTYPE html>
@php $darkMode = (bool) getLoggedInUser()->thememode; @endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $darkMode ? 'dark' : 'light' }}"
    @if (getLoggedInUser()->language == 'ar') direction="rtl" dir="rtl" style="direction: rtl" @endif>

<head>
    <meta charset="UTF-8">
    <title>@yield('title') | {{ getAppName() }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="google" content="notranslate">
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="turbo-cache-control" content="no-cache">
    @php
        $settingValue = getSettingValue();
        \Carbon\Carbon::setlocale(config('app.locale'));
    @endphp

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700" />
    <link href="{{ versionedAsset('assets/css/third-party.css') }}" rel="stylesheet" type="text/css" />
    @livewireStyles
    <link rel="stylesheet" type="text/css"
        href="{{ versionedAsset('vendor/rappasoft/livewire-tables/css/laravel-livewire-tables.min.css') }}">
    <link rel="stylesheet" type="text/css"
        href="{{ versionedAsset('vendor/rappasoft/livewire-tables/css/laravel-livewire-tables-thirdparty.min.css') }}">

    {{-- light / dark mode: the header switch swaps these files in place (data-light / data-dark), no reload --}}
    @foreach (['style', 'plugins'] as $themeFile)
        <link href="{{ mix('assets/css/'.$themeFile.($darkMode ? '.dark' : '').'.css') }}" rel="stylesheet" type="text/css"
            data-light="{{ mix('assets/css/'.$themeFile.'.css') }}" data-dark="{{ mix('assets/css/'.$themeFile.'.dark.css') }}" />
    @endforeach
    <link href="{{ mix('assets/css/phone-number-dark.css') }}" rel="stylesheet" type="text/css" data-dark-only media="{{ $darkMode ? 'all' : 'not all' }}" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" data-dark-only media="{{ $darkMode ? 'all' : 'not all' }}">
    @include('layouts.brand_head', ['inApp' => true])
    @if (getCurrentLoginUserLanguageName() == 'ar')
        <link href="{{ versionedAsset('assets/css/rtl.css') }}" rel="stylesheet" type="text/css" />
    @endif


    {{--    @livewireStyles --}}
    {{--    <script src="{{ asset('livewire/livewire.css') }}"></script> --}}
    @yield('css')
    @yield('page_css')

    {{--    <link href="{{ asset('css/pages.css') }}" rel="stylesheet" type="text/css"/> --}}
    <link href="{{ mix('assets/css/custom.css') }}" rel="stylesheet" type="text/css" />
    @php $brandLight = \App\Utils\Brand::stylesheet(); @endphp
    @if ($brandLight)
        {{-- hospital colour, after the stock files so it wins --}}
        <link href="{{ $darkMode ? \App\Utils\Brand::stylesheet(true) : $brandLight }}" rel="stylesheet" type="text/css"
            data-light="{{ $brandLight }}" data-dark="{{ \App\Utils\Brand::stylesheet(true) }}" />
    @endif
    @include('layouts.theme_style')
    {{--    <link rel="stylesheet" href="{{ asset('assets/css/livewire-table.css') }}"> --}}
    @routes
    @livewireScripts
    <script src="{{ versionedAsset('vendor/rappasoft/livewire-tables/js/laravel-livewire-tables.min.js') }}"></script>
    <script src="{{ versionedAsset('vendor/rappasoft/livewire-tables/js/laravel-livewire-tables-thirdparty.min.js') }}"></script>

    <script src="{{ versionedAsset('assets/js/third-party.js') }}"></script>
    <script src="{{ versionedAsset('messages.js') }}"></script>
    <script src="{{ mix('js/pages.js') }}"></script>
    {{-- online payment scripts (1+ MB) only when the gateway is switched on in the settings --}}
    @php $gateways = \App\Models\Setting::whereIn('key', ['stripe_enable', 'razorpay_enable'])->pluck('value', 'key'); @endphp
    @if (! empty($gateways['stripe_enable']))
        <script src="https://js.stripe.com/v3/"></script>
    @endif
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clipboard.js/2.0.10/clipboard.min.js"></script>
    @if (! empty($gateways['razorpay_enable']))
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    @endif

    @yield('page_scripts')
    <script>
        {{-- let defaultImage = "{{ asset('assets/img/avatar.png') }}"; --}}
            // const defaultImageUrl = '';
            (function($) {
                $.fn.button = function(action) {
                    if (action === 'loading' && this.data('loading-text')) {
                        this.data('original-text', this.html()).html(this.data('loading-text')).prop('disabled',
                            true)
                    }
                    if (action === 'reset' && this.data('original-text')) {
                        this.html(this.data('original-text')).prop('disabled', false)
                    }
                }
                $('#overlay-screen-lock').hide()
            }(jQuery))
        $(document).ready(function() {
            $('.alert').delay(5000).slideUp(300)
        })

        $('.alert').delay(5000).slideUp(300, function() {
            $('.alert').attr('style', 'display:none')
        })
    </script>
    @yield('scripts')
</head>

<body>
    <div class="d-flex flex-column flex-root">
        <div class="d-flex flex-row flex-column-fluid">
            @include('layouts.sidebar')
            <div
                class=" d-flex flex-column flex-row-fluid {{ getCurrentLoginUserLanguageName() == 'ar' ? 'wrapper-rtl' : 'wrapper' }}">
                <div class='container-fluid d-flex align-items-stretch justify-content-between px-0'>
                    @include('layouts.header')
                </div>
                <div class='content d-flex flex-column flex-column-fluid pt-7'>
                    @yield('header_toolbar')
                    <div class='d-flex flex-column-fluid'>
                        @yield('content')
                    </div>
                </div>
                <div class='container-fluid'>
                    @include('layouts.footer')
                </div>
            </div>

            @include('user_profile.edit_profile_modal')
            @include('user_profile.change_password_modal')
            @include('generate_patient_id_card.show')
        </div>
        {{ Form::hidden('defaultImage', asset('assets/img/avatar.png'), ['class' => 'defaultImage']) }}
        {{ Form::hidden('defaultImageUrl', '', ['class' => 'defaultImageUrl']) }}
        {{ Form::hidden('profileUrl', url('profile'), ['class' => 'profileUrl']) }}
        {{ Form::hidden('profileUpdateUrl', url('profile-update'), ['class' => 'profileUpdateUrl']) }}
        {{ Form::hidden('changePasswordUrl', url('change-password'), ['class' => 'changePasswordUrl']) }}
        {{ Form::hidden('loggedInUserId', getLoggedInUserId(), ['class' => 'loggedInUserId']) }}
        {{ Form::hidden('updateLanguageURL', url('update-language'), ['class' => 'updateLanguageURL']) }}
        {{ Form::hidden('currentCurrency', getCurrencySymbol(), ['class' => 'currentCurrency']) }}
        {{ Form::hidden('getCurrentCurrency', getCurrentCurrency(), ['class' => 'getCurrentCurrency']) }}
        {{ Form::hidden('getISOCode', getISOCode(), ['class' => 'getISOCode']) }}
        {{ Form::hidden('getCountryCode', getCountryCode(), ['class' => 'getCountryCode']) }}
        {{ Form::hidden('pdfDocumentImageUrl', url('assets/img/pdf.png'), ['class' => 'pdfDocumentImageUrl']) }}
        {{ Form::hidden('docxDocumentImageUrl', url('assets/img/doc.png'), ['class' => 'docxDocumentImageUrl']) }}
        {{ Form::hidden('audioDocumentImageUrl', url('assets/img/audio.png'), ['class' => 'audioDocumentImageUrl']) }}
        {{ Form::hidden('videoDocumentImageUrl', url('assets/img/video.png'), ['class' => 'videoDocumentImageUrl']) }}
        {{ Form::hidden('ajaxCallIsRunning', false, ['class' => 'ajaxCallIsRunning']) }}
        {{ Form::hidden('userCurrentLanguage', getLoggedInUser()->language, ['class' => 'userCurrentLanguage']) }}
        {{ Form::hidden('sweetAlertIcon', asset('assets/images/remove.png'), ['class' => 'sweetAlertIcon']) }}
        {{ Form::hidden('deleteVariable', __('messages.common.delete'), ['class' => 'deleteVariable']) }}
        {{ Form::hidden('yesVariable', __('messages.common.yes'), ['class' => 'yesVariable']) }}
        {{ Form::hidden('noVariable', __('messages.common.no'), ['class' => 'noVariable']) }}
        {{ Form::hidden('cancelVariable', __('messages.common.cancel'), ['class' => 'cancelVariable']) }}
        {{ Form::hidden('confirmVariable', __('messages.common.are_you_sure_want_to_delete_this'), ['class' => 'confirmVariable']) }}
        {{ Form::hidden('deletedVariable', __('messages.common.deleted'), ['class' => 'deletedVariable']) }}
        {{ Form::hidden('hasBeenDeletedVariable', __('messages.common.has_been_deleted'), ['class' => 'hasBeenDeletedVariable']) }}
        {{ Form::hidden('okVariable', __('messages.common.ok'), ['class' => 'okVariable']) }}
    </div>
<script>
    // a form window focuses its first field: if it is a date field, keep its calendar closed until clicked
    document.addEventListener('shown.bs.modal', function (e) {
        setTimeout(function () {
            e.target.querySelectorAll('.flatpickr-input').forEach(function (input) {
                if (input._flatpickr && input._flatpickr.isOpen) { input._flatpickr.close(); }
                if (document.activeElement === input) { input.blur(); }
            });
        }, 60);
    });
</script>
@include('auth.password_eye')
</body>

</html>
