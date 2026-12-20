<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta http-equiv="Content-Type" content="text/html;charset=UTF-8">
    <title>{{ __('messages.ordonnance.title') }}</title>
    <style>
        @page { size: A5 portrait; margin: 9mm 10mm 9mm 10mm; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { margin: 0; color: #1a1a1a; font-size: 9.5pt; line-height: 1.35; }
        table { border-collapse: collapse; width: 100%; }
        .head td { vertical-align: middle; }
        .logo { width: 20mm; }
        .logo img { max-width: 18mm; max-height: 18mm; }
        .clinic { font-size: 12.5pt; font-weight: bold; color: #0b5d3b; text-transform: uppercase; }
        .contact { font-size: 7.5pt; color: #444; line-height: 1.4; }
        .rule { border-top: 2px solid #0b5d3b; margin: 2.5mm 0 3mm; }
        .title { text-align: center; font-size: 14pt; font-weight: bold; letter-spacing: 1.5px; margin: 1mm 0 0; }
        .title-line { width: 62mm; margin: 1.2mm auto 3.5mm; border-top: 1px solid #1a1a1a; }
        .who td { padding: 1.2mm 0; font-size: 9pt; }
        .who .lbl { width: 27mm; white-space: nowrap; font-weight: bold; }
        .who .val { border-bottom: 1px dotted #888; font-weight: bold; text-transform: uppercase; }
        .who .meta { font-size: 8pt; color: #333; padding-top: 1.8mm; }
        .note-top { margin: 3mm 0 0; font-size: 8.5pt; color: #333; }
        .items { margin-top: 4mm; }
        .item td { vertical-align: top; padding: 0 0 3.2mm; }
        .num { width: 8mm; }
        .num div { width: 5.2mm; height: 4.2mm; padding-top: 1mm; border: 1.2px solid #0b5d3b; border-radius: 3mm; text-align: center; font-size: 7.5pt; line-height: 1; font-weight: bold; color: #0b5d3b; }
        .med { font-weight: bold; font-size: 10pt; text-transform: uppercase; border-bottom: 1px solid #cfd8d3; padding-bottom: .6mm; }
        .how { font-size: 9pt; margin-top: .8mm; }
        .instr { font-size: 8.5pt; color: #444; font-style: italic; }
        .footer-note { font-size: 8.5pt; color: #333; margin-top: 2mm; }
        .sign { margin-top: 6mm; }
        .sign td { vertical-align: top; }
        .box { border: 1px solid #999; height: 26mm; padding: 1.5mm 2.5mm; }
        .box .t { font-size: 8.5pt; font-weight: bold; text-decoration: underline; text-align: center; }
        .box .dr { font-size: 9pt; font-weight: bold; margin-top: 1mm; text-align: center; }
        .box .sp { font-size: 8pt; color: #444; text-align: center; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td class="logo">@if ($o['clinic']['logo'])<img src="{{ $o['clinic']['logo'] }}" alt="">@endif</td>
            <td>
                <div class="clinic">{{ $o['clinic']['name'] }}</div>
                <div class="contact">
                    @if ($o['clinic']['address']){{ $o['clinic']['address'] }}<br>@endif
                    @if ($o['clinic']['phone'])Tél. {{ $o['clinic']['phone'] }}@endif
                    @if ($o['clinic']['phone'] && $o['clinic']['email']) &nbsp;·&nbsp; @endif
                    @if ($o['clinic']['email']){{ $o['clinic']['email'] }}@endif
                </div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    <table>
        <tr>
            <td style="width:60%"></td>
            <td style="text-align:right;font-size:9pt"><b>{{ __('messages.ordonnance.date') }} :</b> {{ $o['date'] }}</td>
        </tr>
    </table>
    <div class="title">{{ mb_strtoupper(__('messages.ordonnance.title')) }}</div>
    <div class="title-line"></div>

    <table class="who">
        <tr><td class="lbl">{{ __('messages.ordonnance.last_name') }} :</td><td class="val">{{ $o['last_name'] }}</td></tr>
        <tr><td class="lbl">{{ __('messages.ordonnance.first_name') }} :</td><td class="val">{{ $o['first_name'] }}</td></tr>
        @if ($o['age'] || $o['sex'] || $o['ref'])
            <tr><td colspan="2" class="meta">
                @if ($o['age'])<b>{{ __('messages.ordonnance.age') }} :</b> {{ $o['age'] }} &nbsp;&nbsp; @endif
                @if ($o['sex'])<b>{{ __('messages.ordonnance.sex') }} :</b> {{ $o['sex'] }} &nbsp;&nbsp; @endif
                @if ($o['ref']){{ $o['ref'] }}@endif
            </td></tr>
        @endif
    </table>

    @if ($o['header'])
        <div class="note-top">{!! nl2br(e($o['header'])) !!}</div>
    @endif

    <table class="items">
        @php $n = 0; @endphp
        @foreach ($o['lines'] as $line)
            @php $n++; @endphp
            <tr class="item">
                <td class="num"><div>{{ $n }}</div></td>
                <td>
                    <div class="med">{{ $line['name'] }}</div>
                    @if ($line['how'])<div class="how">{{ $line['how'] }}</div>@endif
                    @if ($line['note'])<div class="instr">{!! nl2br(e($line['note'])) !!}</div>@endif
                </td>
            </tr>
        @endforeach
        @foreach ($o['others'] as $other)
            @php $n++; @endphp
            <tr class="item">
                <td class="num"><div>{{ $n }}</div></td>
                <td><div class="med">{{ $other }}</div></td>
            </tr>
        @endforeach
    </table>

    @if ($o['footer'])
        <div class="footer-note">{!! nl2br(e($o['footer'])) !!}</div>
    @endif

    <table class="sign">
        <tr>
            <td style="width:45%"></td>
            <td>
                <div class="box">
                    <div class="t">{{ __('messages.ordonnance.signature') }}</div>
                    @if ($o['doctor'])<div class="dr">{{ $o['doctor'] }}</div>@endif
                    @if ($o['speciality'])<div class="sp">{{ $o['speciality'] }}</div>@endif
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
