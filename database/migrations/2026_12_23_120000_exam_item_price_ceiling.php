<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The insurer's ceiling can differ per exam (e.g. dengue 10 000, malaria 8 000): kept on each exam line.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('exam_order_items', 'price_ceiling')) {
            Schema::table('exam_order_items', function (Blueprint $table) {
                $table->decimal('price_ceiling', 15, 2)->nullable()->after('patient_amount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('exam_order_items', 'price_ceiling')) {
            Schema::table('exam_order_items', fn (Blueprint $table) => $table->dropColumn('price_ceiling'));
        }
    }
};
