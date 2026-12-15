<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two sections in the pharmacy: products for sale, and products for the clinic's own work
 * (laboratory and imaging products, medical-technical material, consumables) that are not sold.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->string('usage', 20)->default('sale')->index();
        });
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn('usage');
        });
    }
};
