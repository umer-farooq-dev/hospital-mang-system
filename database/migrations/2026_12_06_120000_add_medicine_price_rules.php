<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Selling price from the purchase price (coefficient per kind of product), and the stock left in the store asking for goods. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_price_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->decimal('coefficient', 8, 4)->nullable();        // empty: the selling price is typed
            $table->decimal('limit_price', 15, 2)->nullable();       // purchase price up to which the coefficient applies
            $table->decimal('coefficient_above', 8, 4)->nullable();  // coefficient beyond the limit
            $table->unsignedInteger('rounding')->default(1);         // nearest multiple
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::table('medicines', function (Blueprint $table) {
            $table->unsignedBigInteger('price_rule_id')->nullable()->index();
        });
        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->integer('quantity_remaining')->nullable();
        });
        // starting values, changed by the admin on the stores screen
        $now = now();
        foreach ([['Générique (prix fixé)', null], ['Spécialité', 1.32], ['Consommable vendu', 1.48], ['Consommable non vendu', 1]] as [$name, $coefficient]) {
            DB::table('medicine_price_rules')->insert(['name' => $name, 'coefficient' => $coefficient, 'created_at' => $now, 'updated_at' => $now]);
        }
        Artisan::call('permissions:sync');
    }

    public function down(): void
    {
        Schema::table('stock_transfer_items', fn (Blueprint $table) => $table->dropColumn('quantity_remaining'));
        Schema::table('medicines', fn (Blueprint $table) => $table->dropColumn('price_rule_id'));
        Schema::dropIfExists('medicine_price_rules');
    }
};
