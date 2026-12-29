<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // a surcharge period may apply to one tariff category only (e.g. week-end +50 % on Service Extra)
        Schema::table('price_periods', fn (Blueprint $table) => $table->unsignedBigInteger('charge_category_id')->nullable()->after('surcharge_percent'));
        // an act that never takes a period surcharge (e.g. morgue, bags)
        Schema::table('charges', fn (Blueprint $table) => $table->boolean('no_period_surcharge')->default(false));
    }

    public function down(): void
    {
        Schema::table('charges', fn (Blueprint $table) => $table->dropColumn('no_period_surcharge'));
        Schema::table('price_periods', fn (Blueprint $table) => $table->dropColumn('charge_category_id'));
    }
};
