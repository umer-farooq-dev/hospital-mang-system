<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A change made to a bill after it was issued, with its reason.
 *
 * subject_type "ipd": a hospital bill reopened (action reopen) and issued again (closed_at, amount_after).
 * subject_type "claim": an insurer invoice cancelled (action cancel).
 *
 * @property int $id
 * @property string $subject_type
 * @property int $subject_id
 * @property string $action
 * @property string|null $reason
 * @property float|null $amount_before
 * @property float|null $amount_after
 * @property int|null $user_id
 * @property int|null $closed_by
 * @property \Illuminate\Support\Carbon|null $closed_at
 */
class BillRevision extends Model
{
    const REOPEN = 'reopen';

    const CANCEL = 'cancel';

    protected $fillable = ['subject_type', 'subject_id', 'action', 'reason', 'amount_before', 'amount_after', 'user_id', 'closed_by', 'closed_at'];

    protected $casts = ['amount_before' => 'float', 'amount_after' => 'float', 'closed_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public static function for(string $type, int $id)
    {
        return self::with('user', 'closer')->where('subject_type', $type)->where('subject_id', $id)->orderBy('id')->get();
    }
}
