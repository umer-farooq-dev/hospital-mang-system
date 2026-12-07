<?php

namespace App\Http\Controllers;

use App\Utils\ImagingCount;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Number of imaging exams (scanner, MRI...) paid per day or month, for the evening count and the monthly total to the direction. */
class ImagingCountController extends AppBaseController
{
    public function index(Request $request)
    {
        $from = Carbon::parse($request->input('from') ?: now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($request->input('to') ?: now())->endOfDay();
        $group = in_array($request->input('group'), ImagingCount::GROUPS, true) ? $request->input('group') : 'day';
        $by = in_array($request->input('by'), ImagingCount::BY, true) ? $request->input('by') : 'exam';
        $categoryId = $request->integer('category_id') ?: null;

        return view('imaging_count.index', [
            'rows' => ImagingCount::rows($from, $to, $group, $by, $categoryId),
            'categories' => \App\Models\RadiologyCategory::orderBy('name')->pluck('name', 'id')->all(),
        ] + compact('from', 'to', 'group', 'by', 'categoryId'));
    }
}
