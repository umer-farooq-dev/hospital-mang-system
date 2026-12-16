<?php

namespace App\Utils;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Activity of the clinic month by month: consultations, laboratory, imaging per category (X-ray, ultrasound,
 * scanner...), acts, check-ups, hospital stays and pharmacy, whoever pays (patient or insurer).
 */
class MonthlySummary
{
    /**
     * @return array<string, array{label: string, months: array<int, array{count: int, amount: float}>}> by family, in display order
     */
    public static function rows(int $year): array
    {
        $from = Carbon::create($year)->startOfYear();
        $to = $from->copy()->endOfYear();
        $rows = [];
        $add = function (string $key, string $label, $date, float $amount, int $count = 1) use (&$rows) {
            $month = (int) Carbon::parse($date)->format('n');
            $rows[$key] ??= ['label' => $label, 'months' => []];
            $rows[$key]['months'][$month] ??= ['count' => 0, 'amount' => 0.0];
            $rows[$key]['months'][$month]['count'] += $count;
            $rows[$key]['months'][$month]['amount'] += $amount;
        };

        foreach (DB::table('opd_patient_departments')->whereBetween('appointment_date', [$from, $to])->get(['appointment_date', 'standard_charge']) as $v) {
            $add('1_consultations', __('messages.monthly_summary.consultations'), $v->appointment_date, (float) $v->standard_charge);
        }

        $exams = DB::table('exam_order_items')->join('exam_orders', 'exam_orders.id', '=', 'exam_order_items.exam_order_id')
            ->leftJoin('radiology_tests', fn ($j) => $j->on('radiology_tests.id', '=', 'exam_order_items.testable_id')->where('exam_order_items.testable_type', 'radiology_test'))
            ->leftJoin('radiology_categories', 'radiology_categories.id', '=', 'radiology_tests.category_id')
            ->whereBetween('exam_orders.ordered_at', [$from, $to])
            ->get(['exam_orders.ordered_at', 'exam_order_items.testable_type', 'exam_order_items.total', 'radiology_categories.name as imaging_category']);
        foreach ($exams as $e) {
            [$key, $label] = match ($e->testable_type) {
                'pathology_test' => ['2_laboratory', __('messages.monthly_summary.laboratory')],
                // each kind of imaging on its own row: X-ray, ultrasound, scanner...
                'radiology_test' => ['3_imaging_'.($e->imaging_category ?? ''), $e->imaging_category ? __('messages.monthly_summary.imaging').' · '.$e->imaging_category : __('messages.monthly_summary.imaging')],
                'charge' => ['4_acts', __('messages.monthly_summary.acts')],
                'package' => ['5_packages', __('messages.monthly_summary.packages')],
                default => ['6_other', __('messages.monthly_summary.other')],
            };
            $add($key, $label, $e->ordered_at, (float) $e->total);
        }

        $stays = DB::table('ipd_patient_departments')->leftJoin('ipd_bills', 'ipd_bills.ipd_patient_department_id', '=', 'ipd_patient_departments.id')
            ->whereBetween('ipd_patient_departments.admission_date', [$from, $to])->get(['ipd_patient_departments.admission_date', 'ipd_bills.gross_total']);
        foreach ($stays as $s) {
            $add('7_stays', __('messages.monthly_summary.stays'), $s->admission_date, (float) ($s->gross_total ?? 0));
        }

        foreach (DB::table('medicine_bills')->whereBetween('bill_date', [$from, $to])->get(['bill_date', 'net_amount']) as $b) {
            $add('8_pharmacy', __('messages.monthly_summary.pharmacy'), $b->bill_date, (float) $b->net_amount);
        }
        ksort($rows);

        return $rows;
    }
}
