<?php

namespace App\Http\Controllers;

use App\Models\MasterListItem;
use App\Utils\DepartmentStores;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** "DDG": one block per department store (paediatrics, emergency, maternity...) with goods received, returns and stock. */
class DepartmentStoreController extends AppBaseController
{
    public function index(Request $request)
    {
        $from = Carbon::parse($request->input('from') ?: now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($request->input('to') ?: now())->endOfDay();
        $types = MasterListItem::options('store_type');
        $type = $request->has('type') ? ($request->integer('type') ?: null) : DepartmentStores::wardType();

        return view('department_stores.index', ['blocks' => DepartmentStores::blocks($type, $from, $to), 'types' => $types, 'type' => $type, 'from' => $from, 'to' => $to]);
    }
}
