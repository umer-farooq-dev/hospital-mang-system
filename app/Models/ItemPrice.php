<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The price of one act in one price list, and the doctor and assistant shares
 * (kept on the default list's row; other lists fall back to it).
 */
class ItemPrice extends Model
{
    protected $table = 'item_prices';

    protected $fillable = ['priceable_type', 'priceable_id', 'price_list_id', 'price', 'doctor_share_percent', 'assistant_share_percent', 'not_covered'];

    protected $casts = [
        'priceable_id' => 'integer',
        'price_list_id' => 'integer',
        'price' => 'float',
        'doctor_share_percent' => 'float',
        'assistant_share_percent' => 'float',
    ];

    /** Billable items that can be priced per list: tariff type => model, name column, base price column. */
    const ITEM_TYPES = [
        'charge' => [Charge::class, 'code', 'standard_charge'],
        'doctor_opd_charge' => [DoctorOPDCharge::class, null, 'standard_charge'],
        'pathology_test' => [PathologyTest::class, 'test_name', 'standard_charge'],
        'radiology_test' => [RadiologyTest::class, 'test_name', 'standard_charge'],
        'package' => [Package::class, 'name', 'total_amount'],
        'bed' => [Bed::class, 'name', 'charge'],
        'medicine' => [Medicine::class, 'name', 'selling_price'],
    ];

    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class);
    }

    public static function typeOf(Model $item): string
    {
        foreach (self::ITEM_TYPES as $type => [$class]) {
            if ($item instanceof $class) {
                return $type;
            }
        }
        throw new \InvalidArgumentException(get_class($item).' has no price list.');
    }

    public static function basePrice(Model $item): float
    {
        return (float) $item->{self::ITEM_TYPES[self::typeOf($item)][2]};
    }

    public static function for(Model $item, int $priceListId): ?self
    {
        return self::where(['priceable_type' => self::typeOf($item), 'priceable_id' => $item->getKey(), 'price_list_id' => $priceListId])->first();
    }

    /** Doctor share % of an act in a list: the list's own value, else the default list's, else 0. */
    /** No insurer covers this act or exam (tariff screen): the patient pays it at the default list's price. */
    /** Not covered by payers (tariff), unless this payer covers the act anyway (payer form). */
    public static function notCovered(?Model $item, ?Insurance $insurer = null): bool
    {
        $default = $item ? PriceList::defaultList() : null;
        if ($insurer?->covers_all_acts || ! $default || ! self::where(['priceable_type' => self::typeOf($item), 'priceable_id' => $item->getKey(), 'price_list_id' => $default->id])->value('not_covered')) {
            return false;
        }

        return ! in_array(self::typeOf($item).':'.$item->getKey(), (array) ($insurer?->covered_acts ?? []), true);
    }

    /** Acts marked not covered in the tariff, for the payer form: "type:id" => name. */
    public static function notCoveredOptions(): array
    {
        $default = PriceList::defaultList();
        if (! $default) {
            return [];
        }
        $options = [];
        foreach (self::where(['price_list_id' => $default->id, 'not_covered' => true])->get() as $row) {
            [$class, $name] = self::ITEM_TYPES[$row->priceable_type] + [null, null];
            $item = $class ? $class::find($row->priceable_id) : null;
            if ($item) {
                $options[$row->priceable_type.':'.$item->getKey()] = $row->priceable_type === 'doctor_opd_charge'
                    ? ($item->doctor?->doctorUser?->full_name ?? '#'.$item->getKey()) : (string) ($name ? $item->{$name} : $item->getKey());
            }
        }
        asort($options);

        return $options;
    }

    public static function doctorShare(Model $item, PriceList $list): float
    {
        $own = self::for($item, $list->id)?->doctor_share_percent;
        if ($own !== null) {
            return $own;
        }
        $default = PriceList::defaultList();

        return (float) ($default ? self::for($item, $default->id)?->doctor_share_percent : 0);
    }

    /** Own prices typed on an item's form, one per price list (empty: the list's percentage applies). */
    public static function saveListPrices(\Illuminate\Database\Eloquent\Model $item, array $prices): void
    {
        foreach ($prices as $listId => $price) {
            $price = trim(str_replace([' ', ','], ['', '.'], (string) $price));
            $existing = self::for($item, (int) $listId);
            if ($price === '' || ! is_numeric($price)) {
                if ($existing && ! $existing->not_covered) {
                    $existing->delete();
                } elseif ($existing) {
                    $existing->update(['price' => null]);
                }

                continue;
            }
            self::updateOrCreate(['priceable_type' => self::typeOf($item), 'priceable_id' => $item->getKey(), 'price_list_id' => (int) $listId],
                ['price' => round((float) $price, 2)]);
        }
    }
}
