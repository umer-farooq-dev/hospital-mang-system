<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A time window with a surcharge (old "Périodes"): weekend, night, holidays. A night that
 * crosses midnight is written with an end time before the start time (20:00 to 07:00).
 *
 * @property string|null $days ISO weekdays 1 (Monday) to 7 (Sunday), comma separated; empty = every day
 */
class PricePeriod extends Model
{
    protected $table = 'price_periods';

    protected $fillable = ['name', 'lang_key', 'days', 'start_time', 'end_time', 'surcharge_percent', 'charge_category_id', 'is_active'];

    protected $casts = [
        'surcharge_percent' => 'float',
        'is_active' => 'boolean',
    ];

    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'days' => 'nullable|array',
            'days.*' => 'integer|between:1,7',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'surcharge_percent' => 'required|numeric|min:0|max:1000',
            'charge_category_id' => 'nullable|integer|exists:charge_categories,id',
        ];
    }

    public function getLabelAttribute(): string
    {
        if ($this->lang_key && __($this->lang_key) !== $this->lang_key) {
            return __($this->lang_key);
        }

        return $this->name;
    }

    public function dayList(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $this->days))));
    }

    public function matches(Carbon $at): bool
    {
        $days = $this->dayList();
        if ($days && ! in_array($at->dayOfWeekIso, $days)) {
            return false;
        }
        return self::inHours($at, $this->start_time, $this->end_time);
    }

    /** No hours = the whole day; a night window may end the next morning (20:00 to 07:00). */
    public static function inHours(Carbon $at, ?string $startTime, ?string $endTime): bool
    {
        if (! $startTime || ! $endTime) {
            return true;
        }
        $time = $at->format('H:i:s');
        $start = Carbon::parse($startTime)->format('H:i:s');
        $end = Carbon::parse($endTime)->format('H:i:s');

        return $start <= $end ? ($time >= $start && $time < $end) : ($time >= $start || $time < $end);
    }

    /** Surcharge % at a moment; overlapping periods do not add up, the highest one applies. */
    /**
     * Surcharge % at a moment for an item: a period limited to a tariff category only surcharges the acts
     * of that category, and an act marked "no surcharge" never takes one.
     */
    public static function surchargeAt($at, $item = null): float
    {
        $at = Carbon::parse($at);
        $act = $item instanceof Charge ? $item : null;
        if ($act?->no_period_surcharge) {
            return 0.0;
        }

        return (float) self::where('is_active', true)->get()->filter->matches($at)
            ->filter(fn ($period) => ! $period->charge_category_id || ($act && (int) $act->charge_category_id === (int) $period->charge_category_id))
            ->max('surcharge_percent');
    }
}
