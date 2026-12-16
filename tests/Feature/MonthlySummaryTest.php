<?php

namespace Tests\Feature;

use App\Utils\MonthlySummary;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MonthlySummaryTest extends TestCase
{
    public function test_activity_is_counted_per_month_and_imaging_per_category(): void
    {
        Schema::create('opd_patient_departments', fn (Blueprint $t) => [$t->id(), $t->dateTime('appointment_date'), $t->double('standard_charge')]);
        Schema::create('exam_orders', fn (Blueprint $t) => [$t->id(), $t->dateTime('ordered_at')]);
        Schema::create('exam_order_items', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('exam_order_id'), $t->string('testable_type'), $t->unsignedBigInteger('testable_id'), $t->double('total')]);
        Schema::create('radiology_tests', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('category_id')]);
        Schema::create('radiology_categories', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('ipd_patient_departments', fn (Blueprint $t) => [$t->id(), $t->dateTime('admission_date')]);
        Schema::create('ipd_bills', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('ipd_patient_department_id'), $t->double('gross_total')]);
        Schema::create('medicine_bills', fn (Blueprint $t) => [$t->id(), $t->dateTime('bill_date'), $t->double('net_amount')]);

        DB::table('opd_patient_departments')->insert([['appointment_date' => '2026-11-03 09:00', 'standard_charge' => 6000], ['appointment_date' => '2026-11-20 09:00', 'standard_charge' => 5000],
            ['appointment_date' => '2026-12-01 09:00', 'standard_charge' => 6000], ['appointment_date' => '2025-12-31 09:00', 'standard_charge' => 6000]]);
        DB::table('radiology_categories')->insert([['id' => 1, 'name' => 'Scanner'], ['id' => 2, 'name' => 'Échographie']]);
        DB::table('radiology_tests')->insert([['id' => 1, 'category_id' => 1], ['id' => 2, 'category_id' => 2]]);
        DB::table('exam_orders')->insert([['id' => 1, 'ordered_at' => '2026-11-04 10:00'], ['id' => 2, 'ordered_at' => '2026-12-02 10:00']]);
        DB::table('exam_order_items')->insert([
            ['exam_order_id' => 1, 'testable_type' => 'pathology_test', 'testable_id' => 5, 'total' => 3000],
            ['exam_order_id' => 1, 'testable_type' => 'radiology_test', 'testable_id' => 1, 'total' => 60000],
            ['exam_order_id' => 2, 'testable_type' => 'radiology_test', 'testable_id' => 2, 'total' => 11500],
            ['exam_order_id' => 2, 'testable_type' => 'radiology_test', 'testable_id' => 1, 'total' => 60000],
        ]);
        DB::table('ipd_patient_departments')->insert([['id' => 1, 'admission_date' => '2026-11-10 08:00'], ['id' => 2, 'admission_date' => '2026-11-15 08:00']]);
        DB::table('ipd_bills')->insert(['ipd_patient_department_id' => 1, 'gross_total' => 69000]); // the second stay is not billed yet
        DB::table('medicine_bills')->insert(['bill_date' => '2026-12-05 12:00', 'net_amount' => 2282]);

        $rows = MonthlySummary::rows(2026);

        $this->assertSame(['count' => 2, 'amount' => 11000.0], $rows['1_consultations']['months'][11], 'last year is left out');
        $this->assertSame(1, $rows['1_consultations']['months'][12]['count']);
        $this->assertSame(['count' => 1, 'amount' => 3000.0], $rows['2_laboratory']['months'][11]);
        $this->assertSame([11 => ['count' => 1, 'amount' => 60000.0], 12 => ['count' => 1, 'amount' => 60000.0]], $rows['3_imaging_Scanner']['months'], 'the scanner on its own row');
        $this->assertStringContainsString('Échographie', $rows['3_imaging_Échographie']['label']);
        $this->assertSame(['count' => 2, 'amount' => 69000.0], $rows['7_stays']['months'][11]);
        $this->assertSame(2282.0, $rows['8_pharmacy']['months'][12]['amount']);
    }
}
