<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BillRevision;
use App\Models\ClaimInvoice;
use App\Models\IpdCharge;
use App\Models\IpdPatientDepartment;
use App\Repositories\IpdBillRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Tests\TestCase;

class BillRevisionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('ipd_patient_departments', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('patient_id')->default(1), $t->boolean('bill_status')->default(0), $t->timestamps()]);
        Schema::create('ipd_bills', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('ipd_patient_department_id'), $t->double('gross_total')->default(0), $t->timestamps()]);
        Schema::create('ipd_charges', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('ipd_patient_department_id'), $t->double('applied_charge')->default(0), $t->timestamps()]);
        Schema::create('claim_invoices', fn (Blueprint $t) => [$t->id(), $t->string('number'), $t->string('status'), $t->double('total_claimed')->default(0),
            $t->unsignedBigInteger('cancelled_by')->nullable(), $t->dateTime('cancelled_at')->nullable(), $t->text('cancel_reason')->nullable(), $t->timestamps()]);
        Schema::create('claim_lines', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('claim_invoice_id'), $t->string('source_type'), $t->unsignedBigInteger('source_id'),
            $t->double('paid_amount')->default(0), $t->string('status')->default('pending'), $t->timestamps()]);
        Schema::create('bill_revisions', fn (Blueprint $t) => [$t->id(), $t->string('subject_type'), $t->unsignedBigInteger('subject_id'), $t->string('action'),
            $t->text('reason')->nullable(), $t->decimal('amount_before', 16, 2)->nullable(), $t->decimal('amount_after', 16, 2)->nullable(),
            $t->unsignedBigInteger('user_id')->nullable(), $t->unsignedBigInteger('closed_by')->nullable(), $t->dateTime('closed_at')->nullable(), $t->timestamps()]);
        Schema::create('settings', fn (Blueprint $t) => [$t->id(), $t->string('key'), $t->text('value')->nullable(), $t->timestamps()]);
        Schema::create('users', fn (Blueprint $t) => [$t->id(), $t->string('first_name')->nullable(), $t->string('last_name')->nullable(), $t->timestamps()]);
        Schema::create('audit_logs', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('user_id')->nullable(), $t->string('event', 20), $t->string('auditable_type')->nullable(),
            $t->unsignedBigInteger('auditable_id')->nullable(), $t->json('old_values')->nullable(), $t->json('new_values')->nullable(), $t->string('url')->nullable(),
            $t->string('ip_address')->nullable(), $t->string('user_agent')->nullable(), $t->timestamp('created_at')->nullable()]);
    }

    private function issuedStay(): IpdPatientDepartment
    {
        DB::table('ipd_patient_departments')->insert(['id' => 1, 'bill_status' => 1]);
        DB::table('ipd_bills')->insert(['id' => 5, 'ipd_patient_department_id' => 1, 'gross_total' => 100000]);

        return IpdPatientDepartment::find(1);
    }

    public function test_reopen_keeps_the_reason_and_reissue_closes_it_with_the_new_amount(): void
    {
        $stay = $this->issuedStay();

        IpdBillRepository::reopen($stay, 'Assureur a refusé le pansement', 7);
        $this->assertSame(0, (int) $stay->fresh()->bill_status);
        $revision = BillRevision::first();
        $this->assertSame('Assureur a refusé le pansement', $revision->reason);
        $this->assertSame(100000.0, $revision->amount_before);
        $this->assertNull($revision->closed_at);

        DB::table('ipd_bills')->where('id', 5)->update(['gross_total' => 92000]);
        $reissue = new \ReflectionMethod(IpdBillRepository::class, 'reissue');
        $reissue->setAccessible(true);
        $reissue->invoke(null, \App\Models\IpdBill::find(5));

        $this->assertSame(1, (int) $stay->fresh()->bill_status);
        $revision->refresh();
        $this->assertSame(92000.0, $revision->amount_after);
        $this->assertNotNull($revision->closed_at);
    }

    public function test_a_bill_on_an_active_insurer_invoice_cannot_be_reopened_until_it_is_cancelled(): void
    {
        $stay = $this->issuedStay();
        DB::table('claim_invoices')->insert(['id' => 3, 'number' => '0011/12/26/SUKA', 'status' => ClaimInvoice::ISSUED, 'total_claimed' => 80000]);
        DB::table('claim_lines')->insert(['claim_invoice_id' => 3, 'source_type' => 'ipd_bill', 'source_id' => 5]);

        try {
            IpdBillRepository::reopen($stay, 'Ajout acte', 7);
            $this->fail('reopened a claimed bill');
        } catch (UnprocessableEntityHttpException $e) {
            $this->assertStringContainsString('0011/12/26/SUKA', $e->getMessage());
        }

        ClaimInvoice::find(3)->cancel(7, 'Refus assureur : bon manquant');
        $claim = ClaimInvoice::find(3);
        $this->assertSame(ClaimInvoice::CANCELLED, $claim->status);
        $this->assertSame('Refus assureur : bon manquant', $claim->cancel_reason);
        $this->assertSame('Refus assureur : bon manquant', BillRevision::where('subject_type', 'claim')->value('reason'));

        IpdBillRepository::reopen($stay, 'Ajout acte', 7);
        $this->assertSame(0, (int) $stay->fresh()->bill_status);
    }

    public function test_a_bill_not_issued_cannot_be_reopened(): void
    {
        DB::table('ipd_patient_departments')->insert(['id' => 1, 'bill_status' => 0]);
        $this->expectException(UnprocessableEntityHttpException::class);
        IpdBillRepository::reopen(IpdPatientDepartment::find(1), 'x motif', 7);
    }

    public function test_the_journal_of_a_stay_lists_its_charges_even_after_they_are_removed(): void
    {
        $this->issuedStay();
        DB::table('ipd_charges')->insert(['id' => 9, 'ipd_patient_department_id' => 1, 'applied_charge' => 5000]);
        AuditLog::create(['event' => 'created', 'auditable_type' => IpdCharge::class, 'auditable_id' => 9, 'new_values' => ['ipd_patient_department_id' => 1, 'description' => 'Pansement'], 'user_id' => 7]);
        AuditLog::create(['event' => 'deleted', 'auditable_type' => IpdCharge::class, 'auditable_id' => 9, 'old_values' => ['ipd_patient_department_id' => 1, 'description' => 'Pansement'], 'user_id' => 8]);
        AuditLog::create(['event' => 'created', 'auditable_type' => IpdCharge::class, 'auditable_id' => 10, 'new_values' => ['ipd_patient_department_id' => 2, 'applied_charge' => 1]]);

        $journal = AuditLog::historyFor('ipd', 1);
        $this->assertSame([8, 7], $journal->pluck('user_id')->all());
        $this->assertStringContainsString('Pansement', $journal->first()->summary());
        $this->assertStringNotContainsString('ipd', $journal->first()->summary());
    }
}
