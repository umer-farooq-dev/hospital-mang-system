<?php

namespace App\Utils;

use App\Models\PatientInsurance;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * What a payer has already paid this year for one policy (one person), by kind of service:
 * consultations, laboratory, imaging, acts, pharmacy and hospital stays (a stay bill counts as hospitalisation).
 * Used for the yearly maximums of the insurer's schedule of benefits.
 */
class CoverageUsage
{
    // exam lines by kind (ExamOrder::ITEM_KINDS)
    const EXAM_KINDS = ['laboratory' => ['pathology_test', 'package'], 'imaging' => ['radiology_test'], 'act' => ['charge']];

    /**
     * @param  string[]|null  $kinds  kinds to add up, null = all
     * @param  array  $ignore  the document being priced again: visit_id, ipd_id, medicine_bill_id
     */
    public static function used(PatientInsurance $policy, Carbon $date, ?array $kinds = null, ?int $categoryId = null, array $ignore = []): float
    {
        $from = $date->copy()->startOfYear();
        $to = $date->copy()->endOfYear();
        $all = $kinds === null;
        $has = fn (string $kind) => $all || in_array($kind, $kinds, true);
        $used = 0.0;

        // consultations have no charge category: a guarantee limited to a category leaves them out
        if ($has('consultation') && ! $categoryId) {
            $used += (float) DB::table('opd_patient_departments')->where('patient_insurance_id', $policy->id)->whereBetween('appointment_date', [$from, $to])
                ->when($ignore['visit_id'] ?? null, fn ($q, $id) => $q->where('id', '!=', $id))->sum('payer_amount');
        }

        $types = collect(self::EXAM_KINDS)->filter(fn ($t, $kind) => $has($kind))->flatten()->all();
        if ($types) {
            // exams of an admission are on the stay bill (counted below), except acts added after the discharge
            $items = DB::table('exam_order_items')->join('exam_orders', 'exam_orders.id', '=', 'exam_order_items.exam_order_id')
                ->where('exam_orders.patient_insurance_id', $policy->id)->whereBetween('exam_orders.ordered_at', [$from, $to])
                ->where(fn ($q) => $q->whereNull('exam_orders.ipd_patient_department_id')->orWhere('exam_orders.supplementary', true))
                ->whereIn('exam_order_items.testable_type', $types)
                ->get(['exam_order_items.testable_type', 'exam_order_items.testable_id', 'exam_order_items.payer_amount']);
            foreach ($items as $item) {
                if ($categoryId && self::categoryOf($item->testable_type, (int) $item->testable_id) !== $categoryId) {
                    continue;
                }
                $used += (float) $item->payer_amount;
            }
        }

        if ($has('pharmacy') && ! $categoryId) {
            $used += (float) DB::table('medicine_bills')->where('patient_insurance_id', $policy->id)->whereNull('ipd_patient_department_id')
                ->whereBetween('bill_date', [$from, $to])->when($ignore['medicine_bill_id'] ?? null, fn ($q, $id) => $q->where('id', '!=', $id))->sum('payer_amount');
        }

        if ($has('hospitalisation') && ! $categoryId) {
            $used += (float) DB::table('ipd_bills')->join('ipd_patient_departments', 'ipd_patient_departments.id', '=', 'ipd_bills.ipd_patient_department_id')
                ->where('ipd_patient_departments.patient_insurance_id', $policy->id)->whereBetween('ipd_bills.created_at', [$from, $to])
                ->when($ignore['ipd_id'] ?? null, fn ($q, $id) => $q->where('ipd_patient_departments.id', '!=', $id))->sum('ipd_bills.payer_amount');
        }

        return round($used, 2);
    }

    private static function categoryOf(string $type, int $id): ?int
    {
        static $tables = ['pathology_test' => 'pathology_tests', 'radiology_test' => 'radiology_tests', 'charge' => 'charges', 'package' => null];
        $table = $tables[$type] ?? null;

        return $table ? (int) DB::table($table)->where('id', $id)->value('charge_category_id') ?: null : null;
    }
}
