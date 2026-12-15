<?php

namespace App\Utils;

use App\Models\ClaimInvoice;
use App\Models\ClaimLine;
use App\Models\ExamOrderItem;
use App\Models\IpdBill;
use App\Models\IpdPatientDepartment;
use App\Models\MedicineBill;
use App\Models\OpdPatientDepartment;
use App\Repositories\IpdBillRepository;
use Illuminate\Support\Collection;

/**
 * The payer's printed invoices, as the clinic makes them: one detailed invoice per patient
 * (acts by category, quantity, unit price) and the recapitulative invoice of the period.
 */
class ClaimPrint
{
    /** Amount in French words, e.g. "SIX CENT DIX-NEUF MILLE SIX CENT QUATRE-VINGT-DIX-HUIT FRANCS CFA". */
    public static function inWords(float $amount): string
    {
        $words = class_exists(\NumberFormatter::class)
            ? (new \NumberFormatter('fr', \NumberFormatter::SPELLOUT))->format(round($amount))
            : number_format(round($amount), 0, ',', ' ');

        return mb_strtoupper($words).' '.mb_strtoupper(__('messages.claims.print.currency_words'));
    }

    /** One section per patient of the invoice: patient, policy, categories of lines, totals. */
    public static function patients(ClaimInvoice $invoice): Collection
    {
        $invoice->loadMissing('lines.patient.patientUser', 'lines.policy.insurance');

        return $invoice->lines->groupBy('patient_id')->map(function (Collection $lines) {
            $first = $lines->first();
            $rows = $lines->flatMap(fn (ClaimLine $line) => self::detail($line));
            $room = $lines->where('source_type', 'ipd_bill')->map(fn ($l) => IpdBill::find($l->source_id)?->ipdPatient?->bed?->name)->filter()->first();

            return [
                'patient' => $first->patient,
                'policy' => $first->policy,
                'voucher' => $lines->pluck('voucher_number')->filter()->unique()->implode(', '),
                'room' => $room,
                'categories' => $rows->groupBy('category'),
                'total' => (float) $lines->sum('total'),
                'patient_amount' => (float) $lines->sum('patient_amount'),
                'payer_amount' => (float) $lines->sum('payer_amount'),
            ];
        })->values();
    }

    /** The detailed lines behind one claim line. */
    private static function detail(ClaimLine $line): array
    {
        $row = fn ($category, $description, $qty, $unit) => ['category' => $category, 'description' => $description,
            'qty' => $qty, 'unit' => round((float) $unit, 2), 'total' => round((float) $unit * $qty, 2)];

        switch ($line->source_type) {
            case 'opd_visit':
                $visit = OpdPatientDepartment::with('doctor.department', 'doctor.doctorUser')->find($line->source_id);

                return [$row($visit?->doctor?->department?->title ?? __('messages.cashier.consultation'),
                    __('messages.cashier.consultation').' · '.($visit?->doctor?->doctorUser?->full_name ?? ''), 1, $line->total)];
            case 'exam_item':
                $item = ExamOrderItem::find($line->source_id);

                return [$row(self::examCategory($item), $item?->description ?? $line->description, 1, $item?->total ?? $line->total)];
            case 'medicine_bill':
                return self::pharmacy(MedicineBill::with('saleMedicine.medicine')->find($line->source_id), $row);
            case 'ipd_bill':
                $bill = IpdBill::find($line->source_id);
                if (! $bill) {
                    return [];
                }
                $rows = self::stay(IpdPatientDepartment::find($bill->ipd_patient_department_id), $row);
                // The detail is rebuilt with today's rules; a bill made under other rules (prices, daily fees)
                // keeps its own amount so the lines always add up to the invoice.
                if (abs(array_sum(array_column($rows, 'total')) - (float) $bill->gross_total) > 1) {
                    return [$row(__('messages.claims.print.hospitalisation'), $line->description, 1, $bill->gross_total)];
                }

                return $rows;
        }

        return [$row(__('messages.claims.act'), $line->description, 1, $line->total)];
    }

    private static function examCategory(?ExamOrderItem $item): string
    {
        return match ($item?->testable_type) {
            'radiology_test' => __('messages.claims.print.imaging'),
            'charge' => $item->testable()?->chargeCategory?->name ?? __('messages.claims.act'),
            default => __('messages.claims.print.laboratory'),
        };
    }

    private static function pharmacy(?MedicineBill $bill, callable $row): array
    {
        return $bill ? $bill->saleMedicine->map(fn ($s) => $row(__('messages.claims.print.pharmacy'), $s->medicine->name ?? '', (int) $s->sale_quantity, $s->sale_price))->all() : [];
    }

    /** A hospital stay: beds, daily fees, acts, exams, pharmacy and operations, as on its bill. */
    private static function stay(?IpdPatientDepartment $ipd, callable $row): array
    {
        if (! $ipd) {
            return [];
        }
        $bill = app(IpdBillRepository::class)->getBillList($ipd);
        $rows = [];
        $hospital = __('messages.claims.print.hospitalisation');
        foreach ($bill['bed_lines'] as $l) {
            $rows[] = $row($hospital, $l['bed']->bedType?->title ?? $l['bed']->name, (int) $l['units'], $l['unit_price']);
        }
        foreach ($bill['extra_lines'] as $l) {
            if (($l['kind'] ?? null) === 'pharmacy') {
                continue; // detailed below, product by product
            }
            $units = (int) ($l['units'] ?? 1);
            $rows[] = $row(($l['kind'] ?? null) === 'act' ? __('messages.claims.print.operations') : $hospital,
                trim(explode(' · ', $l['description'])[0]), $units, $l['amount'] / max(1, $units));
        }
        foreach ($bill['charges'] as $c) {
            $rows[] = $row($c->chargecategory->name ?? __('messages.claims.act'), $c->charge->code ?? ($c->chargecategory->name ?? ''), 1, $c->applied_charge);
        }
        foreach ($bill['exam_items'] as $e) {
            $rows[] = $row(self::examCategory($e), $e->description, 1, $e->total);
        }
        foreach (IpdBillRepository::medicineBillsFor($ipd)->with('saleMedicine.medicine')->get() as $m) {
            array_push($rows, ...self::pharmacy($m, $row));
        }

        return $rows;
    }
}
