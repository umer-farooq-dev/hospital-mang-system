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
    /** Settings and admin texts of the printed invoices. */
    public static function printTexts(): array
    {
        return ['settings' => getSettingValue(), 'texts' => \App\Models\Setting::whereIn('key', ['claim_header_legal', 'claim_payment_terms', 'claim_payment_mode', 'claim_footer', 'claim_signatory'])->pluck('value', 'key')];
    }

    /** Amount in French words, e.g. "SIX CENT DIX-NEUF MILLE SIX CENT QUATRE-VINGT-DIX-HUIT FRANCS CFA". */
    public static function inWords(float $amount): string
    {
        $words = class_exists(\NumberFormatter::class)
            ? (new \NumberFormatter('fr', \NumberFormatter::SPELLOUT))->format(round($amount))
            : number_format(round($amount), 0, ',', ' ');

        return mb_strtoupper($words).' '.mb_strtoupper(__('messages.claims.print.currency_words'));
    }

    /**
     * One row per invoice and patient, as on the payer's list: an invoice of several patients is one invoice
     * per patient (N°-1, N°-2... in the order of the detailed print), with the patient's company.
     */
    public static function rows(Collection $invoices): Collection
    {
        return $invoices->flatMap(function (ClaimInvoice $invoice) {
            $invoice->loadMissing('lines.patient.patientUser', 'lines.policy');
            $byPatient = $invoice->lines->groupBy('patient_id')->values();

            return $byPatient->map(fn ($lines, $i) => (object) [
                'number' => $invoice->number.($byPatient->count() > 1 ? '-'.($i + 1) : ''),
                'date' => $lines->min('service_date'),
                'patient' => $lines->first()->patient,
                'voucher' => $lines->pluck('voucher_number')->filter()->unique()->implode(', '),
                'policy' => $lines->first()->policy,
                'company' => trim((string) ($lines->first()->policy->group_name ?? '')),
                'patient_amount' => (float) $lines->sum('patient_amount'),
                'payer_amount' => (float) $lines->sum('payer_amount'),
                'total' => (float) $lines->sum('total'),
            ]);
        })->values();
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

    /**
     * The detailed lines behind one claim line, each with the payer's share ('payer') and the patient's ('patient').
     * The payer shares of the rows always add up to the claim line's payer amount.
     */
    private static function detail(ClaimLine $line): array
    {
        // payer: the row's known payer share; null = covered, share worked out from the line; covered false = patient only
        $row = fn ($category, $description, $qty, $unit, $payer = null, $covered = true) => ['category' => $category, 'description' => $description,
            'qty' => $qty, 'unit' => round((float) $unit, 2), 'total' => round((float) $unit * $qty, 2), 'payer' => $payer, 'covered' => $covered];

        switch ($line->source_type) {
            case 'opd_visit':
                $visit = OpdPatientDepartment::with('doctor.department', 'doctor.doctorUser')->find($line->source_id);
                $rows = [$row($visit?->doctor?->department?->title ?? __('messages.cashier.consultation'),
                    __('messages.cashier.consultation').' · '.($visit?->doctor?->doctorUser?->full_name ?? ''), 1, $line->total, (float) $line->payer_amount)];
                break;
            case 'exam_item':
                $item = ExamOrderItem::find($line->source_id);
                $rows = [$row(self::examCategory($item), $item?->description ?? $line->description, 1, $item?->total ?? $line->total, (float) $line->payer_amount)];
                break;
            case 'medicine_bill':
                $rows = self::pharmacy(MedicineBill::with('saleMedicine.medicine')->find($line->source_id), $row, $line->policy?->insurance);
                break;
            case 'ipd_bill':
                $bill = IpdBill::find($line->source_id);
                if (! $bill) {
                    return [];
                }
                $rows = self::stay(IpdPatientDepartment::find($bill->ipd_patient_department_id), $row);
                // The detail is rebuilt with today's rules; a bill made under other rules (prices, daily fees)
                // keeps its own amount so the lines always add up to the invoice.
                if (abs(array_sum(array_column($rows, 'total')) - (float) $bill->gross_total) > 1) {
                    $rows = [$row(__('messages.claims.print.hospitalisation'), $line->description, 1, $bill->gross_total, (float) $line->payer_amount)];
                }
                break;
            default:
                $rows = [$row(__('messages.claims.act'), $line->description, 1, $line->total, (float) $line->payer_amount)];
        }

        return self::share($rows, (float) $line->payer_amount);
    }

    /** Fills each row's payer and patient share so that the payer shares add up to the claim line's payer amount. */
    public static function share(array $rows, float $target): array
    {
        $known = 0.0;
        $open = 0.0;
        foreach ($rows as $r) {
            if (! $r['covered']) {
                continue;
            }
            $r['payer'] === null ? $open += $r['total'] : $known += (float) $r['payer'];
        }
        $rest = max(0, $target - $known);
        foreach ($rows as &$r) {
            if (! $r['covered']) {
                $r['payer'] = 0.0;
            } elseif ($r['payer'] === null) {
                $r['payer'] = $open > 0 ? $rest * $r['total'] / $open : 0.0;
            }
        }
        unset($r);
        // shares from today's rules that differ from what was claimed are scaled to the claimed amount
        $sum = array_sum(array_column($rows, 'payer'));
        if ($sum > 0 && abs($sum - $target) > 0.5) {
            foreach ($rows as &$r) {
                $r['payer'] = $r['payer'] * $target / $sum;
            }
            unset($r);
        }
        foreach ($rows as &$r) {
            $r['payer'] = round(min($r['payer'], $r['total']), 0);
        }
        unset($r);
        // rounding: the difference goes to the row with the largest share
        $diff = round($target - array_sum(array_column($rows, 'payer')), 2);
        if ($diff != 0 && $rows) {
            $i = array_keys(array_column($rows, 'payer'), max(array_column($rows, 'payer')))[0];
            $rows[$i]['payer'] = round($rows[$i]['payer'] + $diff, 2);
        }
        foreach ($rows as &$r) {
            $r['patient'] = round($r['total'] - $r['payer'], 2);
            unset($r['covered']);
        }
        unset($r);

        return $rows;
    }

    private static function examCategory(?ExamOrderItem $item): string
    {
        return match ($item?->testable_type) {
            'radiology_test' => __('messages.claims.print.imaging'),
            'charge' => $item->testable()?->chargeCategory?->name ?? __('messages.claims.act'),
            default => __('messages.claims.print.laboratory'),
        };
    }

    /** Products of a pharmacy bill; a product no insurer covers is paid by the patient. */
    private static function pharmacy(?MedicineBill $bill, callable $row, ?\App\Models\Insurance $insurance): array
    {
        return $bill ? $bill->saleMedicine->map(fn ($s) => $row(__('messages.claims.print.pharmacy'), $s->medicine->name ?? '', (int) $s->sale_quantity, $s->sale_price,
            null, ! ($s->medicine && \App\Models\ItemPrice::notCovered($s->medicine, $insurance))))->all() : [];
    }

    /** A hospital stay: beds, daily fees, acts, exams, pharmacy and operations, as on its bill, with each line's payer share. */
    private static function stay(?IpdPatientDepartment $ipd, callable $row): array
    {
        if (! $ipd) {
            return [];
        }
        $bill = app(IpdBillRepository::class)->getBillList($ipd);
        $rows = [];
        $hospital = __('messages.claims.print.hospitalisation');
        foreach ($bill['bed_lines'] as $l) {
            $rows[] = $row($hospital, $l['bed']->bedType?->title ?? $l['bed']->name, (int) $l['units'], $l['unit_price'], (float) ($l['payer_amount'] ?? 0));
        }
        foreach ($bill['extra_lines'] as $l) {
            if (($l['kind'] ?? null) === 'pharmacy') {
                continue; // detailed below, product by product
            }
            $units = (int) ($l['units'] ?? 1);
            $rows[] = $row(($l['kind'] ?? null) === 'act' ? __('messages.claims.print.operations') : $hospital,
                trim(explode(' · ', $l['description'])[0]), $units, $l['amount'] / max(1, $units), (float) ($l['payer_amount'] ?? 0));
        }
        foreach ($bill['charges'] as $c) {
            $rows[] = $row($c->chargecategory->name ?? __('messages.claims.act'), $c->charge->code ?? ($c->chargecategory->name ?? ''), 1, $c->applied_charge,
                (float) ($c->split_payer_amount ?? 0));
        }
        foreach ($bill['exam_items'] as $e) {
            $rows[] = $row(self::examCategory($e), $e->description, 1, $e->total, (float) $e->payer_amount);
        }
        foreach (IpdBillRepository::medicineBillsFor($ipd)->with('saleMedicine.medicine')->get() as $m) {
            array_push($rows, ...self::pharmacy($m, $row, $ipd->patientInsurance?->insurance));
        }

        return $rows;
    }
}
