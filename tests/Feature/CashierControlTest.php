<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\OpdPatientDepartment;
use App\Models\Receipt;
use App\Utils\CashierControl;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CashierControlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('first_name');
            $t->string('last_name')->nullable();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key');
            $t->text('value')->nullable();
            $t->timestamps();
        });
        Schema::create('receipts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('receipt_number');
            $t->unsignedBigInteger('user_id');
            $t->decimal('amount', 15, 2);
            foreach (['voided', 'void_requested'] as $step) {
                $t->dateTime($step.'_at')->nullable();
                $t->unsignedBigInteger($step.'_by')->nullable();
            }
            $t->timestamps();
        });
        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('receipt_id');
            $t->unsignedBigInteger('user_id');
            $t->decimal('amount', 15, 2);
            $t->timestamps();
        });
        (require base_path('database/migrations/2026_11_20_120000_create_audit_logs_table.php'))->up();
    }

    public function test_each_user_sees_receipts_cancellations_refunds_changes_and_discounts_of_the_period(): void
    {
        DB::table('users')->insert([['id' => 1, 'first_name' => 'Awa', 'last_name' => 'K'], ['id' => 2, 'first_name' => 'Chef', 'last_name' => 'A']]);
        $day = '2026-12-05 10:00:00';
        DB::table('receipts')->insert([
            ['id' => 1, 'receipt_number' => 101, 'user_id' => 1, 'amount' => 6000, 'created_at' => $day, 'void_requested_at' => $day, 'void_requested_by' => 1, 'voided_at' => $day, 'voided_by' => 2],
            ['id' => 2, 'receipt_number' => 102, 'user_id' => 1, 'amount' => 4000, 'created_at' => $day, 'void_requested_at' => null, 'void_requested_by' => null, 'voided_at' => null, 'voided_by' => null],
            ['id' => 3, 'receipt_number' => 103, 'user_id' => 1, 'amount' => 9000, 'created_at' => '2026-11-01 10:00:00', 'void_requested_at' => null, 'void_requested_by' => null, 'voided_at' => null, 'voided_by' => null],
        ]);
        DB::table('refunds')->insert(['receipt_id' => 2, 'user_id' => 2, 'amount' => 4000, 'created_at' => $day]);
        $log = fn ($user, $event, $type, $new) => DB::table('audit_logs')->insert(['user_id' => $user, 'event' => $event, 'auditable_type' => $type,
            'auditable_id' => 1, 'new_values' => json_encode($new), 'created_at' => $day]);
        $log(1, 'updated', Receipt::class, ['payment_method' => 1]);
        $log(1, 'updated', Receipt::class, ['amount_received' => 5000]); // not a method change
        $log(2, 'updated', OpdPatientDepartment::class, ['doctor_id' => 4]);
        $log(1, 'discount', OpdPatientDepartment::class, ['percent' => 20]);

        $rows = CashierControl::summary(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31')->endOfDay());

        $this->assertSame([2, 1, 0, 0, 1, 0, 1], array_map(fn ($c) => $rows[1][$c], CashierControl::COLUMNS), 'cashier: 2 receipts of the month, 1 asked cancel, 1 method change, 1 discount');
        $this->assertEquals(10000, $rows[1]['receipts_amount']);
        $this->assertSame([0, 0, 1, 1, 0, 1, 0], array_map(fn ($c) => $rows[2][$c], CashierControl::COLUMNS), 'head: 1 cancel done, 1 refund, 1 doctor change');
        $this->assertEquals(4000, $rows[2]['refunds_amount']);
        $this->assertSame('Awa K', $rows[1]['user']);
        $this->assertTrue(AuditLog::where('event', 'discount')->exists());
    }
}
