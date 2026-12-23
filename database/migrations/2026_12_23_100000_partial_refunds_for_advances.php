<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// What is left of a stay's advance (caution) is given back as a partial refund of the advance receipt:
// the receipt stays valid, several partial refunds may follow one receipt.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            if (! Schema::hasColumn('refunds', 'partial')) {
                $table->boolean('partial')->default(false)->after('amount');
                $table->unsignedInteger('ipd_patient_department_id')->nullable()->after('partial')->index();
            }
        });
        Schema::table('refunds', function (Blueprint $table) {
            $table->index('receipt_id', 'refunds_receipt_id_index');
        });
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropUnique('refunds_receipt_id_unique');
        });
    }

    public function down(): void
    {
    }
};
