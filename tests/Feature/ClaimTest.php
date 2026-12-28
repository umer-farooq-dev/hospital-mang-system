<?php

namespace Tests\Feature;

use App\Models\ClaimInvoice;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClaimTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key');
            $t->text('value')->nullable();
            $t->timestamps();
        });
        Schema::create('insurances', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('billing_option')->default('monthly');
            $t->unsignedSmallInteger('credit_days')->nullable();
            $t->json('claim_columns')->nullable();
            $t->timestamps();
        });
        foreach (['opd_diagnoses' => 'opd_patient_department_id', 'ipd_diagnoses' => 'ipd_patient_department_id'] as $table => $key) {
            Schema::create($table, function (Blueprint $t) use ($key) {
                $t->id();
                $t->unsignedBigInteger($key);
                $t->string('icd10_code')->nullable();
                $t->timestamps();
            });
        }
        Schema::create('patient_insurances', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('patient_id');
            $t->unsignedInteger('insurance_id');
            $t->timestamps();
        });
        Schema::create('opd_patient_departments', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('patient_id');
            $t->unsignedBigInteger('doctor_id')->nullable();
            $t->unsignedBigInteger('patient_insurance_id')->nullable();
            $t->string('voucher_number')->nullable();
            $t->dateTime('appointment_date');
            $t->double('standard_charge');
            $t->decimal('payer_amount', 15, 2)->default(0);
            $t->decimal('patient_amount', 15, 2)->nullable();
        });
        Schema::create('exam_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('patient_id');
            $t->unsignedBigInteger('ipd_patient_department_id')->nullable();
            $t->boolean('supplementary')->default(false);
            $t->unsignedBigInteger('patient_insurance_id')->nullable();
            $t->string('voucher_number')->nullable();
            $t->dateTime('ordered_at');
            $t->timestamps();
        });
        Schema::create('exam_order_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('exam_order_id');
            $t->string('description');
            $t->decimal('total', 15, 2);
            $t->decimal('payer_amount', 15, 2)->default(0);
            $t->decimal('patient_amount', 15, 2);
            $t->timestamps();
        });
        Schema::create('medicine_bills', function (Blueprint $t) {
            $t->id();
            $t->string('bill_number');
            $t->unsignedInteger('patient_id');
            $t->unsignedBigInteger('patient_insurance_id')->nullable();
            $t->unsignedBigInteger('ipd_patient_department_id')->nullable();
            $t->double('net_amount');
            $t->decimal('payer_amount', 15, 2)->default(0);
            $t->decimal('patient_amount', 15, 2)->nullable();
            $t->integer('payment_status')->default(0);
            $t->dateTime('dispensed_at')->nullable();
            $t->dateTime('bill_date');
            $t->timestamps();
        });
        Schema::create('ipd_patient_departments', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('patient_id');
            $t->unsignedBigInteger('patient_insurance_id')->nullable();
            $t->string('voucher_number')->nullable();
            $t->string('ipd_number')->nullable();
            $t->dateTime('discharge_date')->nullable();
        });
        Schema::create('ipd_bills', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('ipd_patient_department_id');
            $t->double('gross_total')->default(0);
            $t->double('other_charges')->default(0);
            $t->decimal('payer_amount', 15, 2)->default(0);
            $t->decimal('reduction_amount', 15, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('claim_invoices', function (Blueprint $t) {
            $t->id();
            $t->string('number');
            $t->unsignedInteger('insurance_id');
            $t->string('billing_option');
            $t->string('kind', 10)->default('care');
            $t->date('period_from');
            $t->date('period_to');
            $t->date('issued_on');
            $t->date('due_on')->nullable();
            $t->string('status');
            $t->decimal('total_claimed', 15, 2)->default(0);
            $t->string('note')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('cancelled_by')->nullable();
            $t->dateTime('cancelled_at')->nullable();
            $t->text('cancel_reason')->nullable();
            $t->timestamps();
        });
        Schema::create('claim_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('claim_invoice_id');
            $t->string('source_type');
            $t->unsignedBigInteger('source_id');
            $t->unsignedInteger('patient_id')->nullable();
            $t->unsignedBigInteger('patient_insurance_id')->nullable();
            $t->string('voucher_number')->nullable();
            $t->date('service_date');
            $t->string('description');
            $t->decimal('total', 15, 2)->default(0);
            $t->decimal('patient_amount', 15, 2)->default(0);
            $t->decimal('payer_amount', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->string('status')->default('pending');
            $t->date('settled_on')->nullable();
            $t->unsignedInteger('rejection_reason')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });
    }

    private function settlementTables(): void
    {
        Schema::create('claim_payments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('claim_invoice_id');
            $t->date('paid_on');
            $t->decimal('amount', 15, 2);
            $t->unsignedInteger('payment_method')->nullable();
            $t->string('reference')->nullable();
            $t->string('note')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });
    }

    private function seedActs(): void
    {
        DB::table('insurances')->insert(['id' => 1, 'name' => 'MUGEF', 'billing_option' => 'monthly', 'credit_days' => 30]);
        DB::table('patient_insurances')->insert([['id' => 10, 'patient_id' => 7, 'insurance_id' => 1], ['id' => 11, 'patient_id' => 8, 'insurance_id' => 1]]);
        DB::table('opd_patient_departments')->insert([
            ['patient_id' => 7, 'patient_insurance_id' => 10, 'voucher_number' => 'B-1', 'appointment_date' => '2026-11-05 09:00', 'standard_charge' => 6000, 'payer_amount' => 4800, 'patient_amount' => 1200],
            ['patient_id' => 8, 'patient_insurance_id' => 11, 'voucher_number' => 'B-2', 'appointment_date' => '2026-11-06 09:00', 'standard_charge' => 6000, 'payer_amount' => 4800, 'patient_amount' => 1200],
            ['patient_id' => 7, 'patient_insurance_id' => null, 'voucher_number' => null, 'appointment_date' => '2026-11-07 09:00', 'standard_charge' => 6000, 'payer_amount' => 0, 'patient_amount' => 6000],
            ['patient_id' => 7, 'patient_insurance_id' => 10, 'voucher_number' => 'B-9', 'appointment_date' => '2026-12-02 09:00', 'standard_charge' => 6000, 'payer_amount' => 4800, 'patient_amount' => 1200],
        ]);
        DB::table('exam_orders')->insert([['id' => 1, 'patient_id' => 7, 'ipd_patient_department_id' => null, 'patient_insurance_id' => 10, 'voucher_number' => 'B-1', 'ordered_at' => '2026-11-05 10:00'],
            ['id' => 2, 'patient_id' => 7, 'ipd_patient_department_id' => 1, 'patient_insurance_id' => 10, 'voucher_number' => null, 'ordered_at' => '2026-11-10 10:00']]);
        DB::table('exam_order_items')->insert([['exam_order_id' => 1, 'description' => 'NFS', 'total' => 3000, 'payer_amount' => 2400, 'patient_amount' => 600],
            ['exam_order_id' => 2, 'description' => 'CRP', 'total' => 2000, 'payer_amount' => 1600, 'patient_amount' => 400]]);
        DB::table('medicine_bills')->insert([
            ['bill_number' => 'PH1', 'patient_id' => 8, 'patient_insurance_id' => 11, 'net_amount' => 2000, 'payer_amount' => 1600, 'patient_amount' => 400, 'payment_status' => 1, 'bill_date' => '2026-11-06 11:00'],
            ['bill_number' => 'PH2', 'patient_id' => 8, 'patient_insurance_id' => 11, 'net_amount' => 1000, 'payer_amount' => 800, 'patient_amount' => 200, 'payment_status' => 0, 'bill_date' => '2026-11-06 12:00'],
        ]);
        DB::table('ipd_patient_departments')->insert(['id' => 1, 'patient_id' => 7, 'patient_insurance_id' => 10, 'voucher_number' => 'H-1', 'ipd_number' => 'IPD1', 'discharge_date' => '2026-11-12 10:00']);
        DB::table('ipd_bills')->insert(['ipd_patient_department_id' => 1, 'gross_total' => 50000, 'payer_amount' => 36000, 'reduction_amount' => 5000, 'created_at' => '2026-11-12 11:00']);
    }

    public function test_invoice_numbers_follow_the_admin_pattern(): void
    {
        $this->assertSame('0002/11/26/SUKA', ClaimInvoice::formatNumber('{seq}/{mm}/{yy}/SUKA', 2, Carbon::parse('2026-11-22'), 4));
        $this->assertSame('FT-2026-17', ClaimInvoice::formatNumber('FT-{yyyy}-{seq}', 17, Carbon::parse('2026-01-01'), 2));
    }

    public function test_a_month_of_acts_is_claimed_once_in_one_batch_with_the_patient_share_per_line(): void
    {
        $this->seedActs();
        $from = Carbon::parse('2026-11-01');
        $to = Carbon::parse('2026-11-30');
        $eligible = ClaimInvoice::eligible(1, $from, $to);
        $this->assertSame(['opd_visit', 'exam_item', 'opd_visit', 'medicine_bill', 'ipd_bill'], $eligible->pluck('source_type')->all(),
            'not the uninsured visit, the December visit, the unpaid pharmacy bill or the admission exam (on the admission bill)');

        $this->assertSame(['ipd_bill'], ClaimInvoice::eligible(1, $from, $to, 'stay')->pluck('source_type')->all(), 'hospital stays only');
        $this->assertSame(['exam_item', 'medicine_bill'], ClaimInvoice::eligible(1, $from, $to, 'care')->pluck('source_type')->all(), 'care without the consultations');
        $this->assertSame(['opd_visit', 'opd_visit'], ClaimInvoice::eligible(1, $from, $to, 'consultation')->pluck('source_type')->all(), 'consultations alone');

        $invoices = ClaimInvoice::generate(1, $from, $to, 1);
        $this->assertSame(['care', 'stay'], $invoices->pluck('kind')->all(), 'monthly: one batch of care, one of hospital stays, never mixed');
        [$care, $stay] = $invoices->all();
        $this->assertEquals(4800 + 2400 + 4800 + 1600, $care->total_claimed);
        $this->assertEquals(36000, $stay->total_claimed);
        $this->assertSame(now()->addDays(30)->toDateString(), $care->due_on->toDateString());
        $ipdLine = $stay->lines()->where('source_type', 'ipd_bill')->first();
        $this->assertEquals([50000, 9000, 'H-1'], [$ipdLine->total, $ipdLine->patient_amount, $ipdLine->voucher_number], 'T.M. = total - reductions - payer');

        $this->assertTrue(ClaimInvoice::eligible(1, $from, $to)->isEmpty(), 'nothing is claimed twice');
        $care->cancel(1);
        $stay->cancel(1);
        $this->assertCount(5, ClaimInvoice::eligible(1, $from, $to), 'a cancelled invoice frees its acts');
    }

    public function test_consultations_can_be_invoiced_apart(): void
    {
        $this->seedActs();
        $from = Carbon::parse('2026-11-01');
        $to = Carbon::parse('2026-11-30');
        $consultations = ClaimInvoice::generate(1, $from, $to, 1, null, 'consultation');
        $this->assertSame(['consultation'], $consultations->pluck('kind')->all());
        $this->assertEquals(4800 + 4800, $consultations->first()->total_claimed);
        $this->assertSame(['care', 'stay'], ClaimInvoice::generate(1, $from, $to, 1)->pluck('kind')->all(), 'the rest still invoiced after');
        $this->assertTrue(ClaimInvoice::eligible(1, $from, $to)->isEmpty());
    }

    public function test_billing_options_split_the_invoices_and_numbers_restart_each_month(): void
    {
        $this->seedActs();
        DB::table('insurances')->where('id', 1)->update(['billing_option' => 'per_admission']);
        $invoices = ClaimInvoice::generate(1, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'), 1);
        // patient 7 on 05/11 (visit + exam), patient 8 on 06/11 (visit + pharmacy), the admission
        $this->assertSame([2, 2, 1], $invoices->map(fn ($i) => $i->lines()->count())->all());
        $month = now()->format('m/y');
        $this->assertSame(['0001/'.$month, '0002/'.$month, '0003/'.$month], $invoices->pluck('number')->all());

        DB::table('insurances')->where('id', 1)->update(['billing_option' => 'per_visit']);
        $this->assertCount(1, ClaimInvoice::generate(1, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'), 1));
    }

    public function test_hospital_stays_can_have_their_own_numbering(): void
    {
        $this->seedActs();
        \App\Models\Setting::create(['key' => 'claim_stay_invoice_format', 'value' => 'HOS-{seq}/{mm}/{yy}']);
        $invoices = ClaimInvoice::generate(1, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'), 1);
        $month = now()->format('m/y');
        $this->assertSame(['0001/'.$month, 'HOS-0001/'.$month], $invoices->pluck('number')->all(), 'each series counts on its own');
    }

    public function test_a_partial_payment_is_recorded_and_the_rejected_line_moves_to_the_patient(): void
    {
        $this->seedActs();
        $this->settlementTables();
        [$invoice, $stay] = ClaimInvoice::generate(1, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'), 1)->all();
        $lines = $invoice->lines()->get()->keyBy('source_type');
        $input = [];
        foreach ($invoice->lines as $line) {
            $input[$line->id] = ['paid' => $line->payer_amount];
        }
        $input[$lines['exam_item']->id] = ['paid' => 0, 'reason' => 2];                // NFS refused

        $payment = $invoice->settle($input, ['paid_on' => '2026-11-25', 'reference' => 'VIR-1'], 1);
        $this->assertEquals(4800 + 4800 + 1600, $payment->amount);
        $this->assertSame('closed', $invoice->fresh()->status, 'nothing due, not all paid (one line refused)');
        $exam = $lines['exam_item']->fresh();
        $this->assertSame(['rejected', 2], [$exam->status, $exam->rejection_reason]);
        $exam->settleRejected('to_patient');
        $this->assertSame('to_patient', $exam->fresh()->status);

        $ipdLine = $stay->lines()->first();
        $stay->settle([$ipdLine->id => ['paid' => 30000]], ['paid_on' => '2026-11-25'], 1); // 6 000 still due on the admission
        $this->assertSame('partial', $stay->fresh()->status);
        $this->assertEquals(6000, $stay->fresh()->outstanding());
        $stay->fresh()->settle([$ipdLine->id => ['paid' => 6000]], ['paid_on' => '2026-11-28'], 1);
        $this->assertSame('paid', $stay->fresh()->status);

        $entries = ClaimInvoice::statementEntries(1);
        $this->assertEquals(0, round($entries->sum('amount'), 2), 'statement balance = what is still owed');
        $this->assertCount(6, $entries, 'two invoices, three payments, the refused line');
    }

    public function test_a_resubmitted_line_claims_only_what_was_not_paid(): void
    {
        $this->seedActs();
        $this->settlementTables();
        $invoice = ClaimInvoice::generate(1, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'), 1)->first();
        $visit = $invoice->lines()->where('source_type', 'opd_visit')->first();
        $invoice->settle([$visit->id => ['paid' => 1800, 'reason' => 4]], ['paid_on' => '2026-11-25'], 1);
        $visit->fresh()->settleRejected('resubmit');

        $again = ClaimInvoice::eligible(1, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));
        $this->assertSame([3000.0], $again->where('source_id', $visit->source_id)->where('source_type', 'opd_visit')->pluck('payer_amount')->all());
    }

    public function test_claim_lines_carry_the_icd10_codes_and_each_insurer_chooses_its_columns(): void
    {
        $this->seedActs();
        $visitId = DB::table('opd_patient_departments')->where('voucher_number', 'B-1')->value('id');
        DB::table('opd_diagnoses')->insert([['opd_patient_department_id' => $visitId, 'icd10_code' => 'B50'], ['opd_patient_department_id' => $visitId, 'icd10_code' => null]]);
        DB::table('ipd_diagnoses')->insert(['ipd_patient_department_id' => 1, 'icd10_code' => 'O82']);
        $lines = ClaimInvoice::generate(1, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'), 1)->flatMap->lines;
        $codes = $lines->mapWithKeys(fn ($l) => [$l->source_type.':'.$l->voucher_number => $l->icd10Codes()])->all();
        $this->assertSame(['B50'], $codes['opd_visit:B-1']);
        $this->assertSame(['O82'], $codes['ipd_bill:H-1'], 'the admission diagnoses');
        $this->assertSame([], $codes['medicine_bill:'] ?? []);

        $insurer = \App\Models\Insurance::find(1);
        $this->assertSame(\App\Models\Insurance::DEFAULT_CLAIM_COLUMNS, $insurer->claimColumns());
        $insurer->update(['claim_columns' => ['icd10', 'nonsense']]);
        $this->assertSame(['icd10'], $insurer->fresh()->claimColumns());
    }

    public function test_invoice_lines_show_the_payer_and_patient_share_and_add_up_to_the_claimed_amount(): void
    {
        $row = fn ($total, $payer = null, $covered = true) => ['category' => 'X', 'description' => 'x', 'qty' => 1, 'unit' => $total, 'total' => $total, 'payer' => $payer, 'covered' => $covered];

        // a stay: room and nursing care with their own shares, the doctor's visit not covered
        $rows = \App\Utils\ClaimPrint::share([$row(28750, 28750.0), $row(3450, 3450.0), $row(5000, 0.0, false)], 32200);
        $this->assertSame([28750.0, 3450.0, 0.0], array_column($rows, 'payer'));
        $this->assertSame([0.0, 0.0, 5000.0], array_column($rows, 'patient'));

        // a pharmacy bill: the covered products share the payer amount, an uncovered one is paid by the patient
        $rows = \App\Utils\ClaimPrint::share([$row(1000), $row(3000), $row(200, null, false)], 3200);
        $this->assertSame([800.0, 2400.0, 0.0], array_column($rows, 'payer'));
        $this->assertSame(200.0, $rows[2]['patient']);

        // rounding never changes the claimed total
        $rows = \App\Utils\ClaimPrint::share([$row(1000), $row(1000), $row(1000)], 2000);
        $this->assertEquals(2000, array_sum(array_column($rows, 'payer')));
    }

    public function test_a_voucher_number_typed_before_invoicing_goes_on_the_invoice_and_the_act(): void
    {
        $this->seedActs();
        $visitId = DB::table('opd_patient_departments')->where('voucher_number', 'B-1')->value('id');
        $billId = DB::table('medicine_bills')->where('payer_amount', '>', 0)->value('id');
        $lines = ClaimInvoice::generate(1, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'), 1, null, null,
            ['opd_visit:'.$visitId => ' B-9 ', 'medicine_bill:'.$billId => 'PH-1'])->flatMap->lines;

        $this->assertSame('B-9', $lines->firstWhere('source_type', 'opd_visit')->voucher_number);
        $this->assertSame('B-9', DB::table('opd_patient_departments')->where('id', $visitId)->value('voucher_number'), 'kept on the visit');
        $this->assertSame('PH-1', $lines->firstWhere('source_type', 'medicine_bill')->voucher_number, 'pharmacy: on the claim line only');
    }

    public function test_an_act_forgotten_after_discharge_goes_on_a_supplementary_invoice(): void
    {
        $this->seedActs();
        DB::table('ipd_patient_departments')->where('id', 1)->update(['ipd_number' => 'HOS-1']);
        // after the stay was billed, the lab brings a forgotten request: tied to the stay, outside its bill
        DB::table('exam_orders')->insert(['id' => 3, 'patient_id' => 7, 'ipd_patient_department_id' => 1, 'supplementary' => true, 'patient_insurance_id' => 10, 'voucher_number' => 'H-1', 'ordered_at' => '2026-11-20 09:00']);
        DB::table('exam_order_items')->insert(['exam_order_id' => 3, 'description' => 'Ionogramme', 'total' => 5000, 'payer_amount' => 4000, 'patient_amount' => 1000]);

        $stayLines = ClaimInvoice::eligible(1, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'), 'stay');
        $this->assertSame(['ipd_bill', 'exam_item'], $stayLines->pluck('source_type')->all(), 'the stay and its forgotten act, not the exam already on the stay bill');
        $this->assertStringContainsString('HOS-1', $stayLines->last()['description']);

        DB::table('insurances')->where('id', 1)->update(['billing_option' => 'per_admission']);
        $invoices = ClaimInvoice::generate(1, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'), 1, null, 'stay');
        $this->assertSame([36000.0, 4000.0], $invoices->pluck('total_claimed')->map(fn ($v) => (float) $v)->all(), 'the first invoice unchanged, the act on a second one');
        $this->assertSame(['stay', 'stay'], $invoices->pluck('kind')->all());
    }
}
