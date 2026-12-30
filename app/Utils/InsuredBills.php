<?php

namespace App\Utils;

use App\Models\ClaimInvoice;
use App\Models\ClaimLine;
use App\Models\ExamOrder;
use App\Models\IpdBill;
use App\Models\MedicineBill;
use App\Models\OpdPatientDepartment;
use App\Models\PatientInsurance;
use App\Models\ReceiptLine;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The insured patients' bills of a period ("Table FACTURE" of the old software): each consultation, exam request,
 * pharmacy bill and stay bill with an insurer share, its company, policy, voucher, amounts and whether it is
 * already on an insurer invoice (and paid).
 */
class InsuredBills
{
    const TYPES = ['opd_visit', 'exam_order', 'medicine_bill', 'ipd_bill'];

    const STATES = ['open', 'invoiced', 'paid'];

    /** @return Collection<int, object> */
    public static function rows(Carbon $from, Carbon $to, ?string $type = null): Collection
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $rows = collect();
        $insured = fn ($q) => $q->whereNotNull('patient_insurance_id');

        if (! $type || $type === 'opd_visit') {
            foreach (OpdPatientDepartment::with('patient.patientUser', 'patientInsurance.insurance', 'doctor.doctorUser')->where($insured)
                ->where('payer_amount', '>', 0)->whereBetween('appointment_date', [$from, $to])->get() as $v) {
                $rows->push(self::row('opd_visit', $v->opd_number, $v->appointment_date, $v, $v->voucher_number,
                    trim(__('messages.cashier.consultation').' · '.($v->doctor->doctorUser->full_name ?? ''), ' ·'),
                    (float) $v->standard_charge, 0, (float) ($v->patient_amount ?? 0), (float) $v->payer_amount, [['opd_visit', [$v->id]]], route('opd.patient.show', $v->id), $v->created_by));
            }
        }
        if (! $type || $type === 'exam_order') {
            $orders = ExamOrder::with('patient.patientUser', 'patientInsurance.insurance', 'items')->where($insured)
                ->where(fn ($q) => $q->whereNull('ipd_patient_department_id')->orWhere('supplementary', true))->whereBetween('ordered_at', [$from, $to])->get();
            foreach ($orders->filter(fn ($o) => $o->items->sum('payer_amount') > 0) as $o) {
                $rows->push(self::row('exam_order', 'DE-'.$o->id, $o->ordered_at, $o, $o->voucher_number, $o->items->pluck('description')->implode(', '),
                    (float) $o->items->sum('total'), (float) $o->items->sum('discount_amount'), (float) $o->items->sum('patient_amount'), (float) $o->items->sum('payer_amount'),
                    [['exam_item', $o->items->pluck('id')->all()]], null, $o->user_id));
            }
        }
        if (! $type || $type === 'medicine_bill') {
            foreach (MedicineBill::with('patient.patientUser', 'patientInsurance.insurance')->where($insured)->whereNull('ipd_patient_department_id')
                ->where('payer_amount', '>', 0)->whereBetween('bill_date', [$from, $to])->get() as $b) {
                $rows->push(self::row('medicine_bill', $b->bill_number, $b->bill_date, $b, null, __('messages.ipd_bill_extra.pharmacy'),
                    (float) $b->net_amount, 0, $b->patientShare(), (float) $b->payer_amount, [['medicine_bill', [$b->id]]], null, $b->dispensed_by));
            }
        }
        if (! $type || $type === 'ipd_bill') {
            $bills = IpdBill::with('ipdPatient.patient.patientUser', 'ipdPatient.patientInsurance.insurance')->where('payer_amount', '>', 0)
                ->whereBetween('created_at', [$from, $to])->whereHas('ipdPatient', $insured)->get();
            foreach ($bills as $bill) {
                $ipd = $bill->ipdPatient;
                $total = (float) $bill->gross_total + (float) $bill->other_charges;
                $rows->push(self::row('ipd_bill', $ipd->ipd_number, $ipd->discharge_date ?? $bill->created_at, $ipd, $ipd->voucher_number,
                    __('messages.claims.admission'), $total, (float) $bill->reduction_amount,
                    round(max(0, $total - (float) $bill->reduction_amount - (float) $bill->payer_amount), 2), (float) $bill->payer_amount,
                    [['ipd_bill', [$bill->id]]], route('ipd.patient.show', $ipd->id)));
            }
        }

        self::attachClaims($rows);
        self::attachOperators($rows);

        return $rows->sortBy(fn ($r) => [Str::lower(Str::ascii($r->company ?? 'zzz')), Str::lower(Str::ascii($r->patient_name)), $r->date?->timestamp])->values();
    }

    /**
     * One insured bill as the insurer's printed invoice (the paper stapled to the patient's voucher): an unsaved
     * invoice with its lines, printed like a claim's detailed invoice. Null when the bill has no insurer share.
     */
    public static function invoice(string $type, int $id): ?ClaimInvoice
    {
        $lines = new \Illuminate\Database\Eloquent\Collection();
        $line = fn (array $values) => $lines->push(new ClaimLine($values + ['status' => ClaimLine::PENDING]));
        switch ($type) {
            case 'opd_visit':
                $v = OpdPatientDepartment::with('doctor.doctorUser')->find($id);
                if (! $v || ! $v->patient_insurance_id || (float) $v->payer_amount <= 0) {
                    return null;
                }
                [$ref, $date, $policyId] = [$v->opd_number, $v->appointment_date, $v->patient_insurance_id];
                $line(['source_type' => 'opd_visit', 'source_id' => $v->id, 'patient_id' => $v->patient_id, 'patient_insurance_id' => $policyId,
                    'voucher_number' => $v->voucher_number, 'service_date' => $date,
                    'description' => trim(__('messages.cashier.consultation').' · '.($v->doctor->doctorUser->full_name ?? ''), ' ·'),
                    'total' => (float) $v->standard_charge, 'patient_amount' => (float) ($v->patient_amount ?? 0), 'payer_amount' => (float) $v->payer_amount]);
                break;
            case 'exam_order':
                $o = ExamOrder::with('items')->find($id);
                if (! $o || ! $o->patient_insurance_id) {
                    return null;
                }
                [$ref, $date, $policyId] = ['DE-'.$o->id, $o->ordered_at, $o->patient_insurance_id];
                foreach ($o->items->filter(fn ($i) => (float) $i->payer_amount > 0) as $item) {
                    $line(['source_type' => 'exam_item', 'source_id' => $item->id, 'patient_id' => $o->patient_id, 'patient_insurance_id' => $policyId,
                        'voucher_number' => $o->voucher_number, 'service_date' => $date, 'description' => (string) $item->description,
                        'total' => (float) $item->total, 'patient_amount' => (float) $item->patient_amount, 'payer_amount' => (float) $item->payer_amount]);
                }
                break;
            case 'medicine_bill':
                $b = MedicineBill::find($id);
                if (! $b || ! $b->patient_insurance_id || (float) $b->payer_amount <= 0) {
                    return null;
                }
                [$ref, $date, $policyId] = [$b->bill_number, $b->bill_date, $b->patient_insurance_id];
                $line(['source_type' => 'medicine_bill', 'source_id' => $b->id, 'patient_id' => $b->patient_id, 'patient_insurance_id' => $policyId,
                    'voucher_number' => null, 'service_date' => $date, 'description' => __('messages.ipd_bill_extra.pharmacy').' · '.$b->bill_number,
                    'total' => (float) $b->net_amount, 'patient_amount' => $b->patientShare(), 'payer_amount' => (float) $b->payer_amount]);
                break;
            case 'ipd_bill':
                $bill = IpdBill::with('ipdPatient')->find($id);
                $ipd = $bill?->ipdPatient;
                if (! $ipd || ! $ipd->patient_insurance_id || (float) $bill->payer_amount <= 0) {
                    return null;
                }
                $total = (float) $bill->gross_total + (float) $bill->other_charges;
                [$ref, $date, $policyId] = [$ipd->ipd_number, $ipd->discharge_date ?? $bill->created_at, $ipd->patient_insurance_id];
                $line(['source_type' => 'ipd_bill', 'source_id' => $bill->id, 'patient_id' => $ipd->patient_id, 'patient_insurance_id' => $policyId,
                    'voucher_number' => $ipd->voucher_number, 'service_date' => $date, 'description' => __('messages.claims.admission').' · '.$ipd->ipd_number,
                    'total' => $total, 'patient_amount' => round(max(0, $total - (float) $bill->reduction_amount - (float) $bill->payer_amount), 2),
                    'payer_amount' => (float) $bill->payer_amount]);
                break;
            default:
                return null;
        }
        if ($lines->isEmpty()) {
            return null;
        }
        $policy = PatientInsurance::with('insurance')->find($policyId);
        $invoice = new ClaimInvoice(['number' => $ref, 'issued_on' => Carbon::parse($date)->toDateString(), 'insurance_id' => $policy?->insurance_id]);
        $invoice->setRelation('insurance', $policy?->insurance);
        $invoice->setRelation('lines', $lines);

        return $invoice;
    }

    /** The insured bills a receipt paid, as [type, id] pairs for invoice(). */
    public static function forReceipt(\App\Models\Receipt $receipt): Collection
    {
        $receipt->loadMissing('lines');

        return $receipt->lines->map(function ($l) {
            return match ($l->payable_type) {
                'opd_visit', 'medicine_bill' => [$l->payable_type, (int) $l->payable_id],
                'exam_item' => ($order = \App\Models\ExamOrderItem::find($l->payable_id)?->exam_order_id) ? ['exam_order', (int) $order] : null,
                'ipd_payment' => ($ipd = \App\Models\IpdPayment::find($l->payable_id)?->ipd_patient_department_id)
                    && ($bill = IpdBill::where('ipd_patient_department_id', $ipd)->value('id')) ? ['ipd_bill', (int) $bill] : null,
                default => null,
            };
        })->filter()->unique(fn ($k) => $k[0].':'.$k[1])
            ->map(fn ($k) => self::invoice($k[0], $k[1]))->filter()->values();
    }

    private static function row(string $type, ?string $ref, $date, $record, ?string $voucher, string $act, float $total, float $reduction,
        float $patientShare, float $payer, array $sources, ?string $link, $creatorId = null): object
    {
        $policy = $record->patientInsurance;

        return (object) ['type' => $type, 'ref' => $ref, 'date' => $date ? Carbon::parse($date) : null,
            'patient_name' => $record->patient->patientUser->full_name ?? '', 'patient_code' => $record->patient->patient_unique_id ?? '',
            'voucher' => $voucher, 'act' => $act, 'total' => $total, 'reduction' => $reduction, 'patient_amount' => $patientShare, 'payer_amount' => $payer,
            'insurance_id' => $policy?->insurance_id, 'insurer' => $policy?->insurance?->name, 'company' => trim((string) $policy?->group_name) ?: null,
            'policy_number' => $policy?->policy_number, 'sources' => $sources, 'link' => $link, 'state' => 'open', 'invoices' => collect(),
            'operator_id' => $creatorId ? (int) $creatorId : null, 'operator' => null,
            'print_id' => $type === 'ipd_bill' ? ($sources[0][1][0] ?? null) : $record->id];
    }

    /** Who handled each row: the cashier of its (valid) receipt, else who registered it. */
    private static function attachOperators(Collection $rows): void
    {
        $sources = $rows->flatMap(fn ($r) => $r->sources)->groupBy(0);
        $cashiers = collect();
        if ($sources->isNotEmpty()) {
            $cashiers = ReceiptLine::query()->join('receipts', 'receipts.id', '=', 'receipt_lines.receipt_id')->whereNull('receipts.voided_at')
                ->where(function ($q) use ($sources) {
                    foreach ($sources as $sourceType => $groups) {
                        $q->orWhere(fn ($w) => $w->where('payable_type', $sourceType)->whereIn('payable_id', $groups->flatMap(fn ($g) => $g[1])->all()));
                    }
                })->orderBy('receipts.id')->get(['receipt_lines.payable_type', 'receipt_lines.payable_id', 'receipts.user_id'])
                ->mapWithKeys(fn ($l) => [$l->payable_type.':'.$l->payable_id => (int) $l->user_id]);
        }
        foreach ($rows as $row) {
            $cashier = collect($row->sources)->flatMap(fn ($s) => array_map(fn ($id) => $cashiers[$s[0].':'.$id] ?? null, $s[1]))->filter()->first();
            $row->operator_id = $cashier ?: $row->operator_id;
        }
        $names = User::whereIn('id', $rows->pluck('operator_id')->filter()->unique())->get()->mapWithKeys(fn ($u) => [$u->id => $u->full_name]);
        foreach ($rows as $row) {
            $row->operator = $row->operator_id ? ($names[$row->operator_id] ?? null) : null;
        }
    }

    /** Insurer invoices (not cancelled) holding each row's lines: state open / invoiced / paid. */
    private static function attachClaims(Collection $rows): void
    {
        $keys = $rows->flatMap(fn ($r) => collect($r->sources)->flatMap(fn ($s) => array_map(fn ($id) => $s[0].':'.$id, $s[1])));
        if ($keys->isEmpty()) {
            return;
        }
        $lines = ClaimLine::with('invoice')->whereHas('invoice', fn ($q) => $q->where('status', '!=', ClaimInvoice::CANCELLED))
            ->where('status', '!=', ClaimLine::RESUBMIT)
            ->where(function ($q) use ($rows) {
                foreach ($rows->flatMap(fn ($r) => $r->sources)->groupBy(0) as $sourceType => $groups) {
                    $q->orWhere(fn ($w) => $w->where('source_type', $sourceType)->whereIn('source_id', $groups->flatMap(fn ($g) => $g[1])->all()));
                }
            })->get()->groupBy(fn ($l) => $l->source_type.':'.$l->source_id);

        foreach ($rows as $row) {
            $mine = collect($row->sources)->flatMap(fn ($s) => collect($s[1])->flatMap(fn ($id) => $lines[$s[0].':'.$id] ?? collect()));
            if ($mine->isEmpty()) {
                continue;
            }
            $row->invoices = $mine->pluck('invoice')->unique('id')->values();
            $row->state = $mine->every(fn ($l) => $l->status === ClaimLine::PAID) ? 'paid' : 'invoiced';
        }
    }
}
