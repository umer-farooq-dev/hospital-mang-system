<?php

namespace App\Http\Controllers;

use App\Models\Insurance;
use App\Utils\InsuredBills;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Insured patients' bills by company ("Table FACTURE"): filter, sort, check and send to the insurer invoice. */
class InsuredBillController extends AppBaseController
{
    public function index(Request $request)
    {
        $parse = function ($value, $default) {
            try {
                return $value ? Carbon::parse($value) : $default;
            } catch (\Throwable $e) {
                return $default;
            }
        };
        $filters = ['from' => $parse($request->input('from'), today()->startOfMonth()), 'to' => $parse($request->input('to'), today()),
            'insurance' => $request->integer('insurance') ?: null,
            'company' => trim((string) $request->input('company')),
            'state' => in_array($request->input('state'), InsuredBills::STATES, true) ? $request->input('state') : null,
            'type' => in_array($request->input('type'), InsuredBills::TYPES, true) ? $request->input('type') : null,
            'operator' => $request->integer('operator') ?: null];
        if ($filters['from']->gt($filters['to'])) {
            [$filters['from'], $filters['to']] = [$filters['to'], $filters['from']];
        }

        $all = InsuredBills::rows($filters['from'], $filters['to'], $filters['type'])
            ->when($filters['insurance'], fn ($rows, $id) => $rows->where('insurance_id', $id));
        // who handled the rows of the period (receptionists, cashiers): their own day list
        $operators = $all->filter(fn ($r) => $r->operator_id)->mapWithKeys(fn ($r) => [$r->operator_id => $r->operator ?: '#'.$r->operator_id])
            ->sortBy(fn ($name) => mb_strtolower($name));
        $all = $all->when($filters['operator'], fn ($rows, $id) => $rows->where('operator_id', $id));
        $companies = $all->pluck('company')->filter()->unique()->sortBy(fn ($c) => mb_strtolower($c))->values();
        $rows = $all->when($filters['company'] !== '', fn ($rows) => $rows->filter(fn ($r) => $r->company === $filters['company']))
            ->when($filters['state'], fn ($rows, $state) => $rows->where('state', $state))->values();
        $insurances = Insurance::orderBy('name')->pluck('name', 'id');

        if ($request->boolean('print')) {
            // the words typed in the list's search box, as the screen shows them
            $search = trim((string) $request->input('q'));
            $fold = fn ($text) => mb_strtolower(\Illuminate\Support\Str::ascii((string) $text));
            $words = array_filter(preg_split('/\s+/', $fold($search)));
            $rows = $rows->filter(function ($r) use ($words, $fold) {
                $text = $fold(implode(' ', [$r->ref, $r->patient_name, $r->patient_code, $r->voucher, $r->insurer, $r->company, $r->policy_number, $r->operator,
                    $r->invoices->pluck('number')->implode(' ')]));

                return collect($words)->every(fn ($w) => str_contains($text, $w));
            })->values();

            return view('insured_bills.print_list', compact('filters', 'rows', 'insurances', 'operators', 'search'));
        }

        return view('insured_bills.index', compact('filters', 'rows', 'companies', 'insurances', 'operators'));
    }

    /** One insured bill as the invoice stapled to the patient's voucher (consultation, exams, pharmacy, stay). */
    public function printInvoice(string $type, int $id)
    {
        abort_unless(in_array($type, InsuredBills::TYPES, true), 404);
        $invoice = InsuredBills::invoice($type, $id);
        abort_unless($invoice, 404);

        return view('insured_bills.invoice', ['invoices' => collect([$invoice])] + \App\Utils\ClaimPrint::printTexts());
    }
}
