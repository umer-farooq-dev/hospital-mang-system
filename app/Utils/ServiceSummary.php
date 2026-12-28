<?php

namespace App\Utils;

use Carbon\CarbonInterface as Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * "Quantité des prestations": what each service did over a period, act by act — how many, what the patients paid
 * (encaissé) and what goes to the insurers (facturé). Consultations count in the doctor's service, acts in the
 * service of their tariff category (or the category itself, e.g. Service Extra), laboratory, imaging and pharmacy
 * apart. A hospital stay counts once with its bill (its exams and pharmacy are on that bill).
 */
class ServiceSummary
{
    /** @return Collection<int, array{name: string, rows: array, count: int, paid: float, billed: float}> sections by name */
    public static function sections(Carbon $from, Carbon $to): Collection
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $sections = [];
        $add = function (string $section, string $act, float $paid, float $billed, int $count = 1) use (&$sections) {
            $sections[$section][$act] ??= ['count' => 0, 'paid' => 0.0, 'billed' => 0.0];
            $sections[$section][$act]['count'] += $count;
            $sections[$section][$act]['paid'] += $paid;
            $sections[$section][$act]['billed'] += $billed;
        };
        $departments = DB::table('doctor_departments')->pluck('title', 'id');
        $doctorDepartment = DB::table('doctors')->pluck('doctor_department_id', 'id');
        $serviceOfDoctor = fn ($doctorId) => $departments[$doctorDepartment[$doctorId] ?? 0] ?? __('messages.service_summary.no_service');

        // consultations: in the doctor's service
        $visits = DB::table('opd_patient_departments')->whereBetween('appointment_date', [$from, $to])
            ->get(['doctor_id', 'standard_charge', 'payer_amount', 'patient_amount', 'is_urgent']);
        foreach ($visits as $v) {
            $billed = (float) $v->payer_amount;
            $paid = $v->patient_amount !== null ? (float) $v->patient_amount : max(0, (float) $v->standard_charge - $billed);
            $add($serviceOfDoctor($v->doctor_id), $v->is_urgent ? __('messages.service_summary.urgent_consultation') : __('messages.service_summary.consultation'), $paid, $billed);
        }

        // exams and acts out of a hospital stay (a stay's own exams are on its bill); a forgotten act after discharge counts here
        $categories = DB::table('charge_categories')->get(['id', 'name', 'doctor_department_id'])->keyBy('id');
        $chargeCategory = DB::table('charges')->pluck('charge_category_id', 'id');
        $serviceOfCharge = function ($chargeId) use ($categories, $chargeCategory, $departments) {
            $category = $categories[$chargeCategory[$chargeId] ?? 0] ?? null;

            return $category ? ($departments[$category->doctor_department_id] ?? $category->name) : __('messages.service_summary.acts');
        };
        $items = DB::table('exam_order_items')->join('exam_orders', 'exam_orders.id', '=', 'exam_order_items.exam_order_id')
            ->whereBetween('exam_orders.ordered_at', [$from, $to])
            ->where(fn ($q) => $q->whereNull('exam_orders.ipd_patient_department_id')->orWhere('exam_orders.supplementary', true))
            ->get(['exam_order_items.testable_type', 'exam_order_items.testable_id', 'exam_order_items.description', 'exam_order_items.quantity',
                'exam_order_items.payer_amount', 'exam_order_items.patient_amount']);
        foreach ($items as $i) {
            $section = match ($i->testable_type) {
                'charge' => $serviceOfCharge($i->testable_id),
                'pathology_test' => __('messages.service_summary.laboratory'),
                'radiology_test' => __('messages.service_summary.imaging'),
                'package' => __('messages.service_summary.packages'),
                default => __('messages.service_summary.acts'),
            };
            $add($section, (string) $i->description, (float) $i->patient_amount, (float) $i->payer_amount, max(1, (int) $i->quantity));
        }

        // pharmacy out of a hospital stay: each product, the bill's insurer share spread over its lines
        $bills = DB::table('medicine_bills')->whereBetween('bill_date', [$from, $to])->whereNull('ipd_patient_department_id')
            ->get(['id', 'net_amount', 'payer_amount'])->keyBy('id');
        $lines = DB::table('sale_medicines')->join('medicines', 'medicines.id', '=', 'sale_medicines.medicine_id')
            ->whereIn('sale_medicines.medicine_bill_id', $bills->keys())
            ->get(['sale_medicines.medicine_bill_id', 'medicines.name', 'sale_medicines.sale_quantity', 'sale_medicines.sale_price']);
        $billLines = $lines->groupBy('medicine_bill_id');
        foreach ($bills as $bill) {
            $rows = $billLines[$bill->id] ?? collect();
            $gross = (float) $rows->sum(fn ($l) => $l->sale_quantity * $l->sale_price);
            $net = (float) $bill->net_amount;
            foreach ($rows as $l) {
                $share = $gross > 0 ? $l->sale_quantity * $l->sale_price / $gross : 0;
                $billed = round((float) $bill->payer_amount * $share, 2);
                $add(__('messages.service_summary.pharmacy'), (string) $l->name, round($net * $share, 2) - $billed, $billed, (int) $l->sale_quantity);
            }
        }

        // hospital stays admitted in the period: in the doctor's service, by room type, with their bill
        $stays = DB::table('ipd_patient_departments')->leftJoin('ipd_bills', 'ipd_bills.ipd_patient_department_id', '=', 'ipd_patient_departments.id')
            ->leftJoin('bed_types', 'bed_types.id', '=', 'ipd_patient_departments.bed_type_id')
            ->whereBetween('ipd_patient_departments.admission_date', [$from, $to])
            ->get(['ipd_patient_departments.doctor_id', 'bed_types.title as room', 'ipd_bills.gross_total', 'ipd_bills.other_charges',
                'ipd_bills.payer_amount', 'ipd_bills.reduction_amount']);
        foreach ($stays as $s) {
            $total = (float) $s->gross_total + (float) $s->other_charges;
            $billed = (float) $s->payer_amount;
            $add($serviceOfDoctor($s->doctor_id), trim(__('messages.service_summary.stay').($s->room ? ' · '.$s->room : '')),
                max(0, $total - (float) $s->reduction_amount - $billed), $billed);
        }

        return collect($sections)->map(function (array $acts, string $name) {
            ksort($acts, SORT_NATURAL | SORT_FLAG_CASE);

            return ['name' => $name, 'rows' => $acts, 'count' => array_sum(array_column($acts, 'count')),
                'paid' => round(array_sum(array_column($acts, 'paid')), 2), 'billed' => round(array_sum(array_column($acts, 'billed')), 2)];
        })->sortBy(fn ($section) => mb_strtolower(\Illuminate\Support\Str::ascii($section['name'])))->values();
    }
}
