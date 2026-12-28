<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** How one doctor is paid: a share of each act (price lists), per patient, per exam, by the hour or a fixed monthly amount. */
class DoctorFeePlan extends Model
{
    const PAY_TYPES = ['share', 'per_patient', 'per_exam', 'hourly', 'monthly'];

    protected $fillable = ['doctor_id', 'pay_type', 'rate', 'act_coefficient', 'withholding_exempt'];

    protected $casts = ['rate' => 'float', 'act_coefficient' => 'float', 'withholding_exempt' => 'boolean'];

    /** The doctor's coefficient for an act of this tariff category: 1 unless the category follows the doctor's coefficient. */
    public static function coefficientFor($doctorId, $chargeCategoryId): float
    {
        if (! $doctorId || ! $chargeCategoryId || ! ChargeCategory::whereKey($chargeCategoryId)->where('doctor_coefficient', true)->exists()) {
            return 1.0;
        }
        $coefficient = (float) self::where('doctor_id', $doctorId)->value('act_coefficient');

        return $coefficient > 0 ? $coefficient : 1.0;
    }

    public static function forDoctor(int $doctorId): self
    {
        return self::firstWhere('doctor_id', $doctorId) ?? new self(['doctor_id' => $doctorId, 'pay_type' => 'share', 'rate' => 0, 'act_coefficient' => 1, 'withholding_exempt' => false]);
    }
}
