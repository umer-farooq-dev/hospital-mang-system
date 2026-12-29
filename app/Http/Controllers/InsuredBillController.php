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

        return view('insured_bills.index', compact('filters', 'rows', 'companies', 'insurances', 'operators'));
    }
}
