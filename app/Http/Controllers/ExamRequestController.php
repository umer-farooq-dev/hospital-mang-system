<?php

namespace App\Http\Controllers;

use App\Models\ExamRequest;
use App\Models\OpdPatientDepartment;
use App\Models\Setting;
use Flash;
use Illuminate\Http\Request;

/** Exams prescribed during the consultation, printed for the patient and paid at the desk. */
class ExamRequestController extends AppBaseController
{
    public function store(Request $request, OpdPatientDepartment $opdPatientDepartment)
    {
        $input = $request->validate(ExamRequest::rules(), [], [
            'tests' => __('messages.exam_orders.exams'), 'outside_exams' => __('messages.exam_requests.outside'), 'clinical_info' => __('messages.exam_requests.clinical_info')]);

        $examRequest = ExamRequest::create([
            'number' => ExamRequest::newNumber(),
            'patient_id' => $opdPatientDepartment->patient_id,
            'doctor_id' => $opdPatientDepartment->doctor_id,
            'opd_patient_department_id' => $opdPatientDepartment->id,
            'tests' => array_values(array_unique($input['tests'] ?? [])),
            'outside_exams' => $input['outside_exams'] ?? null,
            'clinical_info' => $input['clinical_info'] ?? null,
            'user_id' => auth()->id(),
        ]);
        Flash::success(__('messages.exam_requests.saved', ['number' => $examRequest->number]));

        return redirect(route('opd.patient.show', $opdPatientDepartment->id).'#opdExamRequests');
    }

    public function show(ExamRequest $examRequest)
    {
        $examRequest->load('patient.patientUser', 'doctor.doctorUser', 'doctor.department');

        return view('exam_requests.print', ['examRequest' => $examRequest, 'names' => ExamRequest::names($examRequest->tests ?? []),
            'settings' => Setting::all()->keyBy('key')]);
    }

    /** Only a request whose exams were not yet taken to the cashier can be cancelled. */
    public function destroy(ExamRequest $examRequest)
    {
        if ($examRequest->placed_tests) {
            Flash::error(__('messages.exam_requests.already_paid'));
        } else {
            $examRequest->update(['cancelled_at' => now()]);
            Flash::success(__('messages.exam_requests.cancelled'));
        }

        return redirect(route('opd.patient.show', $examRequest->opd_patient_department_id).'#opdExamRequests');
    }
}
