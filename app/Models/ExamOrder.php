<?php

namespace App\Models;

use App\Utils\PriceSplit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Exams requested at reception for one patient, with the payer and price list chosen there.
 */
class ExamOrder extends Model
{
    protected $table = 'exam_orders';

    protected $fillable = ['patient_id', 'ipd_patient_department_id', 'supplementary', 'doctor_id', 'patient_insurance_id', 'price_list_id', 'voucher_number', 'price_ceiling', 'ordered_at', 'user_id', 'notes'];

    protected $casts = [
        'patient_id' => 'integer',
        'doctor_id' => 'integer',
        'patient_insurance_id' => 'integer',
        'price_list_id' => 'integer',
        'ordered_at' => 'datetime',
    ];

    /** Exam catalogues: type => model (the tests defined in Pathology and Radiology). */
    const TEST_TYPES = [
        'pathology_test' => PathologyTest::class,
        'radiology_test' => RadiologyTest::class,
        'package' => Package::class, // check-ups
        'charge' => Charge::class, // acts of the tariff (dental, surgery, consultations...)
    ];

    const TEST_KEY = '/^(pathology_test|radiology_test|package|charge):\d+$/';

    // test type => kind of service for the payer's rules (CoverageRule::KINDS)
    const ITEM_KINDS = ['pathology_test' => 'laboratory', 'radiology_test' => 'imaging', 'package' => 'laboratory', 'charge' => 'act'];

    public static function rules(): array
    {
        return [
            'patient_id' => 'required|integer|exists:patients,id',
            'doctor_id' => 'nullable|integer|exists:doctors,id',
            'patient_insurance_id' => 'nullable|integer|exists:patient_insurances,id',
            'price_list_id' => 'nullable|integer|exists:price_lists,id',
            'voucher_number' => 'nullable|string|max:50',
            'price_ceiling' => 'nullable|numeric|min:0',
            'ceilings' => 'nullable|array',
            'ceilings.*' => 'nullable|numeric|min:0',
            'quantities' => 'nullable|array',
            'quantities.*' => 'nullable|integer|min:1|max:10000',
            'reductions' => 'nullable|array',
            'reductions.*' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'complement_ipd_id' => 'nullable|integer|exists:ipd_patient_departments,id',
            'tests' => 'required|array|min:1',
            'tests.*' => ['string', 'regex:'.self::TEST_KEY],
        ];
    }

    /** Everything that can be requested, by group: "charge:3" => name. */
    public static function catalogue(): array
    {
        // acts of the tariff by speciality, then lab, imaging and check-ups
        $tests = Charge::with('chargeCategory:id,name')->orderBy('code')->get(['id', 'code', 'charge_category_id'])
            ->groupBy(fn ($c) => $c->chargeCategory->name ?? __('messages.exam_orders.acts'))->sortKeys()
            ->map(fn ($acts) => $acts->mapWithKeys(fn ($c) => ['charge:'.$c->id => $c->code])->all())->all();
        $tests += [
            __('messages.exam_orders.laboratory') => PathologyTest::orderBy('test_name')->pluck('test_name', 'id')->mapWithKeys(fn ($n, $id) => ['pathology_test:'.$id => $n])->all(),
            __('messages.exam_orders.imaging') => RadiologyTest::orderBy('test_name')->pluck('test_name', 'id')->mapWithKeys(fn ($n, $id) => ['radiology_test:'.$id => $n])->all(),
            __('messages.exam_orders.packages') => Package::orderBy('name')->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => ['package:'.$id => $n])->all(),
        ];

        return array_filter($tests);
    }

    /** Who made the request. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExamOrderItem::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** The hospital stay the order belongs to (current admission, or a discharged stay for a forgotten act). */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(IpdPatientDepartment::class, 'ipd_patient_department_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function patientInsurance(): BelongsTo
    {
        return $this->belongsTo(PatientInsurance::class);
    }

    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class);
    }

    /**
     * Price and split every chosen test: the price list's price, then reduction and payer
     * share by the test's charge category and the prescriber's department.
     *
     * @param  string[]  $tests  "pathology_test:12", "radiology_test:3"...
     * @return array<int, array{type: string, id: int, description: string, split: array}>
     */
    public static function priceTests(array $tests, array $input): array
    {
        $policy = filled($input['patient_insurance_id'] ?? null)
            ? PatientInsurance::with('insurance')->where('patient_id', (int) ($input['patient_id'] ?? 0))->find($input['patient_insurance_id'])
            : null;
        $list = PriceList::find($input['price_list_id'] ?? null) ?? ($policy?->insurance->priceList) ?? PriceList::defaultList();
        $departmentId = filled($input['doctor_id'] ?? null) ? Doctor::whereKey($input['doctor_id'])->value('doctor_department_id') : null;
        $at = $input['ordered_at'] ?? now();

        $lines = [];
        $pending = []; // payer shares of the order's other lines, for the yearly maximums
        foreach (array_unique($tests) as $key) {
            [$type, $id] = explode(':', $key) + [null, null];
            $test = isset(self::TEST_TYPES[$type]) && ctype_digit((string) $id) ? self::TEST_TYPES[$type]::find((int) $id) : null;
            if (! $test) {
                continue;
            }
            // the insurer's ceiling typed on this exam's line, else the one typed for the whole request
            $own = $input['ceilings'][$key] ?? null;
            $own = filled($own) && is_numeric($own) ? (float) $own : null;
            // an act of the tariff can be billed several times (ambulance per km, bags...); exams once
            $qty = $type === 'charge' ? max(1, min(10000, (int) ($input['quantities'][$key] ?? 1))) : 1;
            $options = ['date' => $at, 'voucher_number' => $input['voucher_number'] ?? null, 'price_ceiling' => $own ?? ($input['price_ceiling'] ?? null), 'units' => $qty, 'charge_category_id' => $test->charge_category_id,
                'extra_discount' => $input['extra_discount'] ?? null, 'item_kind' => self::ITEM_KINDS[$type] ?? null, 'pending' => $pending,
                'not_covered' => ItemPrice::notCovered($test, $policy?->insurance)];
            // an intervention is billed at the price × the doctor's coefficient, quantity unchanged
            $coefficient = $type === 'charge' ? DoctorFeePlan::coefficientFor($input['doctor_id'] ?? null, $test->charge_category_id) : 1.0;
            $gross = ($list ? $list->priceFor($test, $at) : ItemPrice::basePrice($test)) * $qty * $coefficient;
            // a reduction in money typed on this line (e.g. 45 000 with the injection given for 40 000)
            $cut = $input['reductions'][$key] ?? null;
            $cut = filled($cut) && is_numeric($cut) && (float) $cut > 0 ? (float) $cut : null;
            $splitFor = function (float $amount) use ($policy, $departmentId, $options, $cut) {
                if (! $cut || $amount <= 0) {
                    return PriceSplit::compute($amount, $policy, $departmentId, $options);
                }
                // the line's reduction replaces the request's one and takes exactly that money off what is left
                $before = PriceSplit::compute($amount, $policy, $departmentId, ['extra_discount' => null] + $options);
                $left = $amount - $before['discount_amount'];
                $money = min($cut, $left);
                if ($money <= 0) {
                    return $before;
                }
                $percent = PriceSplit::rules()['combine'] === 'add' ? $money / $amount * 100 : (1 - ($left - $money) / $left) * 100;

                return PriceSplit::compute($amount, $policy, $departmentId, ['extra_discount' => $percent] + $options);
            };
            $split = $splitFor($gross);
            // an exam the insurer does not cover is paid by the patient at the cash (default list) price
            $default = PriceList::defaultList();
            if (in_array('not_covered', $split['warnings'] ?? [], true) && $default && $list && $list->id !== $default->id) {
                $split = $splitFor($default->priceFor($test, $at) * $qty * $coefficient);
            }
            $pending[self::ITEM_KINDS[$type] ?? 'other'] = ($pending[self::ITEM_KINDS[$type] ?? 'other'] ?? 0) + $split['payer_amount'];
            $lines[] = [
                'type' => $type,
                'id' => $test->id,
                'description' => ($test->test_name ?? $test->name ?? $test->code).($qty > 1 ? ' × '.$qty : ''),
                'split' => $split,
                'key' => $key,
                'ceiling' => $own,
                'quantity' => $qty,
                'is_act' => $type === 'charge',
                'coefficient' => $coefficient,
                'reduction' => $cut,
            ];
        }

        return $lines;
    }

    /** Names of the acts among $lines already ordered for this patient today (a second time would bill it twice). */
    public static function alreadyToday(int $patientId, array $lines): array
    {
        $taken = ExamOrderItem::whereHas('order', fn ($q) => $q->where('patient_id', $patientId)->whereDate('ordered_at', today()))
            ->get(['testable_type', 'testable_id'])->map(fn ($i) => $i->testable_type.':'.$i->testable_id)->all();

        return collect($lines)->filter(fn ($l) => in_array($l['type'].':'.$l['id'], $taken, true))->pluck('description')->values()->all();
    }

    /** Discharged stays of a patient (latest first): a forgotten act can still be added to them, on a supplementary invoice. */
    public static function closedStays(int $patientId): \Illuminate\Support\Collection
    {
        return IpdPatientDepartment::where('patient_id', $patientId)->where(fn ($q) => $q->where('discharge', 1)->orWhere('bill_status', 1))
            ->latest('id')->take(5)->get();
    }

    /**
     * A forgotten act of a discharged stay is priced as the stay: its policy, price list, voucher and ceiling.
     * Returns the input unchanged when no such stay is chosen.
     */
    public static function withComplement(array $input): array
    {
        $stay = filled($input['complement_ipd_id'] ?? null)
            ? self::closedStays((int) ($input['patient_id'] ?? 0))->firstWhere('id', (int) $input['complement_ipd_id']) : null;
        if (! $stay) {
            unset($input['complement_ipd_id']);

            return $input;
        }

        return array_merge($input, ['complement_ipd_id' => $stay->id, 'patient_insurance_id' => $stay->patient_insurance_id,
            'price_list_id' => $stay->price_list_id ?: ($input['price_list_id'] ?? null),
            'voucher_number' => filled($input['voucher_number'] ?? null) ? $input['voucher_number'] : $stay->voucher_number,
            'price_ceiling' => $stay->price_ceiling]);
    }

    /** Save an order and its priced lines (from priceTests). Exams of an admitted patient go on the admission's bill. */
    public static function place(array $input, array $lines, ?int $userId): self
    {
        if ($twice = self::alreadyToday((int) $input['patient_id'], $lines)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['tests' => __('messages.exam_orders.already_today', ['acts' => implode(', ', $twice)])]);
        }
        $order = self::create([
            'patient_id' => $input['patient_id'],
            // a forgotten act of a discharged stay (supplementary invoice), else the current admission if any
            'ipd_patient_department_id' => ($input['complement_ipd_id'] ?? null) ?: IpdPatientDepartment::where('patient_id', $input['patient_id'])->where('discharge', 0)->latest('id')->value('id'),
            'supplementary' => ! empty($input['complement_ipd_id']),
            'doctor_id' => $input['doctor_id'] ?? null,
            // only a policy of this patient counts
            'patient_insurance_id' => PatientInsurance::where('patient_id', $input['patient_id'])->find($input['patient_insurance_id'] ?? null)?->id,
            'price_list_id' => $input['price_list_id'] ?? null,
            'voucher_number' => $input['voucher_number'] ?? null,
            'price_ceiling' => filled($input['price_ceiling'] ?? null) ? $input['price_ceiling'] : null,
            'ordered_at' => now(),
            'user_id' => $userId,
            'notes' => $input['notes'] ?? null,
        ]);
        foreach ($lines as $line) {
            $order->items()->create([
                'testable_type' => $line['type'],
                'testable_id' => $line['id'],
                'description' => $line['description'],
                'total' => $line['split']['gross'],
                'discount_amount' => $line['split']['discount_amount'],
                'payer_amount' => $line['split']['payer_amount'],
                'patient_amount' => $line['split']['patient_amount'],
                'price_ceiling' => $line['ceiling'] ?? null,
                'quantity' => $line['quantity'] ?? 1,
                'coefficient' => $line['coefficient'] ?? 1,
            ]);
        }

        return $order;
    }
}
