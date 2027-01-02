<?php

use App\Http\Controllers\AccountantController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AddCustomFieldsController;
use App\Http\Controllers\adminController;
use App\Http\Controllers\AddOnController;
use App\Http\Controllers\AdvancedPaymentController;
use App\Http\Controllers\AmbulanceCallController;
use App\Http\Controllers\AmbulanceController;
use App\Http\Controllers\AppointmentCalendarController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentTransactionController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\TwofactorAuthenticationController;
use App\Http\Controllers\BedAssignController;
use App\Http\Controllers\BedController;
use App\Http\Controllers\BedTypeController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BirthReportController;
use App\Http\Controllers\BloodBankController;
use App\Http\Controllers\BloodDonationController;
use App\Http\Controllers\BloodDonorController;
use App\Http\Controllers\BloodIssueController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CallLogController;
use App\Http\Controllers\CaseHandlerController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChargeCategoryController;
use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\CurrencySettingController;
use App\Http\Controllers\DeathReportController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DiagnosisCategoryController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\DoctorDepartmentController;
use App\Http\Controllers\DoctorHolidayController;
use App\Http\Controllers\DoctorOPDChargeController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentTypeController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\Employee;
use App\Http\Controllers\EmployeePayrollController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FrontServiceController;
use App\Http\Controllers\FrontSettingController;
use App\Http\Controllers\GeneratePatientIdCardController;
use App\Http\Controllers\GoogleMeetLiveConsultationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HospitalScheduleController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\InsuranceController;
use App\Http\Controllers\InvestigationReportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\IpdBillController;
use App\Http\Controllers\IpdChargeController;
use App\Http\Controllers\IpdConsultantRegisterController;
use App\Http\Controllers\IpdDiagnosisController;
use App\Http\Controllers\IpdOperationController;
use App\Http\Controllers\IpdPatientDepartmentController;
use App\Http\Controllers\IpdPaymentController;
use App\Http\Controllers\IpdPrescriptionController;
use App\Http\Controllers\IpdTimelineController;
use App\Http\Controllers\IssuedItemController;
use App\Http\Controllers\ItemCategoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemStockController;
use App\Http\Controllers\LabTechnicianController;
use App\Http\Controllers\LiveConsultationController;
use App\Http\Controllers\LiveMeetingController;
use App\Http\Controllers\LunchBreakController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\MasterListController;
use App\Http\Controllers\ManualBillPaymentController;
use App\Http\Controllers\MedicineBillController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\NoticeBoardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NurseController;
use App\Http\Controllers\OdontogramController;
use App\Http\Controllers\OpdDiagnosisController;
use App\Http\Controllers\OpdPatientDepartmentController;
use App\Http\Controllers\OpdPrescriptionController;
use App\Http\Controllers\OpdTimelineController;
use App\Http\Controllers\OperationCategoryController;
use App\Http\Controllers\OperationController;
use App\Http\Controllers\OperationReportController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PathologyCategoryController;
use App\Http\Controllers\PathologyParameterController;
use App\Http\Controllers\PathologyTestController;
use App\Http\Controllers\PathologyUnitController;
use App\Http\Controllers\Patient;
use App\Http\Controllers\PatientAdmissionController;
use App\Http\Controllers\PatientCaseController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientInsuranceController;
use App\Http\Controllers\CashCounterController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\ExamOrderController;
use App\Http\Controllers\ExamRequestController;
use App\Http\Controllers\CashJournalController;
use App\Http\Controllers\PatientFlowController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\PriceListController;
use App\Http\Controllers\ReceptionDeskController;
use App\Http\Controllers\PatientRegistrationReportController;
use App\Http\Controllers\PatientDiagnosisTestController;
use App\Http\Controllers\PatientIdCardTemplateController;
use App\Http\Controllers\PatientQueueController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentGatewayController;
use App\Http\Controllers\PaymentReportController;
use App\Http\Controllers\PharmacistController;
use App\Http\Controllers\PostalController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\PurchaseMedicineController;
use App\Http\Controllers\RadiologyCategoryController;
use App\Http\Controllers\RadiologyTestController;
use App\Http\Controllers\ReceptionistController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\StripeController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VaccinatedPatientController;
use App\Http\Controllers\VaccinationController;
use App\Http\Controllers\VisitorController;
use App\Http\Controllers\Web;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


// Routes for Landing Page starts
Route::middleware('setLanguage')->group(function () {
    Route::get('/', [Web\WebController::class, 'index'])->name('front');
    // Routes for Enquiry Form
    Route::post('send-enquiry', [EnquiryController::class, 'store'])->name('send.enquiry');
    Route::get('/contact-us', [EnquiryController::class, 'contactUs'])->name('contact');
    Route::get('/about-us', [Web\WebController::class, 'aboutUs'])->name('aboutUs');
    Route::post('/book-appointment', [Web\WebController::class, 'bookAppointment'])->name('book-appointment');
    Route::get('/appointment', [Web\WebController::class, 'appointment'])->name('appointment');
    Route::post('/appointment-form', [Web\WebController::class, 'appointmentFromOther'])->name('appointment.post');
    Route::get('/our-services', [Web\WebController::class, 'services'])->name('our-services');
    Route::get('/our-services/{id}', [Web\WebController::class, 'services'])->whereNumber('id')->name('service-details');
    Route::get('/case-studies/{id?}', [Web\WebController::class, 'cases'])->whereNumber('id')->name('case-studies');
    Route::get('/news/{id?}', [Web\WebController::class, 'news'])->whereNumber('id')->name('news');
    Route::get('/our-doctors', [Web\WebController::class, 'doctors'])->name('our-doctors');
    Route::get('/terms-of-service', [Web\WebController::class, 'termsOfService'])->name('terms-of-service');
    Route::get('/privacy-policy', [Web\WebController::class, 'privacyPolicy'])->name('privacy-policy');
    Route::get('/working-hours', [Web\WebController::class, 'workingHours'])->name('working-hours');
    Route::get('/testimonial', [Web\WebController::class, 'testimonials'])->name('testimonials');
    // Routes for Qr code
    Route::get('qr-code/p/{uniqueId}', [Web\WebController::class, 'showQrCodePatient'])->name('qrcode.patient.show');
    Route::get('/doctor-details/{id}', [Web\WebController::class, 'doctorDetails'])->name('doctor-details');
});

// Installable app: manifest and icons (no login: the browser reads them on the login page)
Route::get('manifest.webmanifest', [\App\Http\Controllers\PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('pwa/icon-{size}.png', [\App\Http\Controllers\PwaController::class, 'icon'])->whereIn('size', ['192', '512'])->name('pwa.icon');

//Change language
Route::post('/change-language', [Web\WebController::class, 'changeLanguage']);
Route::get('logout', [LoginController::class, 'logout'])->name('logout.user');
Route::get('/demo', [Web\WebController::class, 'demo'])->name('demo');
Route::get('/modules-of-hms', [Web\WebController::class, 'modulesOfHms'])->name('modules-of-hms');
// Routes for Landing Page ends

// Routes for Appointment
Route::get('appointments/{email}/patient-detail', [Web\AppointmentController::class, 'getPatientDetails'])->middleware('throttle:20,1')->name('appointment.patient.details');
Route::get('appointment-doctors-list', [Web\AppointmentController::class, 'getDoctors'])->name('appointment.doctor.list');
Route::get('appointment-doctor-list', [Web\AppointmentController::class, 'getDoctorList'])->name('appointment.doctors.list');
Route::get('appointment-booking-slot', [Web\AppointmentController::class, 'getBookingSlot'])->name('appointment.get.booking.slot');
Route::get('appointment-doctor-schedule-list', [ScheduleController::class, 'doctorScheduleList'])->name('doctor-schedule-list');
Route::post('appointment-store', [Web\AppointmentController::class, 'store'])->name('web.appointments.store');
Route::get('web-doctors-appointment-charge', [Web\AppointmentController::class, 'getDoctorsCharge']);
//Appointment Payment route
//Stripe Payment
Route::get('web-appointment-stripe-success', [AppointmentTransactionController::class, 'webAppointmentStripePaymentSuccess'])->name('web.appointment.stripe.success');
Route::get('web-appointment-stripe-fail', [AppointmentTransactionController::class, 'webAppointmentStripeFailed'])->name('web.appointment.stripe.failed');
//Razorpay payment Route
Route::post('web-appointment-razorpay-onboard', [AppointmentTransactionController::class, 'webAppointmentRazorpayPayment'])->name('web.appointment.razorpay.init');
Route::post('web-razorpay-payment-success', [AppointmentTransactionController::class, 'WebAppointmentRazorpayPaymentSuccess'])->name('web.appointment.razorpay.success');
Route::post('web-appointment-razorpay-failed', [AppointmentTransactionController::class, 'WebAppointmentRazorPayPaymentFailed'])->name('web.appointment.razorpay.failed');

//Paypay Payment
Route::get('web-appointment-paypal-onboard', [AppointmentTransactionController::class, 'webAppointmentPaypalOnBoard'])->name('web.appointment.paypal.init');
Route::get('web-appointment-paypal-payment-success', [AppointmentTransactionController::class, 'webAppointmentPaypalSuccess'])->name('web.appointment.paypal.success');
Route::get('web-appointment-paypal-payment-failed', [AppointmentTransactionController::class, 'webAppointmentPaypalFailed'])->name('web.appointment.paypal.failed');

// common route for paystack payment methods
Route::get('paystack-payment-success', [PurchaseMedicineController::class, 'PaystackPaymentSuccess']);

// Appointment FlutterWave Payment
Route::get('appointment-flutterwave-payment-success', [AppointmentTransactionController::class, 'flutterWaveSuccess'])->name('appointment.flutterwave.success');

// Appointment phonepe payment
Route::post('appointment-phonepe-payment-success', [AppointmentTransactionController::class, 'phonePePaymentSuccess'])->name('appointment.phonepe.callback');

// Appointment paystack payment
Route::get('appointment-paystack-payment', [AppointmentTransactionController::class, 'paystackPayment'])->name('appointment.paystack.init');

Auth::routes(['verify' => true]);

Route::get('/home', [HomeController::class, 'index'])->middleware('verified');


Route::get('2fa-verify', [TwofactorAuthenticationController::class, 'showVerifyForm'])->name('2fa.verify');
Route::post('2fa-verify', [TwofactorAuthenticationController::class, 'verify'])->name('2fa.verify.post');

Route::middleware('auth', 'verified', 'xss', 'checkUserStatus')->group(function () {
    Route::get('profile', [UserController::class, 'editProfile']);
    Route::post('change-password', [UserController::class, 'changePassword']);
    Route::get('first-password', [\App\Http\Controllers\FirstPasswordController::class, 'show'])->name('password.first');
    Route::post('first-password', [\App\Http\Controllers\FirstPasswordController::class, 'update'])->name('password.first.update');
    Route::post('profile-update', [UserController::class, 'profileUpdate']);
    Route::post('update-language', [UserController::class, 'updateLanguage']);
    Route::match(['get', 'post'], 'theme-mode', [UserController::class, 'changeThemeMode'])->name('user.mode');

    // stripe payment
    Route::post('/stripe-charge', [StripeController::class, 'createSession']);
    Route::get('payment-success', [StripeController::class, 'paymentSuccess'])->name('payment-success');
    Route::get('failed-payment', [StripeController::class, 'handleFailedPayment'])->name('failed-payment');
    Route::get('2fa-enable', [TwofactorAuthenticationController::class, 'index'])->name('enable-2fa');
    Route::post('2fa-generate', [TwofactorAuthenticationController::class, 'generateTwoFactorSecret'])->name('2fa.generate');
    Route::post('/2fa-enable-auth', [TwofactorAuthenticationController::class, 'enable2FA'])->name('2fa.enable');
    Route::post('/2fa-regenerate', [TwofactorAuthenticationController::class, 'regenerateRecoveryCodes'])->name('2fa.regenerate');
    Route::post('/2fa-disable', [TwofactorAuthenticationController::class, 'disable'])->name('2fa.disable');

    Route::middleware('access:Admin|Patient|Doctor|Receptionist|Nurse|Accountant|Lab Technician|Pharmacist|Case Manager')->group(function () {
        Route::prefix('employee')->group(function () {
            Route::get('notice-board', [Employee\NoticeBoardController::class, 'index'])
                ->name('employee.noticeboard')
                ->middleware('modules');
            Route::get('notice-board/{id}', [Employee\NoticeBoardController::class, 'show'])->name('noticeboard.show');
            Route::get('export-my-payrolls', [Employee\PayrollController::class, 'userPayrollExport'])->name('my.payrolls.excel');
        });
    });

    Route::middleware('access:Admin')->group(function () {
        // head of admission: adjust the stay bill line by line (permission given on the Roles screen)
        Route::post('ipds/{ipdPatientDepartment}/bill-adjustments', [IpdPatientDepartmentController::class, 'billAdjustments'])->name('ipd.bill.adjust');
        Route::resource('payment-gateways', PaymentGatewayController::class);
        Route::resource('add-custom-fields', AddCustomFieldsController::class);
    });

    Route::middleware('access:Admin|Doctor|Receptionist|Nurse|Accountant|Lab Technician|Pharmacist|Case Manager')->group(function () {
        Route::prefix('employee')->group(function () {
            Route::get('payroll', [Employee\PayrollController::class, 'index'])
                ->name('payroll')
                ->middleware('modules');
        });
    });

    Route::middleware('access:Admin|Patient|Doctor')->group(function () {
        Route::resource('documents', DocumentController::class);
        Route::get('documents', [DocumentController::class, 'index'])
            ->name('documents.index')
            ->middleware('modules');
        Route::post('documents/{document}/update', [DocumentController::class, 'update']);
    });

    Route::middleware('access:Admin|Patient|Doctor|Receptionist')->group(function () {
        // Routes for Patients Cases listing
        Route::prefix('patient')->group(function () {
            Route::get('my-cases', [Patient\PatientCaseController::class, 'index'])
                ->name('patients.cases')
                ->middleware('modules');
            Route::get('my-cases/{id}', [Patient\PatientCaseController::class, 'show'])->name('patient.cases.show');

            // Routes for Prescription Listing
            Route::get('my-prescriptions', [Patient\PrescriptionController::class, 'index'])->name('prescriptions.list');
            Route::get('my-prescriptions/{id}', [Patient\PrescriptionController::class, 'show'])->name('prescription.show');
        });
    });

    Route::middleware('access:Admin|Patient|Doctor|Receptionist||Nurse|Lab Technician')->group(function () {
        // Listing common routes to be accessible by Admin, Doctor, Receptionist and Patient for IPD Patient modules.
        Route::get('ipd-diagnosis', [IpdDiagnosisController::class, 'index'])->name('ipd.diagnosis.index');
        Route::get('ipd-consultant-register', [IpdConsultantRegisterController::class, 'index'])->name('ipd.consultant.index');
        Route::get('ipd-charges', [IpdChargeController::class, 'index'])->name('ipd.charge.index');
        Route::get('ipd-prescription', [IpdPrescriptionController::class, 'index'])->name('ipd.prescription.index');
        Route::get('ipd-prescription/{ipdPrescription}', [IpdPrescriptionController::class, 'show'])->name('ipd.prescription.show');
        Route::get('ipd-prescription/{ipdPrescription}/pdf', [IpdPrescriptionController::class, 'convertToPDF'])->name('ipdPrescription.pdf');
        Route::get('ipd-timelines', [IpdTimelineController::class, 'index'])->name('ipd.timelines.index');
        Route::get('ipd-payments', [IpdPaymentController::class, 'index'])->name('ipd.payments.index');
        Route::get('ipd-bills/{ipdPatientDepartment}/pdf', [IpdBillController::class, 'ipdBillConvertToPdf'])->where('ipdPatientDepartment', '[0-9]+');
        Route::get('ipds/{ipdPatientDepartment}/interim-bill', [IpdBillController::class, 'interimBill'])->name('ipd.bill.interim');

        Route::get('ipd-diagnosis-download/{ipdDiagnosis}', [IpdDiagnosisController::class, 'downloadMedia']);
        Route::get('ipd-payment-download/{ipdPayment}', [IpdPaymentController::class, 'downloadMedia']);
        Route::get('ipd-timeline-download/{ipdTimeline}', [IpdTimelineController::class, 'downloadMedia']);

        // Listing common routes to be accessible by Admin, Doctor, Receptionist and Patient for OPD Patient modules.
        Route::get('opd-diagnosis', [OpdDiagnosisController::class, 'index'])->name('opd.diagnosis.index');
        Route::get('opd-diagnosis-download/{opdDiagnosis}', [OpdDiagnosisController::class, 'downloadMedia']);
        Route::get('opd-timelines', [OpdTimelineController::class, 'index'])->name('opd.timelines.index');
        Route::get('opd-timelines-download/{opdTimeline}', [OpdTimelineController::class, 'downloadMedia']);

        // Listing commom route of Opd Prescription
        Route::get('opd-prescription', [OpdPrescriptionController::class, 'index'])->name('opd.prescription.index');
        Route::get('opd-prescription/{opdPrescription}', [OpdPrescriptionController::class, 'show'])->name('opd.prescription.show');
        Route::get('opd-prescription/{opdPrescription}/pdf', [OpdPrescriptionController::class, 'convertToPDF'])->name('opdPrescription.pdf');
    });

    // excel export routes.
    Route::middleware('access:Patient')->group(function () {
        Route::get('my-results', [\App\Http\Controllers\PatientResultsController::class, 'index'])->name('my-results.index');
        Route::get('my-results/{order}', [\App\Http\Controllers\PatientResultsController::class, 'show'])->name('my-results.show');
        Route::prefix('patient')->group(function () {
            Route::get('export-prescription', [Patient\PrescriptionController::class, 'prescriptionExport'])->name('prescription.excel');

            Route::get('my-ipds', [Patient\IpdPatientDepartmentController::class, 'index'])->name('patient.ipd');
            Route::get('my-ipds/{ipdPatientDepartment}', [Patient\IpdPatientDepartmentController::class, 'show'])->name('patient.ipd.show');

            Route::get('my-opds', [Patient\OpdPatientDepartmentController::class, 'index'])->name('patient.opd');
            Route::get('my-opds/{opdPatientDepartment}', [Patient\OpdPatientDepartmentController::class, 'show'])->name('patient.opd.show');

            Route::get('my-vaccinated', [Patient\VaccinatedController::class, 'index'])->name('patient.vaccinated');
        });
    });

    // excel export routes.
    Route::middleware('access:Patient|Doctor|Receptionist')->group(function () {
        Route::get('export-appointments', [AppointmentController::class, 'appointmentExport'])->name('appointments.excel');
    });

    // excel export routes.
    Route::middleware('access:Doctor')->group(function () {
        Route::prefix('doctor')->group(function () {
            Route::get('export-schedules', [ScheduleController::class, 'schedulesExport'])->name('schedules.excel');
        });
    });

    // excel export routes.
    Route::middleware('access:Nurse|Doctor')->group(function () {
        Route::get('export-bed-assign', [BedAssignController::class, 'bedAssignExport'])->name('bed.assigns.excel');
    });

    // excel export routes.
    Route::middleware('access:Admin|Doctor|Case Manager|Receptionist')->group(function () {
        Route::get('export-patient-admissions', [PatientAdmissionController::class, 'patientAdmissionExport'])->name('patient.admissions.excel');
    });

    // excel export routes.
    Route::middleware('access:Nurse')->group(function () {
        Route::prefix('nurse')->group(function () {
            Route::get('export-beds', [BedController::class, 'bedExport'])->name('beds.excel');
        });
    });

    // excel export routes.
    Route::middleware('access:Receptionist|Case Manager')->group(function () {
        Route::get('export-patient-cases', [PatientCaseController::class, 'patientCaseExport'])->name('patient.cases.excel');
    });

    // excel export routes.
    Route::middleware('access:Receptionist|Lab Technician')->group(function () {
        Route::get('export-patient-diagnosis-test', [PatientDiagnosisTestController::class, 'patientDiagnosisTestExport'])->name('patient.diagnosis.test.excel');
    });

    // excel export routes.
    Route::middleware('access:Receptionist')->group(function () {
        Route::prefix('receptionist')->group(function () {
            Route::get('export-insurances', [InsuranceController::class, 'insuranceExport'])->name('insurances.excel');
            Route::get('export-packages', [PackageController::class, 'packageExport'])->name('packages.excel');
            Route::get('export-charges', [ChargeController::class, 'chargeExport'])->name('charges.excel');
            Route::get('export-doctor-opd-charges', [DoctorOPDChargeController::class, 'doctorOPDChargeExport'])->name('doctor.opd.charges.excel');
        });
    });

    // excel export routes.
    Route::middleware('access:Pharmacist')->group(function () {
        Route::prefix('pharmacist')->group(function () {
            Route::get('export-brands', [BrandController::class, 'brandExport'])->name('brands.excel');
            Route::get('export-medicines', [MedicineController::class, 'medicineExport'])->name('medicines.excel');
        });
    });

    // excel export routes.
    Route::middleware('access:Accountant')->group(function () {
        Route::prefix('accountant')->group(function () {
            Route::get('export-employee-payrolls', [EmployeePayrollController::class, 'employeePayrollExport'])->name('employee.payrolls.excel');
            Route::get('export-services', [ServiceController::class, 'serviceExport'])->name('services.excel');
        });
    });

    // excel export routes.
    Route::middleware('access:Case Manager')->group(function () {
        Route::get('export-ambulance-calls', [AmbulanceCallController::class, 'ambulanceCallExport'])->name('ambulance.calls.excel');
    });

    // excel export routes.
    Route::middleware('access:Lab Technician')->group(function () {
        Route::get('export-blood-banks', [BloodBankController::class, 'bloodBankExport'])->name('blood.banks.excel');
        Route::get('export-blood-donors', [BloodDonorController::class, 'bloodDonorExport'])->name('blood.donors.excel');
        Route::get('export-blood-donations', [BloodDonationController::class, 'bloodDonationExport'])->name('blood.donations.excel');
        Route::get('export-blood-issues', [BloodIssueController::class, 'export'])->name('blood.issues.excel');
        Route::get('export-radiology-tests', [RadiologyTestController::class, 'radiologyTestExport'])->name('radiology.tests.excel');
        Route::get('export-pathology-tests', [PathologyTestController::class, 'pathologyTestExport'])->name('pathology.tests.excel');
    });

    Route::middleware('access:Admin|Patient|Doctor|Receptionist|Nurse|Case Manager|Accountant')->group(function () {
        Route::get('patients/{patient}', [PatientController::class, 'show'])
            ->where('patient', '[0-9]+')
            ->name('patients.show');
        Route::get('patient/{patient?}', [PatientController::class, 'getBirthDate'])->name('patients.birthDate');
    });

    Route::middleware('access:Admin|Doctor|Receptionist|Accountant|Nurse')->group(function () {
        Route::get('doctors/{doctor}', [DoctorController::class, 'show'])
            ->where('doctor', '[0-9]+')
            ->name('doctors_show');
    });

    Route::middleware('access:Admin|Patient|Doctor|Receptionist|Nurse')->group(function () {
        Route::get('appointments-print', [AppointmentController::class, 'printList'])->name('appointments.print-list');
        Route::resource('appointments', AppointmentController::class);
        Route::get('appointments', [AppointmentController::class, 'index'])
            ->name('appointments.index')
            ->middleware('modules');
        Route::post('appointments/{appointment}', [AppointmentController::class, 'update']);
        Route::get('doctors-list', [AppointmentController::class, 'getDoctors']);
        Route::get('doctors-appointment-charge', [AppointmentController::class, 'getDoctorsCharge']);
        Route::get('appointment-calendars', [AppointmentCalendarController::class, 'index'])->name('appointment-calendars.index');
        Route::get('calendar-list', [AppointmentCalendarController::class, 'calendarList']);
        Route::get('appointment-detail/{appointment}', [AppointmentCalendarController::class, 'getAppointmentDetails'])->name('appointment.details');
        Route::post('appointments/{appointment}/status', [AppointmentController::class, 'status'])->name('appointment.status');
        Route::post('appointments/{appointment}/cancel', [AppointmentController::class, 'cancelAppointment'])->name('appointment.cancel');
        //Appointment Payment Route
        //Stripe Payment
        Route::get('appointment-stripe-success', [AppointmentTransactionController::class, 'appointmentStripePaymentSuccess'])->name('appointment.stripe.success');
        Route::get('appointment-stripe-fail', [AppointmentTransactionController::class, 'appointmentStripeFailed'])->name('appointment.stripe.failure');
        //Razorpay Payment
        Route::post('appointment-razorpay-onboard', [AppointmentTransactionController::class, 'appointmentRazorpayPayment'])->name('appointmentRazorpay.init');
        Route::post('appointment-razorpay-payment-success', [AppointmentTransactionController::class, 'appointmentRazorpayPaymentSuccess'])->name('appointment.razorpay.success');
        Route::post('appointment-razorpay-failed', [AppointmentTransactionController::class, 'appointmentRazorPayPaymentFailed'])->name('appointment.razorpay.failed');
        //Paypay Payment
        Route::get('appointment-paypal-onboard', [AppointmentTransactionController::class, 'paypalOnBoard'])->name('appointment.paypal.init');
        Route::get('appointment-paypal-payment-success', [AppointmentTransactionController::class, 'paypalSuccess'])->name('appointment.paypal.success');
        Route::get('appointment-paypal-payment-failed', [AppointmentTransactionController::class, 'paypalFailed'])->name('appointment.paypal.failed');

        // Appointment FlutterWave Payment
        Route::get('appointment-flutterwave-payment-success', [AppointmentTransactionController::class, 'flutterWaveSuccess'])->name('appointment.flutterwave.success');

        // Appointment phonepe payment
        Route::post('appointment-phonepe-payment-success', [AppointmentTransactionController::class, 'phonePePaymentSuccess'])->name('appointment.phonepe.callback');

        // Appointment paystack payment
        Route::get('appointment-paystack-payment', [AppointmentTransactionController::class, 'paystackPayment'])->name('appointment.paystack.init');

        // common route for paystack payment methods
        Route::get('paystack-payment-success', [PurchaseMedicineController::class, 'PaystackPaymentSuccess']);

        //Appointmenr Transaction Route
        Route::get('appointments-transaction', [AppointmentTransactionController::class, 'index'])->name('appointments-transaction.index');

        // Patient Queue
        Route::get('patient-queue', [PatientQueueController::class, 'index'])->name('patient.queue.index');
        Route::get('patient-queue/change-status', [PatientQueueController::class, 'changeStatus']);
        Route::get('patient-queue/checkout-in', [PatientQueueController::class, 'checkOutIn']);
        Route::get('/patient-queue-refresh', [PatientQueueController::class, 'refresh']);
    });

    Route::middleware('access:Admin|Receptionist|Patient')->group(function () {
        Route::get('booking-slot', [AppointmentController::class, 'getBookingSlot'])->name('get.booking.slot');
        Route::get('doctor-schedule-list', [ScheduleController::class, 'doctorScheduleList'])->name('admin-doctor-schedule-list');
    });

    Route::middleware('access:Admin|Doctor|Nurse')->group(function () {
        Route::resource('bed-assigns', BedAssignController::class);
        Route::get('bed-assigns', [BedAssignController::class, 'index'])
            ->name('bed-assigns.index')
            ->middleware('modules');
        Route::post('bed-assigns/{bed_assign}/active-deactive', [BedAssignController::class, 'activeDeactiveStatus']);
        Route::get('bed-status', [BedAssignController::class, 'bedStatus'])->name('bed-status');
        Route::get('ipd-patients-list', [BedAssignController::class, 'getIpdPatientsList'])->name('ipd.patient.list');
    });

    Route::middleware('access:Admin|Doctor|Nurse|Receptionist')->group(function () {
        Route::get('beds/{bed}', [BedController::class, 'show'])->where('bed', '[0-9]+');
    });

    Route::middleware('access:Admin|Doctor|Receptionist|Patient')->group(function () {
        Route::get('doctor-departments/{doctorDepartment}', [DoctorDepartmentController::class, 'show'])->where('doctorDepartment', '[0-9]+');
    });

    // Receipts log and cash journal: cashiers read them, supervisors correct receipts.
    Route::middleware('access:Admin|Receptionist|Accountant')->group(function () {
        // insured patients' bills: receptionists print their day, the admission checks every company
        Route::get('third-party/insured-bills', [\App\Http\Controllers\InsuredBillController::class, 'index'])->name('insured-bills.index')->middleware('xlsx');
        Route::get('third-party/insured-bills/{type}/{id}/invoice', [\App\Http\Controllers\InsuredBillController::class, 'printInvoice'])->name('insured-bills.invoice')->whereNumber('id');
        Route::get('receipts', [ReceiptController::class, 'index'])->name('receipts.index')->middleware('xlsx')->middleware('modules');
        Route::get('cash-journal', [CashJournalController::class, 'index'])->name('cash-journal.index')->middleware('xlsx')->middleware('modules');
        Route::get('cash-journal/print', [CashJournalController::class, 'print'])->name('cash-journal.print');
        Route::get('patient-flow', [PatientFlowController::class, 'index'])->name('patient-flow.index')->middleware('xlsx')->middleware('modules');
        Route::get('patient-flow/print', [PatientFlowController::class, 'print'])->name('patient-flow.print');
        Route::get('imaging-count', [\App\Http\Controllers\ImagingCountController::class, 'index'])->name('imaging-count.index');
        Route::get('monthly-summary', [\App\Http\Controllers\MonthlySummaryController::class, 'index'])->name('monthly-summary.index')->middleware('xlsx');
        Route::get('service-summary', [\App\Http\Controllers\ServiceSummaryController::class, 'index'])->name('service-summary.index')->middleware('xlsx');
        Route::get('service-summary/print', [\App\Http\Controllers\ServiceSummaryController::class, 'print'])->name('service-summary.print');
    });
    Route::middleware('access:Admin|Accountant')->group(function () {
        Route::post('receipts/{receipt}/void', [ReceiptController::class, 'void'])->name('receipts.void');
        Route::post('receipts/{receipt}/void/approve', [ReceiptController::class, 'approveVoid'])->name('receipts.void.approve');
        Route::post('receipts/{receipt}/void/cancel', [ReceiptController::class, 'cancelVoidRequest'])->name('receipts.void.cancel');
        Route::post('cash-sessions/{cashSession}/approve', [ReceiptController::class, 'approveSession'])->name('cash-sessions.approve');
        Route::post('receipts/{receipt}/refund', [ReceiptController::class, 'refund'])->name('receipts.refund');
        Route::post('ipds/{ipdPatientDepartment}/return-advance', [ReceiptController::class, 'returnAdvance'])->name('ipd.advance.return');
        Route::post('receipts/{receipt}/method', [ReceiptController::class, 'changeMethod'])->name('receipts.method');
        Route::post('receipts/{receipt}/doctor', [ReceiptController::class, 'changeDoctor'])->name('receipts.doctor');
        Route::get('cashier-control', [\App\Http\Controllers\CashierControlController::class, 'index'])->name('cashier-control.index');
    });

    // Doctors' register (department secretaries): lines of a doctor, moved to the right doctor or removed while unpaid
    Route::middleware('access:Admin')->group(function () {
        Route::get('doctor-register', [\App\Http\Controllers\DoctorRegisterController::class, 'index'])->name('doctor-register.index');
        Route::put('doctor-register/visits/{visit}', [\App\Http\Controllers\DoctorRegisterController::class, 'updateVisit'])->name('doctor-register.visit.update');
        Route::delete('doctor-register/visits/{visit}', [\App\Http\Controllers\DoctorRegisterController::class, 'destroyVisit'])->name('doctor-register.visit.destroy');
        Route::put('doctor-register/orders/{order}', [\App\Http\Controllers\DoctorRegisterController::class, 'updateOrder'])->name('doctor-register.order.update');
        Route::delete('doctor-register/orders/{order}', [\App\Http\Controllers\DoctorRegisterController::class, 'destroyOrder'])->name('doctor-register.order.destroy');
    });

    // Exams prescribed by the doctor during the consultation
    Route::middleware('access:Admin|Doctor')->group(function () {
        Route::post('opds/{opdPatientDepartment}/exam-requests', [ExamRequestController::class, 'store'])->name('exam-requests.store');
        Route::delete('exam-requests/{examRequest}', [ExamRequestController::class, 'destroy'])->name('exam-requests.destroy');
    });
    Route::get('exam-requests/{examRequest}', [ExamRequestController::class, 'show'])->name('exam-requests.show')->middleware('access:Admin|Doctor|Receptionist|Nurse');

    Route::middleware('access:Admin|Receptionist')->group(function () {
        // Exam requests from reception, paid at the cashier
        Route::get('exam-orders', [ExamOrderController::class, 'index'])->name('exam-orders.index')->middleware('modules');
        Route::get('exam-orders/create', [ExamOrderController::class, 'create'])->name('exam-orders.create');
        Route::post('exam-orders', [ExamOrderController::class, 'store'])->name('exam-orders.store');
        Route::get('exam-orders/quote', [ExamOrderController::class, 'getQuote'])->name('exam-orders.quote');

        // Cashier: session, collect payments, receipts, register close
        Route::get('cashier', [CashierController::class, 'index'])->name('cashier.index')->middleware('modules');
        Route::post('cashier/open', [CashierController::class, 'openSession'])->name('cashier.open');
        Route::post('cashier/collect', [CashierController::class, 'collect'])->name('cashier.collect');
        Route::post('cashier/close', [CashierController::class, 'closeSession'])->name('cashier.close');
        Route::post('cashier/transfer', [CashierController::class, 'transfer'])->name('cashier.transfer');
        Route::get('receipts/{receipt}/print', [CashierController::class, 'printReceipt'])->name('receipts.print');
        Route::post('cashier/caution', [CashierController::class, 'caution'])->name('cashier.caution');
        Route::get('receipts/{receipt}/insured-invoice', [CashierController::class, 'printInsuredInvoice'])->name('receipts.insured-invoice');
        Route::get('refunds/{refund}/print', [CashierController::class, 'printRefund'])->name('refunds.print');
        Route::get('cash-sessions/{cashSession}/print', [CashierController::class, 'printSession'])->name('cash-sessions.print');
        Route::get('reception-desk', [ReceptionDeskController::class, 'index'])
            ->name('reception-desk.index')
            ->middleware('modules');
        Route::get('reception-desk/search', [ReceptionDeskController::class, 'getSearch'])->name('reception-desk.search');
        Route::get('reception-desk/{patient}/visit', [ReceptionDeskController::class, 'visit'])->name('reception-desk.visit');
        Route::get('reception-desk/{patient}/visit/quote', [ReceptionDeskController::class, 'visitQuote'])->name('reception-desk.visit.quote');
        Route::post('reception-desk/{patient}/visit', [ReceptionDeskController::class, 'storeVisit'])->name('reception-desk.visit.store');
        Route::get('patient-registrations', [PatientRegistrationReportController::class, 'index'])
            ->name('patient-registrations.index')
            ->middleware('modules');
        Route::get('patient-registrations/export', [PatientRegistrationReportController::class, 'export'])->name('patient-registrations.export');
        Route::get('patient-registrations/pdf', [PatientRegistrationReportController::class, 'downloadPdf'])->name('patient-registrations.pdf');
    });

    Route::middleware('access:Admin|Receptionist|Case Manager')->group(function () {
        Route::get('patient-cases', [PatientCaseController::class, 'index'])
            ->name('patient-cases.index')
            ->middleware('modules');
        Route::post('patient-cases', [PatientCaseController::class, 'store'])->name('patient-cases.store');
        Route::get('patient-cases/create', [PatientCaseController::class, 'create'])->name('patient-cases.create');
        Route::delete('patient-cases/{patient_case}', [PatientCaseController::class, 'destroy'])->name('patient-cases.destroy');
        Route::patch('patient-cases/{patient_case}', [PatientCaseController::class, 'update'])->name('patient-cases.update');
        Route::get('patient-cases/{patient_case}/edit', [PatientCaseController::class, 'edit'])->name('patient-cases.edit');
        Route::post('patient-cases/{case_id}/active-deactive', [PatientCaseController::class, 'activeDeActiveStatus']);
    });

    Route::middleware('access:Admin|Receptionist|Case Manager|Doctor|Nurse')->group(function () {
        Route::get('doctors', [DoctorController::class, 'index'])
            ->name('doctors.index')
            ->middleware('modules');
    });

    Route::middleware('access:Admin|Receptionist|Case Manager|Doctor')->group(function () {
        Route::resource('charge-categories', ChargeCategoryController::class);
        Route::get('charge-categories', [ChargeCategoryController::class, 'index'])
            ->name('charge-categories.index')
            ->middleware('modules');

        Route::resource('charges', ChargeController::class);
        Route::get('charges', [ChargeController::class, 'index'])
            ->name('charges.index')
            ->middleware('modules');
        Route::get('get-charge-categories', [ChargeController::class, 'getChargeCategory']);

        //Doctor OPD Charge Routes
        Route::get('doctor-opd-charges', [DoctorOPDChargeController::class, 'index'])
            ->name('doctor-opd-charges.index')
            ->middleware('modules');
        Route::post('doctor-opd-charges', [DoctorOPDChargeController::class, 'store'])->name('doctor-opd-charges.store');
        Route::get('doctor-opd-charges/create', [DoctorOPDChargeController::class, 'create'])->name('doctor-opd-charges.create');
        Route::delete('doctor-opd-charges/{doctorOPDCharge}', [DoctorOPDChargeController::class, 'destroy'])->name('doctor-opd-charges.destroy');
        Route::patch('doctor-opd-charges/{doctorOPDCharge}', [DoctorOPDChargeController::class, 'update'])->name('doctor-opd-charges.update');
        Route::get('doctor-opd-charges/{doctorOPDCharge}/edit', [DoctorOPDChargeController::class, 'edit'])->name('doctor-opd-charges.edit');

        //        Route::get('doctors', [DoctorController::class, 'index'])->name('doctors.index')->middleware('modules');
        Route::post('doctors', [DoctorController::class, 'store'])->name('doctors.store');
        Route::get('doctors/create', [DoctorController::class, 'create'])->name('doctors.create');
        Route::delete('doctors/{doctor}', [DoctorController::class, 'destroy'])->name('doctors.destroy');
        Route::patch('doctors/{doctor}', [DoctorController::class, 'update'])->name('doctors.update');
        Route::get('doctors/{doctor}/edit', [DoctorController::class, 'edit'])->name('doctors.edit');
        Route::post('doctors/{doctor}/active-deactive', [DoctorController::class, 'activeDeactiveStatus']);
        Route::get('export-doctors', [DoctorController::class, 'doctorExport'])->name('doctors.excel');

        // Listing route for the Enquiry Form details
        Route::get('enquiries', [EnquiryController::class, 'index'])
            ->name('enquiries')
            ->middleware('modules');
        Route::post('enquiries/{id}/active-deactive', [EnquiryController::class, 'activeDeactiveStatus']);
        Route::get('enquiry/{enquiry}', [EnquiryController::class, 'show'])->name('enquiry.show');

        // Radiology Categories routes
        Route::get('radiology-categories', [RadiologyCategoryController::class, 'index'])
            ->name('radiology.category.index')
            ->middleware('modules');
        Route::post('radiology-categories', [RadiologyCategoryController::class, 'store'])->name('radiology.category.store');
        Route::get('radiology-categories/{radiologyCategory}/edit', [RadiologyCategoryController::class, 'edit'])->name('radiology.category.edit');
        Route::patch('radiology-categories/{radiologyCategory}', [RadiologyCategoryController::class, 'update'])->name('radiology.category.update');
        Route::delete('radiology-categories/{radiologyCategory}', [RadiologyCategoryController::class, 'destroy'])->name('radiology.category.destroy');

        // Pathology Categories routes
        Route::get('pathology-categories', [PathologyCategoryController::class, 'index'])
            ->name('pathology.category.index')
            ->middleware('modules');
        Route::post('pathology-categories', [PathologyCategoryController::class, 'store'])->name('pathology.category.store');
        Route::get('pathology-categories/{pathologyCategory}/edit', [PathologyCategoryController::class, 'edit'])->name('pathology.category.edit');
        Route::patch('pathology-categories/{pathologyCategory}', [PathologyCategoryController::class, 'update'])->name('pathology.category.update');
        Route::delete('pathology-categories/{pathologyCategory}', [PathologyCategoryController::class, 'destroy'])->name('pathology.category.destroy');

        // Pathology Units routes
        Route::get(
            'pathology-units',
            [PathologyUnitController::class, 'index']
        )->name('pathology.unit.index');
        Route::post('pathology-units', [PathologyUnitController::class, 'store'])->name('pathology.unit.store');
        Route::get(
            'pathology-units/{pathologyUnit}/edit',
            [PathologyUnitController::class, 'edit']
        )->name('pathology.unit.edit');
        Route::patch(
            'pathology-units/{pathologyUnit}',
            [PathologyUnitController::class, 'update']
        )->name('pathology.unit.update');
        Route::delete(
            'pathology-units/{pathologyUnit}',
            [PathologyUnitController::class, 'destroy']
        )->name('pathology.unit.destroy');

        // Pathology Parameters routes
        Route::get(
            'pathology-parameters',
            [PathologyParameterController::class, 'index']
        )->name('pathology.parameter.index');
        Route::post('pathology-parameters', [PathologyParameterController::class, 'store'])->name('pathology.parameter.store');
        Route::get(
            'pathology-parameters/{pathologyParameter}/edit',
            [PathologyParameterController::class, 'edit']
        )->name('pathology.parameter.edit');
        Route::patch(
            'pathology-parameters/{pathologyParameter}',
            [PathologyParameterController::class, 'update']
        )->name('pathology.parameter.update');
        Route::delete(
            'pathology-parameters/{pathologyParameter}',
            [PathologyParameterController::class, 'destroy']
        )->name('pathology.parameter.destroy');

        Route::get('doctor-opd-charges', [DoctorOPDChargeController::class, 'index'])
            ->name('doctor-opd-charges.index')
            ->middleware('modules');
        Route::post('doctor-opd-charges', [DoctorOPDChargeController::class, 'store'])->name('doctor-opd-charges.store');
        Route::get('doctor-opd-charges/create', [DoctorOPDChargeController::class, 'create'])->name('doctor-opd-charges.create');
        Route::delete('doctor-opd-charges/{doctorOPDCharge}', [DoctorOPDChargeController::class, 'destroy'])->name('doctor-opd-charges.destroy');
        Route::patch('doctor-opd-charges/{doctorOPDCharge}', [DoctorOPDChargeController::class, 'update'])->name('doctor-opd-charges.update');
        Route::get('doctor-opd-charges/{doctorOPDCharge}/edit', [DoctorOPDChargeController::class, 'edit'])->name('doctor-opd-charges.edit');

        Route::get('patients', [PatientController::class, 'index'])
            ->name('patients.index')
            ->middleware('modules');
        Route::post('patients', [PatientController::class, 'store'])->name('patients.store');
        Route::get('patients/create', [PatientController::class, 'create'])->name('patients.create');
        Route::delete('patients/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy');
        Route::patch('patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
        Route::get('patients/{patient}/edit', [PatientController::class, 'edit'])->name('patients.edit');
        Route::post('patients/{patient}/active-deactive', [PatientController::class, 'activeDeactiveStatus']);
        Route::get('export-patients', [PatientController::class, 'patientExport'])->name('patient.excel');
        Route::get('patient-duplicates', [PatientController::class, 'getDuplicates'])->name('patients.duplicates');
        Route::post('patients/{patient}/insurances', [PatientInsuranceController::class, 'store'])->name('patient-insurances.store');
        Route::post('patient-insurances/{patientInsurance}', [PatientInsuranceController::class, 'update'])->name('patient-insurances.update');
        Route::delete('patient-insurances/{patientInsurance}', [PatientInsuranceController::class, 'destroy'])->name('patient-insurances.destroy');

        Route::resource('case-handlers', CaseHandlerController::class)->parameters(['case-handlers' => 'caseHandler']);
        Route::get('case-handlers', [CaseHandlerController::class, 'index'])
            ->name('case-handlers.index')
            ->middleware('modules');
        Route::post('case-handlers/{case_id}/active-deactive', [CaseHandlerController::class, 'activeDeactiveStatus']);
        Route::get('export-case-handlers', [CaseHandlerController::class, 'caseHandlerExport'])->name('case.handler.excel');
    });

    Route::middleware('access:Admin|Doctor|Lab Technician|Pharmacist|Case Manager|Accountant|Receptionist')->group(function () {
        Route::prefix('employee')->group(function () {
            Route::get('doctor', [Employee\DoctorController::class, 'index'])->name('doctor');
            Route::get('doctor/{id}', [Employee\DoctorController::class, 'show'])->name('doctor.show');
        });
    });

    Route::middleware('access:Pharmacist')->group(function () {
        Route::prefix('employee')->group(function () {
            Route::get('prescriptions', [Employee\PrescriptionController::class, 'index'])->name('employee.prescriptions');
            Route::get('prescriptions/{id}', [Employee\PrescriptionController::class, 'show'])->name('employee.prescriptions.show');
            Route::get('export-prescription', [Employee\PrescriptionController::class, 'prescriptionExport'])->name('employee.prescriptions.excel');
        });
    });

    // Common route for paystack payment success
    Route::middleware('access:Admin|Lab Technician|Pharmacist|Patient|Doctor|Receptionist|Nurse')->group(function () {
        Route::get('paystack-payment-success', [PurchaseMedicineController::class, 'PaystackPaymentSuccess']);
    });

    Route::middleware('access:Admin|Lab Technician|Pharmacist|Nurse')->group(function () {
        Route::resource('medicines', MedicineController::class)->parameters(['medicines' => 'medicine']);
        Route::get('medicines', [MedicineController::class, 'index'])
            ->name('medicines.index')
            ->middleware('modules');
        Route::post('medicines/{medicine}/toggle-active', [MedicineController::class, 'toggleActive'])->name('medicines.toggle-active');
        Route::get('medicines-show-modal/{medicine}', [MedicineController::class, 'showModal'])->name('medicines.show.modal');
        Route::get('medicines-import', [\App\Http\Controllers\MedicineImportController::class, 'create'])->name('medicines.import');
        Route::post('medicines-import', [\App\Http\Controllers\MedicineImportController::class, 'store'])->name('medicines.import.store');
        Route::post('medicine-purchase/{medicinePurchase}/validate', [PurchaseMedicineController::class, 'approveEntry'])->name('medicine-purchase.validate');
        Route::resource('medicine-purchase', PurchaseMedicineController::class)->parameters(['categories' => 'category']);

        // Medicine purchase stripe payment
        Route::get('medicine-purchase-stripe-success', [PurchaseMedicineController::class, 'stripeSuccess'])->name('medicine.purchase.stripe.success');
        Route::get('medicine-purchase-stripe-fail', [PurchaseMedicineController::class, 'stripeFail'])->name('medicine.purchase.stripe.failed');

        // purchase medicine razorpay payment
        Route::post('medicine-purchase-razorpay-init', [PurchaseMedicineController::class, 'razorPayInit'])->name('purchase.medicine.razorpay.init');
        Route::post('medicine-purchase-razorpay-success', [PurchaseMedicineController::class, 'razorPaySuccess'])->name('purchase.medicine.razorpay.success');
        Route::post('medicine-purchase-razorpay-fail', [PurchaseMedicineController::class, 'razorPayFailed'])->name('purchase.medicine.razorpay.fail');

        // Purchase medicine Paystack Payment
        Route::get('purchase-medicine-paystack-onboard', [PurchaseMedicineController::class, 'paystackPayment'])->name('purchase.medicine.paystack.init');
        // Route::get('paystack-payment-success',[PurchaseMedicineController::class, 'paystackPaymentSuccess'])->name('purchase.medicine.paystack.success');

        // purchase medicine phonepe payment
        Route::post('purchase-medicine-phonepe-payment-success', [PurchaseMedicineController::class, 'phonePePaymentSuccess'])->name('purchase.medicine.phonepe.callback');

        //purchase medicine FlutterWave Payment Route
        Route::get('purchase-medicine-flutterwave-payemnt-success', [PurchaseMedicineController::class, 'flutterwavePaymentSuccess'])->name('purchase.medicine.flutterwave.success');

        Route::get('export-medicine-purchase', [PurchaseMedicineController::class, 'purchaseMedicineExport'])->name('purchase-medicine.excel');
        Route::get('get-medicine/{medicine}', [PurchaseMedicineController::class, 'getMedicine'])->name('get-medicine');
        Route::get('used-medicine', [PurchaseMedicineController::class, 'usedMedicine'])->name('used-medicine.index');
        Route::get('medicine-bills/price-mode', [MedicineBillController::class, 'priceMode'])->name('medicine-bills.price-mode');
        Route::resource('medicine-bills', MedicineBillController::class);

        // medicine bill stripe payment
        Route::get('stripe-success', [MedicineBillController::class, 'stripeSuccess'])->name('medicine.bill.stripe.success');
        Route::get('stripe-fail', [MedicineBillController::class, 'stripeFailed'])->name('medicine.bill.stripe.failed');

        // medicine bill razorpay payment
        Route::post('razorpay-payment', [MedicineBillController::class, 'razorPayPayment'])->name('medicine.bill.razorpay.init');
        Route::post('medicine-bill-razorpay-success', [MedicineBillController::class, 'razorPayPaymentSuccess'])->name('medicine.bill.razorpay.success');
        Route::post('medicine-bill-razorpay-failed', [MedicineBillController::class, 'razorPayPaymentFailed'])->name('medicine.bill.razorpay.failed');

        // medicine bill phonepe payment
        Route::post('medicine-bill-phonepe-payment-success', [MedicineBillController::class, 'phonePePaymentSuccess'])->name('medicine.bill.phonepe.callback');

        // medicine bill medicine Paystack Payment
        Route::get('medicine-bill-paystack-onboard', [MedicineBillController::class, 'paystackPayment'])->name('medicine.bill.paystack.init');
        // Route::get('medicine-bill-paystack-payment-success',[MedicineBillController::class, 'paystackPaymentSuccess'])->name('medicine.bill.paystack.success');

        // medicine bill medicine flutterwave Payment
        Route::get('medicine-bill-flutterwave-payemnt-success', [MedicineBillController::class, 'flutterwavePaymentSuccess'])->name('medicine.bill.flutterwave.success');

        Route::post('medicine-bills/store-patient', [MedicineBillController::class, 'storePatient'])->name('store.patient');
        Route::get('medicine-bills-pdf/{id}', [MedicineBillController::class, 'convertToPDF'])->name('medicine.bill.pdf');
        Route::get('medicines-uses-check/{medicine}', [MedicineController::class, 'checkUseOfMedicine'])->name('check.use.medicine');
        Route::get('get-medicine-category/{category}', [MedicineBillController::class, 'getMedicineCategory'])->name('get-medicine-category');
        Route::post('medicine-bills/{medicineBill}/dispense', [MedicineBillController::class, 'dispense'])->name('medicine-bills.dispense');
        Route::get('stock', [\App\Http\Controllers\StockController::class, 'index'])->name('stock.index')->middleware('modules');
        Route::post('stock/opening', [\App\Http\Controllers\StockController::class, 'storeOpening'])->name('stock.opening.store');
        Route::get('stock/{medicine}/movements', [\App\Http\Controllers\StockController::class, 'movements'])->name('stock.movements');
        Route::get('stock/{medicine}/card', [\App\Http\Controllers\StockController::class, 'card'])->name('stock.card');
        Route::get('stock/items/{item}/movements', [\App\Http\Controllers\StockController::class, 'itemMovements'])->name('stock.items.movements');
        Route::get('stock-reports', [\App\Http\Controllers\StockReportController::class, 'index'])->name('stock-reports.index')->middleware('xlsx')->middleware('modules');
        Route::get('stock-reports/export', [\App\Http\Controllers\StockReportController::class, 'exportReport'])->name('stock-reports.export');
        Route::get('stock-orders', [\App\Http\Controllers\PurchaseOrderController::class, 'index'])->name('purchase-orders.index')->middleware('modules');
        Route::get('stock-orders/create', [\App\Http\Controllers\PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
        Route::post('stock-orders', [\App\Http\Controllers\PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
        Route::get('stock-orders/reorder', [\App\Http\Controllers\PurchaseOrderController::class, 'reorder'])->name('purchase-orders.reorder');
        Route::get('stock-orders/levels', [\App\Http\Controllers\PurchaseOrderController::class, 'levels'])->name('purchase-orders.levels');
        Route::post('stock-orders/levels', [\App\Http\Controllers\PurchaseOrderController::class, 'updateLevels'])->name('purchase-orders.levels.update');
        Route::get('stock-orders/{purchaseOrder}', [\App\Http\Controllers\PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
        Route::post('stock-orders/{purchaseOrder}/receive', [\App\Http\Controllers\PurchaseOrderController::class, 'storeReceipt'])->name('purchase-orders.receive');
        Route::post('stock-orders/{purchaseOrder}/close', [\App\Http\Controllers\PurchaseOrderController::class, 'close'])->name('purchase-orders.close');
        Route::post('stock-orders/{purchaseOrder}/cancel', [\App\Http\Controllers\PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
        Route::get('stock-counts', [\App\Http\Controllers\StockCountController::class, 'index'])->name('stock-counts.index')->middleware('modules');
        Route::post('stock-counts', [\App\Http\Controllers\StockCountController::class, 'store'])->name('stock-counts.store');
        Route::get('stock-counts/{stockCount}', [\App\Http\Controllers\StockCountController::class, 'show'])->name('stock-counts.show');
        Route::get('stock-counts/{stockCount}/sheet', [\App\Http\Controllers\StockCountController::class, 'sheet'])->name('stock-counts.sheet');
        Route::post('stock-counts/{stockCount}', [\App\Http\Controllers\StockCountController::class, 'update'])->name('stock-counts.update');
        Route::post('stock-counts/{stockCount}/approve', [\App\Http\Controllers\StockCountController::class, 'approveCount'])->name('stock-counts.approve');
        Route::post('stock-counts/{stockCount}/cancel', [\App\Http\Controllers\StockCountController::class, 'cancel'])->name('stock-counts.cancel');
        Route::get('stock-transfers', [\App\Http\Controllers\StockTransferController::class, 'index'])->name('stock-transfers.index')->middleware('modules');
        Route::get('stock-ddg', [\App\Http\Controllers\DepartmentStoreController::class, 'index'])->name('stock-ddg.index')->middleware('xlsx');
        Route::get('stock-transfers/create', [\App\Http\Controllers\StockTransferController::class, 'create'])->name('stock-transfers.create');
        Route::get('stock-transfers/available', [\App\Http\Controllers\StockTransferController::class, 'available'])->name('stock-transfers.available');
        Route::post('stock-transfers', [\App\Http\Controllers\StockTransferController::class, 'store'])->name('stock-transfers.store');
        Route::get('stock-transfers/{stockTransfer}', [\App\Http\Controllers\StockTransferController::class, 'show'])->name('stock-transfers.show');
        Route::post('stock-transfers/{stockTransfer}/approve', [\App\Http\Controllers\StockTransferController::class, 'approveTransfer'])->name('stock-transfers.approve');
        Route::post('stock-transfers/{stockTransfer}/send', [\App\Http\Controllers\StockTransferController::class, 'send'])->name('stock-transfers.send');
        Route::post('stock-transfers/{stockTransfer}/receive', [\App\Http\Controllers\StockTransferController::class, 'receive'])->name('stock-transfers.receive');
        Route::post('stock-transfers/{stockTransfer}/cancel', [\App\Http\Controllers\StockTransferController::class, 'cancel'])->name('stock-transfers.cancel');
        Route::get('stock-kits', [\App\Http\Controllers\StockKitController::class, 'index'])->name('stock-kits.index');
        Route::post('stock-kits', [\App\Http\Controllers\StockKitController::class, 'store'])->name('stock-kits.store');
        Route::put('stock-kits/{stockKit}', [\App\Http\Controllers\StockKitController::class, 'update'])->name('stock-kits.update');
        Route::delete('stock-kits/{stockKit}', [\App\Http\Controllers\StockKitController::class, 'destroy'])->name('stock-kits.destroy');
    });
    Route::middleware('access:Admin|Accountant')->group(function () {
        Route::get('accounting/entries', [\App\Http\Controllers\JournalEntryController::class, 'index'])->name('accounting.entries.index')->middleware('xlsx')->middleware('modules');
        Route::get('accounting/entries/create', [\App\Http\Controllers\JournalEntryController::class, 'create'])->name('accounting.entries.create');
        Route::post('accounting/entries', [\App\Http\Controllers\JournalEntryController::class, 'store'])->name('accounting.entries.store');
        Route::get('accounting/entries/{journalEntry}', [\App\Http\Controllers\JournalEntryController::class, 'show'])->name('accounting.entries.show');
        Route::post('accounting/entries/{journalEntry}/reverse', [\App\Http\Controllers\JournalEntryController::class, 'storeReversal'])->name('accounting.entries.reverse');
        Route::get('accounting/posting', [\App\Http\Controllers\PostingController::class, 'index'])->name('accounting.posting');
        Route::post('accounting/posting/rules', [\App\Http\Controllers\PostingController::class, 'updateRules'])->name('accounting.posting.update');
        Route::post('accounting/posting/generate', [\App\Http\Controllers\PostingController::class, 'storeGeneration'])->name('accounting.posting.generate');
        Route::get('accounting/setup', [\App\Http\Controllers\AccountingSetupController::class, 'index'])->name('accounting.setup');
        Route::post('accounting/accounts', [\App\Http\Controllers\AccountingSetupController::class, 'updateAccounts'])->name('accounting.accounts.update');
        Route::post('accounting/years', [\App\Http\Controllers\AccountingSetupController::class, 'updateYears'])->name('accounting.years.update');
        Route::post('accounting/journals', [\App\Http\Controllers\AccountingSetupController::class, 'updateJournals'])->name('accounting.journals.update');
        Route::get('accounting/ledger', [\App\Http\Controllers\AccountingReportController::class, 'ledger'])->name('accounting.ledger')->middleware('xlsx');
        Route::get('accounting/profit-loss', [\App\Http\Controllers\AccountingReportController::class, 'profitLoss'])->name('accounting.profit-loss')->middleware('xlsx');
        Route::get('accounting/balance-sheet', [\App\Http\Controllers\AccountingReportController::class, 'balanceSheet'])->name('accounting.balance-sheet')->middleware('xlsx');
        Route::get('accounting/cash-book', [\App\Http\Controllers\AccountingReportController::class, 'cashBook'])->name('accounting.cash-book')->middleware('xlsx');
        Route::get('accounting/turnover', [\App\Http\Controllers\AccountingReportController::class, 'turnover'])->name('accounting.turnover')->middleware('xlsx');
        Route::get('accounting/export', [\App\Http\Controllers\AccountingExportController::class, 'index'])->name('accounting.export');
        Route::get('accounting/export/download', [\App\Http\Controllers\AccountingExportController::class, 'exportEntries'])->name('accounting.export.download');
        Route::post('accounting/export/settings', [\App\Http\Controllers\AccountingExportController::class, 'updateSettings'])->name('accounting.export.settings');
        Route::get('accounting/trial-balance', [\App\Http\Controllers\AccountingReportController::class, 'trialBalance'])->name('accounting.trial-balance')->middleware('xlsx');
        Route::get('third-party/claims', [\App\Http\Controllers\ClaimController::class, 'index'])->name('claims.index')->middleware('xlsx')->middleware('modules');
        Route::get('third-party/claims/create', [\App\Http\Controllers\ClaimController::class, 'create'])->name('claims.create');
        Route::post('third-party/claims', [\App\Http\Controllers\ClaimController::class, 'store'])->name('claims.store');
        Route::post('third-party/claims/settings', [\App\Http\Controllers\ClaimController::class, 'updateSettings'])->name('claims.settings');
        Route::get('third-party/claims-recap', [\App\Http\Controllers\ClaimController::class, 'recap'])->name('claims.recap');
        Route::get('third-party/claims/{claimInvoice}', [\App\Http\Controllers\ClaimController::class, 'show'])->name('claims.show');
        Route::get('third-party/claims/{claimInvoice}/print/{kind}', [\App\Http\Controllers\ClaimController::class, 'print'])->name('claims.print');
        Route::get('third-party/doctor-fees', [\App\Http\Controllers\DoctorFeeController::class, 'index'])->name('doctor-fees.index')->middleware('xlsx')->middleware('modules');
        Route::post('third-party/doctor-fees', [\App\Http\Controllers\DoctorFeeController::class, 'store'])->name('doctor-fees.store');
        Route::get('third-party/doctor-fees/plans', [\App\Http\Controllers\DoctorFeeController::class, 'plans'])->name('doctor-fees.plans');
        Route::post('third-party/doctor-fees/plans', [\App\Http\Controllers\DoctorFeeController::class, 'updatePlans'])->name('doctor-fees.plans.update');
        Route::get('third-party/doctor-fees/{doctorStatement}', [\App\Http\Controllers\DoctorFeeController::class, 'show'])->name('doctor-fees.show');
        Route::get('third-party/doctor-fees/{doctorStatement}/export', [\App\Http\Controllers\DoctorFeeController::class, 'exportStatement'])->name('doctor-fees.export');
        Route::post('third-party/doctor-fees/{doctorStatement}/recompute', [\App\Http\Controllers\DoctorFeeController::class, 'updateStatement'])->name('doctor-fees.update');
        Route::post('third-party/doctor-fees/{doctorStatement}/validate', [\App\Http\Controllers\DoctorFeeController::class, 'approveStatement'])->name('doctor-fees.approve');
        Route::post('third-party/doctor-fees/{doctorStatement}/pay', [\App\Http\Controllers\DoctorFeeController::class, 'storePayment'])->name('doctor-fees.pay');
        Route::post('third-party/doctor-fees/{doctorStatement}/cancel', [\App\Http\Controllers\DoctorFeeController::class, 'cancel'])->name('doctor-fees.cancel');
        Route::get('third-party/referrers', [\App\Http\Controllers\ReferrerCommissionController::class, 'index'])->name('referrer-commissions.index')->middleware('modules');
        Route::get('third-party/referrers/export', [\App\Http\Controllers\ReferrerCommissionController::class, 'exportReport'])->name('referrer-commissions.export');
        Route::post('third-party/referrers/rates', [\App\Http\Controllers\ReferrerCommissionController::class, 'updateRates'])->name('referrer-commissions.rates');
        Route::post('third-party/referrers/pay', [\App\Http\Controllers\ReferrerCommissionController::class, 'storePayout'])->name('referrer-commissions.pay');
        Route::get('third-party/ageing', [\App\Http\Controllers\ClaimSettlementController::class, 'ageing'])->name('claims.ageing')->middleware('xlsx');
        Route::post('third-party/ageing', [\App\Http\Controllers\ClaimSettlementController::class, 'updateAgeing'])->name('claims.ageing.update');
        Route::get('third-party/statement', [\App\Http\Controllers\ClaimSettlementController::class, 'statement'])->name('claims.statement')->middleware('xlsx');
        Route::post('third-party/claims/{claimInvoice}/settle', [\App\Http\Controllers\ClaimSettlementController::class, 'storeSettlement'])->name('claims.settle');
        Route::post('third-party/claim-lines/{claimLine}/{action}', [\App\Http\Controllers\ClaimSettlementController::class, 'updateLine'])->name('claims.lines.update');
        Route::post('third-party/claims/{claimInvoice}/cancel', [\App\Http\Controllers\ClaimController::class, 'cancel'])->name('claims.cancel');
    });
    Route::middleware('access:Admin|Pharmacist')->group(function () {
        Route::get('suppliers', [\App\Http\Controllers\SupplierController::class, 'index'])->name('suppliers.index')->middleware('modules');
        Route::post('suppliers', [\App\Http\Controllers\SupplierController::class, 'update'])->name('suppliers.update');
    });
    Route::middleware('access:Admin|Lab Technician|Pharmacist|Nurse')->group(function () {
        Route::resource('categories', CategoryController::class)->parameters(['categories' => 'category']);
        Route::get('categories', [CategoryController::class, 'index'])
            ->name('categories.index')
            ->middleware('modules');
        Route::post('categories/{category_id}/active-deactive', [CategoryController::class, 'activeDeActiveCategory'])->name('active.deactive');

        Route::get('brands', [BrandController::class, 'index'])
            ->name('brands.index')
            ->middleware('modules');
        Route::post('brands', [BrandController::class, 'store'])->name('brands.store');
        Route::get('brands/create', [BrandController::class, 'create'])->name('brands.create');
        Route::delete('brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
        Route::patch('brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
        Route::get('brands/{brand}/edit', [BrandController::class, 'edit'])->name('brands.edit');
        Route::get('brands/{brand}', [BrandController::class, 'show'])->name('brands.show');
    });

    Route::middleware('access:Admin|Doctor|Case Manager|Patient|Receptionist')->group(function () {
        Route::get('patient-admissions', [PatientAdmissionController::class, 'index'])
            ->name('patient-admissions.index')
            ->middleware('modules');
        Route::get('insurances/{insurance}', [InsuranceController::class, 'show'])->where('insurance', '[0-9]+');
        Route::get('packages/{package}', [PackageController::class, 'show'])->where('package', '[0-9]+');
    });

    Route::middleware('access:Admin|Patient')->group(function () {
        Route::prefix('employee')->group(function () {
            Route::get('patient-admissions', [Employee\PatientAdmissionController::class, 'index'])->name('patient-admissions');
            Route::get('patient-admissions/{patient_admission}', [Employee\PatientAdmissionController::class, 'show'])
                ->name('patient.patient-admissions.show')
                ->where('patient_admission', '[0-9]+');
            Route::get('invoices', [Employee\InvoiceController::class, 'index'])->name('invoices');
            Route::get('invoices/{invoice}', [Employee\InvoiceController::class, 'show'])
                ->name('patient.invoices.show')
                ->where('invoice', '[0-9]+');
            Route::get('invoices/{invoice}/pdf', [Employee\InvoiceController::class, 'convertToPdf'])->where('invoice', '[0-9]+');
            Route::get('bills', [Employee\BillController::class, 'index'])
                ->name('employee.bills.index')
                ->middleware('modules');
            Route::get('bills/{bill}', [Employee\BillController::class, 'show'])
                ->name('employee.bills.show')
                ->where('bill', '[0-9]+');
            Route::get('bills/{bill}/pdf', [Employee\BillController::class, 'convertToPdf'])->where('bill', '[0-9]+');
        });
    });

    Route::middleware('access:Admin|Doctor|Case Manager|Receptionist')->group(function () {
        Route::get('patient-admissions/{patient_admission}', [PatientAdmissionController::class, 'show'])
            ->name('patient-admissions.shosw')
            ->where('patient_admission', '[0-9]+');
        Route::get('patient-admissions-show/{patient_admission}', [PatientAdmissionController::class, 'showModal'])
            ->name('patient-admissions.show.modal')
            ->where('patient_admission', '[0-9]+');
        Route::post('patient-admissions', [PatientAdmissionController::class, 'store'])->name('patient-admissions.store');
        Route::get('patient-admissions/create', [PatientAdmissionController::class, 'create'])->name('patient-admissions.create');
        Route::delete('patient-admissions/{patient_admission}', [PatientAdmissionController::class, 'destroy'])->name('patient-admissions.destroy');
        Route::patch('patient-admissions/{patient_admission}', [PatientAdmissionController::class, 'update'])->name('patient-admissions.update');
        Route::get('patient-admissions/{patient_admission}/edit', [PatientAdmissionController::class, 'edit'])->name('patient-admissions.edit');
        Route::post('patient-admissions/{id}/active-deactive', [PatientAdmissionController::class, 'activeDeactiveStatus']);
    });

    Route::middleware('access:Admin|Doctor|Nurse|Pharmacist')->group(function () {
        // Route for Prescription
        Route::resource('prescriptions', PrescriptionController::class);
        Route::get('prescriptions', [PrescriptionController::class, 'index'])
            ->name('prescriptions.index')
            ->middleware('modules');
        Route::get('prescriptions/{id}/view', [PrescriptionController::class, 'prescriptionsView']);
        Route::get('prescription-pdf/{id}', [PrescriptionController::class, 'convertToPDF'])->name('prescriptions.pdf');
        Route::post('prescription-medicine', [PrescriptionController::class, 'prescreptionMedicineStore'])->name('prescription.medicine.store');
        Route::get('prescriptions-show-modal/{id}', [PrescriptionController::class, 'showModal'])->name('prescriptions.show.modal');
        Route::post('prescriptions/{prescription}/active-deactive', [PrescriptionController::class, 'activeDeactiveStatus']);
        Route::get('prescriptions/available-medicine/{medicine}', [PrescriptionController::class, 'getAvailableMedicineQuantity'])->name('prescription.medicine.quantity');
        Route::post('open-ai-prompt', [PrescriptionController::class, 'openAiPrompt'])->name('prescription.open-ai-prompt');
    });

    Route::middleware('access:Admin|Doctor|Nurse|Patient')->group(function () {
        Route::resource('death-reports', DeathReportController::class)->parameters(['death-reports' => 'deathReport']);
        Route::get('death-reports', [DeathReportController::class, 'index'])
            ->name('death-reports.index')
            ->middleware('modules');

        Route::resource('birth-reports', BirthReportController::class)->parameters(['birth-reports' => 'birthReport']);
        Route::get('birth-reports', [BirthReportController::class, 'index'])
            ->name('birth-reports.index')
            ->middleware('modules');

        Route::resource('operation-reports', OperationReportController::class)->parameters(['operation-reports' => 'operationReport']);
        Route::get('operation-reports', [OperationReportController::class, 'index'])
            ->name('operation-reports.index')
            ->middleware('modules');

        Route::resource('investigation-reports', InvestigationReportController::class)->parameters(['investigation-reports' => 'investigationReport']);
        Route::get('investigation-reports', [InvestigationReportController::class, 'index'])
            ->name('investigation-reports.index')
            ->middleware('modules');
    });

    Route::middleware('access:Admin|Doctor')->group(function () {
        Route::resource('document-types', DocumentTypeController::class)->parameters(['document-types' => 'documentType']);
        Route::get('document-types', [DocumentTypeController::class, 'index'])
            ->name('document-types.index')
            ->middleware('modules');

        Route::resource('schedules', ScheduleController::class)->parameters(['schedules' => 'schedule']);
        Route::get('schedules', [ScheduleController::class, 'index'])
            ->name('schedules.index')
            ->middleware('modules');

        //Route for holidays
        Route::resource('holidays', DoctorHolidayController::class);

        //Route for doctor lunch break
        Route::resource('breaks', LunchBreakController::class);

        //Route for Vaccinations
        Route::resource('vaccinations', VaccinationController::class)->middleware('modules');

        //Route for Vaccinated Patients
        Route::get('vaccinations', [VaccinationController::class, 'index'])
            ->name('vaccinations.index')
            ->middleware('modules');
        Route::post('vaccinations', [VaccinationController::class, 'store'])->name('vaccinations.store');
        Route::get('vaccinations/create', [VaccinationController::class, 'create'])->name('vaccinations.create');
        Route::get('vaccinations/{vaccination}', [VaccinationController::class, 'show'])->name('vaccinations.show');
        Route::delete('vaccinations/{vaccination}', [VaccinationController::class, 'destroy'])->name('vaccinations.destroy');
        Route::post('vaccinations/{vaccination}/update', [VaccinationController::class, 'update'])->name('vaccination.update');
        Route::get('vaccinations/{vaccination}/edit', [VaccinationController::class, 'edit'])->name('vaccinations.edit');
        Route::get('export-vaccinations', [VaccinationController::class, 'vaccinationsExport'])->name('vaccinations.excel');

        //Route for Vaccinated Patients
        Route::get('vaccinated-patients', [VaccinatedPatientController::class, 'index'])
            ->name('vaccinated-patients.index')
            ->middleware('modules');
        Route::post('vaccinated-patients', [VaccinatedPatientController::class, 'store'])->name('vaccinated-patients.store');
        Route::get('vaccinated-patients/create', [VaccinatedPatientController::class, 'create'])->name('vaccinated-patients.create');
        Route::get('vaccinated-patients/{vaccinatedPatient}', [VaccinatedPatientController::class, 'show'])->name('vaccinated-patients.show');
        Route::delete('vaccinated-patients/{vaccinatedPatient}', [VaccinatedPatientController::class, 'destroy'])->name('vaccinated-patients.destroy');
        Route::post('vaccinated-patients/{vaccinatedPatient}/update', [VaccinatedPatientController::class, 'update'])->name('vaccinated-patients.update');
        Route::get('vaccinated-patients/{vaccinatedPatient}/edit', [VaccinatedPatientController::class, 'edit'])->name('vaccinated-patients.edit');
        Route::get('export-vaccinated-patients', [VaccinatedPatientController::class, 'vaccinatedPatientExport'])->name('vaccinated-patients.excel');
    });

    Route::middleware('access:Admin|Accountant|Doctor|Nurse|Receptionist|Lab Technician|Pharmacist|Case Manager')->group(function () {
        Route::get('employee-payrolls/{employeePayroll}', [EmployeePayrollController::class, 'show'])->where('employeePayroll', '[0-9]+');
        Route::get('employee-payrolls-show/{employeePayroll}', [EmployeePayrollController::class, 'showModal'])
            ->where('employeePayroll', '[0-9]+')
            ->name('employee-payrolls.show.modal');
    });

    Route::middleware('access:Admin|Accountant|Receptionist')->group(function () {
        Route::get('admission-control', [\App\Http\Controllers\AdmissionControlController::class, 'index'])->name('admission-control.index');
        Route::post('admission-control/{type}/{id}', [\App\Http\Controllers\AdmissionControlController::class, 'update'])->name('admission-control.update')->where('id', '[0-9]+');
        //services routes
        Route::resource('services', ServiceController::class)->parameters(['services' => 'service']);
        Route::get('services', [ServiceController::class, 'index'])
            ->name('services.index')
            ->middleware('modules');
        Route::post('services/{service_id}/active-deactive', [ServiceController::class, 'activeDeActiveService']);
    });

    Route::middleware('access:Admin|Patient')->group(function () {
        Route::resource('manual-billing-payments', ManualBillPaymentController::class);
        Route::get('stripe-payment-success', [ManualBillPaymentController::class, 'paymentSuccess'])->name('stripe.payment.success');
        Route::post('razorpay-onboard', [ManualBillPaymentController::class, 'onBoard'])->name('razorpay.init');
        Route::post('razorpay-payment-success', [ManualBillPaymentController::class, 'razorpayPaymentSuccess'])->name('razorpay.success');

        //FlutterWave Payment route
        Route::get('flutterwave-payemnt-success', [ManualBillPaymentController::class, 'flutterwavePaymentSuccess'])->name('flutterwave.success');
        //PhonePe & paystack callBack Route
        Route::post('bill-phonepe-payment-success', [ManualBillPaymentController::class, 'billPhonePePaymentSuccess'])->name('billing.phonepe.callback');
        Route::get('manual-paystack-onboard', [ManualBillPaymentController::class, 'ManualPaystackOnBoard'])->name('manual.paystack.init');
        Route::get('manual-paystack-success', [ManualBillPaymentController::class, 'ManualPaystackSuccess'])->name('manual.paystack.success');
    });

    Route::middleware('access:Admin|Accountant')->group(function () {
        // Cash registers, users per register and receipt settings
        Route::get('cash-counters', [CashCounterController::class, 'index'])->name('cash-counters.index')->middleware('modules');
        Route::post('cash-counters', [CashCounterController::class, 'update'])->name('cash-counters.update');
        // Price lists, surcharge periods and the tariff grid (Hospital Charges)
        Route::get('price-lists', [PriceListController::class, 'index'])->name('price-lists.index')->middleware('modules');
        Route::post('price-lists', [PriceListController::class, 'update'])->name('price-lists.update');
        Route::post('price-periods', [PriceListController::class, 'updatePeriods'])->name('price-lists.periods.update');
        Route::post('consultation-rates', [PriceListController::class, 'updateRates'])->name('price-lists.rates.update');
        Route::get('tariffs', [PriceListController::class, 'tariff'])->name('price-lists.tariff');
        Route::post('tariffs', [PriceListController::class, 'updateTariff'])->name('price-lists.tariff.update');
        Route::get('tariffs/import', [PriceListController::class, 'importForm'])->name('price-lists.import');
        Route::post('tariffs/import/preview', [PriceListController::class, 'importPreview'])->name('price-lists.import.preview');
        Route::post('tariffs/import', [PriceListController::class, 'importApply'])->name('price-lists.import.apply');
        Route::resource('accounts', AccountController::class)->parameters(['accounts' => 'account']);
        Route::get('accounts', [AccountController::class, 'index'])
            ->name('accounts.index')
            ->middleware('modules');
        Route::post('accounts/{account}/active-deactive', [AccountController::class, 'activeDeactiveAccount']);

        Route::get('employee-payrolls', [EmployeePayrollController::class, 'index'])
            ->name('employee-payrolls.index')
            ->middleware('modules');
        Route::post('employee-payrolls', [EmployeePayrollController::class, 'store'])->name('employee-payrolls.store');
        Route::get('employee-payrolls/create', [EmployeePayrollController::class, 'create'])->name('employee-payrolls.create');
        Route::delete('employee-payrolls/{employeePayroll}', [EmployeePayrollController::class, 'destroy'])->name('employee-payrolls.destroy');
        Route::patch('employee-payrolls/{employeePayroll}', [EmployeePayrollController::class, 'update'])->name('employee-payrolls.update');
        Route::get('employee-payrolls/{employeePayroll}/edit', [EmployeePayrollController::class, 'edit'])->name('employee-payrolls.edit');

        Route::resource('invoices', InvoiceController::class)->parameters(['invoices' => 'invoice']);
        Route::get('invoices', [InvoiceController::class, 'index'])
            ->name('invoices.index')
            ->middleware('modules');
        Route::post('invoices/{invoice}', [InvoiceController::class, 'update']);
        Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'convertToPdf'])->name('invoices.pdf');
        Route::post('invoices/{invoice}/convert', [InvoiceController::class, 'storeFromProforma'])->name('invoices.convert');

        Route::resource('payments', PaymentController::class);
        Route::get('payments-show-modal/{payment}', [PaymentController::class, 'showModal'])->name('payments.show.modal');
        Route::get('payments', [PaymentController::class, 'index'])
            ->name('payments.index')
            ->middleware('modules');
        Route::get('export-payments', [PaymentController::class, 'paymentExport'])->name('payments.excel');

        // Route for Payment Reports
        Route::get('payment-reports', [PaymentReportController::class, 'index'])
            ->name('payment.reports')
            ->middleware('modules');

        //Expense Rout
        Route::get('expenses', [ExpenseController::class, 'index'])
            ->name('expenses.index')
            ->middleware('modules');
        Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::get('expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::get('expenses/{expense}', [ExpenseController::class, 'show'])->name('expenses.show');
        Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::post('expenses/{expense}/update', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::get('expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');

        //incomes Rout
        Route::get('incomes', [IncomeController::class, 'index'])
            ->name('incomes.index')
            ->middleware('modules');
        Route::post('incomes', [IncomeController::class, 'store'])->name('incomes.store');
        Route::get('incomes/create', [IncomeController::class, 'create'])->name('incomes.create');
        Route::get('incomes/{income}', [IncomeController::class, 'show'])->name('incomes.show');
        Route::delete('incomes/{income}', [IncomeController::class, 'destroy'])->name('incomes.destroy');
        Route::post('incomes/{income}/update', [IncomeController::class, 'update'])->name('incomes.update');
        Route::get('incomes/{income}/edit', [IncomeController::class, 'edit'])->name('incomes.edit');
    });

    Route::middleware('access:Admin|Accountant|Receptionist')->group(function () {
        //Bill Route
        Route::resource('bills', BillController::class);
        Route::get('bills', [BillController::class, 'index'])
            ->name('bills.index')
            ->middleware('modules');
        Route::post('bills/{bill}', [BillController::class, 'update']);
        Route::get('bills/{bill}/pdf', [BillController::class, 'convertToPdf'])->name('bills.pdf');
        Route::get('patient-admission-details', [BillController::class, 'getPatientAdmissionDetails'])->name('patient.admission.details');
    });

    Route::middleware('access:Admin|Nurse')->group(function () {
        Route::get('beds', [BedController::class, 'index'])
            ->name('beds.index')
            ->middleware('modules');
        Route::post('beds', [BedController::class, 'store'])->name('beds.store');
        Route::get('beds/create', [BedController::class, 'create'])->name('beds.create');
        Route::delete('beds/{bed}', [BedController::class, 'destroy'])->name('beds.destroy');
        Route::patch('beds/{bed}', [BedController::class, 'update'])->name('beds.update');
        Route::get('beds/{bed}/edit', [BedController::class, 'edit'])->name('beds.edit');
        Route::post('beds/{bed_id}/active-deactive', [BedController::class, 'activeDeActiveStatus']);
        Route::get('/bulk-beds', [BedController::class, 'createBulkBeds'])->name('create.bulk.beds');
        Route::post('/bulk-beds-store', [BedController::class, 'storeBulkBeds'])->name('store.bulk.beds');

        Route::resource('bed-types', BedTypeController::class)->parameters(['bed-types' => 'bedType']);
        Route::get('bed-types', [BedTypeController::class, 'index'])
            ->name('bed-types.index')
            ->middleware('modules');
    });

    Route::middleware('access:Admin|Nurse|Receptionist|Doctor|Case Manager')->group(function () {
        Route::get('patient-cases/{patient_case}', [PatientCaseController::class, 'show'])
            ->where('patient_case', '[0-9]+')
            ->name('patient_case_show');
        Route::get('patient-cases-show-modal/{patient_case}', [PatientCaseController::class, 'showModal'])
            ->where('patient_case', '[0-9]+')
            ->name('patient_case.show.modal');
    });

    Route::middleware('access:Admin|Receptionist|Case Manager')->group(function () {
        Route::resource('notice-boards', NoticeBoardController::class)->parameters(['notice-boards' => 'noticeBoard']);
        Route::get('notice-boards', [NoticeBoardController::class, 'index'])
            ->name('noticeboard')
            ->middleware('modules');
    });

    Route::middleware('access:Admin|Receptionist|Case Manager')->group(function () {
        Route::resource('ambulances', AmbulanceController::class)->parameters(['ambulances' => 'ambulance']);
        Route::get('ambulances', [AmbulanceController::class, 'index'])
            ->name('ambulances.index')
            ->middleware('modules');
        Route::post('ambulances/{ambulance_id}/active-deactive', [AmbulanceController::class, 'isAvailableAmbulance']);

        // Routes for Mail
        Route::get('mail', [MailController::class, 'index'])
            ->name('mail')
            ->middleware('modules');
        Route::post('send-mail', [MailController::class, 'store'])->name('mail.send');

        Route::resource('ambulance-calls', AmbulanceCallController::class);
        Route::get('ambulance-calls', [AmbulanceCallController::class, 'index'])
            ->name('ambulance-calls.index')
            ->middleware('modules');
        Route::get('driver-name', [AmbulanceCallController::class, 'getDriverName'])->name('driver.name');

        Route::get('export-ambulances', [AmbulanceController::class, 'ambulanceExport'])->name('ambulance.excel');
    });

    Route::middleware('access:Admin|Receptionist|Case Manager|Doctor|Accountant|Pharmacist')->group(function () {
        //Sms Rout
        Route::get('sms', [SmsController::class, 'index'])
            ->name('sms.index')
            ->middleware('modules');
        Route::post('sms', [SmsController::class, 'store'])->name('sms.store');
        Route::get('sms/{sms}', [SmsController::class, 'show'])->name('sms.show');
        Route::get('sms-show-modal/{sms}', [SmsController::class, 'showModal'])->name('sms.show.modal');
        Route::delete('sms/{sms}', [SmsController::class, 'destroy'])->name('sms.destroy');
        Route::get('sms-users-lists', [SmsController::class, 'getUsersList'])->name('sms.users.lists');
    });

    Route::middleware('access:Admin|Receptionist|Lab Technician|Pharmacist')->group(function () {
        // radiology test routes
        Route::get('radiology-tests', [RadiologyTestController::class, 'index'])
            ->name('radiology.test.index')
            ->middleware('modules');
        Route::get('radiology-tests/create', [RadiologyTestController::class, 'create'])->name('radiology.test.create');
        Route::post('radiology-tests', [RadiologyTestController::class, 'store'])->name('radiology.test.store');
        Route::get('radiology-tests/{radiologyTest}', [RadiologyTestController::class, 'show'])->name('radiology.test.show');
        Route::get('radiology-tests-show-modal/{radiologyTest}', [RadiologyTestController::class, 'showModal'])->name('radiology.test.show.modal');
        Route::get('radiology-tests/{radiologyTest}/edit', [RadiologyTestController::class, 'edit'])->name('radiology.test.edit');
        Route::patch('radiology-tests/{radiologyTest}', [RadiologyTestController::class, 'update'])->name('radiology.test.update');
        Route::delete('radiology-tests/{radiologyTest}', [RadiologyTestController::class, 'destroy'])->name('radiology.test.destroy');
        Route::get('radiology-tests/get-standard-charge/{id}', [RadiologyTestController::class, 'getStandardCharge'])->name('radiology.test.charge.code');
        Route::get('radiology-tests/get-charge-code/{id}', [RadiologyTestController::class, 'getChargeCode'])->name('radiology.test.charge')->withoutMiddleware('check_menu_access');

        // pathology test routes
        Route::get('pathology-tests', [PathologyTestController::class, 'index'])
            ->name('pathology.test.index')
            ->middleware('modules');
        Route::get('pathology-tests/create', [PathologyTestController::class, 'create'])->name('pathology.test.create');
        Route::post('pathology-tests', [PathologyTestController::class, 'store'])->name('pathology.test.store');
        Route::get('pathology-tests/{pathologyTest}', [PathologyTestController::class, 'show'])->name('pathology.test.show');
        Route::get('pathology-tests-show-modal/{pathologyTest}', [PathologyTestController::class, 'showModal'])->name('pathology.test.show.modal');
        Route::get('pathology-tests/{pathologyTest}/edit', [PathologyTestController::class, 'edit'])->name('pathology.test.edit');
        Route::patch('pathology-tests/{pathologyTest}', [PathologyTestController::class, 'update'])->name('pathology.test.update');
        Route::delete('pathology-tests/{pathologyTest}', [PathologyTestController::class, 'destroy'])->name('pathology.test.destroy');
        Route::get('pathology-tests/get-standard-charge/{id}', [PathologyTestController::class, 'getStandardCharge'])->name('pathology.test.standard.charge');
        Route::get('pathology-tests/get-pathology-parameter/{id}', [PathologyTestController::class, 'getPathologyParameter'])->name('get-pathology-parameter')->withoutMiddleware('check_menu_access');
        Route::get('pathology-test-pdf/{id}', [PathologyTestController::class, 'convertToPDF'])->name('pathology.test.pdf')->withoutMiddleware('check_menu_access');
    });

    Route::middleware('access:Admin|Receptionist')->group(function () {
        //insurance routes
        Route::get('insurances', [InsuranceController::class, 'index'])
            ->name('insurances.index');
        Route::post('insurances', [InsuranceController::class, 'store'])->name('insurances.store');
        Route::get('insurances/create', [InsuranceController::class, 'create'])->name('insurances.create');
        Route::delete('insurances/{insurance}', [InsuranceController::class, 'destroy'])->name('insurances.destroy');
        Route::get('insurances/{insurance}/edit', [InsuranceController::class, 'edit'])->name('insurances.edit');
        Route::post('insurances/{insurance}', [InsuranceController::class, 'update'])->name('insurances.update');
        Route::post('insurances/{insurance_id}/active-deactive', [InsuranceController::class, 'activeDeActiveInsurance']);

        //packages routes
        Route::get('packages', [PackageController::class, 'index'])
            ->name('packages.index')
            ->middleware('modules');
        Route::post('packages', [PackageController::class, 'store'])->name('packages.store');
        Route::get('packages/create', [PackageController::class, 'create'])->name('packages.create');
        Route::delete('packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');
        Route::get('packages/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
        Route::post('packages/{package}', [PackageController::class, 'update'])->name('packages.update');
    });

    Route::middleware('access:Admin|Lab Technician')->group(function () {
        //blood-bank routes
        Route::resource('blood-banks', BloodBankController::class)->parameters(['blood-banks' => 'bloodBank']);
        Route::get('blood-banks', [BloodBankController::class, 'index'])
            ->name('blood-banks.index')
            ->middleware('modules');

        //blood-donor routes
        Route::resource('blood-donors', BloodDonorController::class)->parameters(['blood-donors' => 'bloodDonor']);
        Route::get('blood-donors', [BloodDonorController::class, 'index'])
            ->name('blood-donors.index')
            ->middleware('modules');

        //blood Donations route
        Route::get('blood-donations', [BloodDonationController::class, 'index'])
            ->name('blood-donations.index')
            ->middleware('modules');
        Route::post('blood-donations', [BloodDonationController::class, 'store'])->name('blood-donations.store');
        Route::get('blood-donations/{bloodDonation}/edit', [BloodDonationController::class, 'edit'])->name('blood-donations.edit');
        Route::post('blood-donations/{bloodDonation}', [BloodDonationController::class, 'update'])->name('blood-donations.update');
        Route::delete('blood-donations/{bloodDonation}', [BloodDonationController::class, 'destroy'])->name('blood-donations.destroy');

        //blood-issue routes
        Route::get('blood-issues', [BloodIssueController::class, 'index'])
            ->name('blood-issues.index')
            ->middleware('modules');
        Route::post('blood-issues', [BloodIssueController::class, 'store'])->name('blood-issues.store');
        Route::get('blood-issues/{bloodIssue}/edit', [BloodIssueController::class, 'edit'])->name('blood-issues.edit');
        Route::post('blood-issues/{bloodIssue}', [BloodIssueController::class, 'update'])->name('blood-issues.update');
        Route::delete('blood-issues/{bloodIssue}', [BloodIssueController::class, 'destroy'])->name('blood-issues.destroy');
        Route::get('blood-group-list', [BloodIssueController::class, 'getBloodGroup'])->name('blood-issues.list');
    });

    Route::middleware('access:Admin|Accountant')->group(function () {
        Route::get('employees-list', [EmployeePayrollController::class, 'getEmployeesList'])->name('employees.list');
    });

    Route::middleware('access:Patient')->group(function () {
        //Patient Dashboard
        Route::get('patient-dashboard', [HomeController::class, 'patientDashboard'])->name('patient.dashboard');
    });

    Route::middleware('access:Admin')->group(function () {
        //        Route::resource('departments', 'DepartmentController');
        //        Route::post('departments/{department}/active-deactive', 'DepartmentController@activeDeactiveDepartment');
        Route::get('dashboard', [HomeController::class, 'dashboard'])->name('dashboard');
        Route::post('dashboard-chart', [HomeController::class, 'dashboardChart'])->name('dashboard.chart');
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('user-credentials', [\App\Http\Controllers\UserCredentialController::class, 'index'])->name('user-credentials.index');
        Route::post('user-credentials', [\App\Http\Controllers\UserCredentialController::class, 'generate'])->name('user-credentials.generate');
        Route::get('users-details/{user?}', [UserController::class, 'show'])->name('users.show');
        Route::get('users-details-modal/{user?}', [UserController::class, 'showModal'])->name('users.show.modal');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('users/{user}/active-deactive', [UserController::class, 'activeDeactiveStatus'])->name('users.status');
        Route::post('users/{user}/is-verified', [UserController::class, 'isVerified'])->name('users.verified');

        Route::get('income-expense-report', [HomeController::class, 'incomeExpenseReport'])->name('income-expense-report');

        Route::resource('admins', adminController::class);
        Route::get('admins', [adminController::class, 'index'])->name('admins.index');
        Route::post('admins/{accountant}/active-deactive', [adminController::class, 'activeDeactiveStatus']);

        Route::resource('accountants', AccountantController::class);
        Route::get('accountants', [AccountantController::class, 'index'])
            ->name('accountants.index')
            ->middleware('modules');
        Route::post('accountants/{accountant}/active-deactive', [AccountantController::class, 'activeDeactiveStatus']);

        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::resource('currency-settings', CurrencySettingController::class);
        Route::resource('hospital-schedules', HospitalScheduleController::class);
        Route::post('checkRecord', [HospitalScheduleController::class, 'checkRecord'])->name('checkRecord');
        Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/reception', [SettingController::class, 'updateReception'])->name('settings.reception.update');
        Route::post('settings/inpatient', [SettingController::class, 'updateInpatient'])->name('settings.inpatient.update');
        Route::post('settings/mail', [SettingController::class, 'updateMail'])->name('settings.mail.update');
        Route::post('settings/mail/test', [SettingController::class, 'testMail'])->name('settings.mail.test');
        Route::post('settings/vital-types', [SettingController::class, 'updateVitalTypes'])->name('settings.vital-types.update');
        Route::get('certificate-templates', [\App\Http\Controllers\CertificateTemplateController::class, 'index'])->name('certificate-templates.index')->middleware('modules');
        Route::post('certificate-templates', [\App\Http\Controllers\CertificateTemplateController::class, 'update'])->name('certificate-templates.update');
        Route::get('stores', [\App\Http\Controllers\StoreController::class, 'index'])->name('stores.index')->middleware('modules');
        Route::post('stores', [\App\Http\Controllers\StoreController::class, 'update'])->name('stores.update');
        Route::post('stores/price-rules', [\App\Http\Controllers\StoreController::class, 'updatePriceRules'])->name('stores.price-rules');
        Route::post('stores/settings', [\App\Http\Controllers\StoreController::class, 'updateSettings'])->name('stores.settings');
        Route::get('lab-import-profiles', [\App\Http\Controllers\LabImportProfileController::class, 'index'])->name('lab-import-profiles.index')->middleware('modules');
        Route::post('lab-import-profiles', [\App\Http\Controllers\LabImportProfileController::class, 'update'])->name('lab-import-profiles.update');
        Route::get('imaging-report-templates', [\App\Http\Controllers\ImagingReportTemplateController::class, 'index'])->name('imaging-report-templates.index')->middleware('modules');
        Route::post('imaging-report-templates', [\App\Http\Controllers\ImagingReportTemplateController::class, 'update'])->name('imaging-report-templates.update');
        Route::get('icd10', [\App\Http\Controllers\Icd10Controller::class, 'index'])->name('icd10.index')->middleware('modules');
        Route::post('icd10', [\App\Http\Controllers\Icd10Controller::class, 'store'])->name('icd10.store');
        Route::post('icd10/import', [\App\Http\Controllers\Icd10Controller::class, 'import'])->name('icd10.import');
        Route::post('icd10/{icd10Code}', [\App\Http\Controllers\Icd10Controller::class, 'update'])->name('icd10.update');
        Route::get('modules', [SettingController::class, 'getModule'])->name('module.index');
        Route::post('modules/{module}/active-deactive', [SettingController::class, 'activeDeactiveStatus'])->name('module.activeDeactiveStatus');
        Route::get('queue-theme-configuration', [SettingController::class, 'patientQueueThemeView'])->name('queue-theme-view');
        Route::post('queue-theme-configuration', [SettingController::class, 'patientQueueThemeUpdate'])->name('queue-theme-update');
        Route::post('settings/upload-theme-video', [SettingController::class, 'settingsUploadThemeVideo'])->name('settings.upload-theme-video');

        Route::get('front-settings', [FrontSettingController::class, 'index'])->name('front.settings.index');
        Route::post('front-settings', [FrontSettingController::class, 'update'])->name('front.settings.update');

        Route::get('front-cms-services', [FrontServiceController::class, 'index'])->name('front.cms.services.index');
        Route::get('front-cms-services/create', [FrontServiceController::class, 'create'])->name('front.cms.services.create');
        Route::post('front-cms-services', [FrontServiceController::class, 'store'])->name('front.cms.services.store');
        Route::get('front-cms-services/{id}/edit', [FrontServiceController::class, 'edit'])->name('front.cms.services.edit');
        Route::post('front-cms-services/{id}', [FrontServiceController::class, 'update'])->name('front.cms.services.update');
        Route::delete('front-cms-services/{id}', [FrontServiceController::class, 'destroy'])->name('front.cms.services.destroy');

        Route::get('doctor-departments', [DoctorDepartmentController::class, 'index'])
            ->name('doctor-departments.index')
            ->middleware('modules');
        Route::post('doctor-departments', [DoctorDepartmentController::class, 'store'])->name('doctor-departments.store');
        Route::get('doctor-departments/create', [DoctorDepartmentController::class, 'create'])->name('doctor-departments.create');
        Route::delete('doctor-departments/{doctorDepartment}', [DoctorDepartmentController::class, 'destroy'])->name('doctor-departments.destroy');
        Route::patch('doctor-departments/{doctorDepartment}', [DoctorDepartmentController::class, 'update'])->name('doctor-departments.update');
        Route::get('doctor-departments/{doctorDepartment}/edit', [DoctorDepartmentController::class, 'edit'])->name('doctor-departments.edit');

        Route::resource('pharmacists', PharmacistController::class);
        Route::get('pharmacists', [PharmacistController::class, 'index'])
            ->name('pharmacists.index')
            ->middleware('modules');
        Route::post('pharmacists/{pharmacist}/active-deactive', [PharmacistController::class, 'activeDeactiveStatus']);
        Route::get('export-pharmacists', [PharmacistController::class, 'pharmacistExport'])->name('pharmacists.excel');

        Route::resource('nurses', NurseController::class);
        Route::get('nurses', [NurseController::class, 'index'])
            ->name('nurses.index')
            ->middleware('modules');
        Route::post('nurses/{nurse}/active-deactive', [NurseController::class, 'activeDeactiveStatus']);
        Route::get('export-nurses', [NurseController::class, 'nurseExport'])->name('nurses.excel');

        Route::resource('lab-technicians', LabTechnicianController::class);
        Route::get('lab-technicians', [LabTechnicianController::class, 'index'])
            ->name('lab-technicians.index')
            ->middleware('modules');
        Route::post('lab-technicians/{labTechnician}/active-deactive', [LabTechnicianController::class, 'activeDeactiveStatus']);
        Route::get('export-lab-technicians', [LabTechnicianController::class, 'labTechnicianExport'])->name('lab.technicians.excel');

        Route::resource('receptionists', ReceptionistController::class);
        Route::get('receptionists', [ReceptionistController::class, 'index'])
            ->name('receptionists.index')
            ->middleware('modules');
        Route::post('receptionists/{receptionist}/active-deactive', [ReceptionistController::class, 'activeDeactiveStatus']);
        Route::get('export-receptionists', [ReceptionistController::class, 'receptionistExport'])->name('receptionists.excel');

        //        Route::get('export-ambulances', 'AmbulanceController@ambulanceExport')->name('ambulance.excel');
        Route::get('export-incomes', [IncomeController::class, 'incomeExport'])->name('incomes.excel');
        Route::get('export-expenses', [ExpenseController::class, 'expenseExport'])->name('expenses.excel');
        Route::get('export-payment-reports', [PaymentReportController::class, 'paymentReportExport'])->name('payment.report.excel');

        Route::resource('advanced-payments', AdvancedPaymentController::class)->parameters(['advanced-payments' => 'advancedPayment']);
        Route::get('advanced-payments', [AdvancedPaymentController::class, 'index'])
            ->name('advanced-payments.index')
            ->middleware('modules');

        // Inventory Management routes.
        Route::resource('item-categories', ItemCategoryController::class)->parameters(['item-categories' => 'itemCategory']);
        Route::get('item-categories', [ItemCategoryController::class, 'index'])
            ->name('item-categories.index')
            ->middleware('modules');
        Route::get('items-list', [ItemCategoryController::class, 'getItemsList'])->name('items.list');

        Route::get('items', [ItemController::class, 'index'])
            ->name('items.index')
            ->middleware('modules');
        Route::post('items', [ItemController::class, 'store'])->name('items.store');
        Route::get('items/create', [ItemController::class, 'create'])->name('items.create');
        Route::delete('items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
        Route::patch('items/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::get('items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
        Route::get('items/{item}', [ItemController::class, 'show'])->name('items.show');
        Route::get('item-available-qty', [ItemController::class, 'getAvailableQuantity'])->name('item.available.qty');

        Route::get('item-stocks', [ItemStockController::class, 'index'])
            ->name('item.stock.index')
            ->middleware('modules');
        Route::post('item-stocks', [ItemStockController::class, 'store'])->name('item.stock.store');
        Route::get('item-stocks/create', [ItemStockController::class, 'create'])->name('item.stock.create');
        Route::delete('item-stocks/{itemStock}', [ItemStockController::class, 'destroy'])->name('item.stock.destroy');
        Route::post('item-stocks/{itemStock}', [ItemStockController::class, 'update'])->name('item.stock.update');
        Route::get('item-stocks/{itemStock}/edit', [ItemStockController::class, 'edit'])->name('item.stock.edit');
        Route::get('item-stocks/{itemStock}', [ItemStockController::class, 'show'])->name('item.stock.show');
        Route::get('item-stocks-download/{itemStock}', [ItemStockController::class, 'downloadMedia'])->name('item.stock.download');

        Route::get('issued-items', [IssuedItemController::class, 'index'])
            ->name('issued.item.index')
            ->middleware('modules');
        Route::post('issued-items', [IssuedItemController::class, 'store'])->name('issued.item.store');
        Route::get('issued-items/create', [IssuedItemController::class, 'create'])->name('issued.item.create');
        Route::delete('issued-items/{issuedItem}', [IssuedItemController::class, 'destroy'])->name('issued.item.destroy');
        Route::get('issued-items/{issuedItem}', [IssuedItemController::class, 'show'])->name('issued.item.show');
        Route::get('users-list', [DepartmentController::class, 'getUsersList'])->name('users.list');
        Route::get('return-issued-item', [IssuedItemController::class, 'returnIssuedItem'])->name('return.issued.item');
    });

    Route::middleware('access:Patient|Admin|Receptionist')->group(function () {

        Route::resource('smart-patient-cards', PatientIdCardTemplateController::class);
        Route::post('smart-patient-cards/status/{id}', [PatientIdCardTemplateController::class, 'activeDeactiveStatus'])->name('patient.id.card.status');

        Route::resource('generate-patient-smart-cards', GeneratePatientIdCardController::class);
        Route::get('patient-smart-card', [GeneratePatientIdCardController::class, 'index'])->name('patient.smart.card.index');
        Route::get('smart-patient-cards/{id}/pdf', [GeneratePatientIdCardController::class, 'downloadIdCard'])->name('patient.id.card.pdf');
        Route::get('generate-qrcode/{uniqueId}', [GeneratePatientIdCardController::class, 'generateQrCode'])->name('generate.qrcode');
        Route::get('generate-qrcode/{uniqueId}', [GeneratePatientIdCardController::class, 'generateQrCode'])->name('generate.qrcode');
    });

    Route::middleware('access:Admin|Patient|Lab Technician')->group(function () {
        Route::prefix('employee')->group(function () {
            Route::get('patient-diagnosis-test', [Employee\PatientDiagnosisTestController::class, 'index'])->name('patient-diagnosis-test');
            Route::get('patient-diagnosis-test/{patientDiagnosisTest}', [Employee\PatientDiagnosisTestController::class, 'show'])->name('patient-diagnosis-test.show');
            Route::get('patient-diagnosis-test/{patientDiagnosisTest}/pdf', [Employee\PatientDiagnosisTestController::class, 'convertToPdf'])->name('employee.patient.diagnosis.test.pdf');
        });
    });

    Route::middleware('access:Admin|Doctor|Receptionist|Lab Technician|Nurse')->group(function () {
        //Patient Diagnosis Test
        Route::get('patient-diagnosis-test', [PatientDiagnosisTestController::class, 'index'])
            ->name('patient.diagnosis.test.index')
            ->middleware('modules');
        Route::post('patient-diagnosis-test', [PatientDiagnosisTestController::class, 'store'])->name('patient.diagnosis.test.store');
        Route::get('patient-diagnosis-test/create', [PatientDiagnosisTestController::class, 'create'])->name('patient.diagnosis.test.create');
        Route::get('patient-diagnosis-test/{patientDiagnosisTest}', [PatientDiagnosisTestController::class, 'show'])->name('patient.diagnosis.test.show');
        Route::delete('patient-diagnosis-test/{patientDiagnosisTest}', [PatientDiagnosisTestController::class, 'destroy'])->name('patient.diagnosis.test.destroy');
        Route::post('patient-diagnosis-test/{patientDiagnosisTest}/update', [PatientDiagnosisTestController::class, 'update'])->name('patient.diagnosis.test.update');
        Route::get('patient-diagnosis-test/{patientDiagnosisTest}/edit', [PatientDiagnosisTestController::class, 'edit'])->name('patient.diagnosis.test.edit');
        Route::get('patient-diagnosis-test/{patientDiagnosisTest}/pdf', [PatientDiagnosisTestController::class, 'convertToPdf'])->name('patient.diagnosis.test.pdf');
    });

    Route::middleware('access:Admin|Doctor|Receptionist|Lab Technician')->group(function () {
        //Diagnosis test Category
        Route::get('diagnosis-categories', [DiagnosisCategoryController::class, 'index'])
            ->name('diagnosis.category.index')
            ->middleware('modules');
        Route::post('diagnosis-categories', [DiagnosisCategoryController::class, 'store'])->name('diagnosis.category.store');
        Route::get('diagnosis-categories/{diagnosisCategory}', [DiagnosisCategoryController::class, 'show'])->name('diagnosis.category.show');
        Route::delete('diagnosis-categories/{diagnosisCategory}', [DiagnosisCategoryController::class, 'destroy'])->name('diagnosis.category.destroy');
        Route::patch('diagnosis-categories/{diagnosisCategory}', [DiagnosisCategoryController::class, 'update'])->name('diagnosis.category.update');
        Route::get('diagnosis-categories/{diagnosisCategory}/edit', [DiagnosisCategoryController::class, 'edit'])->name('diagnosis.category.edit');
    });

    Route::middleware('access:Admin|Patient|Doctor|Receptionist|Accountant|Case Manager|Nurse')->group(function () {
        Route::get('document-download/{document}', [DocumentController::class, 'downloadMedia']);
    });

    Route::middleware('access:Admin|Accountant')->group(function () {
        Route::get('expense-download/{expense}', [ExpenseController::class, 'downloadMedia']);
        Route::get('income-download/{income}', [IncomeController::class, 'downloadMedia']);
        Route::get('export-incomes', [IncomeController::class, 'incomeExport'])->name('incomes.excel');
        Route::get('export-expenses', [ExpenseController::class, 'expenseExport'])->name('expenses.excel');
    });

    Route::middleware('access:Admin|Doctor')->group(function () {
        Route::get('investigation-download/{investigationReport}', [InvestigationReportController::class, 'downloadMedia']);
    });

    Route::middleware('access:Admin|Doctor|Receptionist')->group(function () {
        Route::get('ipds/create', [IpdPatientDepartmentController::class, 'create'])->name('ipd.patient.create');
        Route::post('ipds', [IpdPatientDepartmentController::class, 'store'])->name('ipd.patient.store');
        Route::get('ipds/{ipdPatientDepartment}/edit', [IpdPatientDepartmentController::class, 'edit'])->name('ipd.patient.edit');
        Route::get('ipds/{ipdPatientDepartment}/discharge', [\App\Http\Controllers\IpdDischargeController::class, 'show'])->name('ipd.discharge.show');
        Route::get('certificates', [\App\Http\Controllers\CertificateController::class, 'index'])->name('certificates.index')->middleware('modules');
        Route::get('certificates/create', [\App\Http\Controllers\CertificateController::class, 'create'])->name('certificates.create');
        Route::get('certificates/preview', [\App\Http\Controllers\CertificateController::class, 'getPreview'])->name('certificates.preview');
        Route::post('certificates', [\App\Http\Controllers\CertificateController::class, 'store'])->name('certificates.store');
        Route::get('certificates/{certificate}', [\App\Http\Controllers\CertificateController::class, 'show'])->name('certificates.show');
        Route::post('ipds/{ipdPatientDepartment}/discharge', [\App\Http\Controllers\IpdDischargeController::class, 'update'])->name('ipd.discharge.update');
        Route::get('ipds/{ipdPatientDepartment}/discharge/print', [\App\Http\Controllers\IpdDischargeController::class, 'print'])->name('ipd.discharge.print');
        Route::patch('ipds/{ipdPatientDepartment}', [IpdPatientDepartmentController::class, 'update'])->name('ipd.patient.update');
        Route::post('ipds/{ipdPatientDepartment}/change-bed', [IpdPatientDepartmentController::class, 'changeBed'])->name('ipd.patient.bed.change');
        Route::post('ipds/{ipdPatientDepartment}/caution', [IpdPatientDepartmentController::class, 'addCaution'])->name('ipd.patient.caution');
        Route::post('ipds/{ipdPatientDepartment}/stay-acts', [IpdPatientDepartmentController::class, 'stayActs'])->name('ipd.patient.stay-acts');
        Route::post('ipds/{ipdPatientDepartment}/ceiling', [IpdPatientDepartmentController::class, 'setCeiling'])->name('ipd.patient.ceiling');

        // IPD Prescription routes
        Route::post('ipd-prescription', [IpdPrescriptionController::class, 'store'])->name('ipd.prescription.store');
        Route::get('ipd-prescription/{ipdPrescription}/edit', [IpdPrescriptionController::class, 'edit'])->name('ipd.prescription.edit');
        Route::post('ipd-prescription/{ipdPrescription}', [IpdPrescriptionController::class, 'update'])->name('ipd.prescription.update');
        Route::delete('ipd-prescription/{ipdPrescription}', [IpdPrescriptionController::class, 'destroy'])->name('ipd.prescription.destroy');
        Route::get('medicine-list', [IpdPrescriptionController::class, 'getMedicineList'])->name('medicine.list');
    });

    // IPD Payment routes
    Route::middleware('access:Admin|Patient|Doctor|Receptionist|Nurse|Lab Technician')->group(function () {

        //Ipd payment routes
        Route::post('ipd-payments', [IpdPaymentController::class, 'store'])->name('ipd.payments.store');
        Route::get('ipd-stripe-success', [IpdPaymentController::class, 'ipdStripePaymentSuccess'])->name('ipd.stripe.success');
        Route::post('ipd-razorpay-onboard', [IpdPaymentController::class, 'ipdRazorpayPayment'])->name('ipdRazorpay.init');
        Route::post('ipd-razorpay-payment-success', [IpdPaymentController::class, 'ipdRazorpayPaymentSuccess'])->name('ipdRazorpay.success');
        Route::post('phonepe-payment-success', [IpdPaymentController::class, 'phonePePaymentSuccess'])->name('ipd.phonepe.callback');
        Route::get('ipd-payments/{ipdPayment}/edit', [IpdPaymentController::class, 'edit'])->name('ipd.payments.edit');
        Route::post('ipd-payments/{ipdPayment}', [IpdPaymentController::class, 'update'])->name('ipd.payments.update');
        Route::delete('ipd-payments/{ipdPayment}', [IpdPaymentController::class, 'destroy'])->name('ipd.payments.destroy');

        //FlutterWave Payment Route
        Route::get('ipd-flutterwave-payemnt-success', [IpdPaymentController::class, 'ipdFlutterwavePaymentSuccess'])->name('ipdFlutterwave.success');
        //Paystack Route
        Route::get('ipd-paystack-onboard', [IpdPaymentController::class, 'ipdPaystackPayment'])->name('ipd.paystack.init');
        // Route::get('ipd-paystack-payment-success',[IpdPaymentController::class, 'IpdPaystackPaystackSuccess'])->name('patient.paystack.success');

        // IPD Discharge slip routes
        Route::get('ipd-discharge-patient/{ipdPatientDepartment}/pdf', [IpdBillController::class, 'ipdDischargePatientToPdf'])
            ->where('ipdPatientDepartment', '[0-9]+');
    });

    Route::middleware('access:Admin|Doctor|Receptionist|Nurse|Lab Technician')->group(function () {
        // IPD Patient routes
        Route::get('ipds', [IpdPatientDepartmentController::class, 'index'])
            ->name('ipd.patient.index')
            ->middleware('modules');
        Route::get('ipds-discharged', [IpdPatientDepartmentController::class, 'discharged'])->name('ipd.patient.discharged')->middleware('xlsx');
        Route::get('ipds/{ipdPatientDepartment}', [IpdPatientDepartmentController::class, 'show'])->name('ipd.patient.show');
        Route::delete('ipds/{ipdPatientDepartment}', [IpdPatientDepartmentController::class, 'destroy'])->name('ipd.patient.destroy');
        Route::get('patient-cases-list', [IpdPatientDepartmentController::class, 'getPatientCasesList'])->name('patient.cases.list');
        Route::get('patient-beds-list', [IpdPatientDepartmentController::class, 'getPatientBedsList'])->name('patient.beds.list');

        // IPD Diagnosis routes
        Route::post('ipd-diagnosis', [IpdDiagnosisController::class, 'store'])->name('ipd.diagnosis.store');
        Route::get('ipd-diagnosis/{ipdDiagnosis}/edit', [IpdDiagnosisController::class, 'edit'])->name('ipd.diagnosis.edit');
        Route::post('ipd-diagnosis/{ipdDiagnosis}', [IpdDiagnosisController::class, 'update'])->name('ipd.diagnosis.update');
        Route::delete('ipd-diagnosis/{ipdDiagnosis}', [IpdDiagnosisController::class, 'destroy'])->name('ipd.diagnosis.destroy');

        Route::post('ipd-operations', [IpdOperationController::class, 'store'])->name('operation.store');
        Route::delete('ipd-operations/{id}', [IpdOperationController::class, 'delete'])->name('operation.delete');
        Route::get('ipd-operations/{id}/edit', [IpdOperationController::class, 'edit'])->name('operation.edit');
        Route::post('ipd-operations/{id}', [IpdOperationController::class, 'update'])->name('operation.update');
        Route::get('ipd-operations/{id}/sheet', [IpdOperationController::class, 'show'])->name('operation.sheet');
        Route::get('lab-worklist', [\App\Http\Controllers\LabWorklistController::class, 'index'])->name('lab-worklist.index')->middleware('modules');
        Route::post('lab-worklist/settings', [\App\Http\Controllers\LabWorklistController::class, 'updateSettings'])->name('lab-worklist.settings');
        Route::post('lab-worklist/import', [\App\Http\Controllers\LabWorklistController::class, 'importResults'])->name('lab-worklist.import');
        Route::post('lab-worklist/catalogue', [\App\Http\Controllers\LabWorklistController::class, 'storeCatalogue'])->name('lab-worklist.catalogue');
        Route::post('lab-worklist/{item}/collect', [\App\Http\Controllers\LabWorklistController::class, 'collect'])->name('lab-worklist.collect');
        Route::get('lab-worklist/{item}/label', [\App\Http\Controllers\LabWorklistController::class, 'label'])->name('lab-worklist.label');
        Route::get('lab-worklist/{item}', [\App\Http\Controllers\LabWorklistController::class, 'show'])->name('lab-worklist.show');
        Route::post('lab-worklist/{item}', [\App\Http\Controllers\LabWorklistController::class, 'update'])->name('lab-worklist.update');
        Route::post('lab-worklist/{item}/validate', [\App\Http\Controllers\LabWorklistController::class, 'validateResults'])->name('lab-worklist.validate');
        Route::post('lab-worklist/{item}/files', [\App\Http\Controllers\LabWorklistController::class, 'storeFile'])->name('lab-worklist.files.store');
        Route::post('lab-worklist/{item}/files/{media}/delete', [\App\Http\Controllers\LabWorklistController::class, 'destroyFile'])->name('lab-worklist.files.destroy');
        Route::post('lab-worklist/{item}/release', [\App\Http\Controllers\LabWorklistController::class, 'releaseResults'])->name('lab-worklist.release');
        Route::get('exam-orders/{order}/report', [\App\Http\Controllers\LabWorklistController::class, 'report'])->name('exam-orders.report');
        Route::post('exam-orders/{order}/report/send', [\App\Http\Controllers\LabWorklistController::class, 'sendReport'])->name('exam-orders.report.send');
        Route::get('icd10-search', [\App\Http\Controllers\Icd10Controller::class, 'getSearch'])->name('icd10.search');
        Route::get('ipds/{ipdPatientDepartment}/nursing', [\App\Http\Controllers\NursingChartController::class, 'show'])->name('ipd.nursing.show')->middleware('modules');
        Route::post('ipds/{ipdPatientDepartment}/nursing/vitals', [\App\Http\Controllers\NursingChartController::class, 'storeVitals'])->name('ipd.nursing.vitals');
        Route::post('ipds/{ipdPatientDepartment}/nursing/notes', [\App\Http\Controllers\NursingChartController::class, 'storeNote'])->name('ipd.nursing.notes');
        Route::post('ipds/{ipdPatientDepartment}/nursing/flows', [\App\Http\Controllers\NursingChartController::class, 'storeIntakeOutput'])->name('ipd.nursing.flows');
        Route::post('medication-administrations/{dose}', [\App\Http\Controllers\NursingChartController::class, 'storeAdministration'])->name('ipd.nursing.dose');
        Route::get('ipd-operations/{id}/print', [IpdOperationController::class, 'print'])->name('operation.print');
        Route::post('ipd-operations/{id}/followups', [IpdOperationController::class, 'storeFollowup'])->name('operation.followups.store');
        Route::get('ot-calendar', [\App\Http\Controllers\OtCalendarController::class, 'index'])->name('ot-calendar.index')->middleware('modules');
        Route::get('ot-calendar/events', [\App\Http\Controllers\OtCalendarController::class, 'getEvents'])->name('ot-calendar.events');
        Route::post('ot-calendar/settings', [\App\Http\Controllers\OtCalendarController::class, 'update'])->name('ot-calendar.update');

        // IPD Consultant Register routes.
        Route::post('ipd-consultant-register', [IpdConsultantRegisterController::class, 'store'])->name('ipd.consultant.store');
        Route::get('ipd-consultant-register/{ipdConsultantRegister}/edit', [IpdConsultantRegisterController::class, 'edit'])->name('ipd.consultant.edit');
        Route::post('ipd-consultant-register/{ipdConsultantRegister}', [IpdConsultantRegisterController::class, 'update'])->name('ipd.consultant.update');
        Route::delete('ipd-consultant-register/{ipdConsultantRegister}', [IpdConsultantRegisterController::class, 'destroy'])->name('ipd.consultant.destroy');

        // IPD Charges routes.
        Route::post('ipd-charges', [IpdChargeController::class, 'store'])->name('ipd.charge.store');
        Route::get('ipd-charges/{ipdCharge}/edit', [IpdChargeController::class, 'edit'])->name('ipd.charge.edit');
        Route::post('ipd-charges/{ipdCharge}', [IpdChargeController::class, 'update'])->name('ipd.charge.update');
        Route::delete('ipd-charges/{ipdCharge}', [IpdChargeController::class, 'destroy'])->name('ipd.charge.destroy');
        Route::get('charge-category-list', [IpdChargeController::class, 'getChargeCategoryList'])->name('charge.category.list');
        Route::get('charge', [IpdChargeController::class, 'getChargeList'])->name('charge.list');
        Route::get('charge-standard-rate', [IpdChargeController::class, 'getChargeStandardRate'])->name('charge.standard.rate');

        // IPD Prescription routes
        Route::post('ipd-prescription', [IpdPrescriptionController::class, 'store'])->name('ipd.prescription.store');
        Route::get('ipd-prescription/{ipdPrescription}/edit', [IpdPrescriptionController::class, 'edit'])->name('ipd.prescription.edit');
        Route::post('ipd-prescription/{ipdPrescription}', [IpdPrescriptionController::class, 'update'])->name('ipd.prescription.update');
        Route::delete('ipd-prescription/{ipdPrescription}', [IpdPrescriptionController::class, 'destroy'])->name('ipd.prescription.destroy');
        Route::get('medicine-list', [IpdPrescriptionController::class, 'getMedicineList'])->name('medicine.list');
        Route::get('available-medicine/{medicine}', [IpdPrescriptionController::class, 'getAvailableMedicineQuantity'])->name('available.medicine.quantity');

        // IPD Timelines routes
        Route::post('ipd-timelines', [IpdTimelineController::class, 'store'])->name('ipd.timelines.store');
        Route::get('ipd-timelines/{ipdTimeline}/edit', [IpdTimelineController::class, 'edit'])->name('ipd.timelines.edit');
        Route::post('ipd-timelines/{ipdTimeline}', [IpdTimelineController::class, 'update'])->name('ipd.timelines.update');
        Route::delete('ipd-timelines/{ipdTimeline}', [IpdTimelineController::class, 'destroy'])->name('ipd.timelines.destroy');

        // IPD Bill
        Route::post('ipd-bills', [IpdBillController::class, 'store'])->name('ipd.bills.store');
        Route::post('ipd-bills/{ipdPatientDepartment}/reopen', [IpdBillController::class, 'reopen'])->name('ipd.bill.reopen');
        Route::post('ipd-bills/{ipdPatientDepartment}/insurer-invoice', [IpdBillController::class, 'insurerInvoice'])->name('ipd.bill.insurer_invoice');

        // OPD Patient routes
        Route::get('opds', [OpdPatientDepartmentController::class, 'index'])
            ->name('opd.patient.index')
            ->middleware('modules');
        Route::get('opds/create', [OpdPatientDepartmentController::class, 'create'])->name('opd.patient.create');
        Route::post('opds', [OpdPatientDepartmentController::class, 'store'])->name('opd.patient.store');
        Route::get('opds/{opdPatientDepartment}', [OpdPatientDepartmentController::class, 'show'])->name('opd.patient.show');
        Route::get('opds/{opdPatientDepartment}/edit', [OpdPatientDepartmentController::class, 'edit'])->name('opd.patient.edit');
        Route::patch('opds/{opdPatientDepartment}', [OpdPatientDepartmentController::class, 'update'])->name('opd.patient.update');
        Route::delete('opds/{opdPatientDepartment}', [OpdPatientDepartmentController::class, 'destroy'])->name('opd.patient.destroy');
        Route::get('get-doctor-opd-charge', [OpdPatientDepartmentController::class, 'getDoctorOPDCharge'])->name('getDoctor.OPDcharge');
        Route::get('opd-payer-options', [OpdPatientDepartmentController::class, 'getPayerOptions'])->name('opd.payer.options');
        Route::get('opd-quote', [OpdPatientDepartmentController::class, 'getQuote'])->name('opd.quote');

        // OPD Diagnosis routes
        Route::post('opd-diagnosis', [OpdDiagnosisController::class, 'store'])->name('opd.diagnosis.store');
        Route::get('opd-diagnosis/{opdDiagnosis}/edit', [OpdDiagnosisController::class, 'edit'])->name('opd.diagnosis.edit');
        Route::post('opd-diagnosis/{opdDiagnosis}', [OpdDiagnosisController::class, 'update'])->name('opd.diagnosis.update');
        Route::delete('opd-diagnosis/{opdDiagnosis}', [OpdDiagnosisController::class, 'destroy'])->name('opd.diagnosis.destroy');

        // OPD Timelines routes
        Route::post('opd-timelines', [OpdTimelineController::class, 'store'])->name('opd.timelines.store');
        Route::get('opd-timelines/{opdTimeline}/edit', [OpdTimelineController::class, 'edit'])->name('opd.timelines.edit');
        Route::post('opd-timelines/{opdTimeline}', [OpdTimelineController::class, 'update'])->name('opd.timelines.update');
        Route::delete('opd-timelines/{opdTimeline}', [OpdTimelineController::class, 'destroy'])->name('opd.timelines.destroy');

        // OPD Prescriptions routes
        Route::get('opd-medicine-list', [OpdPrescriptionController::class, 'getMedicineList'])->name('opd.medicine.list');
        Route::get('opd/available-medicine/{medicine}', [OpdPrescriptionController::class, 'getAvailableMedicineQuantity'])->name('opd.available.medicine.quantity');

        Route::post('opd-prescription', [OpdPrescriptionController::class, 'store'])->name('opd.prescription.store');
        Route::delete('opd-prescription/{opdPrescription}', [OpdPrescriptionController::class, 'destroy'])->name('opd.prescription.destroy');
        Route::get('opd-prescription/{opdPrescription}/edit', [OpdPrescriptionController::class, 'edit'])->name('opd.prescription.edit');
        Route::post('opd-prescription/{opdPrescription}', [OpdPrescriptionController::class, 'update'])->name('opd.prescription.update');
    });

    Route::middleware('access:Admin|Receptionist')->group(function () {
        //Call-log routes
        Route::get('call-logs', [CallLogController::class, 'index'])
            ->name('call_logs.index')
            ->middleware('modules');
        Route::get('call-logs/create', [CallLogController::class, 'create'])->name('call_logs.create');
        Route::post('call-logs', [CallLogController::class, 'store'])->name('call_logs.store');
        Route::get('call-logs/{call_log}/edit', [CallLogController::class, 'edit'])->name('call_logs.edit');
        Route::patch('call-logs/{call_log}', [CallLogController::class, 'update'])->name('call_logs.update');
        Route::delete('call-logs/{call_log}', [CallLogController::class, 'destroy'])->name('call_logs.destroy');
        Route::get('export-call-logs', [CallLogController::class, 'export'])->name('call_logs.excel');

        //ambulance export
        //        Route::get('export-ambulances', 'AmbulanceController@ambulanceExport')->name('ambulance.excel');

        //Visitors routes
        Route::get('visitors', [VisitorController::class, 'index'])
            ->name('visitors.index')
            ->middleware('modules');
        Route::get('visitors/create', [VisitorController::class, 'create'])->name('visitors.create');
        Route::post('visitors', [VisitorController::class, 'store'])->name('visitors.store');
        Route::get('visitors/{visitor}/edit', [VisitorController::class, 'edit'])->name('visitors.edit');
        Route::patch('visitors/{visitor}', [VisitorController::class, 'update'])->name('visitors.update');
        Route::delete('visitors/{visitor}', [VisitorController::class, 'destroy'])->name('visitors.destroy');
        Route::get('visitors-download/{visitor}', [VisitorController::class, 'downloadMedia']);
        Route::get('export-visitor', [VisitorController::class, 'export'])->name('visitors.excel');

        //Postal receive routes
        Route::get('receives', [PostalController::class, 'index'])
            ->name('receives.index')
            ->middleware('modules');
        Route::post('receives', [PostalController::class, 'store'])->name('receives.store');
        Route::get('receives/{postal}/edit', [PostalController::class, 'edit'])->name('receives.edit');
        Route::post('receives/{postal}', [PostalController::class, 'update'])->name('receives.update');
        Route::delete('receives/{postal}', [PostalController::class, 'destroy'])->name('receives.destroy');
        Route::get('receives/{postal}', [PostalController::class, 'downloadMedia'])->name('receives.download');
        Route::get('receives-download/{postal}', [PostalController::class, 'downloadMedia']);
        Route::get('export-receive', [PostalController::class, 'export'])->name('receives.excel');

        //Postal dispatch routes
        Route::get('dispatches', [PostalController::class, 'index'])
            ->name('dispatches.index')
            ->middleware('modules');
        Route::post('dispatches', [PostalController::class, 'store'])->name('dispatches.store');
        Route::get('dispatches/{postal}/edit', [PostalController::class, 'edit'])->name('dispatches.edit');
        Route::post('dispatches/{postal}', [PostalController::class, 'update'])->name('dispatches.update');
        Route::delete('dispatches/{postal}', [PostalController::class, 'destroy'])->name('dispatches.destroy');
        //        Route::get('dispatches/{postal}', 'PostalController@downloadMedia')->name('dispatches.download');
        Route::get('dispatches-download/{postal}', [PostalController::class, 'downloadMedia'])->name('dispatches.download');
        Route::get('export-dispatch', [PostalController::class, 'export'])->name('dispatches.excel');

        //Testimonial routes
        Route::get('testimonials', [TestimonialController::class, 'index'])
            ->name('testimonials.index')
            ->middleware('modules');
        Route::post('testimonials', [TestimonialController::class, 'store'])->name('testimonials.store');
        Route::get('testimonials/{testimonial}', [TestimonialController::class, 'show'])->name('testimonials.show');
        Route::get('testimonials/{testimonial}/edit', [TestimonialController::class, 'edit'])->name('testimonials.edit');
        Route::post('testimonials/{testimonial}', [TestimonialController::class, 'update'])->name('testimonials.update');
        Route::delete('testimonials/{testimonial}', [TestimonialController::class, 'destroy'])->name('testimonials.destroy');
    });

    Route::middleware('access:Admin|Patient|Doctor|Receptionist|Nurse|Accountant|Lab Technician|Pharmacist|Case Manager')->group(function () {
        //Notification routes
        Route::get('/notification/{notification}/read', [NotificationController::class, 'readNotification'])->name('read.notification');
        Route::post('/read-all-notification', [NotificationController::class, 'readAllNotification'])->name('read.all.notification');
        // Live Meeting
        Route::get('live-meeting', [LiveMeetingController::class, 'index'])
            ->name('live.meeting.index')
            ->middleware('modules');
        Route::post('live-meeting', [LiveMeetingController::class, 'liveMeetingStore'])->name('live.meeting.store');
        Route::get('live-meeting/change-status', [LiveMeetingController::class, 'getChangeStatus'])->name('live.meeting.change.status');
        Route::get('live-meeting/{liveMeeting}/start', [LiveMeetingController::class, 'getLiveStatus'])->name('live.meeting.get.live.status');
        Route::get('live-meeting/{liveMeeting}', [LiveMeetingController::class, 'show'])->name('live.meeting.show');

        Route::get('live-meeting/{liveMeeting}/edit', [LiveMeetingController::class, 'edit'])->name('live.meeting.edit');
        Route::post('live-meeting/{liveMeeting}', [LiveMeetingController::class, 'update'])->name('live.meeting.update');
        Route::delete('live-meeting/{liveMeeting}', [LiveMeetingController::class, 'destroy'])->name('live.meeting.destroy');
    });

    Route::middleware('access:Doctor')->group(function () {
        Route::get('google-meet', [GoogleMeetLiveConsultationController::class, 'index'])->name('googlemeet.consultations.index');
        Route::get('google-meet-auth', [GoogleMeetLiveConsultationController::class, 'oauth'])->name('googleAuth');
        Route::get('google/redirect', [GoogleMeetLiveConsultationController::class, 'redirect']);
        Route::post('event-google-calendar', [GoogleMeetLiveConsultationController::class, 'eventGoogleCalendarStore',])->name('event.google.calendar.store');
        Route::get('sync-google-calendar-list', [GoogleMeetLiveConsultationController::class, 'syncGoogleCalendarList'])->name('syncGoogleCalendarList');
        Route::get('disconnect-google-calendar', [GoogleMeetLiveConsultationController::class, 'disconnectGoogleCalendar'])->name('disconnectCalendar.destroy');
        Route::post('google-calendar-json-file-store', [GoogleMeetLiveConsultationController::class, 'googleCalendarJsonFileStore'])->name('google.json.file.store');
    });

    Route::middleware('access:Admin|Patient|Doctor')->group(function () {
        //  Live Consultation
        Route::get('live-consultation', [LiveConsultationController::class, 'index'])
            ->name('live.consultation.index')
            ->middleware('modules');
        Route::post('live-consultation', [LiveConsultationController::class, 'store'])->name('live.consultation.store');
        Route::get('live-consultation/{liveConsultation}/edit', [LiveConsultationController::class, 'edit'])->name('live.consultation.edit');
        Route::post('live-consultation/{liveConsultation}', [LiveConsultationController::class, 'update'])->name('live.consultation.update');
        Route::delete('live-consultation/{liveConsultation}', [LiveConsultationController::class, 'destroy'])->name('live.consultation.destroy');
        Route::get('live-consultation-list', [LiveConsultationController::class, 'getTypeNumber'])->name('live.consultation.list');
        Route::get('live-consultation/change-status', [LiveConsultationController::class, 'getChangeStatus'])->name('live.consultation.change.status');
        Route::get('live-consultation/{liveConsultation}/start', [LiveConsultationController::class, 'getLiveStatus'])->name('live.consultation.get.live.status');
        Route::get('live-consultation/{liveConsultation}', [LiveConsultationController::class, 'show'])->name('live.consultation.show');
        Route::get('user-zoom-credential/{userZoomCredential}/fetch', [LiveConsultationController::class, 'zoomCredential'])->name('zoom.credential');
        Route::post('user-zoom-credential', [LiveConsultationController::class, 'zoomCredentialCreate'])->name('zoom.credential.create');
    });

    Route::middleware('access:Admin|Patient|Doctor')->group(function () {
        Route::resource('odontogram', OdontogramController::class);
        Route::get('odontogram/{odontogram}/pdf', [OdontogramController::class, 'convertToPdf'])->name('odontogram.pdf');
    });

    Route::middleware('access:Patient')->group(function(){
        Route::post('complaints', [ComplaintController::class, 'store'])->name('complaints.store');
        Route::get('complaint/{complaint}/edit', [ComplaintController::class, 'edit'])->name('complaints.edit');
        Route::put('complaint/{complaint}', [ComplaintController::class, 'update'])
        ->name('complaints.update');
        Route::delete('complaint/{complaint}', [ComplaintController::class, 'destroy'])->name('complaints.destroy');
    });

    // for Complaint module
    Route::middleware('access:Patient|Admin|Receptionist')->group(function(){
        Route::get('complaints', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::get('complaints/{complaint}', [ComplaintController::class, 'show'])
        ->name('complaints.show');
    });

    Route::middleware('access:Admin|Receptionist')->group(function(){
        Route::post('complaint/update-status-response', [ComplaintController::class, 'updateStatusResponse'])
            ->name('complaints.update.status.response');
        Route::get('complaint/{complaint}/responseEdit', [ComplaintController::class, 'responseEdit'])
            ->name('complaints.responseEdit');
    });


    Route::middleware('access:Admin')->group(function(){
        Route::get('/email-template', [EmailTemplateController::class, 'index'])->name('email-template.index');
        Route::get('/email-templates/{id}/edit', [EmailTemplateController::class, 'edit'])
            ->name('email-template.edit');

        Route::put('/email-templates/{id}', [EmailTemplateController::class, 'update'])
            ->name('email-template.update');

        // Audit Logs
        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->name('audit-logs.index')
            ->middleware('modules');
        Route::get('audit-logs/history/{type}/{id}', [AuditLogController::class, 'history'])
            ->whereNumber('id')->name('audit-logs.history');
        Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])
            ->name('audit-logs.show');

        // Go-live data import
        Route::get('data-import', [\App\Http\Controllers\DataImportController::class, 'index'])->name('data-import.index');
        Route::post('data-import/preview', [\App\Http\Controllers\DataImportController::class, 'storePreview'])->name('data-import.preview');
        Route::post('data-import', [\App\Http\Controllers\DataImportController::class, 'store'])->name('data-import.store');
        Route::get('data-import/templates', [\App\Http\Controllers\DataImportController::class, 'templatePack'])->name('data-import.templates');
        Route::get('data-import/template/{kind}', [\App\Http\Controllers\DataImportController::class, 'template'])->name('data-import.template');
        Route::get('go-live', [\App\Http\Controllers\GoLiveController::class, 'index'])->name('go-live.index');
        Route::post('go-live/settings', [\App\Http\Controllers\GoLiveController::class, 'updateSettings'])->name('go-live.settings');
        Route::post('go-live/backup', [\App\Http\Controllers\GoLiveController::class, 'storeBackup'])->name('go-live.backup');
        Route::get('go-live/backup/{name}', [\App\Http\Controllers\GoLiveController::class, 'exportBackup'])->name('go-live.backup.download');
        Route::get('data-import/{run}/errors', [\App\Http\Controllers\DataImportController::class, 'exportErrors'])->name('data-import.errors');

        // Roles and Permissions
        Route::get('roles', [RoleController::class, 'index'])
            ->name('roles.index')
            ->middleware('modules');
        Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::patch('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

        // Master Lists (admin-managed dropdown lists)
        Route::get('master-lists', [MasterListController::class, 'index'])
            ->name('master-lists.index')
            ->middleware('modules');
        Route::post('master-lists', [MasterListController::class, 'store'])->name('master-lists.store');
        Route::get('master-lists/{masterListItem}/edit', [MasterListController::class, 'edit'])->name('master-lists.edit');
        Route::put('master-lists/{masterListItem}', [MasterListController::class, 'update'])->name('master-lists.update');
        Route::delete('master-lists/{masterListItem}', [MasterListController::class, 'destroy'])->name('master-lists.destroy');
    });

    Route::middleware('access:Admin')->group(function () {
        // Operation Categories
        Route::get('operation-categories', [OperationCategoryController::class, 'index'])
            ->name('operation.category.index')
            ->middleware('modules');
        Route::post('operation-categories', [OperationCategoryController::class, 'store'])->name('operation.category.store');
        Route::get('operation-categories/{operationCategory}', [OperationCategoryController::class, 'show'])->name('operation.category.show');
        Route::delete('operation-categories/{operationCategory}', [OperationCategoryController::class, 'destroy'])->name('operation.category.destroy');
        Route::patch('operation-categories/{operationCategory}', [OperationCategoryController::class, 'update'])->name('operation.category.update');
        Route::get('operation-categories/{operationCategory}/edit', [OperationCategoryController::class, 'edit'])->name('operation.category.edit');

        // Operations
        Route::get('/operations', [OperationController::class, 'index'])->name('operations.index');
        Route::post('/operations-store', [OperationController::class, 'store'])->name('operations.store');
        Route::get('/operations/{id}', [OperationController::class, 'edit'])->name('operations.edit');
        Route::post('/operations/{id}/update', [OperationController::class, 'update'])->name('operations.update');
        Route::delete('/operations/{id}', [OperationController::class, 'delete'])->name('operations.delete');

        // Add-ons (uploading an add-on installs code on the server)
        Route::get('/add-on', [AddOnController::class, 'index'])->name('addon.index');
        Route::post('/add-on/{id}/update', [AddOnController::class, 'update'])->name('addon.update');
        Route::post('/addon-extract-zip', [AddOnController::class, 'extractZip'])->name('addOn.extractZip');
        Route::delete('add-on/{id}', [AddOnController::class, 'delete'])->name('addOn.destory');

        Route::get('hms-logs', [\Rap2hpoutre\LaravelLogViewer\LogViewerController::class, 'index']);
    });

    // Operation names for the IPD operation form.
    Route::get('operation-name-get', [OperationCategoryController::class, 'getOperationName'])
        ->name('operation.name.get')
        ->middleware('access:Admin|Doctor|Lab Technician|Nurse|Receptionist');
});

Route::get('qr-scan', function () {
    return view('qr');
});

Route::get('/set-language', [Web\WebController::class, 'setLanguage'])->name('set-language');


Route::get('zoom/connect', [LiveConsultationController::class, 'zoomConnect'])->name('zoom.connect');
Route::any('zoom/callback', [LiveConsultationController::class, 'zoomCallback']);

Route::get('queue', [PatientQueueController::class, 'show'])->name('patient-queue-url');
