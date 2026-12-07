<?php

namespace Tests\Feature;

use App\Utils\ImagingCount;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ImagingCountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('receipts', function (Blueprint $t) {
            $t->id();
            $t->dateTime('voided_at')->nullable();
            $t->timestamps();
        });
        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('receipt_id');
        });
        Schema::create('receipt_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('receipt_id');
            $t->string('payable_type');
            $t->unsignedBigInteger('payable_id');
            $t->decimal('total', 15, 2);
            $t->decimal('amount', 15, 2);
        });
        Schema::create('exam_order_items', function (Blueprint $t) {
            $t->id();
            $t->string('testable_type');
            $t->unsignedBigInteger('testable_id');
            $t->string('description');
        });
        Schema::create('radiology_tests', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('category_id');
        });
        Schema::create('radiology_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
    }

    public function test_paid_scans_are_counted_per_day_and_month_without_cancelled_refunded_or_lab_lines(): void
    {
        DB::table('radiology_categories')->insert([['id' => 1, 'name' => 'Scanner'], ['id' => 2, 'name' => 'Echographie']]);
        DB::table('radiology_tests')->insert([['id' => 1, 'category_id' => 1], ['id' => 2, 'category_id' => 2]]);
        DB::table('exam_order_items')->insert([
            ['id' => 1, 'testable_type' => 'radiology_test', 'testable_id' => 1, 'description' => 'TDM crâne'],
            ['id' => 2, 'testable_type' => 'radiology_test', 'testable_id' => 1, 'description' => 'TDM crâne'],
            ['id' => 3, 'testable_type' => 'radiology_test', 'testable_id' => 2, 'description' => 'Echo abdominale'],
            ['id' => 4, 'testable_type' => 'pathology_test', 'testable_id' => 1, 'description' => 'NFS'],
            ['id' => 5, 'testable_type' => 'radiology_test', 'testable_id' => 1, 'description' => 'TDM crâne'],
            ['id' => 6, 'testable_type' => 'radiology_test', 'testable_id' => 1, 'description' => 'TDM crâne'],
        ]);
        DB::table('receipts')->insert([
            ['id' => 1, 'created_at' => '2026-12-05 09:00:00', 'voided_at' => null],
            ['id' => 2, 'created_at' => '2026-12-06 09:00:00', 'voided_at' => null],
            ['id' => 3, 'created_at' => '2026-12-06 10:00:00', 'voided_at' => '2026-12-06 11:00:00'],
            ['id' => 4, 'created_at' => '2026-12-06 12:00:00', 'voided_at' => null],
        ]);
        DB::table('refunds')->insert(['receipt_id' => 4]);
        $line = fn ($receipt, $item, $total, $paid) => ['receipt_id' => $receipt, 'payable_type' => 'exam_item', 'payable_id' => $item, 'total' => $total, 'amount' => $paid];
        DB::table('receipt_lines')->insert([
            $line(1, 1, 60000, 60000), $line(1, 3, 15000, 15000), $line(1, 4, 3500, 3500),
            $line(2, 2, 60000, 12000),
            $line(3, 5, 60000, 60000), // cancelled receipt
            $line(4, 6, 60000, 60000), // refunded receipt
        ]);
        $from = Carbon::parse('2026-12-01');
        $to = Carbon::parse('2026-12-31')->endOfDay();

        $days = ImagingCount::rows($from, $to, 'day', 'exam');
        $this->assertSame([['2026-12-05', 'Echo abdominale', 1], ['2026-12-05', 'TDM crâne', 1], ['2026-12-06', 'TDM crâne', 1]],
            array_map(fn ($r) => [$r['period'], $r['label'], $r['count']], $days), 'the lab test, the cancelled and the refunded receipts are left out');

        $month = ImagingCount::rows($from, $to, 'month', 'category', 1);
        $this->assertSame([['2026-12', 'Scanner', 2]], array_map(fn ($r) => [$r['period'], $r['label'], $r['count']], $month));
        $this->assertEquals([120000, 72000], [$month[0]['total'], $month[0]['paid']], 'price and what the patients paid (insured patient paid 20 %)');
    }
}
