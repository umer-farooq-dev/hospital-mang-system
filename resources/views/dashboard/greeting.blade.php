{{-- Greeting at the top of a landing page: the user's name, a greeting by the time of day (the browser's clock) and today's date. --}}
@php
    $greetHour = (int) now()->format('G');
    $greetKey = $greetHour >= 5 && $greetHour < 12 ? 'morning' : ($greetHour >= 12 && $greetHour < 17 ? 'afternoon' : 'evening');
@endphp
<div class="mb-7">
    <h1 class="fs-2 fw-bolder mb-1">
        <span id="dashboardGreeting" data-morning="{{ __('messages.dashboard.good_morning') }}" data-afternoon="{{ __('messages.dashboard.good_afternoon') }}" data-evening="{{ __('messages.dashboard.good_evening') }}">{{ __('messages.dashboard.good_'.$greetKey) }}</span>,
        {{ getLoggedInUser()->full_name }}
    </h1>
    <div class="text-muted">{{ ucfirst(now()->locale(app()->getLocale())->translatedFormat('l j F Y')) }}</div>
</div>
<script>
    (function () {
        const el = document.getElementById('dashboardGreeting');
        const h = new Date().getHours();
        el.textContent = el.dataset[h >= 5 && h < 12 ? 'morning' : (h >= 12 && h < 17 ? 'afternoon' : 'evening')];
    })();
</script>
