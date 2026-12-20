<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex">
    <title>{{ __('messages.credentials.title') }}</title>
    <style>
        @page { size: A4; margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; }
        .bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; background: #fff7ed; border-bottom: 2px solid #ea580c; }
        .bar b { color: #9a3412; }
        .bar button { background: #16a34a; color: #fff; border: 0; padding: 10px 22px; border-radius: 6px; font-size: 15px; cursor: pointer; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0; padding: 8mm 0; }
        .slip { border: 1.5px dashed #999; padding: 6mm 7mm; page-break-inside: avoid; break-inside: avoid; min-height: 62mm; }
        .head { display: flex; align-items: center; gap: 10px; border-bottom: 1px solid #ddd; padding-bottom: 3mm; margin-bottom: 3mm; }
        .head img { height: 34px; }
        .head .clinic { font-weight: bold; font-size: 14px; }
        .head .t { font-size: 11px; color: #555; }
        .who { font-size: 15px; font-weight: bold; margin-bottom: 1mm; }
        .role { font-size: 12px; color: #555; margin-bottom: 3mm; }
        .row { display: flex; font-size: 12.5px; margin: 1.6mm 0; }
        .row span { width: 38mm; color: #555; }
        .row b { font-family: "Courier New", monospace; font-size: 15px; letter-spacing: .5px; word-break: break-all; }
        .row b.pw { font-size: 19px; letter-spacing: 2px; }
        .note { font-size: 10.5px; color: #444; margin-top: 3mm; }
        @media print { .bar { display: none; } .grid { padding: 0; } }
    </style>
</head>
<body>
    <div class="bar">
        <div><b>{{ __('messages.credentials.slips_warning') }}</b></div>
        <button type="button" onclick="window.print()">{{ __('messages.credentials.print') }}</button>
    </div>
    <div class="grid">
        @foreach ($slips as $slip)
            <div class="slip">
                <div class="head">
                    <img src="{{ asset(getSettingValue()['app_logo']['value']) }}" alt="">
                    <div><div class="clinic">{{ getAppName() }}</div><div class="t">{{ __('messages.credentials.slip_title') }}</div></div>
                </div>
                <div class="who">{{ $slip['name'] }}</div>
                <div class="role">{{ $slip['role'] }}</div>
                <div class="row"><span>{{ __('messages.credentials.address') }}</span><b>{{ $url }}</b></div>
                <div class="row"><span>{{ __('messages.credentials.login') }}</span><b>{{ $slip['email'] }}</b></div>
                <div class="row"><span>{{ __('messages.credentials.password') }}</span><b class="pw">{{ $slip['password'] }}</b></div>
                <div class="note">{{ $mustChange ? __('messages.credentials.slip_note') : __('messages.credentials.slip_note_keep') }}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
