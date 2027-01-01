<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of a stay bill changed by hand (removed, repriced, left to the patient) or added. */
class IpdBillAdjustment extends Model
{
    protected $fillable = ['ipd_patient_department_id', 'line_key', 'removed', 'amount', 'not_covered', 'description', 'reason', 'user_id'];

    protected $casts = ['removed' => 'boolean', 'not_covered' => 'boolean', 'amount' => 'float'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
