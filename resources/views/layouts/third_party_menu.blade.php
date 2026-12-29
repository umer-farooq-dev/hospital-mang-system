{{-- Third-party billing: shown when any of its pages is allowed; opens the first one. --}}
@php
    $thirdPartyRoute = collect([
        ['Claims', 'claims.index'],
        ['Claims', 'insured-bills.index'],
        ['Claims', 'claims.ageing'],
        ['Claims', 'claims.statement'],
        ['Doctor Fees', 'doctor-fees.index'],
        ['Referrer Commissions', 'referrer-commissions.index'],
    ])->first(fn ($page) => $modules->where('name', $page[0])->where('is_active', 1)->isNotEmpty() && canAccessRoute($page[1]));
@endphp
@if ($thirdPartyRoute)
    <li class="nav-item {{ Request::is('third-party*') ? 'active' : '' }}">
        <a class="nav-link  d-flex align-items-center py-3" href="{{ route($thirdPartyRoute[1]) }}">
            <span class="aside-menu-icon me-3"><i class="fas fa-file-invoice-dollar"></i></span>
            <span class="aside-menu-title">{{ __('messages.claims.third_party') }}</span>
        </a>
    </li>
@endif
