<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\ExamOrder;
use App\Models\Patient;
use App\Models\PathologyTest;
use App\Models\PriceList;
use App\Models\RadiologyTest;
use Auth;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Exam requests at reception ("Demande d'examens"): lab and radiology tests priced from the
 * price list, split between payer and patient, then paid at the cashier.
 */
class ExamOrderController extends AppBaseController
{
    const PER_PAGE = 25;

    public function index()
    {
        $orders = ExamOrder::with('patient.patientUser', 'doctor.doctorUser', 'items')->latest('id')->paginate(self::PER_PAGE);

        return view('exam_orders.index', compact('orders'));
    }

    public function create(Request $request)
    {
        // the price shown next to each exam is the cash (default list) price, the one charged to a paying patient
        $default = PriceList::defaultList();
        $own = $default ? \App\Models\ItemPrice::where('price_list_id', $default->id)->get()->keyBy(fn ($p) => $p->priceable_type.':'.$p->priceable_id) : collect();
        // with today's period surcharge (week-end, night) where it applies, as on the bill
        $periods = \App\Models\PricePeriod::where('is_active', true)->get()->filter->matches(now());
        $surcharge = fn ($item) => $item instanceof \App\Models\Charge && $item->no_period_surcharge ? 0.0 : (float) $periods
            ->filter(fn ($p) => ! $p->charge_category_id || ($item instanceof \App\Models\Charge && (int) $item->charge_category_id === (int) $p->charge_category_id))->max('surcharge_percent');
        $price = fn ($item) => round((($own[\App\Models\ItemPrice::typeOf($item).':'.$item->getKey()] ?? null)?->price
            ?? \App\Models\ItemPrice::basePrice($item) * (1 + (float) ($default->adjustment_percent ?? 0) / 100)) * (1 + $surcharge($item) / 100), 2);
        $tests = [
            __('messages.exam_orders.laboratory') => PathologyTest::orderBy('test_name')->get()
                ->mapWithKeys(fn ($t) => ['pathology_test:'.$t->id => $t->test_name.' · '.formatMoney($price($t))])->all(),
            __('messages.exam_orders.imaging') => RadiologyTest::orderBy('test_name')->get()
                ->mapWithKeys(fn ($t) => ['radiology_test:'.$t->id => $t->test_name.' · '.formatMoney($price($t))])->all(),
            __('messages.exam_orders.packages') => \App\Models\Package::orderBy('name')->get()
                ->mapWithKeys(fn ($p) => ['package:'.$p->id => $p->name.' · '.formatMoney($price($p))])->all(),
        ];
        // acts of the tariff by category (e.g. Service Extra: bags, health booklets, ambulance per km)
        foreach (\App\Models\Charge::with('chargeCategory:id,name')->orderBy('code')->get()
            ->groupBy(fn ($c) => $c->chargeCategory->name ?? __('messages.exam_orders.acts'))->sortKeys() as $category => $acts) {
            $tests[__('messages.exam_orders.acts').' · '.$category] = $acts->mapWithKeys(fn ($c) => ['charge:'.$c->id => $c->code.' · '.formatMoney($price($c))])->all();
        }
        $tests = array_filter($tests);
        $patients = Patient::with('patientUser')->get()->where('patientUser.status', 1)
            ->mapWithKeys(fn ($p) => [$p->id => $p->patientUser->full_name.' · '.$p->patient_unique_id])->sort()->all();
        $doctors = Doctor::with('doctorUser')->get()->where('doctorUser.status', 1)->pluck('doctorUser.full_name', 'id')->sort()->all();

        return view('exam_orders.create', [
            'tests' => $tests,
            'patients' => $patients,
            'doctors' => $doctors,
            'priceLists' => PriceList::options(),
            'defaultList' => PriceList::defaultList()?->id,
            'patientId' => $request->integer('patient_id') ?: null,
            'closedStays' => $request->integer('patient_id') ? ExamOrder::closedStays($request->integer('patient_id')) : collect(),
        ]);
    }

    public function getQuote(Request $request)
    {
        $lines = ExamOrder::priceTests((array) $request->input('tests', []), ExamOrder::withComplement($request->all()));

        $withCeiling = filled($request->input('patient_insurance_id'));

        return $this->sendResponse(['html' => view('exam_orders.quote', compact('lines', 'withCeiling'))->render()], '');
    }

    public function store(Request $request)
    {
        $input = ExamOrder::withComplement($request->validate(ExamOrder::rules(), [], ['tests' => __('messages.exam_orders.exams')]));
        $lines = ExamOrder::priceTests($input['tests'], $input);
        if (! $lines) {
            throw ValidationException::withMessages(['tests' => __('messages.exam_orders.no_valid_test')]);
        }
        \App\Utils\PriceSplit::assertPolicyAllowed($lines[0]['split']);
        // reductions typed on the lines: within the desk's limit (Settings > Reception) unless the user may approve
        $max = \App\Repositories\ReceptionDeskRepository::maxDiscountFor(Auth::user());
        $reduced = array_filter($lines, fn ($l) => ($l['reduction'] ?? 0) > 0);
        foreach ($reduced as $line) {
            if ($line['split']['gross'] > 0 && $line['reduction'] / $line['split']['gross'] * 100 > $max + 0.001) {
                throw ValidationException::withMessages(['reductions' => __('messages.reception_visit.discount_too_high', ['max' => formatPercent($max)])]);
            }
        }

        $order = DB::transaction(fn () => ExamOrder::place($input, $lines, Auth::id()));
        if ($reduced) {
            \App\Models\AuditLog::create(['user_id' => Auth::id(), 'event' => 'discount', 'auditable_type' => ExamOrder::class, 'auditable_id' => $order->id,
                'new_values' => ['reductions' => collect($reduced)->mapWithKeys(fn ($l) => [$l['description'] => $l['reduction']])->all()]]);
        }

        // the insurer pays everything: the receipt at 0 is printed at once (the patient shows it at the lab)
        $cashier = app(\App\Repositories\CashierRepository::class);
        if (! $order->ipd_patient_department_id && (float) $order->items()->sum('patient_amount') <= 0 && ($session = $cashier->openSessionFor(Auth::user()))) {
            $receipt = $cashier->coveredReceipt($session, Auth::user(), (int) $order->patient_id, $order->items()->pluck('id')->map(fn ($id) => 'exam_item:'.$id)->all());
            if ($receipt) {
                Flash::success(__('messages.cashier.covered_receipt', ['number' => $receipt->receipt_number]));

                return redirect(route('cashier.index', ['print' => $receipt->id]));
            }
        }

        Flash::success(__('messages.exam_orders.saved', ['amount' => formatMoney($order->items()->sum('patient_amount'))]));
        if (canAccessRoute('cashier.index')) {
            return redirect(route('cashier.index', ['patient' => $order->patient_id]));
        }

        return redirect(afterSaveUrl(route('exam-orders.index'), ['patient' => $order->patient_id]));
    }
}
