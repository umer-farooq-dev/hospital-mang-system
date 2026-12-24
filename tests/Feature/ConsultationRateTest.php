<?php

namespace Tests\Feature;

use App\Models\ConsultationRate;
use App\Models\PublicHoliday;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The clinic's consultation grid (10 Dec 2026): general practice by hours, children by age, holidays. */
class ConsultationRateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', fn (Blueprint $t) => [$t->id(), $t->date('dob')->nullable()]);
        Schema::create('patients', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('user_id')]);
        Schema::create('doctors', fn (Blueprint $t) => [$t->id(), $t->unsignedInteger('doctor_department_id')->nullable(), $t->string('specialist')->nullable()]);
        Schema::create('consultation_rates', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->unsignedInteger('doctor_department_id')->nullable(), $t->unsignedInteger('doctor_id')->nullable(), $t->string('specialty')->nullable(), $t->unsignedBigInteger('price_list_id')->nullable(), $t->boolean('pregnancy')->nullable(), $t->boolean('urgent')->nullable(),
            $t->unsignedSmallInteger('age_min')->nullable(), $t->unsignedSmallInteger('age_max')->nullable(), $t->string('days')->nullable(), $t->boolean('holidays')->default(false),
            $t->time('start_time')->nullable(), $t->time('end_time')->nullable(), $t->decimal('price', 12, 2), $t->unsignedSmallInteger('sort_order')->default(0),
            $t->boolean('is_active')->default(true), $t->timestamps()]);
        Schema::create('public_holidays', fn (Blueprint $t) => [$t->id(), $t->date('date'), $t->string('name')->nullable(), $t->timestamps()]);

        DB::table('users')->insert([['id' => 1, 'dob' => '2017-06-01'], ['id' => 2, 'dob' => '1990-01-01'], ['id' => 3, 'dob' => '2024-01-01']]);
        DB::table('patients')->insert([['id' => 1, 'user_id' => 1], ['id' => 2, 'user_id' => 2], ['id' => 3, 'user_id' => 3]]);
        // As on the live clinic: paediatrics has GPs and paediatricians; general medicine has specialists too.
        DB::table('doctors')->insert([
            ['id' => 1, 'doctor_department_id' => 1, 'specialist' => 'Médecin Généraliste'],
            ['id' => 2, 'doctor_department_id' => 2, 'specialist' => 'Médecin Pédiatre'],
            ['id' => 3, 'doctor_department_id' => 3, 'specialist' => 'Radiologue'],
            ['id' => 4, 'doctor_department_id' => 2, 'specialist' => 'Médecin généraliste'],
            ['id' => 5, 'doctor_department_id' => 1, 'specialist' => 'Rhumatologue'],
            ['id' => 6, 'doctor_department_id' => 4, 'specialist' => 'Médecin Gynécologue'],
        ]);

        $gp = 1;
        foreach ([
            ['Pédiatre 0-4', null, 'pédiatre', 0, 4, null, false, null, null, 5000],
            ['Pédiatre 5+', null, 'pediatre', 5, 14, null, false, null, null, 7000],
            ['Généraliste 0-4', null, 'généraliste', 0, 4, null, false, null, null, 4000],
            ['Généraliste 5+', null, 'GENERALISTE', 5, 14, null, false, null, null, 6000],
            ['Week-end et fériés', $gp, 'généraliste', null, null, '6,7', true, null, null, 6000],
            ['Matin', $gp, 'généraliste', null, null, null, false, '08:00', '13:00', 5000],
            ['Après-midi et nuit', $gp, 'généraliste', null, null, null, false, '13:00', '08:00', 6000],
        ] as $i => [$name, $department, $specialty, $min, $max, $days, $holidays, $from, $to, $price]) {
            ConsultationRate::create(['name' => $name, 'doctor_department_id' => $department, 'specialty' => $specialty, 'age_min' => $min, 'age_max' => $max, 'days' => $days,
                'holidays' => $holidays, 'start_time' => $from, 'end_time' => $to, 'price' => $price, 'sort_order' => $i + 1]);
        }
        // gynaecology: cash patients pay 5 000 when pregnant, 7 000 otherwise; with prise en charge always 7 000
        ConsultationRate::create(['name' => 'Gynéco enceinte comptant', 'doctor_department_id' => 4, 'price_list_id' => 1, 'pregnancy' => true, 'price' => 5000, 'sort_order' => 20]);
        ConsultationRate::create(['name' => 'Gynéco', 'doctor_department_id' => 4, 'price' => 7000, 'sort_order' => 21]);
        PublicHoliday::create(['date' => '2026-12-25', 'name' => 'Noël']);
    }

    public function test_the_clinic_grid(): void
    {
        $wednesdayMorning = '2026-12-09 10:00';
        $this->assertSame(6000.0, ConsultationRate::priceFor(1, 1, $wednesdayMorning)); // child of 9, general practitioner
        $this->assertSame(4000.0, ConsultationRate::priceFor(1, 3, $wednesdayMorning)); // child of 2
        $this->assertSame(5000.0, ConsultationRate::priceFor(1, 2, $wednesdayMorning)); // adult, morning
        $this->assertSame(5000.0, ConsultationRate::priceFor(1, 2, '2026-12-09 12:30'));
        $this->assertSame(6000.0, ConsultationRate::priceFor(1, 2, '2026-12-09 15:00')); // afternoon
        $this->assertSame(6000.0, ConsultationRate::priceFor(1, 2, '2026-12-10 06:00')); // night
        $this->assertSame(6000.0, ConsultationRate::priceFor(1, 2, '2026-12-12 10:00')); // Saturday
        $this->assertSame(6000.0, ConsultationRate::priceFor(1, 2, '2026-12-25 10:00')); // Christmas, a Friday

        $this->assertSame(7000.0, ConsultationRate::priceFor(2, 1, '2026-12-12 10:00')); // paediatrician, weekend: unchanged
        $this->assertSame(5000.0, ConsultationRate::priceFor(2, 3, '2026-12-25 22:00'));
        $this->assertNull(ConsultationRate::priceFor(2, 2, $wednesdayMorning)); // adult at the paediatrician: doctor's own fee
        $this->assertNull(ConsultationRate::priceFor(3, 2, $wednesdayMorning)); // other services: doctor's own fee

        // a GP in the paediatrics service: GP prices, not the paediatrician's
        $this->assertSame(4000.0, ConsultationRate::priceFor(4, 3, '2026-12-12 10:00'));
        $this->assertSame(6000.0, ConsultationRate::priceFor(4, 1, $wednesdayMorning));
        // a specialist in general medicine keeps the own fee
        $this->assertNull(ConsultationRate::priceFor(5, 2, $wednesdayMorning));
        $this->assertNull(ConsultationRate::priceFor(5, 2, '2026-12-12 10:00'));

        $cash = 1;
        $insured = 2;
        $this->assertSame(5000.0, ConsultationRate::priceFor(6, 2, $wednesdayMorning, $cash, true));
        $this->assertSame(7000.0, ConsultationRate::priceFor(6, 2, $wednesdayMorning, $cash, false));
        $this->assertSame(7000.0, ConsultationRate::priceFor(6, 2, $wednesdayMorning, $insured, true));
    }

    public function test_emergency_rates(): void
    {
        $this->assertFalse(ConsultationRate::usesUrgency());
        // the cardiologist (doctor 5) costs 15 000 in an emergency; service 3 too; listed last on purpose
        ConsultationRate::create(['name' => 'Urgence cardio', 'doctor_id' => 5, 'urgent' => true, 'price' => 15000, 'sort_order' => 90]);
        ConsultationRate::create(['name' => 'Urgence service 3', 'doctor_department_id' => 3, 'urgent' => true, 'price' => 15000, 'sort_order' => 91]);
        $this->assertTrue(ConsultationRate::usesUrgency());
        $at = '2026-12-09 10:00';

        $this->assertNull(ConsultationRate::priceFor(5, 2, $at)); // normal visit: own fee
        $this->assertSame(15000.0, ConsultationRate::priceFor(5, 2, $at, null, false, true));
        $this->assertSame(15000.0, ConsultationRate::priceFor(3, 2, $at, null, false, true));
        // another doctor in an emergency without an emergency rate: the normal grid
        $this->assertSame(5000.0, ConsultationRate::priceFor(1, 2, $at, null, false, true));
        $this->assertNull(ConsultationRate::priceFor(2, 2, $at, null, false, true));
    }
}
