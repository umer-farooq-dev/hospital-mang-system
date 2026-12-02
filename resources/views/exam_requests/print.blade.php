<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('messages.exam_requests.print_title') }} {{ $examRequest->number }}</title>
    @php
        $user = $examRequest->patient->patientUser;
    @endphp
    <style>
        @page { size: A5; margin: 8mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #111; margin: 0; }
        .sheet { width: 148mm; max-width: 100%; margin: 0 auto; padding: 4mm; box-sizing: border-box; }
        .head { display: flex; gap: 10px; align-items: center; border-bottom: 2px solid #111; padding-bottom: 6px; }
        .head img { max-height: 55px; max-width: 70px; }
        .head .name { font-size: 1.35em; font-weight: bold; }
        .muted { color: #555; }
        .title { text-align: center; font-size: 1.3em; font-weight: bold; margin: 10px 0 6px; letter-spacing: 1px; }
        li { margin-bottom: 4px; }
        .sign { margin-top: 30px; text-align: right; }
        .void { color: #b91c1c; font-weight: bold; text-align: center; border: 2px solid #b91c1c; padding: 4px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="sheet">
    <div class="no-print" style="text-align:right; margin-bottom:6px"><button onclick="window.print()">{{ __('messages.cashier.print') }}</button></div>
    <div class="head">
        <img src="{{ getLogoUrl() }}" alt="">
        <div>
            <div class="name">{{ $settings['company_name']->value ?? getAppName() }}</div>
            <div class="muted">{{ $settings['hospital_address']->value ?? '' }}</div>
            <div class="muted">{{ $settings['hospital_phone']->value ?? '' }} @if (! empty($settings['hospital_email']->value)) · {{ $settings['hospital_email']->value }} @endif</div>
        </div>
    </div>
    <div class="title">{{ __('messages.exam_requests.print_title') }} {{ $examRequest->number }}</div>
    @if ($examRequest->cancelled_at)
        <div class="void">{{ __('messages.exam_requests.cancelled') }}</div>
    @endif
    @if ($examRequest->patient->patient_unique_id)
        <div style="float:right; margin-left:8px">{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(72)->generate(route('qrcode.patient.show', $examRequest->patient->patient_unique_id)) !!}</div>
    @endif
    <div><b>{{ __('messages.cashier.patient') }} :</b> {{ $user->full_name }}</div>
    <div><b>ID :</b> {{ $examRequest->patient->patient_unique_id }}</div>
    <div>{{ $user->gender == 1 ? __('messages.user.female') : __('messages.user.male') }}
        @if ($user->dob) · {{ __('messages.reception.age_years', ['count' => \Carbon\Carbon::parse($user->dob)->age]) }} @endif</div>
    <div><b>{{ __('messages.cashier.date') }} :</b> {{ $examRequest->created_at->format('d/m/Y H:i') }}</div>
    <div style="clear:both"></div>

    @if ($examRequest->clinical_info)
        <p><b>{{ __('messages.exam_requests.clinical_info') }} :</b> {!! nl2br(e($examRequest->clinical_info)) !!}</p>
    @endif
    @if ($names)
        <p><b>{{ __('messages.exam_orders.exams') }} :</b></p>
        <ol>@foreach ($names as $name)<li>{{ $name }}</li>@endforeach</ol>
    @endif
    @if ($examRequest->outside_exams)
        <p><b>{{ __('messages.exam_requests.outside') }} :</b><br>{!! nl2br(e($examRequest->outside_exams)) !!}</p>
    @endif
    <div class="sign">
        {{ __('messages.exam_requests.signature') }}<br>
        <b>{{ $examRequest->doctor->doctorUser->full_name ?? '' }}</b>
        @if ($examRequest->doctor?->department) <br><span class="muted">{{ $examRequest->doctor->department->title }}</span> @endif
        <div style="height:45px"></div>
    </div>
</div>
</body>
</html>
