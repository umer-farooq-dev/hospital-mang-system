<?php

namespace App\Http\Requests;

use App\Models\OpdPrescription;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOpdPrescriptionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(OpdPrescription::cleanLines($this->all()));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = OpdPrescription::$rules;

        return $rules;
    }

    public function attributes(): array
    {
        return ['other_medicines' => __('messages.opd_prescription.other_medicines')];
    }
}
