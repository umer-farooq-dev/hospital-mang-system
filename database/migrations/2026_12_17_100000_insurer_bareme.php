<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Insurer's schedule of benefits (barème / tableau de garanties): per guarantee a price ceiling per act or per day
 * and a yearly maximum, modules of guarantees with a yearly maximum, and a yearly maximum per person.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coverage_rules', function (Blueprint $table) {
            $table->decimal('price_ceiling', 15, 2)->nullable()->after('max_amount');
            $table->decimal('annual_max', 15, 2)->nullable()->after('price_ceiling');
        });
        Schema::table('insurances', function (Blueprint $table) {
            $table->decimal('annual_limit', 15, 2)->nullable()->after('coverage_percent');
            $table->json('coverage_modules')->nullable()->after('covered_acts');
        });
    }

    public function down(): void
    {
        Schema::table('coverage_rules', function (Blueprint $table) {
            $table->dropColumn(['price_ceiling', 'annual_max']);
        });
        Schema::table('insurances', function (Blueprint $table) {
            $table->dropColumn(['annual_limit', 'coverage_modules']);
        });
    }
};
