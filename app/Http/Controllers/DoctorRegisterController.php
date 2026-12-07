<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\ExamOrder;
use App\Models\OpdPatientDepartment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laracasts\Flash\Flash;

/**
 * Doctors' register for the department secretaries: the consultations and acts of a doctor over a period,
 * move a line to the right doctor, remove a line entered by mistake (only while it is unpaid). Every change is in the audit log.
 */
class DoctorRegisterController extends AppBaseController
{
    public function index(Request $request)
    {
        $from = Carbon::parse($request->input('from') ?: now())->startOfDay();
        $to = Carbon::parse($request->input('to') ?: $from)->endOfDay();
        $doctorId = $request->integer('doctor_id') ?: null;
        $doctors = Doctor::with('doctorUser')->get()->filter(fn ($d) => $d->doctorUser)->sortBy('doctorUser.full_name')
            ->mapWithKeys(fn ($d) => [$d->id => $d->doctorUser->full_name])->all();
        $visits = $doctorId ? OpdPatientDepartment::with('patient.patientUser')->where('doctor_id', $doctorId)
            ->whereBetween('appointment_date', [$from, $to])->orderBy('appointment_date')->get() : collect();
        $orders = $doctorId ? ExamOrder::with('patient.patientUser', 'items')->where('doctor_id', $doctorId)
            ->whereBetween('ordered_at', [$from, $to])->orderBy('ordered_at')->get() : collect();

        return view('doctor_register.index', [
            'doctors' => $doctors, 'doctorId' => $doctorId, 'from' => $from, 'to' => $to, 'visits' => $visits, 'orders' => $orders,
            'paidVisits' => self::paid('opd_visit', $visits->pluck('id')->all()),
            'paidItems' => self::paid('exam_item', $orders->flatMap->items->pluck('id')->all()),
        ]);
    }

    public function updateVisit(Request $request, OpdPatientDepartment $visit)
    {
        $visit->update(['doctor_id' => $this->doctor($request)]); // audited by the model listener
        Flash::success(__('messages.doctor_register.moved'));

        return back();
    }

    public function updateOrder(Request $request, ExamOrder $order)
    {
        $order->update(['doctor_id' => $this->doctor($request)]);
        Flash::success(__('messages.doctor_register.moved'));

        return back();
    }

    public function destroyVisit(OpdPatientDepartment $visit)
    {
        if (self::paid('opd_visit', [$visit->id])) {
            Flash::error(__('messages.doctor_register.paid'));
        } else {
            $visit->delete();
            Flash::success(__('messages.doctor_register.removed'));
        }

        return back();
    }

    public function destroyOrder(ExamOrder $order)
    {
        $order->load('items');
        if (self::paid('exam_item', $order->items->pluck('id')->all()) || $order->items->contains(fn ($i) => $i->status !== 'ordered')) {
            Flash::error(__('messages.doctor_register.paid'));
        } else {
            DB::transaction(function () use ($order) {
                $order->items->each->delete();
                $order->delete();
            });
            Flash::success(__('messages.doctor_register.removed'));
        }

        return back();
    }

    private function doctor(Request $request): int
    {
        return (int) $request->validate(['doctor_id' => 'required|integer|exists:doctors,id'])['doctor_id'];
    }

    /** Ids among these that a valid (not cancelled) receipt has paid. */
    private static function paid(string $type, array $ids): array
    {
        return $ids ? DB::table('receipt_lines')->join('receipts', 'receipts.id', '=', 'receipt_lines.receipt_id')
            ->where('receipt_lines.payable_type', $type)->whereIn('receipt_lines.payable_id', $ids)->whereNull('receipts.voided_at')
            ->pluck('receipt_lines.payable_id')->map(fn ($id) => (int) $id)->unique()->values()->all() : [];
    }
}
