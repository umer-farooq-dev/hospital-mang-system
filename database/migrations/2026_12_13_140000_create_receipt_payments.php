<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * How a receipt was paid: one line per payment method (e.g. 5 000 cash + 5 000 Orange Money).
 * Existing receipts get their one line; the receipt's own method stays the main one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('receipts')->cascadeOnDelete();
            $table->unsignedInteger('payment_method');
            $table->decimal('amount', 15, 2);
            $table->timestamps();
            $table->index(['receipt_id', 'payment_method']);
        });
        DB::statement('INSERT INTO receipt_payments (receipt_id, payment_method, amount, created_at, updated_at)
            SELECT id, payment_method, amount, created_at, updated_at FROM receipts');
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_payments');
    }
};
