<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Maximum stock per product and store, next to the minimum (reorder level): both are signalled.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('stock_levels', 'max_level')) {
            Schema::table('stock_levels', function (Blueprint $table) {
                $table->integer('max_level')->default(0)->after('reorder_quantity');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('stock_levels', 'max_level')) {
            Schema::table('stock_levels', fn (Blueprint $table) => $table->dropColumn('max_level'));
        }
    }
};
