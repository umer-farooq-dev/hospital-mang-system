{{-- Links between the cashier pages. --}}
<div class="d-flex flex-wrap gap-2 module-nav">
    @canroute('cashier.index')
    <a href="{{ route('cashier.index') }}" class="btn {{ Request::is('cashier', 'cashier/*') ? 'btn-primary' : 'btn-outline-primary' }}"><i class="fas fa-cash-register me-1"></i>{{ __('messages.cashier.cashier') }}</a>
    @endcanroute
    @canroute('receipts.index')
    <a href="{{ route('receipts.index') }}" class="btn {{ Request::is('receipts*') ? 'btn-primary' : 'btn-outline-primary' }}"><i class="fas fa-receipt me-1"></i>{{ __('messages.receipts.receipts') }}</a>
    @endcanroute
    @canroute('cash-journal.index')
    <a href="{{ route('cash-journal.index') }}" class="btn {{ Request::is('cash-journal*') ? 'btn-primary' : 'btn-outline-primary' }}"><i class="fas fa-book me-1"></i>{{ __('messages.cash_journal.title') }}</a>
    @endcanroute
    @canroute('patient-flow.index')
    <a href="{{ route('patient-flow.index') }}" class="btn {{ Request::is('patient-flow*') ? 'btn-primary' : 'btn-outline-primary' }}"><i class="fas fa-chart-bar me-1"></i>{{ __('messages.patient_flow.title') }}</a>
    @endcanroute
    @canroute('imaging-count.index')
    <a href="{{ route('imaging-count.index') }}" class="btn {{ Request::is('imaging-count*') ? 'btn-primary' : 'btn-outline-primary' }}"><i class="fas fa-x-ray me-1"></i>{{ __('messages.imaging_count.title') }}</a>
    @endcanroute
    @canroute('monthly-summary.index')
    <a href="{{ route('monthly-summary.index') }}" class="btn {{ Request::is('monthly-summary*') ? 'btn-primary' : 'btn-outline-primary' }}"><i class="fas fa-calendar-alt me-1"></i>{{ __('messages.monthly_summary.title') }}</a>
    @endcanroute
    @canroute('service-summary.index')
    <a href="{{ route('service-summary.index') }}" class="btn {{ Request::is('service-summary*') ? 'btn-primary' : 'btn-outline-primary' }}"><i class="fas fa-list-ol me-1"></i>{{ __('messages.service_summary.title') }}</a>
    @endcanroute
    @canroute('cashier-control.index')
    <a href="{{ route('cashier-control.index') }}" class="btn {{ Request::is('cashier-control*') ? 'btn-primary' : 'btn-outline-primary' }}"><i class="fas fa-user-shield me-1"></i>{{ __('messages.cashier_control.title') }}</a>
    @endcanroute
    @canroute('cash-counters.index')
    <a href="{{ route('cash-counters.index') }}" class="btn {{ Request::is('cash-counters*') ? 'btn-primary' : 'btn-outline-primary' }}"><i class="fas fa-cog me-1"></i>{{ __('messages.cashier.counters') }}</a>
    @endcanroute
</div>
