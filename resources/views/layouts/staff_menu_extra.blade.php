{{--
    Staff pages of the built-in roles that the full menu does not list (their own notice board and payslips, the
    doctors' list, prescriptions, beds): shown to staff other than the admin, each only when the role may open it.
--}}
@unless (Auth::user()->hasRole('Admin'))
    @if (! getMenuLinks(\App\Models\User::MAIN_BED_MGT) && ($staffBeds = getMenuLinks(\App\Models\User::MAIN_DOCTOR_BED_MGT)))
        <li class="nav-item {{ Request::is('bed-assigns*', 'bed-status*') ? 'active' : '' }}">
            <a class="nav-link d-flex align-items-center py-3" href="{{ $staffBeds }}">
                <span class="aside-menu-icon me-3"><i class="fas fa-bed"></i></span>
                <span class="aside-menu-title">{{ __('messages.bed_management') }}</span>
            </a>
        </li>
    @endif
    @if (! getMenuLinks(\App\Models\User::MAIN_DOCTOR))
        @module('Doctors', $modules)
            @canroute('doctor')
            <li class="nav-item {{ Request::is('employee/doctor*') ? 'active' : '' }}">
                <a class="nav-link d-flex align-items-center py-3" href="{{ route('doctor') }}">
                    <span class="aside-menu-icon me-3"><i class="fa fa-user-md"></i></span>
                    <span class="aside-menu-title">{{ __('messages.doctors') }}</span>
                </a>
            </li>
            @endcanroute
        @endmodule
    @endif
    @module('Prescriptions', $modules)
        @canroute('employee.prescriptions')
        <li class="nav-item {{ Request::is('employee/prescriptions*') ? 'active' : '' }}">
            <a class="nav-link d-flex align-items-center py-3" href="{{ route('employee.prescriptions') }}">
                <span class="aside-menu-icon me-3"><i class="fas fa-prescription"></i></span>
                <span class="aside-menu-title">{{ __('messages.prescriptions') }}</span>
            </a>
        </li>
        @endcanroute
    @endmodule
    @if (! canAccessRoute('front.settings.index'))
        @canroute('complaints.index')
        <li class="nav-item {{ Request::is('complaints*') ? 'active' : '' }}">
            <a class="nav-link d-flex align-items-center py-3" href="{{ route('complaints.index') }}">
                <span class="aside-menu-icon me-3"><i class="fas fa-exclamation-circle"></i></span>
                <span class="aside-menu-title">{{ __('messages.complaint') }}</span>
            </a>
        </li>
        @endcanroute
    @endif
    @module('Employee Noticeboard', $modules)
        @canroute('employee.noticeboard')
        <li class="nav-item {{ Request::is('employee/notice-board*') ? 'active' : '' }}">
            <a class="nav-link d-flex align-items-center py-3" href="{{ route('employee.noticeboard') }}">
                <span class="aside-menu-icon me-3"><i class="fas fa-clipboard"></i></span>
                <span class="aside-menu-title">{{ __('messages.notice_boards') }}</span>
            </a>
        </li>
        @endcanroute
    @endmodule
    @canroute('payroll')
    <li class="nav-item {{ Request::is('employee/payroll*') ? 'active' : '' }}">
        <a class="nav-link d-flex align-items-center py-3" href="{{ route('payroll') }}">
            <span class="aside-menu-icon me-3"><i class="fas fa-file-invoice-dollar"></i></span>
            <span class="aside-menu-title">{{ __('messages.my_payrolls') }}</span>
        </a>
    </li>
    @endcanroute
@endunless
