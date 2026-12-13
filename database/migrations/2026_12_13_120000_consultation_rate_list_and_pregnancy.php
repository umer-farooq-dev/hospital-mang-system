<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two more conditions on a consultation rate: the price list of the visit (e.g. cash only)
 * and pregnancy (gynaecology: pregnant 5 000, not pregnant 7 000 for cash patients).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultation_rates', function (Blueprint $table) {
            $table->unsignedBigInteger('price_list_id')->nullable()->after('specialty'); // empty = every list
            $table->boolean('pregnancy')->nullable()->after('price_list_id');            // empty = either
        });
    }

    public function down(): void
    {
        Schema::table('consultation_rates', function (Blueprint $table) {
            $table->dropColumn(['price_list_id', 'pregnancy']);
        });
    }
};
