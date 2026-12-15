<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorStatementLine extends Model
{
    const KINDS = ['consultation', 'exam', 'operation', 'fixed', 'hours', 'other', 'withholding'];

    protected $fillable = ['doctor_statement_id', 'kind', 'source_type', 'source_id', 'line_date', 'description', 'base_amount', 'percent', 'amount'];

    protected $casts = ['base_amount' => 'float', 'percent' => 'float', 'amount' => 'float', 'line_date' => 'date'];

    /** Patient, act and receipt number of the line, as on the clinic's sheet for the visiting doctors. */
    public function details(): array
    {
        $patient = null;
        $act = $this->description;
        $receipt = null;
        if ($this->source_type === 'opd_visit' && ($visit = OpdPatientDepartment::with('patient.patientUser')->find($this->source_id))) {
            $patient = $visit->patient?->patientUser?->full_name;
            $act = __('messages.cashier.consultation');
        } elseif ($this->source_type === 'exam_item' && ($item = ExamOrderItem::with('order.patient.patientUser')->find($this->source_id))) {
            $patient = $item->order?->patient?->patientUser?->full_name;
            $act = $item->description;
        } elseif ($this->source_type === 'operation' && ($op = IpdOperation::find($this->source_id))) {
            $patient = IpdPatientDepartment::with('patient.patientUser')->find($op->ipd_patient_department_id)?->patient?->patientUser?->full_name;
        }
        if (in_array($this->source_type, ['opd_visit', 'exam_item'], true)) {
            $receipt = ReceiptLine::where(['payable_type' => $this->source_type, 'payable_id' => $this->source_id])
                ->whereHas('receipt', fn ($q) => $q->whereNull('voided_at'))->with('receipt')->latest('id')->first()?->receipt?->receipt_number;
        }

        return ['patient' => $patient, 'act' => $act, 'receipt' => $receipt];
    }
}
