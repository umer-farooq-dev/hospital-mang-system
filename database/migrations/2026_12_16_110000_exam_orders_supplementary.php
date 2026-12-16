<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An act forgotten on a hospital stay and requested after the discharge: tied to the stay but outside its bill,
 * paid at the cashier and claimed on a supplementary invoice; the stay's first invoice does not change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_orders', function (Blueprint $table) {
            $table->boolean('supplementary')->default(false)->after('ipd_patient_department_id');
        });
    }

    public function down(): void
    {
        Schema::table('exam_orders', function (Blueprint $table) {
            $table->dropColumn('supplementary');
        });
    }
};
