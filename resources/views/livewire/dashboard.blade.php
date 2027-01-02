<div>
{{-- compact cards: small green icon, value and label side by side, left aligned --}}
<style>
    .widget { display: flex; }
    .widget > a { display: flex; flex: 1; }
    .widget .dash-card { flex: 1; }
    .dash-card { padding: 1.1rem 1.25rem; gap: 1rem; border: 1px solid #e9efe9; box-shadow: 0 2px 8px rgba(16, 24, 40, .05); min-height: 92px; transition: box-shadow .15s; }
    .dash-card:hover { box-shadow: 0 6px 16px rgba(16, 24, 40, .09); }
    .dash-icon { width: 48px; height: 48px; }
    .dash-icon i { font-size: 1.25rem; }
    .dash-text { min-width: 0; text-align: start; }
    .dash-value { font-size: 1.35rem; font-weight: 700; line-height: 1.2; color: #1f2937; margin: 0 0 .2rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .dash-label { font-size: .9rem; font-weight: 500; color: #6b7280; margin: 0; line-height: 1.3; }
</style>
    <div class="row">
        <div class="col-12 mb-4">
            <div class="row">
                @if (canAccessRoute('cash-journal.index'))
                    {{-- Invoices Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a class="text-decoration-none" href="{{ route('cash-journal.index') }}">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-money-check text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">
                                        <span title="{{ formatMoney($invoiceAmount) }}">{{ formatMoneyShort($invoiceAmount) }}</span></h2>
                                    <h3 class="dash-label">
                                        {{ __('messages.dashboard.cash_today') }}
                                    </h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
                @if (canAccessRoute('receipts.index'))
                    {{-- Bills Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a href="{{ route('receipts.index') }}" class="text-decoration-none">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-file-invoice text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">
                                        <span title="{{ formatMoney($billAmount) }}">{{ formatMoneyShort($billAmount) }}</span></h2>
                                    <h3 class="dash-label">
                                        {{ __('messages.dashboard.cash_month') }}</h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
                @if (canAccessRoute('insured-bills.index'))
                    {{-- Payments Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a href="{{ route('insured-bills.index') }}" class="text-decoration-none">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-money-bill text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">
                                        <span title="{{ formatMoney($paymentAmount) }}">{{ formatMoneyShort($paymentAmount) }}</span></h2>
                                    <h3 class="dash-label">
                                        {{ __('messages.dashboard.insurers_month') }}</h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
                @if ($modules['Advance Payments'] == true)
                    {{-- Advance Payments Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a href="{{ route('advanced-payments.index') }}" class="text-decoration-none">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-money-bills text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">
                                        <span title="{{ formatMoney($advancePaymentAmount) }}">{{ formatMoneyShort($advancePaymentAmount) }}</span></h2>
                                    <h3 class="dash-label">
                                        {{ __('messages.dashboard.deposits_taken') }}</h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
                @if ($modules['Beds'] == true)
                    {{-- Avaiable Beds Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a href="{{ route('beds.index') }}" class="text-decoration-none">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-bed text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">{{ $availableBeds }}</h2>
                                    <h3 class="dash-label">
                                        {{ __('messages.dashboard.available_beds') }}</h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
                @if ($modules['Doctors'] == true)
                    {{-- Doctors Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a href="{{ route('doctors.index') }}" class="text-decoration-none">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-user-doctor text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">{{ $doctors }}</h2>
                                    <h3 class="dash-label">{{ __('messages.dashboard.doctors') }}
                                    </h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
                @if ($modules['Patients'] == true)
                    {{-- Patients Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a href="{{ route('patients.index') }}" class="text-decoration-none">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-user-injured text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">{{ $patients }}</h2>
                                    <h3 class="dash-label">{{ __('messages.dashboard.patients') }}
                                    </h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
                @if ($modules['Nurses'] == true)
                    {{-- Nurses Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a href="{{ route('nurses.index') }}" class="text-decoration-none">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-user-nurse text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">{{ $nurses }}</h2>
                                    <h3 class="dash-label">{{ __('messages.nurses') }}</h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
                @if ($modules['Admin'] == true)
                    {{-- Admins Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a href="{{ route('admins.index') }}" class="text-decoration-none">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-lock text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">{{ $admins }}</h2>
                                    <h3 class="dash-label">{{ __('messages.admin') }}</h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
                @if ($modules['Accountants'] == true)
                    {{-- Accountant Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a href="{{ route('accountants.index') }}" class="text-decoration-none">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-file-invoice-dollar text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">{{ $accountants }}</h2>
                                    <h3 class="dash-label">{{ __('messages.accountants') }}</h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
                @if ($modules['Lab Technicians'] == true)
                    {{-- Lab Technician Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a href="{{ route('lab-technicians.index') }}" class="text-decoration-none">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-vial-virus text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">{{ $labTechnicians }}</h2>
                                    <h3 class="dash-label">{{ __('messages.lab_technicians') }}
                                    </h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
                @if ($modules['Pharmacists'] == true)
                    {{-- Pharmacists Widget --}}
                    <div class="col-xxl-3 col-xl-4 col-sm-6 widget">
                        <a href="{{ route('pharmacists.index') }}" class="text-decoration-none">
                            <div
                                class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                                <div
                                    class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-prescription text-white"></i>
                                </div>
                                <div class="dash-text">
                                    <h2 class="dash-value">{{ $pharmacists }}</h2>
                                    <h3 class="dash-label">{{ __('messages.pharmacists') }}</h3>
                                </div>
                            </div>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-xxl-9 col-xl-8 col-sm-6 mb-5">
            <div class="card">
                <div class="card-body">
                    {{--                            <h4 class="float-end">{{ \Carbon\Carbon::now()->year }}</h4> --}}
                    <canvas id="incomeExpenseChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-xl-4 col-sm-6 ">
            @if ($modules['Receptionists'] == true)
                {{-- Receptionists Widget --}}
                <div class="widget">
                    <a href="{{ route('receptionists.index') }}" class="text-decoration-none">
                        <div
                            class="dash-card bg-white rounded-10 d-flex align-items-center my-3">
                            <div
                                class="bg-primary dash-icon rounded-10 d-flex align-items-center justify-content-center flex-shrink-0">
                                <i class="fa-solid fa-user-tie text-white"></i>
                            </div>
                            <div class="dash-text">
                                <h2 class="dash-value">{{ $receptionists }}</h2>
                                <h3 class="dash-label">{{ __('messages.receptionists') }}</h3>
                            </div>
                        </div>
                    </a>
                </div>
            @endif

            <div class="card overflow-auto my-5">
                <div class="card-header pb-0 px-10 my-2">
                    <h3 class="mb-0">
                        {{ __('messages.dashboard.notice_boards') }}
                    </h3>
                </div>
                <div class="card-body pt-7 pb-2">
                    @if (count($noticeBoards) > 0)
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('messages.dashboard.title') }}</th>
                                    {{-- <th scope="col" class="text-center">
                                        {{ __('messages.common.created_on') }}
                                    </th> --}}
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-bold">
                                @foreach ($noticeBoards as $noticeBoard)
                                    <tr>
                                        <td>
                                            <a href="javascript:void(0)" data-id="{{ $noticeBoard->id }}"
                                                class="text-decoration-none notice-board-view-btn">{{ Str::limit($noticeBoard->title, 24, '...') }}</a>
                                        </td>
                                        {{-- <td class="text-center">
                                            <span class="badge bg-light-info">
                                                {{ \Carbon\Carbon::parse($noticeBoard->created_at)->translatedFormat('d/m/Y') }}
                                            </span>
                                        </td> --}}
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <h2 class="mb-0 text-center fs-2">{{ __('messages.dashboard.no_notice_yet') }}... </h2>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row my-2">
        <div class="col-xxl-5 col-12 mb-7 mb-xxl-0">
            <div class="card overflow-auto">
                <div class="card-header pb-0 px-10">
                    <h3 class="mb-0">
                        {{ __('messages.enquiries') }}
                    </h3>
                </div>
                <div class="card-body pt-7">
                    @if (count($enquiries) > 0)
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('messages.enquiry.name') }}</th>
                                    <th scope="col">{{ __('messages.enquiry.email') }}</th>
                                    <th scope="col" class="text-center text-muted">
                                        {{ __('messages.common.created_on') }}</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-bold">
                                @foreach ($enquiries as $enquiry)
                                    <tr>
                                        <td>
                                            <a href="{{ route('enquiry.show', $enquiry->id) }}"
                                                class="text-primary-800 text-decoration-none mb-1 fs-6">{{ Str::limit($enquiry->full_name, 10, '...') }}</a>
                                        </td>
                                        <td class="{{ getCurrentLoginUserLanguageName() == 'ar' ? 'text-end' : 'text-start' }}">
                                            <span class="text-muted fw-bold d-block">{{ $enquiry->email }}</span>
                                        </td>
                                        <td class="text-center text-muted fw-bold">
                                            <span class="badge bg-light-info">
                                                {{ \Carbon\Carbon::parse($enquiry->created_at)->translatedFormat('d/m/Y') }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <h4 class="mb-0 text-center fs-2">{{ __('messages.dashboard.no_enquiries_yet') }}</h4>
                    @endif
                </div>
            </div>
        </div>

        {{-- Appointment table --}}
        <div class="col-xxl-7 col-12 mb-7 mb-xxl-0">
            <div class="card overflow-auto">
                <div class="card-header pb-0 px-10">
                    <h3 class="mb-0">
                        {{ __('messages.appointments') }}
                    </h3>
                </div>
                <div class="card-body pt-7">
                    <livewire:dashboard-appointment-table>
                </div>
            </div>
        </div>
        {{-- end Appointment table --}}
    </div>
</div>
