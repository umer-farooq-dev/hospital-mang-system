<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Payer rules by kind of service (consultation, lab, imaging, act, pharmacy) and a reduction per rule (retirees, staff). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coverage_rules', function (Blueprint $table) {
            if (! Schema::hasColumn('coverage_rules', 'item_kind')) {
                $table->string('item_kind', 20)->nullable()->after('charge_category_id');
            }
            if (! Schema::hasColumn('coverage_rules', 'discount_percent')) {
                $table->decimal('discount_percent', 5, 2)->nullable()->after('coverage_percent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('coverage_rules', fn (Blueprint $table) => $table->dropColumn(['item_kind', 'discount_percent']));
    }
};
