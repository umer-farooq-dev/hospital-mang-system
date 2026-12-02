<?php

namespace Tests\Feature;

use App\Models\OpdPrescription;
use Tests\TestCase;

class OpdPrescriptionTest extends TestCase
{
    public function test_untouched_lines_are_dropped_and_medicines_stay_with_their_line(): void
    {
        // line 1 untouched: its medicine list is disabled, so only line 2's medicine is sent
        $input = OpdPrescription::cleanLines(['category_id' => ['', '4'], 'medicine_id' => ['9'], 'dosage' => ['', '1 cp'],
            'day' => ['1', '5'], 'dose_interval' => ['1', '2'], 'time' => ['0', '1'], 'instruction' => ['', 'matin']]);
        $this->assertSame([['4'], ['9'], ['1 cp'], ['5'], ['matin']], [$input['category_id'], $input['medicine_id'], $input['dosage'], $input['day'], $input['instruction']]);

        $this->assertSame([], OpdPrescription::cleanLines(['category_id' => ['']])['medicine_id']);
        $this->assertSame([null], OpdPrescription::cleanLines(['category_id' => ['4'], 'dosage' => ['1']])['medicine_id'], 'a line without its medicine is refused by the rules');
    }
}
