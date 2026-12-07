<?php

namespace App\Utils;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Imaging exams (scanner, MRI, X-ray, ultrasound...) paid at the cashier, counted per day or month, per exam or per category. */
class ImagingCount
{
    const GROUPS = ['day', 'month'];

    const BY = ['exam', 'category'];

    /**
     * @return array<int, array{period: string, label: string, count: int, total: float, paid: float}>
     */
    public static function rows(Carbon $from, Carbon $to, string $group = 'day', string $by = 'exam', ?int $categoryId = null): array
    {
        $lines = DB::table('receipt_lines')
            ->join('receipts', 'receipts.id', '=', 'receipt_lines.receipt_id')
            ->join('exam_order_items', 'exam_order_items.id', '=', 'receipt_lines.payable_id')
            ->leftJoin('radiology_tests', 'radiology_tests.id', '=', 'exam_order_items.testable_id')
            ->leftJoin('radiology_categories', 'radiology_categories.id', '=', 'radiology_tests.category_id')
            ->where('receipt_lines.payable_type', 'exam_item')->where('exam_order_items.testable_type', 'radiology_test')
            ->whereNull('receipts.voided_at')->whereNotExists(fn ($q) => $q->from('refunds')->whereColumn('refunds.receipt_id', 'receipts.id'))
            ->whereBetween('receipts.created_at', [$from, $to])
            ->when($categoryId, fn ($q) => $q->where('radiology_tests.category_id', $categoryId))
            ->get(['receipts.created_at', 'exam_order_items.description', 'radiology_categories.name as category', 'receipt_lines.total', 'receipt_lines.amount']);
        $rows = [];
        foreach ($lines as $line) {
            $period = Carbon::parse($line->created_at)->format($group === 'month' ? 'Y-m' : 'Y-m-d');
            $label = $by === 'category' ? ($line->category ?? '—') : $line->description;
            $row = &$rows[$period."\0".$label];
            $row ??= ['period' => $period, 'label' => $label, 'count' => 0, 'total' => 0.0, 'paid' => 0.0];
            $row['count']++;
            $row['total'] += (float) $line->total;
            $row['paid'] += (float) $line->amount;
            unset($row);
        }
        ksort($rows);

        return array_values($rows);
    }
}
