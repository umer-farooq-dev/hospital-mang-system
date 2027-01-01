<?php

namespace App\Http\Controllers;

use App\Models\MasterListItem;
use App\Http\Requests\CreateIpdPatientDepartmentRequest;
use App\Http\Requests\UpdateIpdPatientDepartmentRequest;
use App\Models\AddCustomFields;
use App\Models\Bed;
use App\Models\IpdCharge;
use App\Models\IpdPatientDepartment;
use App\Models\IpdPayment;
use App\Models\PatientCase;
use App\Repositories\IpdBillRepository;
use App\Repositories\IpdPatientDepartmentRepository;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\App;

class IpdPatientDepartmentController extends AppBaseController
{
    /** @var IpdPatientDepartmentRepository */
    private $ipdPatientDepartmentRepository;

    public function __construct(IpdPatientDepartmentRepository $ipdPatientDepartmentRepo)
    {
        $this->ipdPatientDepartmentRepository = $ipdPatientDepartmentRepo;
    }

    public function index()
    {
        $statusArr = IpdPatientDepartment::STATUS_ARR;

        return view('ipd_patient_departments.index', compact('statusArr'));
    }

    public function create()
    {
        $data = $this->ipdPatientDepartmentRepository->getAssociatedData();
        $customField = AddCustomFields::where('module_name', AddCustomFields::IpdPatient)->get()->toArray();

        return view('ipd_patient_departments.create', compact('data','customField'));
    }

    public function store(CreateIpdPatientDepartmentRequest $request)
    {
        $input = $request->all();

        // a stay without a case is never a duplicate of another patient's stay
        $existsCaseId = empty($input['case_id']) ? null : IpdPatientDepartment::where('case_id', $input['case_id'])->latest()->first();

        if($existsCaseId && $existsCaseId->discharge == 0){
            Flash::error(__('messages.ipd_patient.ipd_patient').' '.__('messages.common.alreay_exists'));

            return redirect(route('ipd.patient.index'));
        }

        // the stay and its bed are saved together or not at all
        \DB::transaction(fn () => $this->ipdPatientDepartmentRepository->store($input));
        $this->ipdPatientDepartmentRepository->createNotification($input);
        Flash::success(__('messages.ipd_patient.ipd_patient').' '.__('messages.common.saved_successfully'));

        return redirect(afterSaveUrl(route('ipd.patient.index')));
    }

    /** The once-per-stay acts done on this stay (e.g. IV line, catheter): ticked on the stay, billed once. */
    public function stayActs(Request $request, IpdPatientDepartment $ipdPatientDepartment)
    {
        if ($ipdPatientDepartment->bill_status) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('messages.ipd_daily.stay_acts_locked')], 422);
            }
            Flash::error(__('messages.ipd_daily.stay_acts_locked'));

            return redirect()->back();
        }
        $allowed = \App\Repositories\IpdBillRepository::stayChoices()->pluck('id')->all();
        $ticked = array_values(array_intersect($allowed, array_map('intval', (array) $request->input('stay_charge_ids', []))));
        $ipdPatientDepartment->update(['stay_charge_ids' => $ticked]);
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => __('messages.ipd_daily.stay_acts_saved')]);
        }
        Flash::success(__('messages.ipd_daily.stay_acts_saved'));

        return redirect()->back();
    }

    /** Discharged patients ("patients libérés"): stays that left in a period, with their payer, and their care recap. */
    public function discharged(Request $request)
    {
        $parse = function ($value, $default) {
            try {
                return $value ? \Illuminate\Support\Carbon::parse($value) : $default;
            } catch (\Throwable $e) {
                return $default;
            }
        };
        $filters = ['from' => $parse($request->input('from'), today()->startOfMonth()), 'to' => $parse($request->input('to'), today()),
            'doctor' => $request->integer('doctor') ?: null,
            'insurance' => $request->input('insurance') === 'direct' ? 'direct' : ($request->integer('insurance') ?: null),
            'search' => trim((string) $request->input('search'))];
        if ($filters['from']->gt($filters['to'])) {
            [$filters['from'], $filters['to']] = [$filters['to'], $filters['from']];
        }

        $stays = IpdPatientDepartment::with('patient.patientUser', 'doctor.doctorUser', 'bed', 'bedType', 'patientInsurance.insurance', 'bill')
            ->where('discharge', 1)
            ->whereBetween('discharge_date', [$filters['from']->copy()->startOfDay(), $filters['to']->copy()->endOfDay()])
            ->when($filters['doctor'], fn ($q, $doctor) => $q->where('doctor_id', $doctor))
            ->when($filters['insurance'] === 'direct', fn ($q) => $q->whereNull('patient_insurance_id'))
            ->when(is_int($filters['insurance']), fn ($q) => $q->whereHas('patientInsurance', fn ($p) => $p->where('insurance_id', $filters['insurance'])))
            ->when($filters['search'] !== '', fn ($q) => $q->where(fn ($s) => $s->where('ipd_number', 'like', '%'.$filters['search'].'%')
                ->orWhereHas('patient', fn ($p) => $p->where('patient_unique_id', 'like', '%'.$filters['search'].'%')
                    ->orWhereHas('patientUser', fn ($u) => $u->whereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%'.$filters['search'].'%'])))))
            ->orderByDesc('discharge_date')->get();

        $doctors = $this->ipdPatientDepartmentRepository->getAssociatedData()['doctors'];
        $insurances = \App\Models\Insurance::orderBy('name')->pluck('name', 'id');

        return view('ipd_patient_departments.discharged', compact('stays', 'filters', 'doctors', 'insurances'));
    }

    public function show(IpdPatientDepartment $ipdPatientDepartment)
    {
        $doctors = $this->ipdPatientDepartmentRepository->getDoctorsData();

        $consultantRegister = $this->ipdPatientDepartmentRepository->getConsultantRegister($ipdPatientDepartment->id);
        $consultantDoctor = $this->ipdPatientDepartmentRepository->getConsultantDoctor($ipdPatientDepartment->id);
        $ipdTimeline = $this->ipdPatientDepartmentRepository->getIPDTimeline($ipdPatientDepartment->id);
        $ipdPrescriptions = $this->ipdPatientDepartmentRepository->getIPDPrescription($ipdPatientDepartment->id);
        $ipdCharges = $this->ipdPatientDepartmentRepository->getIPDCharges($ipdPatientDepartment->id);
        $ipdPayment = $this->ipdPatientDepartmentRepository->getIPDPayment($ipdPatientDepartment->id);
        $ipdDiagnosis = $this->ipdPatientDepartmentRepository->getIPDDiagnosis($ipdPatientDepartment->id);
        $ipdOperation = $this->ipdPatientDepartmentRepository->getIPDOperation($ipdPatientDepartment->id);
        $mealList = $this->ipdPatientDepartmentRepository->getMealList();

        $doctorsList = $this->ipdPatientDepartmentRepository->getDoctorsList();
        $operationCategory = $this->ipdPatientDepartmentRepository->getOperationCategoryList();
        $medicineCategories = $this->ipdPatientDepartmentRepository->getMedicinesCategoriesData();
        $medicineCategoriesList = $this->ipdPatientDepartmentRepository->getMedicineCategoriesList();
        $doseDurationList = $this->ipdPatientDepartmentRepository->getDoseDurationList();
        $doseIntervalList = $this->ipdPatientDepartmentRepository->getDoseIntervalList();
        $ipdPatientDepartmentRepository = App::make(IpdBillRepository::class);
        $bill = $ipdPatientDepartmentRepository->getBillList($ipdPatientDepartment);
        $chargeTypes = MasterListItem::options('charge_type');
        $paymentModes = IpdPayment::PAYMENT_MODES;

        return view('ipd_patient_departments.show',
            compact('ipdPatientDepartment', 'doctors', 'doctorsList', 'chargeTypes', 'medicineCategories',
                'medicineCategoriesList', 'paymentModes', 'bill', 'consultantRegister', 'ipdTimeline', 'ipdPrescriptions', 'ipdCharges', 'ipdPayment', 'ipdDiagnosis', 'operationCategory', 'consultantDoctor', 'ipdOperation', 'doseDurationList', 'doseIntervalList', 'mealList'));
    }

    public function edit(IpdPatientDepartment $ipdPatientDepartment)
    {
        $data = $this->ipdPatientDepartmentRepository->getAssociatedData();
        $customField = AddCustomFields::where('module_name', AddCustomFields::IpdPatient)->get()->toArray();

        $data['bed'] = Bed::pluck('name','id');
        $data['case_id']= PatientCase::pluck('case_id','id');

        return view('ipd_patient_departments.edit', compact('data', 'ipdPatientDepartment','customField'));
    }

    public function update(IpdPatientDepartment $ipdPatientDepartment, UpdateIpdPatientDepartmentRequest $request)
    {
        $input = $request->all();

        if(isset($input['case_id'])){
            if ($ipdPatientDepartment->case_id != $input['case_id']) {
                $existingPatient = IpdPatientDepartment::where(['case_id' => $input['case_id'], 'discharge' => 0])->latest()->first();

                if ($existingPatient) {
                    Flash::error(__('messages.ipd_patient.ipd_patient').' '.__('messages.common.alreay_exists'));
                    return redirect(route('ipd.patient.index'));
                }
            }
        }

        $this->ipdPatientDepartmentRepository->updateIpdPatientDepartment($input, $ipdPatientDepartment);
        Flash::success(__('messages.ipd_patient.ipd_patient').' '.__('messages.common.updated_successfully'));

        return redirect(route('ipd.patient.index'));
    }

    /** Caution: money left by a hospitalised patient, taken off the stay's bill (several per stay; receipt at the register). */
    public function addCaution(Request $request, IpdPatientDepartment $ipdPatientDepartment)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_method' => ['required', 'integer', \Illuminate\Validation\Rule::in(array_keys(\App\Models\PaymentMethod::options()))],
        ], [], ['amount' => __('messages.caution.amount'), 'payment_method' => __('messages.cashier.payment_method')]);
        if ($ipdPatientDepartment->bill_status) {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => __('messages.caution.billed')]);
        }
        $cashier = app(\App\Repositories\CashierRepository::class);
        $cashier->assertCanCollect(Auth::user());
        $caution = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $ipdPatientDepartment, $cashier) {
            // a second click while the first one is saving: the same amount on the same stay a moment ago is not saved twice
            IpdPatientDepartment::whereKey($ipdPatientDepartment->id)->lockForUpdate()->first();
            $twice = \App\Models\AdvancedPayment::where('ipd_patient_department_id', $ipdPatientDepartment->id)
                ->where('amount', $data['amount'])->where('created_at', '>=', now()->subMinutes(2))->exists();
            if ($twice) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => __('messages.caution.twice', ['amount' => formatMoney($data['amount'])])]);
            }
            $caution = \App\Models\AdvancedPayment::create([
                'patient_id' => $ipdPatientDepartment->patient_id,
                'ipd_patient_department_id' => $ipdPatientDepartment->id,
                'receipt_no' => \App\Utils\DocumentNumber::next('deposit', \App\Models\AdvancedPayment::class, 'receipt_no'),
                'amount' => $data['amount'],
                'date' => now()->toDateString(),
                'currency_symbol' => getCurrentCurrency(),
            ]);
            $cashier->recordPayment(Auth::user(), (int) $caution->patient_id, 'advance_payment', $caution->id,
                __('messages.caution.caution').' · '.$caution->receipt_no, (float) $caution->amount, (int) $data['payment_method']);

            return $caution;
        });
        Flash::success(__('messages.caution.saved', ['amount' => formatMoney($caution->amount)]));

        return redirect(route('ipd.patient.show', $ipdPatientDepartment->id));
    }

    /**
     * The head of admission adjusts the stay bill line by line before issuing it (an act the insurer refuses or
     * prices differently): new amount, left to the patient, removed, and lines added by hand. The whole set is saved.
     */
    public function billAdjustments(Request $request, IpdPatientDepartment $ipdPatientDepartment)
    {
        $data = $request->validate([
            'reason' => 'required|string|min:3|max:500',
            'lines' => 'nullable|array',
            'lines.*.amount' => 'nullable|numeric|min:0|max:1000000000',
            'lines.*.not_covered' => 'nullable|boolean',
            'lines.*.removed' => 'nullable|boolean',
            'added' => 'nullable|array|max:50',
            'added.*.description' => 'nullable|string|max:255',
            'added.*.amount' => 'nullable|numeric|min:0|max:1000000000',
            'added.*.not_covered' => 'nullable|boolean',
        ], [], ['reason' => __('messages.bill_adjust.reason')]);
        if ($ipdPatientDepartment->bill_status) {
            throw \Illuminate\Validation\ValidationException::withMessages(['reason' => __('messages.bill_adjust.issued')]);
        }
        $repo = app(\App\Repositories\IpdBillRepository::class);
        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $ipdPatientDepartment, $repo) {
            IpdPatientDepartment::whereKey($ipdPatientDepartment->id)->lockForUpdate()->first();
            // the lines as computed now, without the previous changes
            \App\Models\IpdBillAdjustment::where('ipd_patient_department_id', $ipdPatientDepartment->id)->delete();
            $computed = \App\Repositories\IpdBillRepository::adjustableLines($repo->getBillList($ipdPatientDepartment))->keyBy('key');
            $base = ['ipd_patient_department_id' => $ipdPatientDepartment->id, 'reason' => $data['reason'], 'user_id' => Auth::id()];
            foreach ((array) ($data['lines'] ?? []) as $key => $line) {
                $original = $computed[$key] ?? null;
                if (! $original) {
                    continue; // the line is gone since the window was opened
                }
                $amount = isset($line['amount']) && $line['amount'] !== '' ? round((float) $line['amount'], 2) : null;
                $amount = $amount !== null && abs($amount - (float) $original['amount']) < 0.005 ? null : $amount;
                $removed = ! empty($line['removed']);
                $notCovered = ! empty($line['not_covered']);
                if ($removed || $notCovered || $amount !== null) {
                    \App\Models\IpdBillAdjustment::create($base + ['line_key' => (string) $key, 'removed' => $removed, 'not_covered' => $notCovered,
                        'amount' => $removed ? null : $amount, 'description' => mb_substr((string) $original['description'], 0, 255)]);
                }
            }
            foreach ((array) ($data['added'] ?? []) as $row) {
                if (trim((string) ($row['description'] ?? '')) !== '' && (float) ($row['amount'] ?? 0) > 0) {
                    \App\Models\IpdBillAdjustment::create($base + ['line_key' => null, 'description' => trim($row['description']),
                        'amount' => round((float) $row['amount'], 2), 'not_covered' => ! empty($row['not_covered'])]);
                }
            }
        });
        Flash::success(__('messages.bill_adjust.saved'));

        return redirect(route('ipd.patient.show', $ipdPatientDepartment->id));
    }

    /** The insurer's ceiling per act on this stay (back of the card); empty = none. */
    public function setCeiling(Request $request, IpdPatientDepartment $ipdPatientDepartment)
    {
        $data = $request->validate(['price_ceiling' => 'nullable|numeric|min:0'], [], ['price_ceiling' => __('messages.reception_visit.ceiling')]);
        abort_if((bool) $ipdPatientDepartment->bill_status, 422, __('messages.caution.billed'));
        $ipdPatientDepartment->update(['price_ceiling' => filled($data['price_ceiling'] ?? null) ? $data['price_ceiling'] : null]);
        Flash::success(__('messages.reception_visit.ceiling').' '.__('messages.common.updated_successfully'));

        return redirect(route('ipd.patient.show', $ipdPatientDepartment->id).'#ipdBill');
    }

    /** Changer de chambre: the patient moves to another bed from the given time. */
    public function changeBed(Request $request, IpdPatientDepartment $ipdPatientDepartment)
    {
        $data = $request->validate([
            'bed_id' => 'required|integer|exists:beds,id',
            'changed_at' => 'required|date',
        ], [], ['bed_id' => __('messages.room_change.new_bed'), 'changed_at' => __('messages.room_change.changed_at')]);
        $this->ipdPatientDepartmentRepository->changeBed($ipdPatientDepartment, (int) $data['bed_id'], \Illuminate\Support\Carbon::parse($data['changed_at']));
        Flash::success(__('messages.room_change.done'));

        return redirect(route('ipd.patient.show', $ipdPatientDepartment->id));
    }

    public function destroy(IpdPatientDepartment $ipdPatientDepartment)
    {
        $this->ipdPatientDepartmentRepository->deleteIpdPatientDepartment($ipdPatientDepartment);

        return $this->sendSuccess(__('messages.ipd_patient.ipd_patient').' '.__('messages.common.deleted_successfully'));
    }

    public function getPatientCasesList(Request $request)
    {
        $patientCases = $this->ipdPatientDepartmentRepository->getPatientCases($request->get('id'));

        return $this->sendResponse($patientCases, 'Retrieved successfully');
    }

    public function getPatientBedsList(Request $request)
    {
        $patientBeds = $this->ipdPatientDepartmentRepository->getPatientBeds($request->get('id'),
        $request->get('isEdit'), $request->get('bedId'), $request->get('ipdPatientBedTypeId'));

        return $this->sendResponse($patientBeds, 'Retrieved successfully');
    }
}
