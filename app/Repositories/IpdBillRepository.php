<?php

namespace App\Repositories;

use App\Models\BedAssign;
use App\Models\Doctor;
use App\Models\IpdBill;
use App\Models\IpdCharge;
use App\Models\IpdPatientDepartment;
use App\Models\IpdPayment;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\Receptionist;
use App\Models\Setting;
use App\Models\User;

class IpdBillRepository extends BaseRepository
{
    protected $fieldSearchable = [
        'total_payments',
        'gross_total',
        'discount_in_percentage',
        'tax_in_percentage',
        'other_charges',
        'net_payable_amount',
    ];

    public function getFieldsSearchable()
    {
        return $this->fieldSearchable;
    }

    public function model()
    {
        return IpdBill::class;
    }

    /** Advances on this admission's bill: those it already took, plus the patient's unused ones (often paid before admission). */
    public static function advancesFor(IpdPatientDepartment $ipd)
    {
        return \App\Models\AdvancedPayment::where('patient_id', $ipd->patient_id)
            ->where(fn ($q) => $q->where('ipd_patient_department_id', $ipd->id)->orWhereNull('ipd_patient_department_id'));
    }

    /** Part of the stay's advances already given back to the patient (partial refunds at the cashier). */
    public static function advanceReturned(IpdPatientDepartment $ipd): float
    {
        return round((float) \App\Models\Refund::where('partial', true)->where('ipd_patient_department_id', $ipd->id)->sum('amount'), 2);
    }

    /** Advance left to give back: what the advances cover beyond everything the patient owes on the stay. */
    public function advanceToReturn(IpdPatientDepartment $ipd): float
    {
        $bill = $this->getBillList($ipd);

        return max(0, round(-(float) $bill['net_payable_amount'], 2));
    }

    /** Stops the discharge (saving the bill) while the admin's checklist or balance rule is not met. */
    public function assertCanDischarge(IpdPatientDepartment $ipd, array $input): void
    {
        $settings = Setting::whereIn('key', ['discharge_block_unpaid', 'discharge_require_checklist'])->pluck('value', 'key');
        $blockUnpaid = ($settings['discharge_block_unpaid'] ?? '0') === '1';
        $requireChecklist = ($settings['discharge_require_checklist'] ?? '0') === '1';
        if (! $blockUnpaid && ! $requireChecklist) {
            return;
        }
        $balance = 0.0;
        if ($blockUnpaid) {
            $bill = $this->getBillList($ipd);
            $balance = self::netPayable(['charges' => (float) $bill['total_charges'], 'bed' => (float) $bill['bed_charges'],
                'other' => (float) ($input['other_charges'] ?? 0), 'discount_percent' => (float) ($input['discount_in_percentage'] ?? 0),
                'tax_percent' => (float) ($input['tax_in_percentage'] ?? 0), 'cover' => (float) $bill['cover_amount'],
                'payments' => (float) $bill['total_payment'], 'advances' => (float) $bill['advances_total']]);
        }
        $reasons = IpdPatientDepartment::dischargeBlockers(\App\Models\MasterListItem::options('discharge_check'), $ipd->discharge_checks,
            $balance, $requireChecklist, $blockUnpaid);
        if ($reasons) {
            throw \Illuminate\Validation\ValidationException::withMessages(['discharge' => implode(' ', $reasons)]);
        }
    }

    /** Package (priced from the admission's list) and the patient's pharmacy bills during the stay. */
    public function extraLines(IpdPatientDepartment $ipd, $list)
    {
        $lines = collect();
        $admitted = \Illuminate\Support\Carbon::parse($ipd->admission_date);
        if ($ipd->package) {
            $lines->push(['key' => 'package', 'type' => __('messages.ipd_patient.package'), 'description' => $ipd->package->name, 'date' => $admitted, 'kind' => 'hospitalisation',
                'amount' => $list ? $list->priceFor($ipd->package, $admitted) : (float) $ipd->package->total_amount]);
        }
        // Daily fees of the stay (e.g. visit, nursing care): as many days as the room is charged.
        $days = $this->dailyUnits($ipd, $list);
        $default = \App\Models\PriceList::defaultList();
        foreach (self::dailyCharges() as $charge) {
            $notCovered = \App\Models\ItemPrice::notCovered($charge, $ipd->patientInsurance?->insurance);
            // what no insurer covers is paid at the cash price, as an uncovered consultation
            $priceList = $notCovered ? ($default ?? $list) : $list;
            $unit = $priceList ? $priceList->priceFor($charge, $admitted) : (float) $charge->standard_charge;
            if ($unit <= 0) {
                continue;
            }
            $lines->push(['key' => 'daily:'.$charge->id, 'type' => __('messages.ipd_daily.daily_fee'), 'date' => $admitted, 'kind' => 'hospitalisation',
                'description' => $charge->code.' · '.$days.' '.__('messages.ipd_daily.days').' × '.formatMoney($unit),
                'amount' => round($days * $unit, 2), 'units' => $days, 'charge_category_id' => $charge->charge_category_id,
                'not_covered' => $notCovered]);
        }
        // Fees billed once per stay (e.g. prise de voie veineuse); a bill issued before they were set keeps its lines.
        $since = Setting::where('key', 'ipd_stay_charges_since')->value('value');
        $billedBefore = $ipd->bill && $since && $ipd->bill->created_at && $ipd->bill->created_at->lt(\Illuminate\Support\Carbon::parse($since));
        foreach ($billedBefore ? [] : self::stayChargesFor($ipd) as $charge) {
            $notCovered = \App\Models\ItemPrice::notCovered($charge, $ipd->patientInsurance?->insurance);
            $priceList = $notCovered ? ($default ?? $list) : $list;
            $unit = $priceList ? $priceList->priceFor($charge, $admitted) : (float) $charge->standard_charge;
            if ($unit <= 0) {
                continue;
            }
            $lines->push(['key' => 'stay:'.$charge->id, 'type' => __('messages.ipd_daily.stay_fee'), 'date' => $admitted, 'kind' => 'hospitalisation',
                'description' => $charge->code, 'amount' => round($unit, 2), 'units' => 1,
                'charge_category_id' => $charge->charge_category_id, 'not_covered' => $notCovered]);
        }
        // Operations priced by K (not cancelled).
        foreach (\App\Models\IpdOperation::with('operations')->where('ipd_patient_department_id', $ipd->id)->orderBy('operation_date')->get() as $operation) {
            if ($operation->isBillable() && $operation->total_fee > 0) {
                $lines->push(['key' => 'op:'.$operation->id, 'type' => __('messages.ot.operation'), 'description' => ($operation->operations->name ?? '') . ' (' . $operation->ref_no . ')',
                    'date' => \Illuminate\Support\Carbon::parse($operation->operation_date), 'amount' => $operation->total_fee, 'kind' => 'act']);
            }
        }
        foreach (self::medicineBillsFor($ipd)->orderBy('bill_date')->get() as $medicineBill) {
            $lines->push(['key' => 'pharmacy:'.$medicineBill->id, 'type' => __('messages.ipd_bill_extra.pharmacy'), 'description' => $medicineBill->bill_number,
                'date' => \Illuminate\Support\Carbon::parse($medicineBill->bill_date), 'amount' => (float) $medicineBill->net_amount, 'kind' => 'pharmacy']);
        }

        return $lines;
    }

    /** What the patient still owes on the stay (the saved bill once generated), plus $back already counted in it. */
    public static function outstanding(IpdPatientDepartment $ipd, float $back = 0): float
    {
        $due = $ipd->bill ? (float) $ipd->bill->net_payable_amount : (float) app(self::class)->getBillList($ipd)['net_payable_amount'];

        return round(max(0, $due) + $back, 2);
    }

    /** Who did what on the stay: money taken (with the cashier), products billed (with who billed), medicines given (with the nurse). */
    public static function traceability(IpdPatientDepartment $ipd): array
    {
        $paymentIds = IpdPayment::where('ipd_patient_department_id', $ipd->id)->pluck('id');
        $cautionIds = \App\Models\AdvancedPayment::where('ipd_patient_department_id', $ipd->id)->pluck('id');
        $money = \App\Models\ReceiptLine::with('receipt.user', 'receipt.payments')
            ->where(fn ($q) => $q->where(fn ($q) => $q->where('payable_type', 'ipd_payment')->whereIn('payable_id', $paymentIds))
                ->orWhere(fn ($q) => $q->where('payable_type', 'advance_payment')->whereIn('payable_id', $cautionIds))
                ->orWhere(fn ($q) => $q->where('payable_type', 'ipd_bill')->whereIn('payable_id', IpdBill::where('ipd_patient_department_id', $ipd->id)->pluck('id'))))
            ->get()->sortBy(fn ($l) => $l->receipt->created_at)->values();
        $names = fn ($id) => $id ? (User::find($id)?->full_name ?? '') : '';
        $products = self::medicineBillsFor($ipd)->with('saleMedicine.medicine')->orderBy('bill_date')->get()
            ->flatMap(fn ($bill) => $bill->saleMedicine->map(fn ($s) => ['date' => \Illuminate\Support\Carbon::parse($bill->bill_date), 'bill' => $bill->bill_number,
                'product' => $s->medicine->name ?? '', 'qty' => $s->sale_quantity, 'amount' => (float) $s->sale_price * $s->sale_quantity,
                'by' => $names($bill->dispensed_by ?? null)]));
        $given = \App\Models\MedicationAdministration::with('item.medicine')->where('ipd_patient_department_id', $ipd->id)
            ->whereNotNull('administered_at')->orderBy('administered_at')->get()
            ->map(fn ($a) => ['at' => $a->administered_at, 'product' => $a->item?->medicine?->name ?? '', 'status' => $a->status, 'by' => $names($a->recorded_by), 'note' => $a->note]);

        return ['money' => $money, 'products' => $products, 'given' => $given];
    }

    /**
     * Reopen an issued hospital bill so items can be added or removed (for instance after an insurer refused it).
     * The reason is kept; an insurer invoice that still carries the bill must be cancelled first.
     */
    public static function reopen(IpdPatientDepartment $ipd, string $reason, int $userId): \App\Models\BillRevision
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($ipd, $reason, $userId) {
            $ipd = IpdPatientDepartment::lockForUpdate()->findOrFail($ipd->id);
            $bill = $ipd->bill;
            if (! $ipd->bill_status || ! $bill) {
                throw new \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException(__('messages.bill_revision.not_issued'));
            }
            $claim = \App\Models\ClaimLine::with('invoice')->where('source_type', 'ipd_bill')->where('source_id', $bill->id)
                ->whereHas('invoice', fn ($q) => $q->where('status', '!=', \App\Models\ClaimInvoice::CANCELLED))->first();
            if ($claim) {
                throw new \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException(
                    __('messages.bill_revision.claimed', ['number' => $claim->invoice->number]));
            }
            $ipd->bill_status = 0;
            $ipd->save();

            return \App\Models\BillRevision::create(['subject_type' => 'ipd', 'subject_id' => $ipd->id, 'action' => \App\Models\BillRevision::REOPEN,
                'reason' => $reason, 'amount_before' => $bill->gross_total, 'user_id' => $userId]);
        });
    }

    /** A reopened bill saved again: issued once more, with its new amount on the open revision. */
    private static function reissue(IpdBill $bill): void
    {
        $ipd = IpdPatientDepartment::find($bill->ipd_patient_department_id);
        if (! $ipd || $ipd->bill_status) {
            return;
        }
        $ipd->bill_status = 1;
        $ipd->save();
        \App\Models\BillRevision::where('subject_type', 'ipd')->where('subject_id', $ipd->id)->whereNull('closed_at')
            ->update(['amount_after' => $bill->fresh()->gross_total, 'closed_by' => getLoggedInUserId(), 'closed_at' => now()]);
    }

    /**
     * Days of daily fees: the same number of days as the room (bed charge basis "day" or "night"), so the visit,
     * the nursing care and the room carry the same quantity. Billed by the hour or with no bed: calendar days.
     */
    public function dailyUnits(IpdPatientDepartment $ipd, $list = null): int
    {
        $basis = \App\Models\Setting::where('key', 'bed_charge_basis')->value('value');
        $lines = $basis === 'hour' ? collect() : $this->bedLines($ipd, $list);
        if ($lines->isNotEmpty()) {
            return max(1, (int) $lines->sum('units'));
        }
        $end = $ipd->bill?->created_at ?? ($ipd->discharge_date ? \Illuminate\Support\Carbon::parse($ipd->discharge_date) : now());

        return self::stayDays(\Illuminate\Support\Carbon::parse($ipd->admission_date), $end);
    }

    /** Calendar days of a stay, the admission day and the last day both counted (Monday to Wednesday = 3). */
    public static function stayDays(\Illuminate\Support\Carbon $from, \Illuminate\Support\Carbon $to): int
    {
        return max(1, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay(), false) + 1);
    }

    /** Acts billed for every day of a stay (Price lists screen > Daily hospital fees). */
    public static function dailyCharges(): \Illuminate\Support\Collection
    {
        $ids = array_filter(explode(',', (string) Setting::where('key', 'ipd_daily_charges')->value('value')));

        return $ids ? \App\Models\Charge::whereIn('id', $ids)->orderBy('code')->get() : collect();
    }

    /** Acts billed once on every stay (Price lists screen > Fees once per stay). */
    public static function stayCharges(): \Illuminate\Support\Collection
    {
        $ids = array_filter(explode(',', (string) Setting::where('key', 'ipd_stay_charges')->value('value')));

        return $ids ? \App\Models\Charge::whereIn('id', $ids)->orderBy('code')->get() : collect();
    }

    /** Acts offered on a stay to tick when done (Price lists screen > Acts to tick on the stay), not billed by default. */
    public static function optionalStayCharges(): \Illuminate\Support\Collection
    {
        $ids = array_filter(explode(',', (string) Setting::where('key', 'ipd_stay_optional_charges')->value('value')));

        return $ids ? \App\Models\Charge::whereIn('id', $ids)->orderBy('code')->get() : collect();
    }

    /** Every act a stay can tick: those billed by default first, then those to tick when done. */
    public static function stayChoices(): \Illuminate\Support\Collection
    {
        return self::stayCharges()->concat(self::optionalStayCharges())->unique('id')->values();
    }

    /** Once-per-stay acts billed on this stay: its own ticks, or the default ones while nobody changed them. */
    public static function stayChargesFor(IpdPatientDepartment $ipd): \Illuminate\Support\Collection
    {
        if ($ipd->stay_charge_ids === null) {
            return self::stayCharges();
        }
        $ticked = array_map('intval', (array) $ipd->stay_charge_ids);

        return self::stayChoices()->filter(fn ($charge) => in_array($charge->id, $ticked, true))->values();
    }

    /** Pharmacy bills on this admission: those it already took, plus the patient's unpaid ones since admission. */
    public static function medicineBillsFor(IpdPatientDepartment $ipd)
    {
        return \App\Models\MedicineBill::where('patient_id', $ipd->patient_id)
            ->where(fn ($q) => $q->where('ipd_patient_department_id', $ipd->id)
                ->orWhere(fn ($q) => $q->whereNull('ipd_patient_department_id')->where('payment_status', \App\Models\MedicineBill::UNPAID)
                    ->whereDate('bill_date', '>=', \Illuminate\Support\Carbon::parse($ipd->admission_date)->toDateString())));
    }

    /** Saving the bill ties those pharmacy bills to this admission so the pharmacy does not collect them again. */
    public static function claimMedicineBills(int $ipdId): int
    {
        $ipd = IpdPatientDepartment::find($ipdId);
        if (! $ipd) {
            return 0;
        }
        $ids = self::medicineBillsFor($ipd)->whereNull('ipd_patient_department_id')->pluck('id');

        return \App\Models\MedicineBill::whereIn('id', $ids)->update(['ipd_patient_department_id' => $ipd->id]);
    }

    /** Saving the bill ties the patient's unused advances to this admission so no later bill counts them again. */
    public static function claimAdvances(int $ipdId): int
    {
        $ipd = IpdPatientDepartment::find($ipdId);

        return $ipd ? \App\Models\AdvancedPayment::where('patient_id', $ipd->patient_id)
            ->whereNull('ipd_patient_department_id')->update(['ipd_patient_department_id' => $ipd->id]) : 0;
    }

    /** Keep the insurer's share and the reductions on the saved bill, for the claim to the insurer. */
    private function storeCover(IpdBill $bill): void
    {
        $list = $this->getBillList(IpdPatientDepartment::findOrFail($bill->ipd_patient_department_id));
        $bill->forceFill(['payer_amount' => $list['payer_amount'], 'reduction_amount' => round($list['cover_amount'] - $list['payer_amount'], 2)])->saveQuietly();
    }

    public function saveBill($input)
    {
        if (isset($input['bill_id'])) {
            $bill = $this->update($input, $input['bill_id']);
            self::reissue($bill);
            self::claimAdvances($bill->ipd_patient_department_id);
            self::claimMedicineBills($bill->ipd_patient_department_id);
            $this->storeCover($bill);

            return $bill;
        }
        $input['net_payable_amount'] = $input['net_payable_amount'];
        $input['other_charges'] = $input['other_charges'];
        $this->assertCanDischarge(IpdPatientDepartment::findOrFail($input['ipd_patient_department_id']), $input);
        $bill = $this->create($input);
        self::claimAdvances($bill->ipd_patient_department_id);
        self::claimMedicineBills($bill->ipd_patient_department_id);
        $this->storeCover($bill);
        $ipdPatientDepartment = IpdPatientDepartment::find($bill->ipd_patient_department_id);
        $patient = Patient::with('user')->where('id', $ipdPatientDepartment->patient_id)->first();
        $ipdPatientDepartment->bill_status = 1;
        $doctor = Doctor::with('user')->where('id', $ipdPatientDepartment->doctor_id)->first();
        $receptionists = Receptionist::pluck('user_id', 'id')->toArray();
        $userIds = [
            $doctor->user_id => Notification::NOTIFICATION_FOR[Notification::DOCTOR],
            $patient->user_id => Notification::NOTIFICATION_FOR[Notification::PATIENT],
        ];

        foreach ($receptionists as $key => $userId) {
            $userIds[$userId] = Notification::NOTIFICATION_FOR[Notification::RECEPTIONIST];
        }
        $adminUser = User::role('Admin')->first();
        $allUsers = $userIds + [$adminUser->id => Notification::NOTIFICATION_FOR[Notification::ADMIN]];
        $users = getAllNotificationUser($allUsers);

        foreach ($users as $key => $notification) {
            addNotification([
                Notification::NOTIFICATION_TYPE['IPD Patient'],
                $key,
                $notification,
                $patient->patientUser->full_name.', has been discharge.',
            ]);
        }
        $ipdPatientDepartment->save();

        // the stay's bed records stay (the bill prices them); the open one ends now
        BedAssign::where('ipd_patient_department_id', $bill->ipd_patient_department_id)->whereNull('discharge_date')
            ->update(['discharge_date' => $bill->created_at ?? now(), 'status' => 0]);
        BedAssign::where('ipd_patient_department_id', $bill->ipd_patient_department_id)->update(['status' => 0]);
        // dd($bedAssign);

        $ipdPatientDepartment->bed->update(['is_available' => 1]);
        $ipdPatientDepartment->update(['discharge' => 1, 'discharge_date' => $ipdPatientDepartment->discharge_date ?? now(), 'discharged_by' => auth()->id()]);


        return $bill;
    }

    const BED_BASES = ['day', 'night', 'hour'];

    /** Units of bed charge between two moments: days (24 h started), nights (midnights) or hours; at least 1. */
    public static function bedUnits(\Illuminate\Support\Carbon $from, \Illuminate\Support\Carbon $to, string $basis): int
    {
        if ($to->lt($from)) {
            $to = $from->copy();
        }

        return max(1, self::rawUnits($from, $to, $basis));
    }

    private static function rawUnits(\Illuminate\Support\Carbon $from, \Illuminate\Support\Carbon $to, string $basis): int
    {
        if ($to->lte($from)) {
            return 0;
        }

        return match ($basis) {
            'hour' => (int) ceil($from->diffInMinutes($to) / 60),
            'night' => (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()),
            default => (int) ceil($from->diffInMinutes($to) / 1440),
        };
    }

    /** Patient's net payable: everything charged, minus discounts, the payer's cover, payments and advances. */
    public static function netPayable(array $t): float
    {
        $base = $t['charges'] + $t['bed'];
        $discount = $t['discount_percent'] / 100 * $base;
        $tax = $t['tax_percent'] / 100 * $base; // tax on the charges only, never on payments

        return round($base + $t['other'] + $tax - $discount - $t['cover'] - $t['payments'] - $t['advances'], 2);
    }

    /** Bed segments of the stay (one per bed after transfers), each priced from the admission's price list. */
    public function bedLines($ipd, $list): \Illuminate\Support\Collection
    {
        $basis = \App\Models\Setting::where('key', 'bed_charge_basis')->value('value');
        $basis = in_array($basis, self::BED_BASES) ? $basis : 'day';
        $end = $ipd->bill?->created_at ?? now();
        $assigns = BedAssign::with('bed')->where('ipd_patient_department_id', $ipd->id)->orderBy('assign_date')->get();
        $segments = $assigns->isNotEmpty()
            ? $assigns->values()->map(fn ($a, $i) => [$a->bed, \Illuminate\Support\Carbon::parse($a->assign_date),
                $a->discharge_date ? \Illuminate\Support\Carbon::parse($a->discharge_date) : (isset($assigns[$i + 1]) ? \Illuminate\Support\Carbon::parse($assigns[$i + 1]->assign_date) : $end)])
            : collect([[$ipd->bed, \Illuminate\Support\Carbon::parse($ipd->admission_date), $end]]);

        // Units are counted over the whole stay, then each one goes to the bed where it started
        // (a room change does not charge the same day twice); a stay is at least one unit.
        $start = $segments->first()[1] ?? now();
        $total = self::bedUnits($start, $segments->last()[2] ?? $start, $basis);
        $first = true;

        return $segments->filter(fn ($s) => $s[0])->map(function ($s) use ($basis, $list, $start, $total, &$first) {
            [$bed, $from, $to] = $s;
            $units = min($total, self::rawUnits($start, $to, $basis)) - self::rawUnits($start, $from, $basis);
            $units = max($first ? 1 : 0, $units);
            $first = false;
            $unitPrice = $list ? $list->priceFor($bed, $from) : (float) $bed->charge;

            return ['key' => 'bed:'.$bed->id.':'.$from->format('YmdHi'), 'bed' => $bed, 'from' => $from, 'to' => $to, 'units' => $units, 'basis' => $basis, 'unit_price' => $unitPrice, 'total' => round($units * $unitPrice, 2)];
        })->values();
    }

    /** Lines of the bill as they can be adjusted: key, kind, description and computed amount (before any change). */
    public static function adjustableLines(array $bill): \Illuminate\Support\Collection
    {
        $rows = collect();
        foreach ($bill['bed_lines'] as $l) {
            $rows->push(['key' => $l['key'], 'type' => __('messages.bed.bed_charge'), 'description' => ($l['bed']->name ?? '').' · '.$l['units'].' '.__('messages.ipd_bill_extra.bases.'.$l['basis']),
                'amount' => $l['original'] ?? $l['total']]);
        }
        foreach ($bill['charges'] as $c) {
            $rows->push(['key' => 'charge:'.$c->id, 'type' => $c->charge_type, 'description' => $c->chargecategory->name ?? '', 'amount' => $c->getAttribute('original_amount') ?? (float) $c->applied_charge]);
        }
        foreach ($bill['exam_items'] as $e) {
            $rows->push(['key' => 'exam:'.$e->id, 'type' => __('messages.exam_orders.exam'), 'description' => $e->description, 'amount' => $e->getAttribute('original_amount') ?? (float) $e->total]);
        }
        foreach ($bill['extra_lines'] as $l) {
            if (! str_starts_with($l['key'] ?? '', 'add:')) {
                $rows->push(['key' => $l['key'], 'type' => $l['type'], 'description' => $l['description'], 'amount' => $l['original'] ?? $l['amount']]);
            }
        }

        return $rows->merge($bill['removed_lines'] ?? [])->unique('key')->values();
    }

    /**
     * The head of admission's changes (IpdBillAdjustment) on the computed lines: removed lines leave the bill,
     * repriced ones take the new amount, lines left to the patient get no insurer share; lines added by hand join.
     */
    private static function applyAdjustments(IpdPatientDepartment $ipd, array &$bill): void
    {
        $all = \App\Models\IpdBillAdjustment::where('ipd_patient_department_id', $ipd->id)->orderBy('id')->get();
        $bill['adjustments'] = $all;
        $bill['removed_lines'] = collect();
        if ($all->isEmpty()) {
            return;
        }
        $byKey = $all->whereNotNull('line_key')->keyBy('line_key');
        $removed = function (string $key, array $row) use ($byKey, &$bill) {
            if (($byKey[$key] ?? null)?->removed) {
                $bill['removed_lines']->push($row + ['key' => $key]);

                return true;
            }

            return false;
        };
        $bill['bed_lines'] = $bill['bed_lines']->reject(fn ($l) => $removed($l['key'], ['type' => __('messages.bed.bed_charge'),
            'description' => ($l['bed']->name ?? '').' · '.$l['units'].' '.__('messages.ipd_bill_extra.bases.'.$l['basis']), 'amount' => $l['total']]))
            ->map(function ($l) use ($byKey) {
                $a = $byKey[$l['key']] ?? null;
                if ($a) {
                    $l['original'] = $l['total'];
                    if ($a->amount !== null) {
                        $l['total'] = round($a->amount, 2);
                        $l['unit_price'] = round($a->amount / max(1, (int) $l['units']), 2);
                    }
                    $l['not_covered'] = $a->not_covered;
                    $l['adjusted'] = true;
                }

                return $l;
            })->values();
        $bill['bed_charges'] = $bill['bed_lines']->sum('total');
        foreach (['charges' => 'charge:', 'exam_items' => 'exam:'] as $part => $prefix) {
            $bill[$part] = $bill[$part]->reject(fn ($m) => $removed($prefix.$m->id, ['type' => $part === 'charges' ? $m->charge_type : __('messages.exam_orders.exam'),
                'description' => $part === 'charges' ? ($m->chargecategory->name ?? '') : $m->description, 'amount' => (float) ($part === 'charges' ? $m->applied_charge : $m->total)]))
                ->each(function ($m) use ($byKey, $prefix, $part) {
                    $a = $byKey[$prefix.$m->id] ?? null;
                    if (! $a) {
                        return;
                    }
                    // only on this computed copy: the act itself is never changed
                    $field = $part === 'charges' ? 'applied_charge' : 'total';
                    $m->setAttribute('original_amount', (float) $m->{$field});
                    if ($a->amount !== null) {
                        $m->setAttribute($field, round($a->amount, 2));
                    }
                    $m->setAttribute('adjust_not_covered', $a->not_covered);
                    $m->setAttribute('adjusted', true);
                })->values();
        }
        $bill['extra_lines'] = $bill['extra_lines']->reject(fn ($l) => $removed($l['key'] ?? '', ['type' => $l['type'], 'description' => $l['description'], 'amount' => $l['amount']]))
            ->map(function ($l) use ($byKey) {
                $a = $byKey[$l['key'] ?? ''] ?? null;
                if ($a) {
                    $l['original'] = $l['amount'];
                    if ($a->amount !== null) {
                        $l['amount'] = round($a->amount, 2);
                    }
                    $l['not_covered'] = $a->not_covered || ($l['not_covered'] ?? false);
                    $l['adjusted'] = true;
                }

                return $l;
            })->values();
        foreach ($all->whereNull('line_key') as $added) {
            $bill['extra_lines']->push(['key' => 'add:'.$added->id, 'type' => __('messages.bill_adjust.added'), 'description' => (string) $added->description,
                'date' => $added->created_at ?? now(), 'amount' => round((float) $added->amount, 2), 'units' => 1, 'kind' => 'act',
                'not_covered' => $added->not_covered, 'adjusted' => true]);
        }
    }

    public function getBillList($ipdPatientDepartment)
    {
        $ipd = IpdPatientDepartment::with('bed', 'doctor', 'patientInsurance.insurance.priceList', 'priceList', 'bill', 'package')->find($ipdPatientDepartment->id);
        $policy = $ipd->patientInsurance;
        $list = $ipd->priceList ?? $policy?->insurance?->priceList ?? \App\Models\PriceList::defaultList();
        $bill['bed_lines'] = $this->bedLines($ipd, $list);
        $bedCharges = $bill['bed_lines']->sum('total');
        $bill['bed_charges'] = $bedCharges;
        $bill['charges'] = IpdCharge::with(['chargecategory'])
            ->whereIpdPatientDepartmentId($ipdPatientDepartment->id)->get();
        $bill['extra_lines'] = $this->extraLines($ipd, $list);
        // the stay's exams; acts added after the discharge (supplementary invoice) are billed apart
        $bill['exam_items'] = \App\Models\ExamOrderItem::with('order')->whereHas('order', fn ($q) => $q->where('ipd_patient_department_id', $ipd->id)->where('supplementary', false))->get();
        $bill['supplementary_items'] = \App\Models\ExamOrderItem::with('order')->whereHas('order', fn ($q) => $q->where('ipd_patient_department_id', $ipd->id)->where('supplementary', true))->get();
        self::applyAdjustments($ipd, $bill);
        $bedCharges = $bill['bed_charges'];
        $bill['advances'] = self::advancesFor($ipd)->get();
        $bill['price_list'] = $list;
        $bill['policy'] = $policy;

        // Payer's cover (reductions + insurer share) line by line, as on the OPD visits.
        $departmentId = $ipd->doctor?->doctor_department_id;
        $options = ['voucher_number' => $ipd->voucher_number, 'price_ceiling' => $ipd->price_ceiling];
        $cover = 0;
        $payer = 0;
        // each line with its kind of service, so a payer's rules per kind (e.g. staff: never on medicines) apply
        // the ceiling is per act: a line of several days (bed, daily fee) gets it once per day
        $ceiling = fn (int $units) => $ipd->price_ceiling ? (float) $ipd->price_ceiling * max(1, $units) : null;
        // yearly maximums: this stay's own bill is left out of what was used, its lines already priced count as pending
        $pending = [];
        $options += ['ignore_ipd_id' => $ipd->id];
        $split = function ($amount, $category, $date, $kind, $units = 1, $notCovered = false) use ($policy, $departmentId, $ceiling, $options, &$pending) {
            $s = \App\Utils\PriceSplit::compute((float) $amount, $policy, $departmentId,
                ['price_ceiling' => $ceiling($units), 'units' => $units, 'pending' => $pending] + $options + ['charge_category_id' => $category, 'date' => $date, 'item_kind' => $kind, 'not_covered' => $notCovered]);
            $pending[$kind ?? 'other'] = ($pending[$kind ?? 'other'] ?? 0) + $s['payer_amount'];

            return $s;
        };
        // each line keeps its payer share ('payer_amount'), printed line by line on the insurer's invoice
        foreach ($bill['charges'] as $charge) {
            $s = $split($charge->applied_charge, $charge->charge_category_id, $charge->date, 'act', 1, (bool) $charge->getAttribute('adjust_not_covered'));
            $cover += $s['discount_amount'] + $s['payer_amount'];
            $payer += $s['payer_amount'];
            $charge->setAttribute('split_payer_amount', $s['payer_amount']);
        }
        foreach ($bill['exam_items'] as $item) {
            if ($item->getAttribute('adjusted')) {
                // repriced or left to the patient by hand: its shares are worked out again
                $s = $split($item->total, null, $item->order?->ordered_at, \App\Models\ExamOrder::ITEM_KINDS[$item->testable_type] ?? null, 1, (bool) $item->getAttribute('adjust_not_covered'));
                $item->setAttribute('discount_amount', $s['discount_amount']);
                $item->setAttribute('payer_amount', $s['payer_amount']);
                $item->setAttribute('patient_amount', round((float) $item->total - $s['discount_amount'] - $s['payer_amount'], 2));
            }
            $cover += $item->discount_amount + $item->payer_amount; // split when the exam was requested
            $payer += $item->payer_amount;
        }
        $bill['bed_lines'] = $bill['bed_lines']->map(function ($line) use ($split, &$cover, &$payer) {
            $s = $split($line['total'], null, $line['from'], 'hospitalisation', (int) $line['units'], (bool) ($line['not_covered'] ?? false));
            $cover += $s['discount_amount'] + $s['payer_amount'];
            $payer += $s['payer_amount'];

            return $line + ['payer_amount' => $s['payer_amount']];
        });
        $bill['extra_lines'] = $bill['extra_lines']->map(function ($line) use ($policy, $departmentId, $ceiling, $options, &$cover, &$payer, &$pending) {
            // a daily fee no insurer covers (e.g. the doctor's visit) is paid by the patient
            $units = (int) ($line['units'] ?? 1);
            $s = \App\Utils\PriceSplit::compute((float) $line['amount'], $policy, $departmentId, ['price_ceiling' => $ceiling($units), 'units' => $units, 'pending' => $pending] + $options + ['charge_category_id' => $line['charge_category_id'] ?? null,
                'date' => $line['date'], 'item_kind' => $line['kind'] ?? null, 'not_covered' => $line['not_covered'] ?? false]);
            $pending[$line['kind'] ?? 'other'] = ($pending[$line['kind'] ?? 'other'] ?? 0) + $s['payer_amount'];
            $cover += $s['discount_amount'] + $s['payer_amount'];
            $payer += $s['payer_amount'];

            return $line + ['payer_amount' => $s['payer_amount']];
        });
        $bill['cover_amount'] = round($cover, 2);
        $bill['payer_amount'] = round($payer, 2); // what the insurer is claimed for (P6)
        $bill['advance_returned'] = self::advanceReturned($ipdPatientDepartment);
        $bill['advance_refunds'] = \App\Models\Refund::where('partial', true)->where('ipd_patient_department_id', $ipdPatientDepartment->id)->orderBy('id')->get();
        $bill['advances_total'] = (float) $bill['advances']->sum('amount') - $bill['advance_returned'];
        $bill['payments'] = IpdPayment::whereIpdPatientDepartmentId($ipdPatientDepartment->id)->get();

        $bill['ipd_patient_department'] = $ipdPatientDepartment;
        $ipdPatientBill = $ipdPatientDepartment->bill;

        if ($ipdPatientBill) {
            $bill['last_net_payable_amount'] = ($ipdPatientBill->net_payable_amount > 0) ? $ipdPatientBill->net_payable_amount : 0;
        }

        //calculate bill
        $discountInPercentage = (! is_null($ipdPatientBill)) ? $ipdPatientBill->discount_in_percentage : 0;
        $taxInPercentage = (! is_null($ipdPatientBill)) ? $ipdPatientBill->tax_in_percentage : 0;
        $otherChareges = (! is_null($ipdPatientBill)) ? $ipdPatientBill->other_charges : 0;

        $totalCharges = $bill['charges']->sum('applied_charge') + $bill['exam_items']->sum('total') + $bill['extra_lines']->sum('amount');
        $totalPayment = $bill['payments']->sum('amount');

        $netPayableAmount = self::netPayable([
            'charges' => $totalCharges, 'bed' => $bedCharges, 'other' => (float) $otherChareges,
            'discount_percent' => (float) $discountInPercentage, 'tax_percent' => (float) $taxInPercentage,
            'cover' => $bill['cover_amount'], 'payments' => $totalPayment, 'advances' => $bill['advances_total'],
        ]);

        //patient side payment amount
        $bill['patient_net_payable_amount'] = ($ipdPatientBill) ? $ipdPatientBill->net_payable_amount : $netPayableAmount;

        $grossTotal = $totalCharges + $bedCharges;
        $bill['total_charges'] = $totalCharges;
        $bill['total_payment'] = $totalPayment;
        $bill['gross_total'] = $grossTotal;
        $bill['discount_in_percentage'] = $discountInPercentage;
        $bill['tax_in_percentage'] = $taxInPercentage;
        $bill['other_charges'] = $otherChareges;
        $bill['net_payable_amount'] = $netPayableAmount;

        return $bill;
    }

    public function getSyncListForCreate()
    {
        $data['setting'] = Setting::pluck('value', 'key');

        return $data;
    }
}
