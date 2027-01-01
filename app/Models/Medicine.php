<?php

namespace App\Models;

use Eloquent as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * App\Models\Medicine
 *
 * @property int $id
 * @property int|null $category_id
 * @property int|null $brand_id
 * @property string $name
 * @property float $selling_price
 * @property float $buying_price
 * @property string $effect
 * @property Carbon $mfg_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder|Medicine newModelQuery()
 * @method static Builder|Medicine newQuery()
 * @method static Builder|Medicine query()
 * @method static Builder|Medicine whereBrandId($value)
 * @method static Builder|Medicine whereBuyingPrice($value)
 * @method static Builder|Medicine whereCategoryId($value)
 * @method static Builder|Medicine whereCreatedAt($value)
 * @method static Builder|Medicine whereId($value)
 * @method static Builder|Medicine whereName($value)
 * @method static Builder|Medicine whereSellingPrice($value)
 * @method static Builder|Medicine whereUpdatedAt($value)
 *
 * @mixin Model
 *
 * @property-read Brand|null $brand
 * @property-read Category|null $category
 * @property string $salt_composition
 * @property string|null $side_effects
 * @property string|null $description
 *
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Models\Medicine whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Models\Medicine whereSaltComposition($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Models\Medicine whereSideEffects($value)
 *
 * @property int $is_default
 *
 * @method static Builder|Medicine whereIsDefault($value)
 */
class Medicine extends Model
{
    public $table = 'medicines';

    /** Pharmacy sections: sold to patients, or used by the clinic itself (labo, imaging, material, consumables). */
    const USAGES = ['sale', 'operating'];

    public $fillable = [
        'usage',
        'is_active',
        'category_id',
        'brand_id',
        'name',
        'selling_price',
        'buying_price',
        'side_effects',
        'description',
        'salt_composition',
        'currency_symbol',
        'quantity',
        'common_name',
        'barcode',
        'cis_code',
        'price_rule_id',
        'unit',
        'dosage_form',
        'route',
    ];
    // available_quantity is not fillable: only App\Utils\Stock writes it (total of the batches).

    protected $casts = [
        'is_active' => 'boolean',
        'id' => 'integer',
        'category_id' => 'integer',
        'brand_id' => 'integer',
        'name' => 'string',
        'selling_price' => 'double',
        'buying_price' => 'double',
        'side_effects' => 'string',
        'description' => 'string',
        'salt_composition' => 'string',
        'currency_symbol' => 'string',
        'quantity' => 'integer',
        'available_quantity' => 'integer',
    ];

    public static $rules = [
        'category_id' => 'required',
        'brand_id' => 'nullable|integer',
        'name' => 'required|min:2|unique:medicines,name',
        'selling_price' => 'required_unless:usage,operating', // an operating product is not sold
        'buying_price' => 'required',
        'side_effects' => 'nullable',
        'salt_composition' => 'required|nullable|string',
        'quantity' => 'required|integer',
        'common_name' => 'nullable|string|max:191',
        'barcode' => 'nullable|string|max:100',
        'cis_code' => 'nullable|string|max:50',
        'price_rule_id' => 'nullable|integer|exists:medicine_price_rules,id',
        'unit' => 'nullable|integer',
        'dosage_form' => 'nullable|integer',
        'usage' => 'nullable|in:sale,operating',
        'route' => 'nullable|integer',
    ];

    public function priceRule(): BelongsTo
    {
        return $this->belongsTo(MedicinePriceRule::class, 'price_rule_id');
    }

    /** With a coefficient rule the selling price always follows the purchase price. */
    protected static function booted(): void
    {
        static::saving(function (self $medicine) {
            if ($medicine->price_rule_id && $medicine->isDirty(['price_rule_id', 'buying_price', 'selling_price'])) {
                $medicine->selling_price = MedicinePriceRule::find($medicine->price_rule_id)?->sellingPrice((float) $medicine->buying_price) ?? $medicine->selling_price;
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function prescriptionMedicines(): BelongsTo
    {
        return $this->belongsTo(PrescriptionMedicineModal::class, 'medicine');
    }

    public function usedMedicines(): BelongsTo
    {
        return $this->belongsTo(UsedMedicine::class);
    }

    public function purchasedMedicine(): BelongsTo
    {
        return $this->belongsTo(PurchasedMedicine::class);
    }

    // Column title in the file (lower case, spaces as _) => medicine field. French and English titles.
    const IMPORT_COLUMNS = ['name' => 'name', 'nom' => 'name', 'medicament' => 'name', 'dci' => 'common_name', 'common_name' => 'common_name',
        'inn' => 'common_name', 'cis' => 'cis_code', 'cis_code' => 'cis_code', 'code_cis' => 'cis_code', 'barcode' => 'barcode',
        'code_barre' => 'barcode', 'form' => 'dosage_form', 'forme' => 'dosage_form', 'route' => 'route', 'voie' => 'route', 'unit' => 'unit',
        'unite' => 'unit', 'category' => 'category', 'categorie' => 'category', 'brand' => 'brand', 'laboratoire' => 'brand',
        'selling_price' => 'selling_price', 'prix_vente' => 'selling_price', 'buying_price' => 'buying_price', 'prix_achat' => 'buying_price',
        'price_rule' => 'price_rule', 'regle_de_prix' => 'price_rule', 'type_de_produit' => 'price_rule',
        // the clinic's price file: FORME PRODUIT, NOM PRODUIT, PRIX PRODUIT, PRIX P.C.
        'nom_produit' => 'name', 'forme_produit' => 'category', 'prix_produit' => 'selling_price',
        'prix_p.c.' => 'list_price', 'prix_p.c' => 'list_price', 'prix_pc' => 'list_price', 'prix_prise_en_charge' => 'list_price',
        // sale product or for the clinic's own use (reagents, cleaning...): vente / fonctionnement
        'usage' => 'usage', 'utilisation' => 'usage', 'fournisseur' => 'brand', 'marque' => 'brand'];

    // Words of an import file for the product's use.
    const IMPORT_USAGES = ['vente' => 'sale', 'sale' => 'sale', 'fonctionnement' => 'operating', 'operating' => 'operating', 'interne' => 'operating'];

    // Fields whose text is matched to a master list label.
    const IMPORT_LISTS = ['dosage_form' => 'dosage_form', 'route' => 'medicine_route', 'unit' => 'medicine_unit'];

    /**
     * Create or update medicines from file rows (matched by CIS code, then by name).
     * Texts not found in the master lists are left empty and reported, never invented.
     *
     * @return array{created: int, updated: int, skipped: int, unknown: array<string, string[]>, errors: string[]}
     */
    public static function importRows(array $rows, int $categoryId, int $brandId, ?int $listId = null): array
    {
        $default = $listId ? PriceList::defaultList() : null;
        $summary = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'unknown' => [], 'errors' => []];
        $key = fn ($text) => mb_strtolower(trim((string) $text));
        // A file may be in any installed language: match the stored name and every translation of the item.
        $lists = array_map(fn ($type) => MasterListItem::codesByLabel($type), self::IMPORT_LISTS);
        $categories = Category::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [$key($name) => $id])->all();
        $brands = Brand::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [$key($name) => $id])->all();

        foreach ($rows as $i => $row) {
            $data = [];
            foreach ($row as $title => $value) {
                $field = self::IMPORT_COLUMNS[str_replace([' ', '-'], '_', \Illuminate\Support\Str::ascii($key($title)))] ?? null;
                if ($field && trim((string) $value) !== '') {
                    $data[$field] = trim((string) $value);
                }
            }
            if (empty($data['name'])) {
                $summary['skipped']++;

                continue;
            }
            foreach (self::IMPORT_LISTS as $field => $type) {
                if (isset($data[$field])) {
                    $code = $lists[$field][$key($data[$field])] ?? null;
                    if ($code === null) {
                        $summary['unknown'][$type][$data[$field]] = $data[$field];
                        unset($data[$field]);
                    } else {
                        $data[$field] = $code;
                    }
                }
            }
            // a category of the file not known yet is created (Générique, Consommable, Réactif labo...), and a supplier/brand too
            if (isset($data['category']) && ! isset($categories[$key($data['category'])])) {
                $categories[$key($data['category'])] = Category::create(['name' => $data['category'], 'is_active' => true])->id;
            }
            if (isset($data['brand']) && ! isset($brands[$key($data['brand'])])) {
                $brands[$key($data['brand'])] = Brand::create(['name' => $data['brand']])->id;
            }
            if (isset($data['usage'])) {
                $usage = self::IMPORT_USAGES[\Illuminate\Support\Str::ascii($key($data['usage']))] ?? null;
                if ($usage === null) {
                    $summary['unknown']['usage'][$data['usage']] = $data['usage'];
                    unset($data['usage']);
                } else {
                    $data['usage'] = $usage;
                }
            }
            foreach (['category' => [$categories, 'category_id'], 'brand' => [$brands, 'brand_id']] as $field => [$known, $column]) {
                if (isset($data[$field])) {
                    if (isset($known[$key($data[$field])])) {
                        $data[$column] = $known[$key($data[$field])];
                    }
                    unset($data[$field]);
                }
            }
            $listPrice = null;
            if (isset($data['list_price'])) {
                $number = str_replace([' ', ','], ['', '.'], $data['list_price']);
                $listPrice = is_numeric($number) ? (float) $number : null;
                unset($data['list_price']);
            }
            if (isset($data['price_rule'])) {
                $rules ??= MedicinePriceRule::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [$key($name) => $id])->all();
                if (isset($rules[$key($data['price_rule'])])) {
                    $data['price_rule_id'] = $rules[$key($data['price_rule'])];
                } else {
                    $summary['unknown']['price_rule'][$data['price_rule']] = $data['price_rule'];
                }
                unset($data['price_rule']);
            }
            foreach (['selling_price', 'buying_price'] as $field) {
                if (isset($data[$field])) {
                    $number = str_replace([' ', ','], ['', '.'], $data[$field]);
                    if (is_numeric($number)) {
                        $data[$field] = (float) $number;
                    } else {
                        $summary['errors'][] = __('messages.medicine_import.bad_price', ['line' => $i + 2]);
                        unset($data[$field]);
                    }
                }
            }
            try {
                $medicine = (! empty($data['cis_code']) ? self::where('cis_code', $data['cis_code'])->first() : null) ?? self::where('name', $data['name'])->first();
                if ($medicine) {
                    $medicine->update($data);
                    $summary['updated']++;
                } else {
                    $medicine = self::create($data + ['category_id' => $categoryId, 'brand_id' => $brandId, 'selling_price' => 0, 'buying_price' => 0,
                        'salt_composition' => $data['common_name'] ?? $data['name'], 'quantity' => 0]);
                    $summary['created']++;
                }
                // insured price (P.C.) in the chosen list; 0 = no insurer covers the product
                if ($listPrice !== null && $listId && $default) {
                    $where = ['priceable_type' => 'medicine', 'priceable_id' => $medicine->id];
                    ItemPrice::updateOrCreate($where + ['price_list_id' => $default->id], ['not_covered' => $listPrice <= 0]);
                    if ($listPrice > 0) {
                        ItemPrice::updateOrCreate($where + ['price_list_id' => $listId], ['price' => $listPrice]);
                    }
                }
            } catch (\Throwable $e) {
                $summary['errors'][] = __('messages.medicine_import.line_error', ['line' => $i + 2, 'name' => $data['name']]);
            }
        }
        $summary['unknown'] = array_map('array_values', $summary['unknown']);

        return $summary;
    }

    /** Products still in use: a switched-off product stays on old bills but leaves the pickers and searches. */
    public function scopeActive($query)
    {
        return $query->where('medicines.is_active', true);
    }
}
