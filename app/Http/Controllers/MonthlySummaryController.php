<?php

namespace App\Http\Controllers;

use App\Utils\MonthlySummary;
use Illuminate\Http\Request;

/** "Récapitulatif mensuel": the clinic's activity per month of a year, counts or amounts. */
class MonthlySummaryController extends AppBaseController
{
    public function index(Request $request)
    {
        $year = min(max($request->integer('year') ?: (int) now()->format('Y'), 2000), 2100);
        $show = $request->input('show') === 'amount' ? 'amount' : 'count';

        return view('monthly_summary.index', ['rows' => MonthlySummary::rows($year), 'year' => $year, 'show' => $show]);
    }
}
