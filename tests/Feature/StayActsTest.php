<?php

namespace Tests\Feature;

use App\Http\Controllers\AppointmentController;
use App\Models\IpdPatientDepartment;
use App\Repositories\IpdBillRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StayActsTest extends TestCase
{
    public function test_a_stay_bills_the_default_acts_until_its_own_ticks_are_saved(): void
    {
        Schema::create('settings', fn (Blueprint $t) => [$t->id(), $t->string('key'), $t->text('value')->nullable(), $t->timestamps()]);
        Schema::create('charges', fn (Blueprint $t) => [$t->id(), $t->string('code'), $t->unsignedBigInteger('charge_category_id')->nullable(),
            $t->double('standard_charge')->default(0), $t->timestamps()]);
        Schema::create('ipd_patient_departments', fn (Blueprint $t) => [$t->id(), $t->json('stay_charge_ids')->nullable(), $t->timestamps()]);
        DB::table('charges')->insert([['id' => 1, 'code' => 'Prise de voie veineuse', 'standard_charge' => 2000],
            ['id' => 2, 'code' => 'Pose de sonde', 'standard_charge' => 1000], ['id' => 3, 'code' => 'Pose de sonde vésicale', 'standard_charge' => 6900],
            ['id' => 4, 'code' => 'Autre acte', 'standard_charge' => 500]]);
        DB::table('settings')->insert([['key' => 'ipd_stay_charges', 'value' => '1'], ['key' => 'ipd_stay_optional_charges', 'value' => '2,3']]);
        DB::table('ipd_patient_departments')->insert([['id' => 1, 'stay_charge_ids' => null], ['id' => 2, 'stay_charge_ids' => json_encode([3, 4])],
            ['id' => 3, 'stay_charge_ids' => json_encode([])]]);

        $this->assertSame([1, 2, 3], IpdBillRepository::stayChoices()->pluck('id')->all(), 'default acts first, then those to tick');
        $this->assertSame([1], IpdBillRepository::stayChargesFor(IpdPatientDepartment::find(1))->pluck('id')->all(), 'nobody ticked: the default acts');
        $this->assertSame([3], IpdBillRepository::stayChargesFor(IpdPatientDepartment::find(2))->pluck('id')->all(), 'an act not offered is ignored');
        $this->assertSame([], IpdBillRepository::stayChargesFor(IpdPatientDepartment::find(3))->pluck('id')->all(), 'everything unticked');
    }

    public function test_the_appointment_time_is_joined_to_its_date(): void
    {
        $this->assertSame('2026-12-31 09:30', AppointmentController::dateWithTime('2026-12-31', '09:30'));
        $this->assertSame('2026-12-31 14:00', AppointmentController::dateWithTime(' 2026-12-31 ', ' 14:00'));
        $this->assertSame('2026-12-31', AppointmentController::dateWithTime('2026-12-31', ''));
    }
}
