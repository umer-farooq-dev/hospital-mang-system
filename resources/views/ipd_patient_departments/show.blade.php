@extends('layouts.app')
@section('title')
    {{ __('messages.ipd_patient.ipd_patient_details') }}
@endsection

@section('page_css')
@endsection

@section('css')
{{--    <link href="{{ asset('assets/css/timeline.css') }}" rel="stylesheet" type="text/css"/>--}}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="d-md-flex align-items-center justify-content-between mb-7">
            <h1 class="mb-0">@yield('title')</h1>
            <div class="text-end mt-4 mt-md-0">
                @role('Admin|Doctor|Receptionist')
                    <a href="{{ route('ipd.patient.edit',['ipdPatientDepartment' => $ipdPatientDepartment->id]) }}"
                    class="btn btn-primary {{getCurrentLoginUserLanguageName() == 'ar' ? 'ms-2' : 'me-2'}}">{{ __('messages.common.edit') }}</a>
                @endrole
                @module('Nursing Chart', \App\Models\Module::cacheFor(now()->addDays())->toBase()->get())
                @canroute('ipd.nursing.show')
                    <a href="{{ route('ipd.nursing.show', $ipdPatientDepartment->id) }}"
                       class="btn btn-success {{getCurrentLoginUserLanguageName() == 'ar' ? 'ms-2' : 'me-2'}}"><i class="fas fa-heartbeat me-1"></i>{{ __('messages.nursing.chart') }}</a>
                @endcanroute
                @endmodule
                @canroute('certificates.create')
                    <a href="{{ route('certificates.create', ['patient_id' => $ipdPatientDepartment->patient_id, 'ipd_id' => $ipdPatientDepartment->id]) }}"
                       class="btn btn-light-primary {{getCurrentLoginUserLanguageName() == 'ar' ? 'ms-2' : 'me-2'}}"><i class="fas fa-file-signature me-1"></i>{{ __('messages.certificate.certificate') }}</a>
                @endcanroute
                @if (! $ipdPatientDepartment->bill_status)
                    @canroute('ipd.patient.caution')
                        <button type="button" class="btn btn-light-success {{getCurrentLoginUserLanguageName() == 'ar' ? 'ms-2' : 'me-2'}}" data-bs-toggle="modal" data-bs-target="#cautionModal"><i class="fas fa-hand-holding-usd me-1"></i>{{ __('messages.caution.caution') }}</button>
                    @endcanroute
                @endif
                @if (! $ipdPatientDepartment->discharge && ! $ipdPatientDepartment->bill_status)
                    @canroute('ipd.patient.bed.change')
                        <button type="button" class="btn btn-warning {{getCurrentLoginUserLanguageName() == 'ar' ? 'ms-2' : 'me-2'}}" data-bs-toggle="modal" data-bs-target="#changeBedModal"><i class="fas fa-exchange-alt me-1"></i>{{ __('messages.room_change.button') }}</button>
                    @endcanroute
                @endif
                @if ($ipdPatientDepartment->bill_status && $ipdPatientDepartment->bill)
                    @canroute('ipd.bill.reopen')
                        <button type="button" class="btn btn-light-danger {{getCurrentLoginUserLanguageName() == 'ar' ? 'ms-2' : 'me-2'}}" data-bs-toggle="modal" data-bs-target="#billReopenModal"><i class="fas fa-file-signature me-1"></i>{{ __('messages.bill_revision.reopen') }}</button>
                    @endcanroute
                @endif
                @canroute('ipd.discharge.show')
                    <a href="{{ route('ipd.discharge.show', $ipdPatientDepartment->id) }}"
                       class="btn btn-info {{getCurrentLoginUserLanguageName() == 'ar' ? 'ms-2' : 'me-2'}}"><i class="fas fa-door-open me-1"></i>{{ __('messages.discharge.discharge') }}</a>
                @endcanroute
                <a href="{{ route('ipd.patient.index') }}"
                   class="btn btn-outline-primary">{{ __('messages.common.back') }}</a>
            </div>
        </div>
    </div>
@endsection
@section('content')
    @if ($ipdPatientDepartment->bill_status && $ipdPatientDepartment->bill && canAccessRoute('ipd.bill.reopen'))
        @include('bill_revisions.modal', ['id' => 'billReopenModal', 'action' => route('ipd.bill.reopen', $ipdPatientDepartment->id), 'field' => 'reason',
            'title' => __('messages.bill_revision.reopen_title'), 'hint' => __('messages.bill_revision.reopen_hint'), 'button' => __('messages.bill_revision.reopen'), 'ajax' => true])
    @endif

    {{Form::hidden('ipdDiagnosisCreateUrl',route('ipd.diagnosis.store'),['id'=>'showIpdDiagnosisCreateUrl'])}}
    {{Form::hidden('ipdDiagnosisUrl',route('ipd.diagnosis.index'),['id'=>'showIpdDiagnosisUrl'])}}
    {{Form::hidden('ipdConsultantRegisterUrl',route('ipd.consultant.index'),['id'=>'showIpdConsultantRegisterUrl'])}}
    {{Form::hidden('ipdConsultantRegisterCreateUrl',route('ipd.consultant.store'),['id'=>'showIpdConsultantRegisterCreateUrl'])}}
    {{Form::hidden('ipdChargesUrl',route('ipd.charge.index'),['id'=>'showIpdChargesUrl'])}}

    {{Form::hidden('ipdChargesCreateUrl',route('ipd.charge.store'),['id'=>'showIpdChargesCreateUrl'])}}
    {{Form::hidden('defaultDocumentImageUrl',asset('assets/img/default_image.jpg'),['id'=>'showDefaultDocumentImageUrl', 'class' => 'showDefaultDocumentImageUrl'])}}
    {{Form::hidden('ipdPatientDepartmentId',$ipdPatientDepartment->id,['id'=>'showIpdPatientDepartmentId'])}}
    {{Form::hidden('ipdPatientCaseDate', \Illuminate\Support\Carbon::parse($ipdPatientDepartment->admission_date)->toDateString(), ['id'=>'showIpdPatientCaseDate'])}}
    {{Form::hidden('doctorUrl',url('doctors'),['id'=>'showIpdDoctorUrl'])}}

    {{Form::hidden('doctors',json_encode($doctorsList),['id'=>'showIpdDoctors'])}}
    {{Form::hidden('uniqueId',2,['id'=>'showIpdUniqueId'])}}
    {{Form::hidden('chargeCategoryUrl',route('charge.category.list'),['id'=>'showIpdChargeCategoryUrl'])}}
    {{Form::hidden('chargeUrl',route('charge.list'),['id'=>'showIpdChargeUrl'])}}
    {{Form::hidden('chargeStandardRateUrl',route('charge.standard.rate'),['id'=>'showIpdChargeStandardRateUrl'])}}

    {{Form::hidden('ipdPrescriptionUrl',route('ipd.prescription.index'),['id'=>'showIpdPrescriptionUrl'])}}
    {{Form::hidden('ipdPrescriptionCreateUrl',route('ipd.prescription.store'),['id'=>'showIpdPrescriptionCreateUrl'])}}

    {{Form::hidden('medicineCategories',json_encode($medicineCategoriesList),['id'=>'showMedicineCategories'])}}
    {{Form::hidden('ipdDuration',json_encode($doseDurationList),['class'=>'ipdPrescriptionDurations'])}}
    {{Form::hidden('ipdInterval',json_encode($doseIntervalList),['class'=>'ipdPrescriptionIntervals'])}}
    {{Form::hidden('medicinesListUrl',route('medicine.list'),['id'=>'showMedicinesListUrl'])}}
    {{Form::hidden('ipdMeals',json_encode($mealList),['class'=>'ipdPrescriptionMeals'])}}
    {{Form::hidden('ipdTimelineCreateUrl',route('ipd.timelines.store'),['id'=>'showIpdTimelineCreateUrl'])}}

    {{Form::hidden('ipdTimelinesUrl',route('ipd.timelines.index'),['id'=>'showIpdTimelinesUrl'])}}
    {{Form::hidden('ipdPaymentCreateUrl',route('ipd.payments.store'),['id'=>'showIpdPaymentCreateUrl'])}}
    {{Form::hidden('ipdPaymentUrl',route('ipd.payments.index'),['id'=>'showIpdPaymentUrl'])}}

    {{Form::hidden('ipdPaymentModes',json_encode(getIpdPaymentTypes()),['id'=>'showIpdPaymentModes'])}}
    {{Form::hidden('ipdBillSaveUrl',route('ipd.bills.store'),['id'=>'showIpdBillSaveUrl'])}}

    {{Form::hidden('downloadDiagnosisDocumentUrl',url('ipd-diagnosis-download'),['id'=>'showIpdDownloadDiagnosisDocumentUrl'])}}
    {{Form::hidden('downloadPaymentDocumentUrl',url('ipd-payment-download'),['id'=>'showIpdDownloadPaymentDocumentUrl'])}}
    {{Form::hidden('downloadTimelineDocumentUrl',url('ipd-timeline-download'),['id'=>'showIpdDownloadTimelineDocumentUrl'])}}
    {{Form::hidden('isEditBill',($ipdPatientDepartment->bill)?1:'',['id'=>'showIsEditBill'])}}
    {{Form::hidden('bootstrapUrl',asset('assets/css/bootstrap.min.css'),['id'=>'showIpdBootstrapUrl'])}}
    {{Form::hidden('billStatus',$ipdPatientDepartment->bill_status,['id'=>'showIpdBillStatus'])}}
    {{Form::hidden('ipdActionVisible',($ipdPatientDepartment->bill_status) ? false : true,['id'=>'showIpdActionVisible'])}}

    {{ Form::hidden('operationCategoryChange', route('operation.name.get'), ['id' => 'operationCategoryChange', 'class' => 'operationCategoryChange']) }}
    {{ Form::hidden('operationAdd', route('operation.store'), ['id' => 'addNewOperation', 'class' => 'addNewOperation']) }}
    {{ Form::hidden('IpdOperationUrl', url('ipd-operations'), ['id' => 'addNewOperation', 'class' => 'IpdOperationUrl']) }}

    {{Form::hidden('ipd_diagnosis',__('messages.ipd_diagnosis'),['id'=>'ipdDiagnosisDelete'])}}
    {{Form::hidden('ipd_consultant_register',__('messages.ipd_consultant_register'),['id'=>'ipdConsultantRegister'])}}
    {{Form::hidden('ipd_consultant_doctor',__('messages.ipd_consultant_doctor'),['id'=>'ipdConsultantDoctor'])}}
    {{Form::hidden('ipd_charge',__('messages.ipd_charges'),['id'=>'ipdCharge'])}}
    {{Form::hidden('ipd_prescription',__('messages.ipd_prescription'),['id'=>'ipdPrescription'])}}
    {{Form::hidden('ipd_timeline',__('messages.ipd_timelines'),['id'=>'ipdTimeline'])}}
    {{Form::hidden('ipd_payment',__('messages.ipd_payment'),['id'=>'ipdPaymentButton'])}}
    {{ Form::hidden('deleteVariable', __('messages.common.delete'), ['class' => 'deleteVariable']) }}
    {{ Form::hidden('yesVariable', __('messages.common.yes'), ['class' => 'yesVariable']) }}
    {{ Form::hidden('noVariable', __('messages.common.no'), ['class' => 'noVariable']) }}
    {{ Form::hidden('cancelVariable', __('messages.common.cancel'), ['class' => 'cancelVariable']) }}
    {{ Form::hidden('confirmVariable', __('messages.common.are_you_sure_want_to_delete_this'), ['class' => 'confirmVariable']) }}
    {{ Form::hidden('deletedVariable', __('messages.common.deleted'), ['class' => 'deletedVariable']) }}
    {{ Form::hidden('hasBeenDeletedVariable', __('messages.common.has_been_deleted'), ['class' => 'hasBeenDeletedVariable']) }}


    <div class="container-fluid">
        <div class="d-flex flex-column">
            <div class="row">
                <div class="col-12">
                    @include('flash::message')
                    @include('layouts.errors')
                    @php $openRevision = \App\Models\BillRevision::where('subject_type', 'ipd')->where('subject_id', $ipdPatientDepartment->id)->whereNull('closed_at')->latest('id')->first(); @endphp
                    @if ($openRevision && ! $ipdPatientDepartment->bill_status)
                        <div class="alert alert-warning d-flex align-items-start mb-0"><i class="fas fa-exclamation-triangle me-3 mt-1"></i>
                            <div>{{ __('messages.bill_revision.open_notice', ['user' => $openRevision->user?->full_name, 'date' => $openRevision->created_at->format('d/m/Y H:i')]) }}
                                <b>{{ $openRevision->reason }}</b></div></div>
                    @endif
                </div>
            </div>
            @include('ipd_patient_departments.show_fields')
            @include('ipd_patient_departments.change_bed_modal')
            @include('ipd_patient_departments.caution_modal')
            @include('ipd_diagnoses.add_modal')
            @include('ipd_diagnoses.edit_modal')
            @include('ipd_consultant_registers.add_modal')
            @include('ipd_consultant_registers.edit_modal')
            @include('ipd_charges.add_modal')
            @include('ipd_charges.edit_modal')
            @include('ipd_prescriptions.add_modal')
            @include('ipd_prescriptions.edit_modal')
            @include('ipd_prescriptions.show_modal')
            @include('ipd_timelines.add_modal')
            @include('ipd_timelines.edit_modal')
            @include('ipd_diagnoses.templates.templates')
            @include('ipd_consultant_registers.templates.templates')
            @include('ipd_charges.templates.templates')
            @include('ipd_prescriptions.templates.templates')
            @include('ipd_payments.add_modal')
            @include('ipd_payments.edit_modal')
            @include('ipd_payments.templates.templates')
            @include('ipd_operation.add_modal')
            @include('ipd_operation.edit_modal')
        </div>
    </div>
@endsection
@section('page_scripts')
    {{--    <script src="{{ asset('assets/js/moment.min.js') }}"></script>--}}
@endsection
@section('scripts')
    @if (getPaymentCredentials('razorpay_enable'))
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    @endif
    <script>
        let options = {
            'key': "{{ getPaymentCredentials('razorpay_key') }}",
            'amount': 0,
            'currency': "{{ strtoupper(getCurrentCurrency()) }}",
            'name': "{{ getAppName() }}",
            'order_id': '',
            'description': '',
            'image': "{{ asset(getLogoUrl()) }}",
            'callback_url': "{{ route('ipdRazorpay.success') }}",
            'prefill': {
                'ipd_patient_department_id' :'',
                'amount' : '',
                'date' : '',
                'payment_mode' : '',
                'avatar_remove' : '',
                'notes' : '',
                'currency_symbol' : '',
            },
            'theme': {
                'color': '#FF8E4B',
            },
            'modal': {
                'ondismiss': function() {
                    Livewire.dispatch("refresh");
                    displayErrorMessage("{{ __('messages.payment.payment_failed') }}");
                },
            }
        }
        let stripe = '';
        @if (getPaymentCredentials('stripe_key'))
            stripe = typeof Stripe === 'undefined' ? '' : Stripe("{{ getPaymentCredentials('stripe_key') }}");
        @endif

        $('#IPDtab a').click(function (e) {
            e.preventDefault();
            $(this).tab('show');
        });
        // store the currently selected tab in the hash value
        $('ul.nav-tabs > li > a').on('shown.bs.tab', function (e) {
            var id = $(e.target).attr('href').substr(1)
            window.location.hash = id
        })
        // on load of the page: switch to the currently selected tab
        // var hash = window.location.hash;
        // $('#IPDtab a[href="' + hash + '"]').tab('show');
    </script>
    {{--  assets/js/ipd_diagnosis/ipd_diagnosis.js --}}
    {{--  assets/js/ipd_consultant_register/ipd_consultant_register.js --}}
    {{--  assets/js/ipd_charges/ipd_charges.js --}}
    {{--  assets/js/ipd_prescriptions/ipd_prescriptions.js' --}}
    {{--  assets/js/ipd_timelines/ipd_timelines.js --}}
    {{--  assets/js/custom/new-edit-modal-form.js --}}
    {{--  assets/js/ipd_payments/ipd_payments.js --}}
    {{--  assets/js/ipd_bills/ipd_bills.js --}}
@endsection
