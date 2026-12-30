<?php

namespace Tests\Feature;

use App\Models\AdvancedPayment;
use App\Utils\DocumentNumber;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DocumentNumberTest extends TestCase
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
        Schema::create('advanced_payments', function (Blueprint $t) {
            $t->id();
            $t->string('receipt_no');
        });
    }

    public function test_numbers_carry_the_year_and_start_again_each_year(): void
    {
        $next = fn ($at) => DocumentNumber::next('deposit', AdvancedPayment::class, 'receipt_no', 1, $at);

        $this->assertSame('CAU-2026-0001', $next('2026-12-30'));
        DB::table('advanced_payments')->insert([['receipt_no' => 'CAU-2026-0001'], ['receipt_no' => 'CAU-2026-0009'], ['receipt_no' => 'CAU-2026-0010']]);
        $this->assertSame('CAU-2026-0011', $next('2026-12-31'), 'follows the highest number of the year');
        $this->assertSame('CAU-2027-0001', $next('2027-01-01'), 'a new year starts again at 1');

        DB::table('advanced_payments')->insert(['receipt_no' => 'CAU-2026-9999']);
        $this->assertSame('CAU-2026-10000', $next('2026-12-31'), 'more than 9999 keeps counting');
        DB::table('advanced_payments')->insert(['receipt_no' => 'CAU-2026-10000']);
        $this->assertSame('CAU-2026-10001', $next('2026-12-31'));

        DB::table('settings')->insert(['key' => 'number_prefix_deposit', 'value' => 'cs']);
        $this->assertSame('CS-2027-0001', $next('2027-01-01'), 'the prefix comes from the settings');
        $this->assertSame('CS-2027-0005', DocumentNumber::next('deposit', AdvancedPayment::class, 'receipt_no', 5, '2027-01-01'), 'start number');
    }
}
