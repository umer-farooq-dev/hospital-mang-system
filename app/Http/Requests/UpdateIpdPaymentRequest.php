<?php

namespace App\Http\Requests;

use App\Models\IpdCharge;
use App\Models\IpdPatientDepartment;
use App\Models\IpdPayment;
use Illuminate\Foundation\Http\FormRequest;

class UpdateIpdPaymentRequest extends FormRequest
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

        // at most what the patient still owes on the stay, this payment's old amount given back
        $ipd = IpdPatientDepartment::findOrFail($this->request->get('ipd_patient_department_id'));
        $totalCharges = \App\Repositories\IpdBillRepository::outstanding($ipd, (float) ($this->route('ipdPayment')?->amount ?? 0));
        $rules['amount'] = "required|numeric|between:1,$totalCharges";

        return $rules;
    }
}
