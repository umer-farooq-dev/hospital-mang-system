<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * What a payer covers in one department and/or charge category. A rule with neither is the
 * payer's default for everything else: marking it "not covered" leaves only the listed
 * departments covered (an insurer that accepts some departments only).
 */
class CoverageRule extends Model
{
    protected $table = 'coverage_rules';

    protected $fillable = ['insurance_id', 'doctor_department_id', 'charge_category_id', 'item_kind', 'coverage_percent', 'discount_percent', 'not_covered', 'needs_approval', 'max_amount', 'price_ceiling', 'annual_max'];

    // kinds of service a rule can target (labels: messages.coverage.kinds.*)
    const KINDS = ['consultation', 'laboratory', 'imaging', 'act', 'hospitalisation', 'pharmacy'];

    protected $casts = [
        'insurance_id' => 'integer',
        'doctor_department_id' => 'integer',
        'charge_category_id' => 'integer',
        'coverage_percent' => 'float',
        'discount_percent' => 'float',
        'not_covered' => 'boolean',
        'needs_approval' => 'boolean',
        'max_amount' => 'float',
        'price_ceiling' => 'float',
        'annual_max' => 'float',
    ];

    public static function rules(): array
    {
        return [
            'doctor_department_id' => 'nullable|integer|exists:doctor_departments,id',
            'charge_category_id' => 'nullable|integer|exists:charge_categories,id',
            'item_kind' => 'nullable|in:'.implode(',', self::KINDS),
            'coverage_percent' => 'nullable|numeric|min:0|max:100',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'max_amount' => 'nullable|numeric|min:0',
            'price_ceiling' => 'nullable|numeric|min:0',
            'annual_max' => 'nullable|numeric|min:0',
        ];
    }

    /** The most specific rule of a payer for a department, category and kind of service, if any. */
    public static function match(int $insuranceId, ?int $departmentId, ?int $categoryId = null, ?string $kind = null): ?self
    {
        return self::where('insurance_id', $insuranceId)
            ->where(fn ($q) => $q->whereNull('doctor_department_id')->orWhere('doctor_department_id', $departmentId))
            ->where(fn ($q) => $q->whereNull('charge_category_id')->orWhere('charge_category_id', $categoryId))
            ->where(fn ($q) => $q->whereNull('item_kind')->orWhere('item_kind', $kind))
            ->get()
            ->sortByDesc(fn ($rule) => ($rule->doctor_department_id ? 4 : 0) + ($rule->charge_category_id ? 2 : 0) + ($rule->item_kind ? 1 : 0))
            ->first();
    }
}
