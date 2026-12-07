<?php

namespace App\Http\Controllers;

use App\Utils\CashierControl;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Direction's view of corrections per user: cancelled receipts, refunds, changed methods and doctors, desk discounts. */
class CashierControlController extends AppBaseController
{
    public function index(Request $request)
    {
        $from = Carbon::parse($request->input('from') ?: now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($request->input('to') ?: now())->endOfDay();
        $userId = $request->integer('user') ?: null;

        return view('cashier_control.index', [
            'from' => $from, 'to' => $to, 'userId' => $userId,
            'rows' => CashierControl::summary($from, $to),
            'events' => $userId ? CashierControl::details($userId, $from, $to) : [],
        ]);
    }
}
