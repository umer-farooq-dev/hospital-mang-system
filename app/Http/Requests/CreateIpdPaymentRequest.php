<?php

namespace App\Http\Requests;

use App\Models\IpdBill;
use App\Models\IpdCharge;
use App\Models\IpdPatientDepartment;
use App\Models\IpdPayment;
use Illuminate\Foundation\Http\FormRequest;

class CreateIpdPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $amount = $this->request->get('amount');
        $this->request->set('amount', removeCommaFromNumbers($amount));
    }

    /**
     * Get the validation rules that apply to the request.
     */
        public function rules(): array
        {
            $rules = IpdPayment::$rules;

            // at most what the patient still owes on the whole stay (beds, daily fees, acts, exams, pharmacy)
            $ipd = IpdPatientDepartment::findOrFail($this->request->get('ipd_patient_department_id'));
            $maxAmount = \App\Repositories\IpdBillRepository::outstanding($ipd);
            $rules['amount'] = "required|numeric|between:1,$maxAmount";

            return $rules;
        }
}
