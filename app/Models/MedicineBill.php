<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * App\Models\MedicineBill
 *
 * @property int $id
 * @property string $bill_number
 * @property int $patient_id
 * @property int|null $doctor_id
 * @property string $model_type
 * @property string $model_id
 * @property int|null $case_id
 * @property int $admission_id
 * @property float $discount
 * @property float $amount
 * @property float $paid_amount
 * @property int $payment_status
 * @property float $balance_amount
 * @property int $payment_type
 * @property string|null $note
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Doctor|null $doctor
 * @property-read \App\Models\Patient|null $patient
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\SaleMedicine[] $saleMedicine
 * @property-read int|null $sale_medicine_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill query()
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereAdmissionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereBalanceAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereBillNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereCaseId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereModelId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereModelType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereNote($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill wherePaidAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill wherePaymentType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 *
 * @property float $net_amount
 *
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereNetAmount($value)
 *
 * @property float $total
 * @property float $tax_amount
 *
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereTaxAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineBill whereTotal($value)
 */
class MedicineBill extends Model
{
    use HasFactory;

    protected $table = 'medicine_bills';

    protected $fillable = [
        'price_mode',
        'bill_number',
        'patient_id',
        'doctor_id',
        'model_type',
        'model_id',
        'case_id',
        'admission_id',
        'discount',
        'net_amount',
        'payment_status',
        'payment_type',
        'note',
        'tax_amount',
        'total',
        'bill_date',
        'store_id',
        'dispensed_at',
        'dispensed_by',
        'patient_insurance_id',
        'payer_amount',
        'patient_amount',
    ];

    const MEDICINE_BILL_CASH = 0;

    const MEDICINE_BILL_CHEQUE = 1;

    const MEDICINE_BILL_RAZORPAY = 2;

    const MEDICINE_BILL_PAYSTACK = 3;

    const MEDICINE_BILL_PHONEPE = 4;

    const MEDICINE_BILL_STRIPE = 5;

    const MEDICINE_BILL_FLUTTERWAVE = 6;

    const UNPAID = 0;

    const FULLPAID = 1;

    const PARTIALY_PAID = 2;

    const PAYMENT_STATUS_ARRAY =
    [
        self::UNPAID => 'Unpaid',
        self::FULLPAID => 'Full Paid',
        self::PARTIALY_PAID => 'Partially Paid',
    ];

    const PAYMENT_TYPE  = [
        self::MEDICINE_BILL_CASH => 'Cash',
        self::MEDICINE_BILL_CHEQUE => 'Cheque',
    ];

    /** The clinic's other payment methods (Orange Money, Moov Money...) are stored as 100 + their code, clear of the gateways (2-6). */
    const CLINIC_METHOD_OFFSET = 100;

    /** Pharmacy payment methods: cash and cheque, the clinic's other methods (Settings > Master lists), then enabled gateways. */
    public static function paymentOptions(): array
    {
        $clinic = PaymentMethod::options();
        $options = [self::MEDICINE_BILL_CASH => PaymentMethod::label(1) ?? __('messages.cash'), self::MEDICINE_BILL_CHEQUE => PaymentMethod::label(2) ?? __('messages.cheque')];
        foreach ($clinic as $code => $label) {
            if (! in_array((int) $code, [1, 2], true)) {
                $options[self::CLINIC_METHOD_OFFSET + (int) $code] = $label;
            }
        }

        return $options + array_diff_key(getPurchaseMedicinePaymentTypes(), [self::MEDICINE_BILL_CASH => 1, self::MEDICINE_BILL_CHEQUE => 1]);
    }

    public static function paymentLabel($type): string
    {
        return self::paymentOptions()[(int) $type] ?? (string) $type;
    }

    /** Paid at the counter (not through an online gateway): the bill can still be edited. */
    public function isOfflinePayment(): bool
    {
        return in_array((int) $this->payment_type, [self::MEDICINE_BILL_CASH, self::MEDICINE_BILL_CHEQUE], true) || (int) $this->payment_type >= self::CLINIC_METHOD_OFFSET;
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }

    /** The patient's policy the bill was priced with. */
    public function patientInsurance(): BelongsTo
    {
        return $this->belongsTo(PatientInsurance::class);
    }

    public function saleMedicine(): hasMany
    {
        return $this->hasMany(SaleMedicine::class, 'medicine_bill_id');
    }

    /** The products of the bill for the cashier and the receipt: "PARACETAMOL 1G × 2, ACUPAN 20MG". */
    public function itemsSummary(): string
    {
        $this->loadMissing('saleMedicine.medicine');

        return $this->saleMedicine->map(function ($line) {
            $qty = (float) $line->sale_quantity;

            return trim(($line->medicine->name ?? '').($qty > 1 ? ' × '.rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.') : ''));
        })->filter()->implode(', ');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(PatientInsurance::class, 'patient_insurance_id');
    }

    /** Price list of the patient's payer on that date (insured: e.g. "Prise en charge"), null for a cash patient. */
    public static function priceListFor(?int $patientId, $date = null): ?PriceList
    {
        $listId = $patientId ? PatientInsurance::with('insurance')->where('patient_id', $patientId)->validOn($date ?? now())->orderBy('id')->first()?->insurance?->price_list_id : null;

        return $listId ? PriceList::find($listId) : null;
    }

    /** "au comptant" (cash price, the patient pays everything) or "en prise en charge" (the payer's price and share). */
    const PRICE_CASH = 'cash';

    const PRICE_COVERED = 'covered';

    /** "Au comptant" / "Prise en charge" as it was priced (older bills: from their policy). */
    public function getPriceModeLabelAttribute(): string
    {
        $mode = $this->price_mode ?: ($this->patient_insurance_id ? self::PRICE_COVERED : self::PRICE_CASH);

        return __('messages.pharmacy_price.'.$mode);
    }

    /** Default mode of a patient: covered when a valid policy brings its own grid, else cash. */
    public static function defaultPriceMode(?int $patientId, $date = null): string
    {
        $list = self::priceListFor($patientId, $date);

        return $list && ! $list->is_default ? self::PRICE_COVERED : self::PRICE_CASH;
    }

    /** Unit price of a product for this patient: its price in the payer's list; a product no insurer covers keeps its normal price. */
    public static function unitPrice(Medicine $medicine, ?int $patientId, $date = null, ?string $mode = null): float
    {
        $list = $mode === self::PRICE_CASH ? null : self::priceListFor($patientId, $date);
        if (! $list || $list->is_default || ItemPrice::notCovered($medicine)) {
            return round((float) $medicine->selling_price, 2);
        }

        return $list->priceFor($medicine, $date);
    }

    /** What the patient pays here; bills priced before the split existed owe their net amount. */
    public function patientShare(): float
    {
        return round((float) ($this->patient_amount ?? $this->net_amount), 2);
    }

    /**
     * Split the bill between the patient's insurer and the patient (policy valid on the bill date).
     * Bills of an admission are split on the admission bill; paid bills keep their split.
     */
    public function price(): void
    {
        if ($this->ipd_patient_department_id || ((int) $this->payment_status === self::FULLPAID && $this->patient_amount !== null)) {
            return;
        }
        // sold "au comptant": the patient pays everything, whatever his insurance
        $policy = $this->price_mode === self::PRICE_CASH ? null
            : PatientInsurance::with('insurance')->where('patient_id', $this->patient_id)->validOn($this->bill_date ?? now())->orderBy('id')->first();
        $departmentId = $this->doctor_id ? Doctor::whereKey($this->doctor_id)->value('doctor_department_id') : null;
        $category = (int) \App\Utils\Stock::setting('pharmacy_charge_category', 0);
        // products no insurer covers are paid in full by the patient; the payer's share is worked out on the rest
        $uncovered = $policy ? min((float) $this->net_amount, (float) $this->saleMedicine()->with('medicine')->get()
            ->filter(fn ($line) => $line->medicine && ItemPrice::notCovered($line->medicine))->sum(fn ($line) => $line->sale_price * $line->sale_quantity)) : 0.0;
        $split = \App\Utils\PriceSplit::compute((float) $this->net_amount - $uncovered, $policy, $departmentId, ['date' => $this->bill_date ?? now(), 'charge_category_id' => $category ?: null, 'item_kind' => 'pharmacy', 'ignore_medicine_bill_id' => $this->id]);
        $this->forceFill(['patient_insurance_id' => $policy?->id, 'payer_amount' => $split['payer_amount'], 'patient_amount' => round($split['patient_amount'] + $uncovered, 2)])->saveQuietly();
    }

    /** After every save: price the bill, then make the stock follow it. */
    public function settle(): void
    {
        $this->price();
        $this->syncStock();
    }

    /**
     * Stock follows the bill: a paid or dispensed bill has its lines taken out of its store
     * (earliest expiry first); an unpaid, undispensed one has nothing out. Call after every save.
     */
    public function syncStock(): void
    {
        $storeId = $this->store_id ?: \App\Utils\Stock::defaultStoreId();
        if ($storeId && ! $this->store_id) {
            $this->forceFill(['store_id' => $storeId])->saveQuietly();
        }
        $issue = (int) $this->payment_status === self::FULLPAID || $this->dispensed_at !== null;
        $wanted = $issue ? $this->saleMedicine()->with('medicine')->get()->filter(fn ($line) => $line->medicine)
            ->map(fn ($line) => [$line->medicine, (int) $line->sale_quantity])->values()->all() : [];
        if (! $storeId) {
            if ($wanted) {
                throw new \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException(__('messages.stock.no_store'));
            }

            return;
        }
        \App\Utils\Stock::syncIssue($this, $storeId, $wanted);
        foreach ($wanted as [$medicine]) {
            if ($expiry = \App\Utils\Stock::expiryOut($this, $medicine)) {
                $this->saleMedicine()->where('medicine_id', $medicine->id)->update(['expiry_date' => $expiry]);
            }
        }
    }

    /**
     * The patient pays only some products now: the others move to a new unpaid bill (same patient, doctor,
     * store and prescription) and both bills are priced again. Returns the new bill, or null when nothing moves.
     */
    public function splitOff(array $keepLineIds): ?self
    {
        if ((int) $this->payment_status !== self::UNPAID || $this->dispensed_at || $this->ipd_patient_department_id) {
            return null;
        }
        $lines = $this->saleMedicine()->get();
        $keep = $lines->whereIn('id', array_map('intval', $keepLineIds));
        $move = $lines->whereNotIn('id', $keep->pluck('id')->all());
        if ($keep->isEmpty() || $move->isEmpty()) {
            return null;
        }
        $new = $this->replicate(['bill_number', 'patient_amount', 'payer_amount']);
        $new->bill_number = generateUniqueBillNumber();
        $new->discount = 0;
        $new->save();
        SaleMedicine::whereIn('id', $move->pluck('id'))->update(['medicine_bill_id' => $new->id]);
        foreach ([$this, $new] as $bill) {
            $rows = SaleMedicine::where('medicine_bill_id', $bill->id)->get();
            $total = round($rows->sum(fn ($r) => $r->sale_price * $r->sale_quantity), 2);
            $tax = round($rows->sum(fn ($r) => $r->sale_price * $r->sale_quantity * (float) $r->tax / 100), 2);
            $discount = min((float) $bill->discount, $total);
            $bill->forceFill(['total' => $total, 'tax_amount' => $tax, 'discount' => $discount, 'net_amount' => round($total + $tax - $discount, 2)])->save();
            $bill->refresh()->settle();
        }

        return $new;
    }
}
