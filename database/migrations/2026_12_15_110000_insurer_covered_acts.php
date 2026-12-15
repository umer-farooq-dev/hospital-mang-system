<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Acts marked "not covered" in the tariff that a payer covers anyway
 * (e.g. cholesterol, hepatitis tests: no insurer covers them, except CNAMU).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insurances', function (Blueprint $table) {
            $table->json('covered_acts')->nullable(); // ["pathology_test:12", "charge:5", ...]
        });
    }

    public function down(): void
    {
        Schema::table('insurances', function (Blueprint $table) {
            $table->dropColumn('covered_acts');
        });
    }
};
