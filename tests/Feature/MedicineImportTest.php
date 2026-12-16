<?php

namespace Tests\Feature;

use App\Models\Medicine;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MedicineImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('medicines', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('category_id')->nullable();
            $t->unsignedInteger('brand_id')->nullable();
            $t->string('name');
            $t->string('common_name')->nullable();
            $t->string('barcode')->nullable();
            $t->string('cis_code')->nullable();
            $t->unsignedInteger('unit')->nullable();
            $t->unsignedInteger('dosage_form')->nullable();
            $t->unsignedInteger('route')->nullable();
            $t->double('selling_price')->default(0);
            $t->double('buying_price')->default(0);
            $t->string('salt_composition')->nullable();
            $t->integer('quantity')->default(0);
            $t->integer('available_quantity')->default(0);
            $t->string('usage', 10)->default('sale');
            $t->timestamps();
        });
        foreach (['categories', 'brands'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->boolean('is_active')->default(true);
                $t->timestamps();
            });
        }
        Schema::create('price_lists', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->decimal('adjustment_percent', 8, 2)->default(0);
            $t->boolean('is_default')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('item_prices', function (Blueprint $t) {
            $t->id();
            $t->string('priceable_type');
            $t->unsignedBigInteger('priceable_id');
            $t->unsignedBigInteger('price_list_id');
            $t->decimal('price', 15, 2)->nullable();
            $t->decimal('doctor_share_percent', 5, 2)->nullable();
            $t->decimal('assistant_share_percent', 5, 2)->nullable();
            $t->boolean('not_covered')->default(false);
            $t->timestamps();
        });
        Schema::create('master_list_items', function (Blueprint $t) {
            $t->id();
            $t->string('type');
            $t->unsignedInteger('code');
            $t->string('name');
            $t->string('lang_key')->nullable();
            $t->unsignedInteger('quantity')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        DB::table('categories')->insert([['id' => 1, 'name' => 'Général'], ['id' => 2, 'name' => 'Antibiotiques']]);
        DB::table('brands')->insert(['id' => 1, 'name' => 'Divers']);
        DB::table('master_list_items')->insert([
            ['type' => 'dosage_form', 'code' => 1, 'name' => 'Comprimé'], ['type' => 'medicine_route', 'code' => 1, 'name' => 'Orale'],
        ]);
    }

    public function test_reference_list_creates_then_updates_by_cis_code_and_reports_unknown_values(): void
    {
        $summary = Medicine::importRows([
            ['Code CIS' => '61234567', 'Nom' => 'Amoxicilline 500 mg', 'DCI' => 'amoxicilline', 'Forme' => 'comprimé', 'Voie' => 'Orale', 'Catégorie' => 'Antibiotiques', 'Prix vente' => '1 250,50'],
            ['Code CIS' => '69999999', 'Nom' => 'Sérum', 'Forme' => 'Poche', 'Voie' => ''],
            ['Code CIS' => '', 'Nom' => ''],
        ], 1, 1);

        $this->assertSame([2, 0, 1], [$summary['created'], $summary['updated'], $summary['skipped']]);
        $this->assertSame(['dosage_form' => ['Poche']], $summary['unknown'], 'not invented: reported');
        $amox = Medicine::where('cis_code', '61234567')->first();
        $this->assertSame(['amoxicilline', 1, 1, 2, 1250.5], [$amox->common_name, $amox->dosage_form, $amox->route, $amox->category_id, $amox->selling_price]);
        $this->assertNull(Medicine::where('cis_code', '69999999')->value('dosage_form'));

        $again = Medicine::importRows([['CIS' => '61234567', 'Name' => 'Amoxicilline 500 mg gélule', 'Barcode' => '3400930000001']], 1, 1);
        $this->assertSame([0, 1], [$again['created'], $again['updated']]);
        $this->assertSame('Amoxicilline 500 mg gélule', $amox->fresh()->name, 'matched by CIS code, renamed');
        $this->assertSame(2, (int) $amox->fresh()->category_id, 'category kept when the file has none');
    }

    public function test_the_clinic_price_file_creates_categories_insured_prices_and_not_covered_products(): void
    {
        DB::table('price_lists')->insert([['id' => 1, 'name' => 'Comptant', 'is_default' => true], ['id' => 2, 'name' => 'Prise en charge', 'is_default' => false]]);
        $summary = Medicine::importRows([
            ['FORME PRODUIT' => 'CONSOMMABLE', 'NOM PRODUIT' => 'AGRAFFEUSE SUTURE', 'PRIX PRODUIT' => 8500, 'PRIX P.C.' => 9800],
            ['FORME PRODUIT' => 'Reactif labo', 'NOM PRODUIT' => 'BANDELETTE GLYCEMIE', 'PRIX PRODUIT' => 500, 'PRIX P.C.' => 0],
            ['FORME PRODUIT' => '', 'NOM PRODUIT' => 'ACTRAPID HM 100UI FL/10 ML', 'PRIX PRODUIT' => 4723, 'PRIX P.C.' => 5431],
        ], 1, 1, 2);

        $this->assertSame(3, $summary['created']);
        $suture = Medicine::where('name', 'AGRAFFEUSE SUTURE')->first();
        $this->assertSame(8500.0, (float) $suture->selling_price);
        $this->assertSame('CONSOMMABLE', DB::table('categories')->where('id', $suture->category_id)->value('name'), 'new category from the file');
        $this->assertSame(1, (int) Medicine::where('name', 'ACTRAPID HM 100UI FL/10 ML')->value('category_id'), 'no form: the chosen category');
        $this->assertSame(9800.0, (float) \App\Models\ItemPrice::where(['priceable_type' => 'medicine', 'priceable_id' => $suture->id, 'price_list_id' => 2])->value('price'));
        $this->assertFalse(\App\Models\ItemPrice::notCovered($suture));
        $this->assertTrue(\App\Models\ItemPrice::notCovered(Medicine::where('name', 'BANDELETTE GLYCEMIE')->first()), 'P.C. 0 = not covered');
    }

    public function test_reagents_are_imported_for_internal_use_with_their_supplier(): void
    {
        $summary = Medicine::importRows([
            ['Nom' => 'Glycémie (réactif)', 'Catégorie' => 'Réactifs et consommables de laboratoire', 'Fournisseur' => 'CYPRESS ou THERMO', 'Utilisation' => 'Fonctionnement'],
            ['Nom' => 'Gant stérile 7,5 paire', 'Catégorie' => 'Consommables', 'Utilisation' => 'Vente'],
            ['Nom' => 'Film radio P/F-8/10', 'Utilisation' => 'n\'importe quoi'],
        ], 1, 1);

        $reagent = Medicine::where('name', 'Glycémie (réactif)')->first();
        $this->assertSame('operating', $reagent->usage);
        $this->assertSame('CYPRESS ou THERMO', DB::table('brands')->where('id', $reagent->brand_id)->value('name'), 'the supplier is created');
        $this->assertSame('sale', Medicine::where('name', 'Gant stérile 7,5 paire')->value('usage'));
        $this->assertSame(3, $summary['created']);
        $this->assertArrayHasKey('usage', $summary['unknown'], 'an unknown use is reported, not guessed');
    }
}
