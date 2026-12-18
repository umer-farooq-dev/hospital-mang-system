<?php

namespace App\Utils;

use App\Models\AuditLog;
use App\Models\ClaimInvoice;
use App\Models\ClaimLine;
use App\Models\ExamOrder;
use App\Models\IpdPatientDepartment;
use App\Models\OpdPatientDepartment;
use App\Models\PatientInsurance;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Admission's daily check: every consultation, exam request and stay of a period with its payer, policy, voucher,
 * amounts and author, so the admission team can complete what the desk left empty before invoicing insurers.
 */
class AdmissionControl
{
    const TYPES = ['opd_visit', 'exam_order', 'ipd'];

    /** @return Collection<int, object> */
    public static function rows(Carbon $from, Carbon $to, ?string $type = null, bool $onlyIncomplete = false): Collection
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $rows = collect();

        if (! $type || $type === 'opd_visit') {
            $visits = OpdPatientDepartment::with('patient.patientUser', 'doctor.doctorUser', 'patientInsurance.insurance')
                ->whereBetween('appointment_date', [$from, $to])->get();
            $authors = self::authors(OpdPatientDepartment::class, $visits->pluck('id'));
            foreach ($visits as $v) {
                $rows->push(self::row('opd_visit', $v->id, $v->appointment_date, $v->patient, $v->patientInsurance, $v->voucher_number,
                    __('messages.cashier.consultation').' · '.($v->doctor->doctorUser->full_name ?? ''),
                    (float) $v->standard_charge, (float) $v->payer_amount, (float) ($v->patient_amount ?? 0), $authors[$v->id] ?? null,
                    route('opd.patient.show', $v->id)));
            }
        }

        if (! $type || $type === 'exam_order') {
            $orders = ExamOrder::with('patient.patientUser', 'patientInsurance.insurance', 'items', 'user')->whereBetween('ordered_at', [$from, $to])->get();
            foreach ($orders as $o) {
                $rows->push(self::row('exam_order', $o->id, $o->ordered_at, $o->patient, $o->patientInsurance, $o->voucher_number,
                    $o->items->pluck('description')->implode(', '), (float) $o->items->sum('total'), (float) $o->items->sum('payer_amount'),
                    (float) $o->items->sum('patient_amount'), $o->user?->full_name,
                    $o->ipd_patient_department_id ? route('ipd.patient.show', $o->ipd_patient_department_id) : null));
            }
        }

        if (! $type || $type === 'ipd') {
            $stays = IpdPatientDepartment::with('patient.patientUser', 'patientInsurance.insurance', 'bill', 'bed')
                // stays present in the period: admitted before its end and not discharged before its start
                ->where('admission_date', '<=', $to)
                ->where(fn ($q) => $q->whereNull('discharge_date')->orWhere('discharge_date', '>=', $from))
                ->get();
            $authors = self::authors(IpdPatientDepartment::class, $stays->pluck('id'));
            foreach ($stays as $s) {
                $bill = $s->bill;
                $total = $bill ? (float) $bill->gross_total + (float) $bill->other_charges : 0.0;
                $payer = $bill ? (float) $bill->payer_amount : 0.0;
                $rows->push(self::row('ipd', $s->id, $s->admission_date, $s->patient, $s->patientInsurance, $s->voucher_number,
                    __('messages.claims.admission').' · '.$s->ipd_number.($s->bed ? ' · '.$s->bed->name : ''),
                    $total, $payer, $bill ? max(0, $total - (float) $bill->reduction_amount - $payer) : 0.0, $authors[$s->id] ?? null,
                    route('ipd.patient.show', $s->id)));
            }
        }

        return $rows->when($onlyIncomplete, fn ($r) => $r->filter(fn ($row) => $row->missing)->values())
            ->sortBy(fn ($row) => $row->date?->timestamp ?? 0)->values();
    }

    private static function row(string $type, int $id, $date, $patient, ?PatientInsurance $policy, ?string $voucher, string $act,
        float $total, float $payer, float $patientShare, ?string $author, ?string $link): object
    {
        $missing = [];
        if ($policy) {
            foreach (['voucher' => $voucher, 'policy' => $policy->policy_number, 'member' => $policy->member_number] as $field => $value) {
                if (trim((string) $value) === '') {
                    $missing[] = $field;
                }
            }
        }

        return (object) ['type' => $type, 'id' => $id, 'date' => $date ? Carbon::parse($date) : null, 'patient' => $patient, 'policy' => $policy,
            'voucher' => $voucher, 'act' => $act, 'total' => $total, 'payer_amount' => $payer, 'patient_amount' => $patientShare,
            'author' => $author, 'link' => $link, 'missing' => $missing];
    }

    /** Author of each record from the audit log: id => user name. */
    private static function authors(string $class, Collection $ids): array
    {
        if ($ids->isEmpty()) {
            return [];
        }

        return AuditLog::with('user')->where('event', 'created')->where('auditable_type', $class)->whereIn('auditable_id', $ids)->get()
            ->mapWithKeys(fn ($log) => [$log->auditable_id => $log->user?->full_name])->all();
    }

    /**
     * Completes a record: voucher on the visit, exam request or stay (and on its insurer invoice lines not yet settled),
     * policy, member number and company on the patient's policy. Saved through the models, so the audit log keeps who changed what.
     */
    public static function update(string $type, int $id, array $data): void
    {
        DB::transaction(function () use ($type, $id, $data) {
            $record = match ($type) {
                'opd_visit' => OpdPatientDepartment::findOrFail($id),
                'exam_order' => ExamOrder::with('items')->findOrFail($id),
                'ipd' => IpdPatientDepartment::with('bill')->findOrFail($id),
            };
            $voucher = trim((string) ($data['voucher_number'] ?? '')) ?: null;
            if ($voucher !== $record->voucher_number) {
                $record->voucher_number = $voucher;
                $record->save();
                $sources = match ($type) {
                    'opd_visit' => [['opd_visit', [$id]]],
                    'exam_order' => [['exam_item', $record->items->pluck('id')->all()]],
                    'ipd' => [['ipd_bill', $record->bill ? [$record->bill->id] : []]],
                };
                foreach ($sources as [$sourceType, $sourceIds]) {
                    ClaimLine::where('source_type', $sourceType)->whereIn('source_id', $sourceIds)->where('status', ClaimLine::PENDING)
                        ->whereHas('invoice', fn ($q) => $q->where('status', '!=', ClaimInvoice::CANCELLED))
                        ->get()->each(fn ($line) => $line->update(['voucher_number' => $voucher]));
                }
            }
            $policy = $record->patientInsurance;
            if ($policy) {
                foreach (['policy_number', 'member_number', 'group_name'] as $field) {
                    if (array_key_exists($field, $data)) {
                        $policy->{$field} = trim((string) $data[$field]) ?: null;
                    }
                }
                if ($policy->isDirty()) {
                    $policy->save();
                }
            }
        });
    }
}
