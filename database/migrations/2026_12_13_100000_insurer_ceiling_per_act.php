<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The insurer's ceiling per act, read on the back of the patient's card and typed at the desk:
 * the insurer pays its % of the act price up to the ceiling, the patient the rest.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['opd_patient_departments', 'exam_orders'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->decimal('price_ceiling', 12, 2)->nullable()->after('voucher_number');
            });
        }
    }

    public function down(): void
    {
        foreach (['opd_patient_departments', 'exam_orders'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('price_ceiling');
            });
        }
    }
};
