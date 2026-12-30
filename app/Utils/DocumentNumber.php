<?php

namespace App\Utils;

use Illuminate\Support\Facades\DB;

/**
 * Document numbers with the year: PREFIX-2027-0001, counting again from 1 every 1st January.
 * The prefix of each kind is set in Settings > General ("Numérotation des documents").
 */
class DocumentNumber
{
    /** kind => [default prefix, digits] */
    const KINDS = [
        'receipt' => ['REC', 5],
        'patient' => ['PAT', 4],
        'opd' => ['CONS', 4],
        'ipd' => ['HOS', 4],
        'pharmacy_bill' => ['PH', 4],
        'purchase' => ['ACH', 4],
        'deposit' => ['CAU', 4],
    ];

    public static function settingKey(string $kind): string
    {
        return 'number_prefix_'.$kind;
    }

    public static function prefix(string $kind): string
    {
        // read past the settings query cache: a new prefix applies at once
        $value = strtoupper(trim((string) DB::table('settings')->where('key', self::settingKey($kind))->value('value')));

        return $value !== '' ? $value : self::KINDS[$kind][0];
    }

    /** Next number of a kind, for the rows of $modelClass in $column. $start: lowest sequence to use. */
    public static function next(string $kind, string $modelClass, string $column, int $start = 1, $at = null): string
    {
        $prefix = self::prefix($kind);
        $year = (int) ($at ? \Illuminate\Support\Carbon::parse($at) : now())->format('Y');
        $head = $prefix.'-'.$year.'-';
        $last = $modelClass::query()->where($column, 'like', $head.'%')->lockForUpdate()
            ->orderByRaw('LENGTH('.$column.') DESC')->orderByDesc($column)->value($column);
        $sequence = $last && preg_match('/-(\d+)$/', $last, $m) ? (int) $m[1] + 1 : 1;

        return $head.str_pad((string) max($sequence, $start, 1), self::KINDS[$kind][1], '0', STR_PAD_LEFT);
    }
}
