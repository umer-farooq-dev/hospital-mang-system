<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// An act of the tariff can be billed several times on one line (e.g. ambulance 22 km x 600).
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('exam_order_items', 'quantity')) {
            Schema::table('exam_order_items', function (Blueprint $table) {
                $table->unsignedInteger('quantity')->default(1)->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('exam_order_items', 'quantity')) {
            Schema::table('exam_order_items', fn (Blueprint $table) => $table->dropColumn('quantity'));
        }
    }
};
