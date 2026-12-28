{{--
    Letterhead of printed reports, as set in Paramètres > Général: the second logo (e.g. the foundation's) on the left,
    the title above the clinic name, the clinic's address and contacts, and the clinic logo on the right.
--}}
@php
    $lh = \App\Models\Setting::whereIn('key', ['letterhead_title', 'foundation_logo', 'company_name', 'hospital_address', 'hospital_phone', 'hospital_email'])
        ->pluck('value', 'key');
    $lhContacts = array_filter([$lh['hospital_address'] ?? null, ($lh['hospital_phone'] ?? null) ? __('messages.letterhead.phone') . ' : ' . $lh['hospital_phone'] : null,
        ($lh['hospital_email'] ?? null) ? __('messages.letterhead.email') . ' : ' . $lh['hospital_email'] : null]);
    $lhAbsolute = fn ($url) => $url && ! preg_match('#^(https?:)?//#', $url) ? asset($url) : $url;
    $lhClinicLogo = $lhAbsolute(getLogoUrl());
@endphp
<style>
    .letterhead { display: table; width: 100%; border-bottom: 3px double #333; padding-bottom: 6px; margin-bottom: 12px; }
    .letterhead > div { display: table-cell; vertical-align: middle; }
    .letterhead .lh-logo { width: 22%; } .letterhead .lh-logo.right { text-align: right; }
    .letterhead .lh-logo img { max-height: 70px; max-width: 110px; }
    .letterhead .lh-text { text-align: center; }
    .letterhead .lh-title { font-size: 15px; font-weight: bold; letter-spacing: .5px; text-transform: uppercase; }
    .letterhead .lh-title + .lh-clinic { border-top: 2px solid #333; display: inline-block; padding-top: 3px; margin-top: 3px; }
    .letterhead .lh-clinic { font-size: 18px; font-weight: bold; text-transform: uppercase; }
    .letterhead .lh-contacts { font-size: 10px; color: #333; margin-top: 4px; }
</style>
<div class="letterhead">
    <div class="lh-logo">@if (!empty($lh['foundation_logo']))<img src="{{ $lhAbsolute($lh['foundation_logo']) }}" alt="">@endif</div>
    <div class="lh-text">
        @if (!empty($lh['letterhead_title']))<div class="lh-title">{{ $lh['letterhead_title'] }}</div>@endif
        <div class="lh-clinic">{{ $lh['company_name'] ?? getAppName() }}</div>
        @if ($lhContacts)<div class="lh-contacts">{{ implode(' · ', $lhContacts) }}</div>@endif
    </div>
    <div class="lh-logo right">@if ($lhClinicLogo)<img src="{{ $lhClinicLogo }}" alt="">@endif</div>
</div>
