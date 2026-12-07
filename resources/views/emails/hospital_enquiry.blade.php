@component('mail::layout')
    {{-- Header --}}
    @slot('header')
        @component('mail::header', ['url' => config('app.url')])
            <img src="{{ asset(getLogoUrl()) }}" class="logo" style="object-fit: cover; height:50px;" alt="{{ getAppName() }}">
        @endcomponent
    @endslot

    @php
        $sAdmin = App\Models\User::orderBy('created_at')->first();
    @endphp

    <p><b>{{ __('messages.enquiry_mail.hello', ['name' => $sAdmin->first_name.' '.$sAdmin->last_name]) }}</b></p>
    <p>{{ __('messages.enquiry_mail.from') }} <b>{{ $data['full_name'] }}</b></p>
    <p>{{ __('messages.enquiry_mail.purpose') }} : {{$data['purpose']}}</p>
    <p>{{ __('messages.enquiry_mail.phone') }} : {{$data['contact_no']}}</p>
    <p>{{ __('messages.enquiry_mail.email') }} : {{$data['email']}}</p>
    <p>{{ __('messages.enquiry_mail.message') }} : {{$data['message']}}</p>
    <br>
    <p>{{ __('messages.enquiry_mail.regards') }}</p>
    <p>{{ getAppName() }}</p>
    {{-- Footer --}}
    @slot('footer')
        @component('mail::footer')
            <h6>© {{ date('Y') }} {{ getAppName() }}.</h6>
        @endcomponent
    @endslot
@endcomponent
