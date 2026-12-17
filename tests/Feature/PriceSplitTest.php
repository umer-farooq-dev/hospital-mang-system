<?php

namespace Tests\Feature;

use App\Models\CoverageRule;
use App\Models\Insurance;
use App\Models\PatientInsurance;
use App\Utils\PriceSplit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PriceSplitTest extends TestCase
{
    private Insurance $insurer;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key');
            $t->string('value')->nullable();
            $t->timestamps();
        });
        Schema::create('insurances', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
            $t->string('insurance_code')->default('X');
            $t->decimal('coverage_percent', 5, 2)->nullable();
            $t->decimal('annual_limit', 15, 2)->nullable();
            $t->json('coverage_modules')->nullable();
            $t->double('discount')->nullable();
            $t->boolean('status')->default(1);
            $t->timestamps();
        });
        Schema::create('patient_insurances', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('patient_id');
            $t->unsignedInteger('insurance_id');
            $t->date('valid_from')->nullable();
            $t->date('valid_to')->nullable();
            $t->decimal('coverage_percent', 5, 2)->nullable();
            $t->decimal('annual_limit', 15, 2)->nullable();
            $t->decimal('visit_limit', 15, 2)->nullable();
            $t->unsignedTinyInteger('priority')->default(1);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('coverage_rules', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('insurance_id');
            $t->unsignedBigInteger('doctor_department_id')->nullable();
            $t->unsignedInteger('charge_category_id')->nullable();
            $t->string('item_kind', 20)->nullable();
            $t->decimal('coverage_percent', 5, 2)->nullable();
            $t->decimal('discount_percent', 5, 2)->nullable();
            $t->boolean('not_covered')->default(false);
            $t->boolean('needs_approval')->default(false);
            $t->decimal('max_amount', 15, 2)->nullable();
            $t->decimal('price_ceiling', 15, 2)->nullable();
            $t->decimal('annual_max', 15, 2)->nullable();
            $t->timestamps();
        });
        Schema::create('doctor_departments', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->decimal('discount_percent', 5, 2)->nullable();
            $t->timestamps();
        });
        Schema::create('opd_patient_departments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('patient_insurance_id')->nullable();
            $t->dateTime('appointment_date');
            $t->decimal('payer_amount', 15, 2)->default(0);
        });
        Schema::create('exam_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('patient_insurance_id')->nullable();
            $t->unsignedBigInteger('ipd_patient_department_id')->nullable();
            $t->boolean('supplementary')->default(false);
            $t->dateTime('ordered_at');
        });
        Schema::create('exam_order_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('exam_order_id');
            $t->string('testable_type')->default('pathology_test');
            $t->unsignedBigInteger('testable_id')->default(1);
            $t->decimal('payer_amount', 15, 2)->default(0);
        });
        Schema::create('medicine_bills', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('patient_insurance_id')->nullable(), $t->unsignedBigInteger('ipd_patient_department_id')->nullable(),
            $t->dateTime('bill_date'), $t->decimal('payer_amount', 15, 2)->default(0)]);
        Schema::create('ipd_patient_departments', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('patient_insurance_id')->nullable()]);
        Schema::create('ipd_bills', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('ipd_patient_department_id'), $t->decimal('payer_amount', 15, 2)->default(0), $t->timestamps()]);
        Schema::create('users', fn (Blueprint $t) => $t->id());
        (require base_path('database/migrations/2026_11_20_120000_create_audit_logs_table.php'))->up();

        DB::table('settings')->insert(['key' => 'currency_decimals', 'value' => '0']); // FCFA
        DB::table('doctor_departments')->insert([
            ['id' => 1, 'title' => 'Médecine générale', 'discount_percent' => 10],
            ['id' => 2, 'title' => 'Gynécologie', 'discount_percent' => null],
        ]);
        $this->insurer = Insurance::create(['name' => 'Assur 80', 'coverage_percent' => 80, 'status' => 1]);
    }

    private function policy(array $values = []): PatientInsurance
    {
        return PatientInsurance::create($values + ['patient_id' => 1, 'insurance_id' => $this->insurer->id])->load('insurance');
    }

    public function test_client_example_department_discount_then_insurer_80_percent(): void
    {
        $split = PriceSplit::compute(6000, $this->policy(), 1, ['date' => '2026-11-24']);

        $this->assertSame([6000.0, 10.0, 600.0, 5400.0, 4320.0, 1080.0, []],
            [$split['gross'], $split['discount_percent'], $split['discount_amount'], $split['net'], $split['payer_amount'], $split['patient_amount'], $split['warnings']]);
    }

    public function test_discounts_compound_and_self_pay_gets_only_the_department_discount(): void
    {
        $this->insurer->update(['discount' => 10]);
        $this->assertSame(19.0, PriceSplit::compute(10000, $this->policy(), 1)['discount_percent'], 'réduction sur réduction');

        $selfPay = PriceSplit::compute(10000, null, 1);
        $this->assertSame([9000.0, 0.0, 9000.0], [$selfPay['net'], $selfPay['payer_amount'], $selfPay['patient_amount']]);
    }

    public function test_insurer_accepting_only_listed_departments(): void
    {
        CoverageRule::create(['insurance_id' => $this->insurer->id, 'doctor_department_id' => 2, 'coverage_percent' => 90]);
        CoverageRule::create(['insurance_id' => $this->insurer->id, 'not_covered' => true]); // everything else

        $this->assertSame(9000.0, PriceSplit::compute(10000, $this->policy(), 2)['payer_amount']);
        $other = PriceSplit::compute(10000, $this->policy(), 1);
        $this->assertSame([0.0, 9000.0, ['not_covered']], [$other['payer_amount'], $other['patient_amount'], $other['warnings']]);
    }

    public function test_approval_needed_until_the_voucher_number_is_entered(): void
    {
        CoverageRule::create(['insurance_id' => $this->insurer->id, 'needs_approval' => true]);

        $this->assertSame(['approval_needed'], PriceSplit::compute(5000, $this->policy(), 2)['warnings']);
        $this->assertSame(4000.0, PriceSplit::compute(5000, $this->policy(), 2, ['voucher_number' => 'B-31604'])['payer_amount']);
    }

    public function test_limits_move_the_rest_to_the_patient(): void
    {
        $perVisit = PriceSplit::compute(10000, $this->policy(['visit_limit' => 2000]), 2);
        $this->assertSame([2000.0, 8000.0, ['limit_reached']], [$perVisit['payer_amount'], $perVisit['patient_amount'], $perVisit['warnings']]);

        $annual = $this->policy(['annual_limit' => 5000]);
        DB::table('opd_patient_departments')->insert([
            ['patient_insurance_id' => $annual->id, 'appointment_date' => '2026-03-01', 'payer_amount' => 4000],
            ['patient_insurance_id' => $annual->id, 'appointment_date' => '2025-12-30', 'payer_amount' => 4000], // last year
        ]);
        $this->assertSame(1000.0, PriceSplit::compute(10000, $annual, 2, ['date' => '2026-11-24'])['payer_amount']);
    }

    public function test_insurer_ceiling_per_act_typed_at_the_desk(): void
    {
        // the clinic's example: dengue test 11 500, insurer 80 % with a ceiling of 10 000 → 8 000 insurer, 1 500 + 2 000 patient
        $split = PriceSplit::compute(11500, $this->policy(), 2, ['price_ceiling' => 10000]);
        $this->assertSame([8000.0, 3500.0, ['ceiling_applied']], [$split['payer_amount'], $split['patient_amount'], $split['warnings']]);

        $under = PriceSplit::compute(8000, $this->policy(), 2, ['price_ceiling' => 10000]);
        $this->assertSame([6400.0, 1600.0, []], [$under['payer_amount'], $under['patient_amount'], $under['warnings']], 'below the ceiling: nothing changes');
    }

    public function test_expired_policy_means_the_patient_pays_everything(): void
    {
        $this->insurer->update(['discount' => 20]);
        $split = PriceSplit::compute(6000, $this->policy(['valid_to' => '2026-10-31']), 2, ['date' => '2026-11-24']);

        $this->assertSame([0.0, 0.0, 6000.0, ['policy_not_valid']], [$split['discount_amount'], $split['payer_amount'], $split['patient_amount'], $split['warnings']]);
    }

    private function rule(string $key, string $value): void
    {
        \App\Models\Setting::create(['key' => $key, 'value' => $value]);
    }

    public function test_the_admin_sets_the_discount_order_how_discounts_combine_and_the_rounding(): void
    {
        $this->insurer->update(['discount' => 10]);
        $this->rule('split_discount_combine', 'add');
        $this->assertSame(20.0, PriceSplit::compute(10000, $this->policy(), 1)['discount_percent'], '10 + 10');

        $this->rule('split_order', 'payer_first');
        $split = PriceSplit::compute(10000, $this->policy(), 2); // insurer discount 10% only
        $this->assertSame([8000.0, 1800.0, 9800.0, 200.0], [$split['payer_amount'], $split['patient_amount'], $split['net'], $split['discount_amount']],
            'the insurer pays 80% of the full price, the reduction lowers the patient part');

        $this->rule('split_rounding', '25');
        $this->rule('split_rounding_mode', 'up');
        $odd = PriceSplit::compute(6130, null, 2);
        $this->assertSame([6150.0, 0.0], [$odd['patient_amount'], $odd['payer_amount']]);
        $insured = PriceSplit::compute(6130, $this->policy(), 2);
        $this->assertSame(0.0, fmod($insured['patient_amount'], 25), 'patient share rounded');
        $this->assertEqualsWithDelta($insured['net'], $insured['payer_amount'] + $insured['patient_amount'], 0.001);
        $this->assertSame(1125.0, PriceSplit::roundTo(1115, 25, 'nearest'));
        $this->assertSame(1100.0, PriceSplit::roundTo(1110, 25, 'down'));
    }

    public function test_rules_by_kind_of_service_and_their_own_reduction(): void
    {
        // retirees: 25 % off consultations and lab, nothing else; the payer pays nothing
        $retirees = Insurance::create(['name' => 'Retraités', 'insurance_code' => 'RET', 'coverage_percent' => 0, 'status' => 1]);
        CoverageRule::create(['insurance_id' => $retirees->id, 'item_kind' => 'consultation', 'discount_percent' => 25]);
        CoverageRule::create(['insurance_id' => $retirees->id, 'item_kind' => 'laboratory', 'discount_percent' => 25]);
        $policy = PatientInsurance::create(['patient_id' => 1, 'insurance_id' => $retirees->id]);

        $consultation = PriceSplit::compute(10000, $policy, null, ['item_kind' => 'consultation']);
        $this->assertSame([7500.0, 0.0, 2500.0], [$consultation['patient_amount'], $consultation['payer_amount'], $consultation['discount_amount']]);
        $this->assertSame(7500.0, PriceSplit::compute(10000, $policy, null, ['item_kind' => 'laboratory'])['patient_amount']);
        $this->assertSame(10000.0, PriceSplit::compute(10000, $policy, null, ['item_kind' => 'imaging'])['patient_amount'], 'imaging: no reduction');

        // a kind rule beats the payer default, a category rule beats a kind rule
        CoverageRule::create(['insurance_id' => $this->insurer->id, 'item_kind' => 'imaging', 'coverage_percent' => 50]);
        CoverageRule::create(['insurance_id' => $this->insurer->id, 'item_kind' => 'imaging', 'charge_category_id' => 5, 'not_covered' => true]);
        $this->assertSame(5000.0, PriceSplit::compute(10000, $this->policy(), null, ['item_kind' => 'imaging'])['payer_amount']);
        $this->assertSame(['not_covered'], PriceSplit::compute(10000, $this->policy(), null, ['item_kind' => 'imaging', 'charge_category_id' => 5])['warnings']);
    }

    public function test_desk_discount_is_one_more_reduction(): void
    {
        $alone = PriceSplit::compute(10000, null, null, ['extra_discount' => 10]);
        $this->assertSame(9000.0, $alone['patient_amount']);
        $this->assertSame(1000.0, $alone['discount_amount']);

        // with the department's 10 %: compounded by default (réduction sur réduction)
        $this->assertSame(19.0, PriceSplit::compute(10000, null, 1, ['extra_discount' => 10])['discount_percent']);
        $this->assertSame(0.0, PriceSplit::compute(10000, null, null, ['extra_discount' => null])['discount_amount']);
    }

    public function test_schedule_of_benefits_ceiling_per_act_and_per_day(): void
    {
        // BAREME: GP consultation 80 % up to 8 000; room 80 % up to 25 000 per night
        CoverageRule::create(['insurance_id' => $this->insurer->id, 'item_kind' => 'consultation', 'doctor_department_id' => 1, 'price_ceiling' => 8000]);
        CoverageRule::create(['insurance_id' => $this->insurer->id, 'item_kind' => 'hospitalisation', 'price_ceiling' => 25000]);
        DB::table('doctor_departments')->where('id', 1)->update(['discount_percent' => null]);

        $gp = PriceSplit::compute(10000, $this->policy(), 1, ['item_kind' => 'consultation']);
        $this->assertSame([6400.0, 3600.0, ['ceiling_applied']], [$gp['payer_amount'], $gp['patient_amount'], $gp['warnings']]);

        $room = PriceSplit::compute(3 * 28750, $this->policy(), 2, ['item_kind' => 'hospitalisation', 'units' => 3]);
        $this->assertSame(60000.0, $room['payer_amount'], '3 nights x 25 000 x 80 %');
    }

    public function test_schedule_of_benefits_yearly_maximums(): void
    {
        $policy = $this->policy();
        // pharmacy 90 000 a year: 85 000 already paid this year (and some last year, not counted)
        CoverageRule::create(['insurance_id' => $this->insurer->id, 'item_kind' => 'pharmacy', 'annual_max' => 90000]);
        DB::table('medicine_bills')->insert([['patient_insurance_id' => $policy->id, 'bill_date' => '2026-03-01', 'payer_amount' => 85000],
            ['patient_insurance_id' => $policy->id, 'bill_date' => '2025-06-01', 'payer_amount' => 50000]]);
        $drugs = PriceSplit::compute(10000, $policy, null, ['item_kind' => 'pharmacy', 'date' => '2026-11-24']);
        $this->assertSame([5000.0, 5000.0, ['annual_limit_reached']], [$drugs['payer_amount'], $drugs['patient_amount'], $drugs['warnings']]);
        $this->assertSame(8000.0, PriceSplit::compute(10000, $policy, null, ['item_kind' => 'pharmacy', 'date' => '2026-11-24', 'ignore_medicine_bill_id' => 1])['payer_amount'],
            'the bill priced again is not counted twice');

        // module Hospitalisation & maternité 300 000 a year: a stay already billed 290 000
        $this->insurer->update(['coverage_modules' => [['name' => 'Hospitalisation', 'kinds' => ['hospitalisation'], 'cap' => 300000]]]);
        DB::table('ipd_patient_departments')->insert(['id' => 1, 'patient_insurance_id' => $policy->id]);
        DB::table('ipd_bills')->insert(['ipd_patient_department_id' => 1, 'payer_amount' => 290000, 'created_at' => '2026-05-10']);
        $stay = PriceSplit::compute(25000, $policy->fresh('insurance'), 2, ['item_kind' => 'hospitalisation', 'date' => '2026-11-24']);
        $this->assertSame(10000.0, $stay['payer_amount']);
        $this->assertSame(20000.0, PriceSplit::compute(25000, $policy->fresh('insurance'), 2, ['item_kind' => 'hospitalisation', 'date' => '2026-11-24', 'ignore_ipd_id' => 1])['payer_amount'],
            'a stay billed again leaves its own bill out');
        // other lines of the same bill count as already used
        $this->assertSame(4000.0, PriceSplit::compute(25000, $policy->fresh('insurance'), 2, ['item_kind' => 'hospitalisation', 'date' => '2026-11-24', 'ignore_ipd_id' => 1, 'pending' => ['hospitalisation' => 296000]])['payer_amount']);
    }

    public function test_the_insurer_yearly_maximum_per_person(): void
    {
        $this->insurer->update(['annual_limit' => 2500000]);
        $policy = $this->policy();
        DB::table('opd_patient_departments')->insert(['patient_insurance_id' => $policy->id, 'appointment_date' => '2026-02-01', 'payer_amount' => 2495000]);
        $this->assertSame(5000.0, PriceSplit::compute(10000, $policy->fresh('insurance'), 2, ['date' => '2026-11-24'])['payer_amount']);
        $this->assertSame(8000.0, PriceSplit::compute(10000, $this->policy(['annual_limit' => 5000000])->load('insurance'), 2, ['date' => '2026-11-24'])['payer_amount'],
            "the policy's own maximum replaces the insurer's");
    }
}
