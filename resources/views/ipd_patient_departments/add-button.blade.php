<div class="d-flex align-items-center gap-2">
    @canroute('ipd.patient.discharged')
        <a href="{{ route('ipd.patient.discharged') }}" class="btn btn-outline-primary text-nowrap"><i class="fas fa-door-open me-1"></i>{{ __('messages.ipd_discharged.title') }}</a>
    @endcanroute
    @canroute('ipd.patient.create')
        <a href="{{ route('ipd.patient.create') }}"
           class="btn btn-primary text-nowrap">{{ __('messages.ipd_patient.new_ipd_patient') }}
        </a>
    @endcanroute
</div>
