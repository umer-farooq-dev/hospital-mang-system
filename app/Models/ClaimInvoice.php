<?php

namespace App\Models;

use App\Utils\Stock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Invoice to an insurer for the payer's share of acts, grouped as the insurer's billing option says:
 * one invoice per act (per_visit), per admission or patient and day (per_admission), or one per period (monthly).
 */
class ClaimInvoice extends Model
{
    const ISSUED = 'issued';

    const PARTIAL = 'partial';

    const PAID = 'paid';

    const CLOSED = 'closed';        // nothing left to collect, not all paid (rejections, write-offs)

    const CANCELLED = 'cancelled';

    const STATUSES = [self::ISSUED, self::PARTIAL, self::PAID, self::CLOSED, self::CANCELLED];

    protected $fillable = ['number', 'insurance_id', 'billing_option', 'kind', 'period_from', 'period_to', 'issued_on', 'due_on', 'status', 'is_opening',
        'total_claimed', 'note', 'created_by', 'cancelled_by', 'cancelled_at', 'cancel_reason'];

    protected $casts = ['period_from' => 'date', 'period_to' => 'date', 'issued_on' => 'date', 'due_on' => 'date', 'total_claimed' => 'float', 'cancelled_at' => 'datetime'];

    public function lines(): HasMany
    {
        return $this->hasMany(ClaimLine::class);
    }

    public function insurance(): BelongsTo
    {
        return $this->belongsTo(Insurance::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ClaimPayment::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function outstanding(): float
    {
        return round($this->lines->sum(fn ($line) => $line->outstanding()), 2);
    }

    /**
     * Number from the admin's pattern, e.g. "{seq}/{mm}/{yy}/SUKA" gives 0002/11/26/SUKA.
     * The sequence restarts each month when the pattern has {mm}, each year with {yy}/{yyyy}, else never.
     */
    // Number layouts offered on the settings card; the stored pattern adds an optional prefix (FAC-) and suffix (/SUKA).
    const NUMBER_FORMATS = ['seq_mm_yy' => '{seq}/{mm}/{yy}', 'seq_yyyy' => '{seq}/{yyyy}', 'yyyy_seq' => '{yyyy}-{seq}', 'yy_mm_seq' => '{yy}/{mm}/{seq}', 'seq' => '{seq}'];

    /** Prefix, layout and suffix of a stored pattern, for the settings card. */
    public static function numberingParts(?string $pattern): array
    {
        $pattern = $pattern ?: self::NUMBER_FORMATS['seq_mm_yy'];
        foreach (self::NUMBER_FORMATS as $key => $layout) {
            if (preg_match('/^(?:(.+?)-)?'.preg_quote($layout, '/').'(?:\/(.+))?$/', $pattern, $m)) {
                return ['prefix' => $m[1] ?? '', 'format' => $key, 'suffix' => $m[2] ?? ''];
            }
        }

        return ['prefix' => '', 'format' => 'seq_mm_yy', 'suffix' => ''];
    }

    /** The stored pattern from the settings card. */
    public static function numberingPattern(string $format, ?string $prefix, ?string $suffix): string
    {
        $prefix = trim((string) $prefix);
        $suffix = trim((string) $suffix);

        return ($prefix !== '' ? $prefix.'-' : '').(self::NUMBER_FORMATS[$format] ?? self::NUMBER_FORMATS['seq_mm_yy']).($suffix !== '' ? '/'.$suffix : '');
    }

    public static function formatNumber(string $pattern, int $sequence, Carbon $date, int $digits): string
    {
        return strtr($pattern ?: '{seq}', ['{seq}' => str_pad((string) $sequence, max(1, $digits), '0', STR_PAD_LEFT),
            '{mm}' => $date->format('m'), '{yy}' => $date->format('y'), '{yyyy}' => $date->format('Y')]);
    }

    // care = consultations, exams and pharmacy; stay = hospital stays (never on the same invoice);
    // consultation = consultations alone, when the user invoices them apart
    const KINDS = ['consultation', 'care', 'stay'];

    /** A line asked for by the type chosen: consultations alone, care without them, or hospital stays. */
    public static function matchesKind(array $line, ?string $kind): bool
    {
        $lineKind = self::lineKind($line);

        return match ($kind) {
            null => true,
            'consultation' => $lineKind === 'care' && $line['source_type'] === 'opd_visit',
            'care' => $lineKind === 'care' && $line['source_type'] !== 'opd_visit',
            default => $lineKind === $kind,
        };
    }

    public static function kindOf(string $sourceType): string
    {
        return $sourceType === 'ipd_bill' ? 'stay' : 'care';
    }

    /** Kind of a line to claim: a forgotten act of a stay (supplementary invoice) is a hospital stay line. */
    public static function lineKind(array $line): string
    {
        return $line['kind'] ?? self::kindOf($line['source_type']);
    }

    /** Hospital stays numbered in their own series (admin pattern), or with care when no pattern is set. */
    public static function staySeries(): ?string
    {
        return Stock::setting('claim_stay_invoice_format', '') ?: null;
    }

    public static function newNumber(Carbon $date, string $kind = 'care'): string
    {
        $stayPattern = self::staySeries();
        $pattern = $kind === 'stay' && $stayPattern ? $stayPattern : (string) Stock::setting('claim_invoice_format', '{seq}/{mm}/{yy}');
        $digits = (int) Stock::setting('claim_invoice_digits', 4);
        $scope = self::query();
        if ($stayPattern) {
            $kind === 'stay' ? $scope->where('kind', 'stay') : $scope->where('kind', '!=', 'stay');
        }
        if (str_contains($pattern, '{mm}')) {
            $scope->whereYear('issued_on', $date->year)->whereMonth('issued_on', $date->month);
        } elseif (str_contains($pattern, '{yy}') || str_contains($pattern, '{yyyy}')) {
            $scope->whereYear('issued_on', $date->year);
        }
        $sequence = $scope->count() + 1;
        while (self::where('number', $number = self::formatNumber($pattern, $sequence, $date, $digits))->exists()) {
            $sequence++;
        }

        return $number;
    }

    /** Source ids already on a live claim (a line sent back for resubmission frees its act). */
    private static function claimed(string $type): array
    {
        return ClaimLine::where('source_type', $type)->where('status', '!=', ClaimLine::RESUBMIT)
            ->whereHas('invoice', fn ($q) => $q->where('status', '!=', self::CANCELLED))->pluck('source_id')->all();
    }

    /**
     * Acts of the period whose payer share is not claimed yet, as claim line values plus a grouping key.
     */
    public static function eligible(int $insuranceId, Carbon $from, Carbon $to, ?string $kind = null): Collection
    {
        $policies = PatientInsurance::where('insurance_id', $insuranceId)->pluck('id')->all();
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $lines = collect();
        if (! $policies) {
            return $lines;
        }

        $visits = OpdPatientDepartment::with('doctor.doctorUser')->whereIn('patient_insurance_id', $policies)->where('payer_amount', '>', 0)
            ->whereBetween('appointment_date', [$from, $to])->whereNotIn('id', self::claimed('opd_visit'))->get();
        foreach ($visits as $v) {
            $lines->push(['source_type' => 'opd_visit', 'source_id' => $v->id, 'patient_id' => $v->patient_id, 'patient_insurance_id' => $v->patient_insurance_id,
                'voucher_number' => $v->voucher_number, 'service_date' => Carbon::parse($v->appointment_date)->toDateString(),
                'description' => trim(__('messages.cashier.consultation').' · '.($v->doctor->doctorUser->full_name ?? ''), ' ·'),
                'total' => (float) $v->standard_charge, 'patient_amount' => (float) ($v->patient_amount ?? 0), 'payer_amount' => (float) $v->payer_amount,
                'group' => 'patient:'.$v->patient_id.':'.Carbon::parse($v->appointment_date)->toDateString()]);
        }

        $exams = ExamOrderItem::with('order.admission')->where('payer_amount', '>', 0)->whereNotIn('id', self::claimed('exam_item'))
            ->whereHas('order', fn ($q) => $q->whereIn('patient_insurance_id', $policies)->where(fn ($q) => $q->whereNull('ipd_patient_department_id')->orWhere('supplementary', true))
                ->whereBetween('ordered_at', [$from, $to]))->get();
        foreach ($exams as $e) {
            $day = Carbon::parse($e->order->ordered_at)->toDateString();
            // a forgotten act of a discharged stay: its own invoice of the stay's kind, the first invoice unchanged
            $stay = $e->order->supplementary ? $e->order->admission : null;
            $lines->push(['source_type' => 'exam_item', 'source_id' => $e->id, 'patient_id' => $e->order->patient_id, 'patient_insurance_id' => $e->order->patient_insurance_id,
                'voucher_number' => $e->order->voucher_number, 'service_date' => $day,
                'description' => $stay ? __('messages.supplementary.claim_line', ['number' => $stay->ipd_number, 'act' => $e->description]) : (string) $e->description,
                'total' => (float) $e->total, 'patient_amount' => (float) $e->patient_amount, 'payer_amount' => (float) $e->payer_amount,
                'group' => $stay ? 'supplementary:'.$e->order->id : 'patient:'.$e->order->patient_id.':'.$day] + ($stay ? ['kind' => 'stay'] : []));
        }

        // Pharmacy bills once the medicines have been given (paid or dispensed); admission bills go on the admission's claim.
        $bills = MedicineBill::whereIn('patient_insurance_id', $policies)->where('payer_amount', '>', 0)->whereNull('ipd_patient_department_id')
            ->where(fn ($q) => $q->where('payment_status', MedicineBill::FULLPAID)->orWhereNotNull('dispensed_at'))
            ->whereBetween('bill_date', [$from, $to])->whereNotIn('id', self::claimed('medicine_bill'))->get();
        foreach ($bills as $b) {
            $day = Carbon::parse($b->bill_date)->toDateString();
            $lines->push(['source_type' => 'medicine_bill', 'source_id' => $b->id, 'patient_id' => $b->patient_id, 'patient_insurance_id' => $b->patient_insurance_id,
                'voucher_number' => null, 'service_date' => $day, 'description' => __('messages.ipd_bill_extra.pharmacy').' · '.$b->bill_number,
                'total' => (float) $b->net_amount, 'patient_amount' => $b->patientShare(), 'payer_amount' => (float) $b->payer_amount,
                'group' => 'patient:'.$b->patient_id.':'.$day]);
        }

        $ipdBills = IpdBill::with('ipdPatient')->where('payer_amount', '>', 0)->whereBetween('created_at', [$from, $to])
            ->whereNotIn('id', self::claimed('ipd_bill'))->whereHas('ipdPatient', fn ($q) => $q->whereIn('patient_insurance_id', $policies))->get();
        foreach ($ipdBills as $bill) {
            $ipd = $bill->ipdPatient;
            $total = (float) $bill->gross_total + (float) $bill->other_charges;
            $lines->push(['source_type' => 'ipd_bill', 'source_id' => $bill->id, 'patient_id' => $ipd->patient_id, 'patient_insurance_id' => $ipd->patient_insurance_id,
                'voucher_number' => $ipd->voucher_number, 'service_date' => Carbon::parse($ipd->discharge_date ?? $bill->created_at)->toDateString(),
                'description' => __('messages.claims.admission').' · '.$ipd->ipd_number, 'total' => $total,
                'patient_amount' => round(max(0, $total - (float) $bill->reduction_amount - (float) $bill->payer_amount), 2),
                'payer_amount' => (float) $bill->payer_amount, 'group' => 'admission:'.$ipd->id]);
        }

        // A rejected line sent back for resubmission claims only what the payer has not paid yet.
        $paidBefore = ClaimLine::where('status', ClaimLine::RESUBMIT)->where('paid_amount', '>', 0)->get()
            ->groupBy(fn ($l) => $l->source_type.':'.$l->source_id)->map(fn ($l) => (float) $l->sum('paid_amount'));

        return $lines->map(function ($line) use ($paidBefore) {
            $line['payer_amount'] = round($line['payer_amount'] - ($paidBefore[$line['source_type'].':'.$line['source_id']] ?? 0), 2);

            return $line;
        })->filter(fn ($line) => $line['payer_amount'] > 0 && self::matchesKind($line, $kind))->sortBy('service_date')->values();
    }

    /** Make the claim invoices of a period for one insurer; returns them (none when nothing is due). */
    /**
     * @param  array<string, ?string>  $vouchers  voucher numbers typed before invoicing, by "source_type:source_id"
     *                                           (the cashier forgot one): kept on the act too
     */
    public static function generate(int $insuranceId, Carbon $from, Carbon $to, int $userId, ?string $note = null, ?string $kind = null, array $vouchers = []): Collection
    {
        return DB::transaction(function () use ($insuranceId, $from, $to, $userId, $note, $kind, $vouchers) {
            DB::table('insurances')->where('id', $insuranceId)->lockForUpdate()->first(); // one generation at a time per insurer
            $insurance = Insurance::findOrFail($insuranceId);
            $option = in_array($insurance->billing_option, Insurance::BILLING_OPTIONS, true) ? $insurance->billing_option : 'monthly';
            $lines = self::eligible($insuranceId, $from, $to, $kind)->map(function ($line) use ($vouchers) {
                $key = $line['source_type'].':'.$line['source_id'];
                if (array_key_exists($key, $vouchers) && trim((string) $vouchers[$key]) !== (string) $line['voucher_number']) {
                    $line['voucher_number'] = trim((string) $vouchers[$key]) ?: null;
                    self::keepVoucher($line['source_type'], (int) $line['source_id'], $line['voucher_number']);
                }

                return $line;
            });
            // care and hospital stays always on separate invoices, each with its billing option
            $kindOf = fn ($line) => $kind === 'consultation' ? 'consultation' : self::lineKind($line);
            $groups = $lines->groupBy($kindOf)->sortKeys()->flatMap(fn (Collection $part) => match ($option) {
                'per_visit' => $part->map(fn ($line) => collect([$line])),
                'per_admission' => $part->groupBy('group')->values(),
                default => collect([$part->values()]),
            });
            $today = now();

            return $groups->map(function (Collection $group) use ($insurance, $option, $from, $to, $today, $userId, $note, $kindOf) {
                $groupKind = $kindOf($group->first());
                $invoice = self::create(['number' => self::newNumber($today, $groupKind), 'insurance_id' => $insurance->id, 'billing_option' => $option, 'kind' => $groupKind,
                    'period_from' => $from->toDateString(), 'period_to' => $to->toDateString(), 'issued_on' => $today->toDateString(),
                    'due_on' => $insurance->credit_days ? $today->copy()->addDays($insurance->credit_days)->toDateString() : null,
                    'status' => self::ISSUED, 'total_claimed' => round($group->sum('payer_amount'), 2), 'note' => $note, 'created_by' => $userId]);
                foreach ($group as $line) {
                    $invoice->lines()->create(collect($line)->except(['group', 'kind'])->all() + ['status' => ClaimLine::PENDING]);
                }

                return $invoice;
            })->values();
        });
    }

    /**
     * The insurer's invoice of one discharged stay, made at discharge: the stay's active invoice if there is one,
     * otherwise a new invoice (normal numbering) holding only this stay. Null when the stay owes the insurer nothing.
     */
    public static function forStay(IpdPatientDepartment $ipd, int $userId): ?self
    {
        return DB::transaction(function () use ($ipd, $userId) {
            $bill = IpdBill::where('ipd_patient_department_id', $ipd->id)->lockForUpdate()->first();
            $insuranceId = $ipd->patientInsurance?->insurance_id;
            if (! $bill || ! $ipd->bill_status || ! $insuranceId) {
                return null;
            }
            $existing = ClaimLine::where('source_type', 'ipd_bill')->where('source_id', $bill->id)
                ->whereHas('invoice', fn ($q) => $q->where('status', '!=', self::CANCELLED))->first();
            if ($existing) {
                return $existing->invoice;
            }
            DB::table('insurances')->where('id', $insuranceId)->lockForUpdate()->first();
            $day = Carbon::parse($bill->created_at);
            $line = self::eligible($insuranceId, $day, $day)->first(fn ($l) => $l['source_type'] === 'ipd_bill' && (int) $l['source_id'] === $bill->id);
            if (! $line) {
                return null;
            }
            $insurance = Insurance::findOrFail($insuranceId);
            $today = now();
            $kind = self::lineKind($line);
            $invoice = self::create(['number' => self::newNumber($today, $kind), 'insurance_id' => $insuranceId, 'billing_option' => 'per_admission', 'kind' => $kind,
                'period_from' => Carbon::parse($ipd->admission_date)->toDateString(), 'period_to' => Carbon::parse($ipd->discharge_date ?? $bill->created_at)->toDateString(),
                'issued_on' => $today->toDateString(), 'due_on' => $insurance->credit_days ? $today->copy()->addDays($insurance->credit_days)->toDateString() : null,
                'status' => self::ISSUED, 'total_claimed' => round($line['payer_amount'], 2), 'created_by' => $userId]);
            $invoice->lines()->create(collect($line)->except(['group', 'kind'])->all() + ['status' => ClaimLine::PENDING]);

            return $invoice;
        });
    }

    /** A voucher number corrected before invoicing goes back on the visit, the exam request or the admission. */
    private static function keepVoucher(string $type, int $id, ?string $voucher): void
    {
        match ($type) {
            'opd_visit' => DB::table('opd_patient_departments')->where('id', $id)->update(['voucher_number' => $voucher]),
            'exam_item' => DB::table('exam_orders')->whereIn('id', ExamOrderItem::whereKey($id)->select('exam_order_id'))->update(['voucher_number' => $voucher]),
            'ipd_bill' => DB::table('ipd_patient_departments')->whereIn('id', IpdBill::whereKey($id)->select('ipd_patient_department_id'))->update(['voucher_number' => $voucher]),
            default => null, // pharmacy bills have no voucher of their own: only on the claim line
        };
    }

    /** Status from the lines: something still owed, all paid, or settled otherwise. */
    public function refreshStatus(): void
    {
        if ($this->status === self::CANCELLED) {
            return;
        }
        $lines = $this->lines()->get();
        $owed = $lines->sum(fn ($line) => $line->outstanding());
        $paid = $lines->sum('paid_amount');
        $status = $owed > 0.004 ? ($paid > 0 ? self::PARTIAL : self::ISSUED) : ($paid >= $this->total_claimed - 0.004 ? self::PAID : self::CLOSED);
        $this->update(['status' => $status]);
    }

    public function cancel(int $userId, ?string $reason = null): void
    {
        DB::transaction(function () use ($userId, $reason) {
            $fresh = self::lockForUpdate()->findOrFail($this->id);
            if ($fresh->status === self::CANCELLED || $fresh->lines()->where(fn ($q) => $q->where('paid_amount', '>', 0)->orWhere('status', '!=', ClaimLine::PENDING))->exists()) {
                throw new UnprocessableEntityHttpException(__('messages.claims.cannot_cancel'));
            }
            $this->update(['status' => self::CANCELLED, 'cancelled_by' => $userId, 'cancelled_at' => now(), 'cancel_reason' => $reason]);
            if ($reason !== null) {
                BillRevision::create(['subject_type' => 'claim', 'subject_id' => $this->id, 'action' => BillRevision::CANCEL,
                    'reason' => $reason, 'amount_before' => $this->total_claimed, 'user_id' => $userId]);
            }
        });
    }

    /**
     * Record what the payer paid and rejected on this invoice.
     *
     * @param  array  $lines  line id => ['paid' => amount, 'reason' => rejection reason code or empty]
     */
    public function settle(array $lines, array $payment, int $userId): ?ClaimPayment
    {
        return DB::transaction(function () use ($lines, $payment, $userId) {
            $fresh = self::lockForUpdate()->findOrFail($this->id);
            if (! in_array($fresh->status, [self::ISSUED, self::PARTIAL], true)) {
                throw new UnprocessableEntityHttpException(__('messages.claim_settlement.wrong_status'));
            }
            $date = Carbon::parse($payment['paid_on'] ?? now())->toDateString();
            $total = 0.0;
            $rejections = 0;
            foreach ($this->lines()->get() as $line) {
                $row = $lines[$line->id] ?? null;
                if (! $row || $line->outstanding() <= 0) {
                    continue;
                }
                $paid = round(min(max(0, (float) ($row['paid'] ?? 0)), $line->outstanding()), 2);
                $line->paid_amount = round($line->paid_amount + $paid, 2);
                $total += $paid;
                if (! empty($row['reason']) && $line->paid_amount < $line->payer_amount - 0.004) {
                    $line->fill(['status' => ClaimLine::REJECTED, 'rejection_reason' => (int) $row['reason'], 'settled_on' => $date]);
                    $rejections++;
                } elseif ($line->paid_amount >= $line->payer_amount - 0.004) {
                    $line->fill(['status' => ClaimLine::PAID, 'settled_on' => $date]);
                } elseif ($line->paid_amount > 0) {
                    $line->status = ClaimLine::PARTIAL;
                }
                $line->save();
            }
            if ($total <= 0 && ! $rejections) {
                throw new UnprocessableEntityHttpException(__('messages.claim_settlement.nothing_entered'));
            }
            $record = $total > 0 ? $this->payments()->create(['paid_on' => $date, 'amount' => round($total, 2), 'payment_method' => $payment['payment_method'] ?? null,
                'reference' => $payment['reference'] ?? null, 'note' => $payment['note'] ?? null, 'created_by' => $userId]) : null;
            $this->refreshStatus();

            return $record;
        });
    }

    /**
     * Movements of a payer's account: invoices (+), payments (-), amounts no longer owed (-), oldest first.
     *
     * @return Collection<int, array{date: Carbon, label: string, number: string, invoice_id: int, amount: float}>
     */
    public static function statementEntries(int $insuranceId): Collection
    {
        $entries = collect();
        $invoices = self::with('lines', 'payments')->where('insurance_id', $insuranceId)->where('status', '!=', self::CANCELLED)->get();
        foreach ($invoices as $invoice) {
            $entries->push(['date' => $invoice->issued_on->copy(), 'label' => __('messages.claims.invoice'), 'number' => $invoice->number, 'invoice_id' => $invoice->id, 'amount' => $invoice->total_claimed]);
            foreach ($invoice->payments as $payment) {
                $entries->push(['date' => $payment->paid_on->copy(), 'label' => __('messages.claim_settlement.payment').($payment->reference ? ' · '.$payment->reference : ''),
                    'number' => $invoice->number, 'invoice_id' => $invoice->id, 'amount' => -$payment->amount]);
            }
            foreach ($invoice->lines->whereIn('status', ClaimLine::NOT_OWED) as $line) {
                if ($line->rejectedAmount() > 0) {
                    $entries->push(['date' => ($line->settled_on ?? $invoice->issued_on)->copy(), 'label' => __('messages.claims.statuses.'.$line->status).' · '.$line->description,
                        'number' => $invoice->number, 'invoice_id' => $invoice->id, 'amount' => -$line->rejectedAmount()]);
                }
            }
        }

        return $entries->sortBy(fn ($e) => $e['date']->format('Ymd').($e['amount'] > 0 ? '0' : '1'))->values();
    }
}
