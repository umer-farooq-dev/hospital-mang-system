<?php

use App\Models\Charge;
use App\Models\ChargeCategory;
use App\Models\ItemPrice;
use App\Models\PriceList;
use App\Models\PricePeriod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The clinic's Service Extra tariff (sheet of 29/12/2026): cash price, prise en charge price (none = same as cash),
 * doctor share 50 % or 0, and which acts never take the week-end surcharge. The week-end +50 % period is limited
 * to Service Extra. Runs only where a "Service Extra" category exists; acts are matched by name.
 */
return new class extends Migration
{
    // name, cash, prise en charge (null = cash), doctor share %, no week-end surcharge
    private const ROWS = [
        ['Certificat de consolidation', 50000, null, 50, false],
        ['Certificat médical initial', 20000, null, 50, false],
        ['Certificat prénuptial', 10000, null, 50, false],
        ["Expertise d'IPP", 25000, 28750, 50, false],
        ['Réfractométrie', 2000, 2300, 50, false],
        ['Chambre froide pour malade DCD hors Suka', 25000, 25000, 50, false],
        ['Chambre froide pour malade DCD à Suka', 10000, 10000, 50, false],
        ['Morgue(corps gardé sur paillasse)', 5000, 5000, 0, true],
        ['Morgue( corps gardé sur table refrigerante)', 10000, 10000, 0, true],
        ['Calcination des dechets médicaux (séance)', 2500, null, 50, false],
        ['Carnet de santé de gynécologie', 1000, null, 50, false],
        ['Carnet de santé médecine et pédiatrie', 500, 575, 50, false],
        ["Certificat d'assistance", 10000, null, 50, false],
        ["Certificat d'autorisation de voyage", 10000, null, 50, false],
        ["Certificat d'excision ou non excision", 25000, null, 50, false],
        ['Certificat de décès', 5000, null, 50, false],
        ['Certificat médical sur réquisition', 20000, null, 50, false],
        ['Certificat pour MGF', 10000, null, 50, false],
        ['Curetage des lésions (dermatologie)', 3000, 3450, 50, false],
        ["Frais d'ambulance", 600, 690, 50, false],
        ['Frais de dossiers de 1 à 5 000 000', 10000, null, 50, false],
        ['Frais de dossiers de 5 à 10 000 000', 20000, null, 50, false],
        ['Frais de dossiers de 10 à 20 000 000', 30000, null, 50, false],
        ['Frais de dossiers de 20 000 000 et plus', 50000, null, 50, false],
        ['Frais de rejet de chèque', 8250, 8250, 50, false],
        ['Location de boutique (mensuel)', 10000, null, 50, false],
        ['Location de cafétéria', 30000, 30000, 50, false],
        ['Location de parking', 60000, 60000, 50, false],
        ['Location du Bloc Opératoire', 100000, 100000, 50, false],
        ['Redaction de rapport medical', 5000, null, 50, false],
        ['Certificat de visite/C.visite', 5000, 5000, 0, true],
        ['Location de la salle de conférence', 25000, 25000, 0, true],
        ["Certificat d'aptitude", 10000, 10000, 0, true],
        ['Certificat de genre de mort', 25000, null, 0, true],
        ["Certificat d'inaptitude", 10000, null, 0, true],
        ['Certificat médical de santé', 20000, null, 0, true],
        ['Sachet écologique petit format', 50, null, 0, true],
        ['Sachet écologique moyen format', 100, null, 0, true],
        ['Sachet écologique grand format', 200, null, 0, true],
        ['Location du guichet automatique de banque', 100000, null, 0, true],
    ];

    private static function key(string $name): string
    {
        return preg_replace('/[^a-z0-9]+/', '', Str::lower(Str::ascii($name)));
    }

    public function up(): void
    {
        $category = ChargeCategory::whereRaw('LOWER(name) = ?', ['service extra'])->first();
        $cash = PriceList::defaultList();
        $insured = PriceList::where('lang_key', 'messages.price_list.seed.insured')->first() ?? PriceList::where('name', 'Insured')->first();
        if (! $category || ! $cash || ! $insured) {
            return;
        }

        DB::transaction(function () use ($category, $cash, $insured) {
            $acts = Charge::where('charge_category_id', $category->id)->get()->keyBy(fn ($c) => self::key($c->code));
            $chargeType = $acts->first()?->charge_type ?? $category->charge_type;
            $listed = [];
            foreach (self::ROWS as [$name, $price, $covered, $share, $exempt]) {
                $act = $acts[self::key($name)] ?? Charge::create(['charge_type' => $chargeType, 'charge_category_id' => $category->id, 'code' => $name, 'standard_charge' => $price]);
                $act->update(['standard_charge' => $price, 'no_period_surcharge' => $exempt]);
                $listed[] = $act->id;
                foreach ([$cash->id => null, $insured->id => $covered ?? $price] as $listId => $listPrice) {
                    $row = ItemPrice::firstOrNew(['priceable_type' => 'charge', 'priceable_id' => $act->id, 'price_list_id' => $listId]);
                    $row->price = $listPrice ?? $row->price;
                    $row->doctor_share_percent = $share;
                    $row->save();
                }
            }
            // other acts of the category (not on the sheet) keep their price, without the week-end surcharge
            Charge::where('charge_category_id', $category->id)->whereNotIn('id', $listed)->update(['no_period_surcharge' => true]);

            $weekend = PricePeriod::where('days', '6,7')->orderBy('id')->first()
                ?? PricePeriod::create(['name' => 'Week-end', 'days' => '6,7', 'surcharge_percent' => 50, 'is_active' => true]);
            $weekend->update(['surcharge_percent' => 50, 'charge_category_id' => $category->id, 'is_active' => true]);
        });
    }

    public function down(): void
    {
        // tariff data: not undone automatically
    }
};
