<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PublicHoliday extends Model
{
    protected $table = 'public_holidays';

    protected $fillable = ['date', 'name'];

    protected $casts = ['date' => 'date'];

    public static function isHoliday($at): bool
    {
        return self::whereDate('date', \Illuminate\Support\Carbon::parse($at)->toDateString())->exists();
    }
}
