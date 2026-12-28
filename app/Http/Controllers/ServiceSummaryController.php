<?php

namespace App\Http\Controllers;

use App\Utils\ServiceSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** "Quantité des prestations": each service's acts over a period, what the patients paid and what goes to the insurers. */
class ServiceSummaryController extends AppBaseController
{
    public function index(Request $request)
    {
        return view('service_summary.index', $this->data($request));
    }

    public function print(Request $request)
    {
        return view('service_summary.print', $this->data($request));
    }

    private function data(Request $request): array
    {
        $parse = function ($value) {
            try {
                return $value ? Carbon::parse($value) : today();
            } catch (\Throwable $e) {
                return today();
            }
        };
        [$from, $to] = [$parse($request->input('from')), $parse($request->input('to'))];
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return ['from' => $from, 'to' => $to, 'sections' => ServiceSummary::sections($from, $to)];
    }
}
