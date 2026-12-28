<?php

namespace App\Http\Controllers;

use App\Utils\AdmissionControl;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Laracasts\Flash\Flash;

/** Admission's check of consultations, exam requests and stays before insurers are invoiced. */
class AdmissionControlController extends AppBaseController
{
    public function index(Request $request)
    {
        $parse = function ($value) {
            try {
                return $value ? Carbon::parse($value) : today();
            } catch (\Throwable $e) {
                return today();
            }
        };
        $filters = ['from' => $parse($request->input('from')), 'to' => $parse($request->input('to')),
            'type' => in_array($request->input('type'), AdmissionControl::TYPES, true) ? $request->input('type') : null,
            'incomplete' => $request->boolean('incomplete'),
            // one insurer, or "direct" for patients paying themselves
            'insurance' => $request->input('insurance') === 'direct' ? 'direct' : ($request->integer('insurance') ?: null)];
        if ($filters['from']->gt($filters['to'])) {
            [$filters['from'], $filters['to']] = [$filters['to'], $filters['from']];
        }
        $rows = AdmissionControl::rows($filters['from'], $filters['to'], $filters['type'], $filters['incomplete'])
            ->when($filters['insurance'], fn ($rows, $insurance) => $rows->filter(fn ($row) => $insurance === 'direct'
                ? ! $row->policy : (int) ($row->policy?->insurance_id) === $insurance)->values());
        $insurances = \App\Models\Insurance::orderBy('name')->pluck('name', 'id');

        return view('admission_control.index', compact('filters', 'rows', 'insurances'));
    }

    public function update(Request $request, string $type, int $id)
    {
        abort_unless(in_array($type, AdmissionControl::TYPES, true), 404);
        $data = $request->validate(['voucher_number' => 'nullable|string|max:50', 'policy_number' => 'nullable|string|max:100',
            'member_number' => 'nullable|string|max:100', 'group_name' => 'nullable|string|max:150']);
        AdmissionControl::update($type, $id, $data);
        Flash::success(__('messages.admission_control.saved'));

        return redirect()->back();
    }
}
