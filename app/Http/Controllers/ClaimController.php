<?php

namespace App\Http\Controllers;

use App\Models\ClaimInvoice;
use App\Models\Insurance;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Laracasts\Flash\Flash;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Claim invoices to insurers and other third-party payers. */
class ClaimController extends AppBaseController
{
    public function index(Request $request)
    {
        $insurances = Insurance::orderBy('name')->pluck('name', 'id')->all();
        $status = in_array($request->input('status'), ClaimInvoice::STATUSES, true) ? $request->input('status') : null;
        $kind = in_array($request->input('kind'), ClaimInvoice::KINDS, true) ? $request->input('kind') : null;
        $invoices = ClaimInvoice::with('insurance', 'lines')
            ->when($request->integer('insurance_id'), fn ($q, $id) => $q->where('insurance_id', $id))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($kind, fn ($q) => $q->where('kind', $kind))
            ->when($request->date('from'), fn ($q, $d) => $q->whereDate('issued_on', '>=', $d))
            ->when($request->date('to'), fn ($q, $d) => $q->whereDate('issued_on', '<=', $d))
            ->orderByDesc('id')->paginate(request()->attributes->get('exporting') ? 100000 : 30)->withQueryString();

        return view('claims.index', [
            'invoices' => $invoices, 'insurances' => $insurances, 'status' => $status, 'kind' => $kind,
            'settings' => Setting::whereIn('key', ['claim_invoice_format', 'claim_stay_invoice_format', 'claim_invoice_digits', 'proforma_validity_days', 'claim_header_legal', 'claim_payment_terms', 'claim_payment_mode', 'claim_footer', 'claim_signatory'])->pluck('value', 'key'),
        ]);
    }

    /** What would be claimed for an insurer and a period, before making the invoices. */
    public function create(Request $request)
    {
        $data = $request->validate(['insurance_id' => 'required|exists:insurances,id', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from',
            'kind' => ['nullable', \Illuminate\Validation\Rule::in(ClaimInvoice::KINDS)]], [], ['insurance_id' => __('messages.claims.payer')]);
        $insurance = Insurance::findOrFail($data['insurance_id']);

        $lines = ClaimInvoice::eligible($insurance->id, Carbon::parse($data['from']), Carbon::parse($data['to']), $data['kind'] ?? null);

        return view('claims.create', [
            'insurance' => $insurance,
            'from' => Carbon::parse($data['from']),
            'to' => Carbon::parse($data['to']),
            'lines' => $lines,
            'kind' => $data['kind'] ?? null,
            'patients' => \App\Models\Patient::with('patientUser')->whereIn('id', $lines->pluck('patient_id')->unique())->get()->keyBy('id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['insurance_id' => 'required|exists:insurances,id', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from',
            'note' => 'nullable|string|max:500', 'kind' => ['nullable', \Illuminate\Validation\Rule::in(ClaimInvoice::KINDS)],
            'vouchers' => 'nullable|array', 'vouchers.*' => 'nullable|string|max:50'], [], ['vouchers.*' => __('messages.claims.voucher')]);
        $invoices = ClaimInvoice::generate((int) $data['insurance_id'], Carbon::parse($data['from']), Carbon::parse($data['to']), getLoggedInUserId(), $data['note'] ?? null, $data['kind'] ?? null,
            $data['vouchers'] ?? []);
        if ($invoices->isEmpty()) {
            Flash::error(__('messages.claims.nothing'));

            return redirect()->route('claims.index');
        }
        Flash::success(__('messages.claims.made', ['count' => $invoices->count(), 'total' => formatMoney($invoices->sum('total_claimed'))]));

        return $invoices->count() === 1 ? redirect()->route('claims.show', $invoices->first()->id) : redirect()->route('claims.index', ['insurance_id' => $data['insurance_id']]);
    }

    public function show(ClaimInvoice $claimInvoice)
    {
        $claimInvoice->load('insurance', 'lines.patient.patientUser', 'author', 'payments');

        return view('claims.show', ['invoice' => $claimInvoice]);
    }

    /** Printed invoices: "detail" = one invoice per patient (acts by category), "summary" = recapitulative list of the period. */
    public function print(ClaimInvoice $claimInvoice, string $kind)
    {
        abort_unless(in_array($kind, ['detail', 'summary'], true), 404);
        $claimInvoice->load('insurance', 'lines.patient.patientUser', 'lines.policy');

        return view('claims.print_'.$kind, ['invoice' => $claimInvoice, 'settings' => getSettingValue(),
            'texts' => Setting::whereIn('key', ['claim_header_legal', 'claim_payment_terms', 'claim_payment_mode', 'claim_footer', 'claim_signatory'])->pluck('value', 'key'),
            'patients' => $kind === 'detail' ? \App\Utils\ClaimPrint::patients($claimInvoice) : collect()]);
    }

    /**
     * Recapitulative invoice of a period for one payer, as the clinic sends it: every invoice issued in the period
     * (care or hospital stays), grouped by the patients' company, with a total per company.
     */
    public function recap(Request $request)
    {
        $data = $request->validate(['insurance_id' => 'required|exists:insurances,id', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from',
            'kind' => ['nullable', \Illuminate\Validation\Rule::in(ClaimInvoice::KINDS)]], [], ['insurance_id' => __('messages.claims.payer')]);
        $insurance = Insurance::findOrFail($data['insurance_id']);
        $invoices = ClaimInvoice::with('lines.patient.patientUser', 'lines.policy')->where('insurance_id', $insurance->id)
            ->where('status', '!=', ClaimInvoice::CANCELLED)
            ->whereDate('issued_on', '>=', $data['from'])->whereDate('issued_on', '<=', $data['to'])
            ->when($data['kind'] ?? null, fn ($q, $kind) => $q->where('kind', $kind))
            ->orderBy('issued_on')->orderBy('id')->get();
        // one row per invoice and patient (an invoice of several patients prints one invoice per patient: N°-1, N°-2...)
        $rows = $invoices->flatMap(function (ClaimInvoice $invoice) {
            $byPatient = $invoice->lines->groupBy('patient_id')->values();

            return $byPatient->map(fn ($lines, $i) => (object) [
                'number' => $invoice->number.($byPatient->count() > 1 ? '-'.($i + 1) : ''),
                'date' => $lines->min('service_date'),
                'patient' => $lines->first()->patient,
                'voucher' => $lines->pluck('voucher_number')->filter()->unique()->implode(', '),
                'policy' => $lines->first()->policy,
                'company' => trim((string) ($lines->first()->policy->group_name ?? '')),
                'patient_amount' => (float) $lines->sum('patient_amount'),
                'payer_amount' => (float) $lines->sum('payer_amount'),
                'total' => (float) $lines->sum('total'),
            ]);
        });

        return view('claims.print_recap', ['insurance' => $insurance, 'from' => Carbon::parse($data['from']), 'to' => Carbon::parse($data['to']),
            'kind' => $data['kind'] ?? null, 'companies' => $rows->sortBy('company')->groupBy('company'), 'rows' => $rows,
            'settings' => getSettingValue(),
            'texts' => Setting::whereIn('key', ['claim_header_legal', 'claim_footer', 'claim_signatory'])->pluck('value', 'key')]);
    }

    public function cancel(Request $request, ClaimInvoice $claimInvoice)
    {
        $reason = $request->validate(['cancel_reason' => 'required|string|min:3|max:1000'])['cancel_reason'];
        try {
            $claimInvoice->cancel(getLoggedInUserId(), $reason);
            Flash::success(__('messages.claims.cancelled'));
        } catch (HttpException $e) {
            Flash::error($e->getMessage());
        }

        return redirect()->route('claims.show', $claimInvoice->id);
    }

    public function updateSettings(Request $request)
    {
        $parts = $request->validate(['claim_number_format' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Models\ClaimInvoice::NUMBER_FORMATS))],
            'claim_number_prefix' => ['nullable', 'string', 'max:15', 'regex:/^[A-Za-z0-9._ -]*$/'], 'claim_number_suffix' => ['nullable', 'string', 'max:15', 'regex:/^[A-Za-z0-9._ -]*$/']]);
        $data = $request->validate(['claim_invoice_digits' => 'required|integer|min:1|max:8', 'proforma_validity_days' => 'required|integer|min:0|max:3650',
            'claim_header_legal' => 'nullable|string|max:300', 'claim_payment_terms' => 'nullable|string|max:500', 'claim_payment_mode' => 'nullable|string|max:100', 'claim_footer' => 'nullable|string|max:300', 'claim_signatory' => 'nullable|string|max:100']);
        $data['claim_invoice_format'] = \App\Models\ClaimInvoice::numberingPattern($parts['claim_number_format'], $parts['claim_number_prefix'] ?? null, $parts['claim_number_suffix'] ?? null);
        // hospital stays: their own series when the admin ticks it, else the same series as care
        $stay = $request->validate(['stay_series' => 'nullable|boolean', 'stay_number_format' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Models\ClaimInvoice::NUMBER_FORMATS))],
            'stay_number_prefix' => ['nullable', 'string', 'max:15', 'regex:/^[A-Za-z0-9._ -]*$/'], 'stay_number_suffix' => ['nullable', 'string', 'max:15', 'regex:/^[A-Za-z0-9._ -]*$/']]);
        $data['claim_stay_invoice_format'] = ! empty($stay['stay_series'])
            ? \App\Models\ClaimInvoice::numberingPattern($stay['stay_number_format'] ?? $parts['claim_number_format'], $stay['stay_number_prefix'] ?? null, $stay['stay_number_suffix'] ?? null) : '';
        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
        Flash::success(__('messages.stock.saved'));

        return redirect()->route('claims.index');
    }
}
