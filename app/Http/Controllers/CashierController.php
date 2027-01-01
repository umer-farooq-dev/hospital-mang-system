<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\FundTransfer;
use App\Models\MasterListItem;
use App\Models\PaymentMethod;
use App\Models\Receipt;
use App\Models\Setting;
use App\Repositories\CashierRepository;
use Auth;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The cashier screen ("Caisse / Encaissement"): open the session, collect what patients
 * owe, print the receipt, and close the session with a closing number ("Arrêt de caisse").
 */
class CashierController extends AppBaseController
{
    /** @var CashierRepository */
    private $cashierRepository;

    public function __construct(CashierRepository $cashierRepo)
    {
        $this->cashierRepository = $cashierRepo;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $session = $this->cashierRepository->openSessionFor($user);
        $patientId = $request->integer('patient') ?: null;
        $data = [
            'user' => $user,
            'session' => $session,
            'patients' => $session ? $this->cashierRepository->patientsToCollect() : [],
            'patientId' => $patientId,
            'items' => $session && $patientId ? $this->cashierRepository->unpaidItems($patientId) : collect(),
            'paymentMethods' => PaymentMethod::options(),
            'totals' => $session ? $session->netByMethod() : [],
            'transferTargets' => $session ? $this->transferTargets($session) : [],
            // caution before the admission: any patient can leave one
            'cautionPatients' => $session ? \App\Models\Patient::with('patientUser')->get()->sortBy(fn ($p) => mb_strtolower($p->patientUser->full_name ?? ''))
                ->mapWithKeys(fn ($p) => [$p->id => ($p->patientUser->full_name ?? '').' · '.$p->patient_unique_id])->all() : [],
            'recentReceipts' => $session ? $session->receipts()->with('patient.patientUser')->latest('id')->take(10)->get() : collect(),
        ];

        return view('cashier.index', $data);
    }

    /** Other registers with an open session, then the admin's destinations (safe, bank...). */
    private function transferTargets(CashSession $session): array
    {
        $targets = [];
        foreach (CashSession::with('counter')->whereNull('closed_at')->where('cash_counter_id', '!=', $session->cash_counter_id)->get() as $open) {
            $targets['counter:'.$open->cash_counter_id] = $open->counter->code.' · '.$open->counter->name;
        }
        foreach (MasterListItem::options(FundTransfer::DESTINATION_LIST) as $code => $label) {
            $targets['destination:'.$code] = $label;
        }

        return $targets;
    }

    public function openSession(Request $request)
    {
        $input = $request->validate(['opening_float' => 'nullable|numeric|min:0']);
        $this->cashierRepository->open(Auth::user(), (float) ($input['opening_float'] ?? 0));
        Flash::success(__('messages.cashier.session_opened'));
        $back = (string) $request->input('back');
        if ($back !== '' && str_starts_with($back, url('/').'/')) {
            return redirect($back);
        }

        return redirect(route('cashier.index', array_filter(['patient' => $request->input('patient')])));
    }

    public function collect(Request $request)
    {
        $session = $this->cashierRepository->openSessionFor(Auth::user());
        if (! $session) {
            Flash::error(__('messages.cashier.open_first'));

            return redirect(route('cashier.index'));
        }
        $input = $request->validate([
            'patient_id' => 'required|integer|exists:patients,id',
            'items' => 'required|array|min:1',
            'items.*' => ['string', 'regex:/^[a-z_]+:\d+$/'],
            'payment_method' => ['required', 'integer', Rule::in(array_keys(PaymentMethod::options()))],
            'amount_received' => 'nullable|numeric|min:0',
            'second_method' => ['nullable', 'integer', Rule::in(array_keys(PaymentMethod::options()))],
            'second_amount' => 'nullable|numeric|min:0',
            'cheque_number' => 'nullable|string|max:50',
            'cheque_drawer' => 'nullable|string|max:100',
            'products' => 'nullable|array',
            'products.*' => 'array',
            'products.*.*' => 'integer',
        ], [], ['items' => __('messages.cashier.items'), 'second_amount' => __('messages.cashier.second_amount')]);

        $receipt = $this->cashierRepository->collect($session, Auth::user(), $input['patient_id'], $input['items'], $input);
        Flash::success(__('messages.cashier.collected', ['number' => $receipt->receipt_number, 'change' => formatMoney($receipt->change_given)]));

        return redirect(route('cashier.index', ['print' => $receipt->id]));
    }

    /**
     * Caution left before the admission (or during a stay not billed yet): a receipt now, and the amount is taken
     * back on the stay's bill (the stay made later picks up the patient's pending cautions).
     */
    public function caution(Request $request)
    {
        $data = $request->validate([
            'caution_patient_id' => 'required|integer|exists:patients,id',
            'caution_amount' => 'required|numeric|min:1',
            'caution_method' => ['required', 'integer', Rule::in(array_keys(PaymentMethod::options()))],
        ], [], ['caution_patient_id' => __('messages.cashier.choose_patient'), 'caution_amount' => __('messages.caution.amount'),
            'caution_method' => __('messages.cashier.payment_method')]);
        $this->cashierRepository->assertCanCollect(Auth::user());
        $receipt = \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            $patientId = (int) $data['caution_patient_id'];
            \App\Models\Patient::whereKey($patientId)->lockForUpdate()->first();
            // a second click while the first one is saving: not saved twice
            if (\App\Models\AdvancedPayment::where('patient_id', $patientId)->where('amount', $data['caution_amount'])
                ->where('created_at', '>=', now()->subMinutes(2))->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['caution_amount' => __('messages.caution.twice_patient', ['amount' => formatMoney($data['caution_amount'])])]);
            }
            $stay = \App\Models\IpdPatientDepartment::where('patient_id', $patientId)->where('discharge', 0)->where('bill_status', 0)->latest('id')->first();
            $caution = \App\Models\AdvancedPayment::create([
                'patient_id' => $patientId,
                'ipd_patient_department_id' => $stay?->id,
                'receipt_no' => \App\Utils\DocumentNumber::next('deposit', \App\Models\AdvancedPayment::class, 'receipt_no'),
                'amount' => $data['caution_amount'],
                'date' => now()->toDateString(),
                'currency_symbol' => getCurrentCurrency(),
            ]);

            return $this->cashierRepository->recordPayment(Auth::user(), $patientId, 'advance_payment', $caution->id,
                __('messages.caution.caution').' · '.$caution->receipt_no.($stay ? ' · '.$stay->ipd_number : ''), (float) $caution->amount, (int) $data['caution_method']);
        });
        Flash::success(__('messages.caution.saved_cashier', ['amount' => formatMoney($receipt->amount)]));

        return redirect(route('cashier.index', ['print' => $receipt->id]));
    }

    public function transfer(Request $request)
    {
        $session = $this->cashierRepository->openSessionFor(Auth::user());
        if (! $session) {
            Flash::error(__('messages.cashier.open_first'));

            return redirect(route('cashier.index'));
        }
        $input = $request->validate([
            'target' => ['required', 'string', 'regex:/^(counter|destination):\d+$/'],
            'payment_method' => ['required', 'integer', Rule::in(array_keys(PaymentMethod::options()))],
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:1000',
        ], [], ['target' => __('messages.fund_transfer.to')]);
        [$kind, $id] = explode(':', $input['target']);
        if ($kind === 'destination' && ! array_key_exists((int) $id, MasterListItem::options(FundTransfer::DESTINATION_LIST))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['target' => __('messages.fund_transfer.to')]);
        }
        $transfer = $this->cashierRepository->transfer($session, Auth::user(), $input + [
            'to_counter_id' => $kind === 'counter' ? (int) $id : null,
            'destination' => $kind === 'destination' ? (int) $id : null,
        ]);
        Flash::success(__('messages.fund_transfer.done', ['amount' => formatMoney($transfer->amount), 'to' => $transfer->destination_name]));

        return redirect(route('cashier.index'));
    }

    public function closeSession(Request $request)
    {
        $session = $this->cashierRepository->openSessionFor(Auth::user());
        if (! $session) {
            return redirect(route('cashier.index'));
        }
        $cash = CashierRepository::cashMethod();
        $input = $request->validate(['counted' => 'required|array', 'counted.'.$cash => 'required|numeric|min:0', 'counted.*' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000'], [], ['counted.'.$cash => __('messages.cashier.counted_cash')]);
        $session = $this->cashierRepository->close($session, $input['counted'], $input['notes'] ?? null);
        Flash::success(__('messages.cashier.session_closed', ['number' => $session->closing_number])
            .($session->approval_status === 'pending' ? ' '.__('messages.cashier.close_pending') : ''));

        return redirect(route('cashier.index', ['closed' => $session->id]));
    }

    public function printReceipt(Receipt $receipt)
    {
        $receipt->load('lines', 'patient.patientUser', 'user', 'counter', 'refund');
        $settings = getSettingValue();
        $followupDays = (int) Setting::where('key', 'receipt_followup_days')->value('value');
        $paper = Setting::where('key', 'receipt_paper')->value('value') ?: 'a5';
        $footerText = trim((string) Setting::where('key', 'receipt_footer_text')->value('value'));
        $doctor = $receipt->lines->map(fn ($line) => $line->payable?->doctor?->doctorUser?->full_name)->filter()->first();
        // insured receipt: the payer with its rate and the voucher number, as on the clinic's receipts
        $sources = $receipt->lines->map(fn ($line) => $line->payable instanceof \App\Models\ExamOrderItem ? $line->payable->order : $line->payable)->filter();
        $policyId = $sources->map(fn ($s) => $s->patient_insurance_id ?? null)->filter()->first();
        $policy = $policyId ? \App\Models\PatientInsurance::with('insurance')->find($policyId) : null;
        $voucher = $sources->map(fn ($s) => $s->voucher_number ?? null)->filter()->first();

        return view('cashier.receipt', compact('receipt', 'settings', 'followupDays', 'paper', 'doctor', 'footerText', 'policy', 'voucher'));
    }

    /** Insurer invoices of the insured acts a receipt paid, to staple to the patient's voucher. */
    public function printInsuredInvoice(Receipt $receipt)
    {
        return view('insured_bills.invoice', ['invoices' => \App\Utils\InsuredBills::forReceipt($receipt)] + \App\Utils\ClaimPrint::printTexts());
    }

    /** Paper the patient signs when the advance left on his stay is given back. */
    public function printRefund(\App\Models\Refund $refund)
    {
        $refund->load('receipt.patient.patientUser', 'user', 'counter', 'ipdPatientDepartment');
        $settings = getSettingValue();
        $paper = Setting::where('key', 'receipt_paper')->value('value') ?: 'a5';

        return view('cashier.refund_receipt', compact('refund', 'settings', 'paper'));
    }

    public function printSession(CashSession $cashSession)
    {
        $cashSession->load('counter', 'user', 'receipts.patient.patientUser', 'refunds.receipt.patient.patientUser', 'transfersOut.toCounter', 'transfersIn.fromCounter');
        $settings = getSettingValue();

        return view('cashier.session_report', ['session' => $cashSession, 'settings' => $settings,
            'totals' => $cashSession->netByMethod(), 'cashMethod' => CashierRepository::cashMethod()]);
    }
}
