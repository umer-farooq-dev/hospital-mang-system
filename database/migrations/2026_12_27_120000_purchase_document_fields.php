<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Goods receipt like the supplier's papers: invoice and order numbers and dates, delivery date.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_medicines', function (Blueprint $table) {
            $table->string('invoice_number', 60)->nullable()->after('supplier_id');
            $table->date('invoice_date')->nullable()->after('invoice_number');
            $table->string('order_number', 60)->nullable()->after('invoice_date');
            $table->date('order_date')->nullable()->after('order_number');
            $table->date('delivery_date')->nullable()->after('order_date');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_medicines', function (Blueprint $table) {
            $table->dropColumn(['invoice_number', 'invoice_date', 'order_number', 'order_date', 'delivery_date']);
        });
    }
};
