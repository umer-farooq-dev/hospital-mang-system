<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateIpdBillRequest;
use App\Models\IpdConsultantRegister;
use App\Models\IpdDiagnosis;
use App\Models\IpdPatientDepartment;
use App\Models\IpdPrescription;
use App\Repositories\IpdBillRepository;
use \PDF;

class IpdBillController extends AppBaseController
{
    /** @var IpdBillRepository */
    private $ipdBillRepository;

    public function __construct(IpdBillRepository $ipdBillRepo)
    {
        $this->ipdBillRepository = $ipdBillRepo;
    }

    public function store(CreateIpdBillRequest $request)
    {
        $input = $request->all();
        $new = empty($input['bill_id']);
        $bill = $this->ipdBillRepository->saveBill($input);
        $message = $new ? __('messages.ipd_bill.generated', ['amount' => formatMoney(max(0, (float) $bill->net_payable_amount))])
            : __('messages.bill.bill').' '.__('messages.common.saved_successfully');

        return $this->sendResponse($bill, $message);
    }

    /** Reopen an issued bill to add or remove items; the reason is kept in the stay's traceability. */
    public function reopen(\Illuminate\Http\Request $request, IpdPatientDepartment $ipdPatientDepartment)
    {
        $reason = $request->validate(['reason' => 'required|string|min:3|max:1000'])['reason'];
        IpdBillRepository::reopen($ipdPatientDepartment, $reason, getLoggedInUserId());

        return $this->sendSuccess(__('messages.bill_revision.reopened'));
    }

    /** The insurer's invoice of the stay at discharge, in the clinic's format (made once, then reprinted). */
    public function insurerInvoice(IpdPatientDepartment $ipdPatientDepartment)
    {
        $invoice = \App\Models\ClaimInvoice::forStay($ipdPatientDepartment, getLoggedInUserId());
        if (! $invoice) {
            \Laracasts\Flash\Flash::error(__('messages.ipd_bill_extra.insurer_invoice_none'));

            return redirect()->route('ipd.patient.show', $ipdPatientDepartment->id);
        }
        $invoice->load('insurance', 'lines.patient.patientUser', 'lines.policy');

        return view('claims.print_detail', ['invoice' => $invoice, 'settings' => getSettingValue(),
            'texts' => \App\Models\Setting::whereIn('key', ['claim_header_legal', 'claim_payment_terms', 'claim_payment_mode', 'claim_footer', 'claim_signatory'])->pluck('value', 'key'),
            'patients' => \App\Utils\ClaimPrint::patients($invoice)]);
    }

    /** Interim bill: the bill so far, printable at any time without discharging. */
    public function interimBill(IpdPatientDepartment $ipdPatientDepartment)
    {
        $bill = $this->ipdBillRepository->getBillList($ipdPatientDepartment);
        $ipdPatientDepartment->load('patient.patientUser', 'doctor.doctorUser');

        return view('ipd_bills.interim', ['bill' => $bill, 'ipd' => $ipdPatientDepartment, 'settings' => getSettingValue()]);
    }

    public function ipdBillConvertToPdf(IpdPatientDepartment $ipdPatientDepartment)
    {
        if(app()->getLocale() == "zh"){
            app()->setLocale("en");
        }

        $data = $this->ipdBillRepository->getSyncListForCreate();

        $data['bill'] = $this->ipdBillRepository->getBillList($ipdPatientDepartment);
        $data['currencySymbol'] = getCurrencySymbol();
        $pdf = PDF::loadView('ipd_bills.bill_pdf', $data);

        return $pdf->stream('bill.pdf');
    }

    public function ipdDischargePatientToPdf(IpdPatientDepartment $ipdPatientDepartment)
    {
        if(app()->getLocale() == "zh"){
            app()->setLocale("en");
        }

        $data = $this->ipdBillRepository->getSyncListForCreate();

        $data['bill'] = $this->ipdBillRepository->getBillList($ipdPatientDepartment);
        $data['diagnosis'] = IpdDiagnosis::whereIpdPatientDepartmentId($ipdPatientDepartment->id)->get();
        $data['instructions'] = IpdConsultantRegister::with('doctor.doctorUser')->where('ipd_patient_department_id',$ipdPatientDepartment->id)->get();
        $data['ipdPrescriptions'] = IpdPrescription::with(['patient','ipdPrescriptionItems'])->where('ipd_patient_department_id', $ipdPatientDepartment->id)->get();

        $data['currencySymbol'] = getCurrencySymbol();
    
        $pdf = PDF::loadView('ipd_bills.discharge_slip', $data);

        return $pdf->stream('discharge.pdf');
    }
}
